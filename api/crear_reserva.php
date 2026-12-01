<?php
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once '../includes/config.php';
require_once '../includes/plano_db.php';
require_once '../includes/config_app.php';
require_once '../includes/mailer.php';
require_once '../includes/reserva_invitado.php';

header('Content-Type: application/json; charset=utf-8');

// Con cuenta, o como invitado desde /reservar (sin cuenta, con correo obligatorio).
$invitado = false;
if (!isset($_SESSION['usuario_id'])) {
    if (!esInvitado()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'mensaje' => 'Debés iniciar sesión para reservar.']);
        exit;
    }
    $invitado = true;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

if ($conn === null) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo conectar con la base de datos.']);
    exit;
}

ensureMesaTable($conn);
ensureReservaMesaColumn($conn);
if ($invitado) {
    // Antes de la transacción: son cambios de estructura (se crean una sola vez).
    ensureReservaUsuarioOpcional($conn);
    ensureReservasInvitadoTable($conn);
}

$body       = json_decode(file_get_contents('php://input'), true) ?: [];
$nombre     = trim($body['nombre']     ?? '');
$fecha      = trim($body['fecha']      ?? '');
$hora       = trim($body['hora']       ?? '');
$personas   = (int) ($body['personas'] ?? 0);
$comentario = trim($body['comentario'] ?? '');
$telefono   = trim($body['telefono'] ?? '');
$mesaId     = (int) ($body['mesa_id'] ?? 0);
$usuarioId  = $invitado ? null : (int) $_SESSION['usuario_id'];
$emailInvitado = $invitado ? trim((string) ($body['email'] ?? '')) : '';

$errores = [];
$mesaNumero = null;

if ($invitado) {
    if ($emailInvitado === '' || strlen($emailInvitado) > 255 || !filter_var($emailInvitado, FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Ingresá un correo válido: ahí te mandamos el código de la reserva.';
    }
    if (mb_strlen($nombre) > 255) {
        $errores['nombre'] = 'El nombre es demasiado largo.';
    }
    $comentario = mb_substr($comentario, 0, 500);
}

if ($nombre === '') {
    $errores['nombre'] = 'El nombre es obligatorio.';
}

if ($telefono === '') {
    $errores['telefono'] = 'El teléfono es obligatorio.';
} elseif (!preg_match('/^[0-9+()\s-]{6,25}$/', $telefono)) {
    $errores['telefono'] = 'Ingresá un teléfono válido.';
}

$fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha) {
    $errores['fecha'] = 'Ingresá una fecha válida.';
} elseif ($fecha < date('Y-m-d')) {
    $errores['fecha'] = 'La fecha no puede ser anterior a hoy.';
} else {
    // Días de cierre y antelación mínima/máxima (panel de Configuración).
    $errores += validarMomentoReserva($fecha, $hora);
}

if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
    $errores['hora'] = 'Seleccioná un horario válido.';
} elseif (!in_array($hora, horarioTodosLosSlots(), true)) {
    $errores['hora'] = 'Elegí uno de los horarios de servicio disponibles.';
}

$maxPersonas = cfgInt('reservas.max_personas');
if ($personas < 1 || $personas > $maxPersonas) {
    $errores['personas'] = "Ingresá entre 1 y {$maxPersonas} personas.";
}

// El mismo bloqueo que usa el editor impide retirar la mesa durante el alta.
$conn->begin_transaction();
if ($mesaId <= 0) {
    $errores['mesa'] = 'Elegí una mesa del plano.';
} else {
    $stmt = $conn->prepare("SELECT numero, capacidad FROM mesas WHERE id = ? AND activa = 1 FOR UPDATE");
    $stmt->bind_param('i', $mesaId);
    $stmt->execute();
    $mesa = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$mesa) {
        $errores['mesa'] = 'La mesa elegida ya no está disponible. Actualizá el plano.';
    } else {
        $mesaNumero = (int) $mesa['numero'];
        if ($personas > (int) $mesa['capacidad']) {
            $errores['personas'] = "La mesa {$mesaNumero} admite hasta {$mesa['capacidad']} personas.";
        }
    }
}

if (!empty($errores)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'errores' => $errores]);
    exit;
}

// Invitado: límites por correo/teléfono/IP y controles contra bots. (La consulta
// por usuario de abajo no le afecta: usuario_id NULL no coincide con nada.)
if ($invitado) {
    $rechazo = invitadoRechazo($conn, $body, $emailInvitado, $telefono, $fecha);
    if ($rechazo) {
        $conn->rollback();
        http_response_code($rechazo[0]);
        echo json_encode(['ok' => false, 'mensaje' => $rechazo[1]]);
        exit;
    }
}

// Límites por usuario contra el spam (panel de Configuración, 0 = sin límite).
// Solo cuentan las reservas que siguen en pie: no canceladas, de hoy en adelante.
$maxActivas = cfgInt('reservas.max_activas_usuario');
$maxPorDia  = cfgInt('reservas.max_por_dia_usuario');

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS activas, COALESCE(SUM(fecha = ?), 0) AS ese_dia
     FROM reservas
     WHERE usuario_id = ? AND estado <> 'cancelada' AND fecha >= ?"
);
$hoy = date('Y-m-d');
$stmt->bind_param('sis', $fecha, $usuarioId, $hoy);
$stmt->execute();
$cuenta = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($maxActivas > 0 && (int) $cuenta['activas'] >= $maxActivas) {
    http_response_code(429);
    echo json_encode([
        'ok'      => false,
        'mensaje' => "Ya tenés {$maxActivas} reservas activas, que es el máximo por cliente. "
                   . 'Si necesitás otra, llamanos al ' . cfg('local.telefono') . '.',
    ]);
    exit;
}

if ($maxPorDia > 0 && (int) $cuenta['ese_dia'] >= $maxPorDia) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'errores' => [
        'fecha' => $maxPorDia === 1
            ? 'Ya tenés una reserva para ese día. Elegí otra fecha.'
            : "Ya tenés {$maxPorDia} reservas para ese día, que es el máximo. Elegí otra fecha.",
    ]]);
    exit;
}

// Choque por solapamiento: la mesa queda tomada durante toda su duración,
// no solo en la hora exacta de inicio.
$choque = reservaSolapada($conn, $mesaId, $fecha, $hora);
if ($choque) {
    $errores['mesa'] = textoChoqueMesa((int) $mesaNumero, $choque);
}

if (!empty($errores)) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'errores' => $errores]);
    exit;
}

// Según Configuración: la reserva entra ya confirmada o pendiente de aprobación.
$estadoInicial = cfgBool('reservas.auto_confirmar') ? 'confirmada' : 'pendiente';

$alfabetoCodigo = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$codigo = 'COR-';
for ($i = 0; $i < 6; $i++) {
    $codigo .= $alfabetoCodigo[random_int(0, strlen($alfabetoCodigo) - 1)];
}

$stmt = $conn->prepare(
    "INSERT INTO reservas (codigo, usuario_id, mesa_id, nombre, fecha, hora, personas, comentario, telefono, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);

if ($stmt === false) {
    $errorMsg = $conn->error;
    if (stripos($errorMsg, 'unknown column') !== false) {
        // Base sin columna `telefono` (deploy viejo): insertamos sin ese campo.
        $stmt = $conn->prepare(
            "INSERT INTO reservas (codigo, usuario_id, mesa_id, nombre, fecha, hora, personas, comentario, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'mensaje' => 'No se pudo preparar la inserción de reserva.']);
            exit;
        }
        $stmt->bind_param('siisssiss', $codigo, $usuarioId, $mesaId, $nombre, $fecha, $hora, $personas, $comentario, $estadoInicial);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'La tabla de reservas no existe todavía en la base de datos.']);
        exit;
    }
} else {
    $stmt->bind_param('siisssisss', $codigo, $usuarioId, $mesaId, $nombre, $fecha, $hora, $personas, $comentario, $telefono, $estadoInicial);
}

if ($stmt->execute()) {
    $reservaId = (int) $conn->insert_id;
    $stmt->close();
    if ($invitado) {
        // Contacto del invitado: sirve para los límites y para que el local le escriba.
        invitadoGuardar($conn, $reservaId, $emailInvitado, $telefono);
    }
    $conn->commit();
    if ($invitado) {
        invitadoRecordar($codigo);
    }

    // Correo de confirmación al cliente. Si falla, la reserva ya está hecha:
    // no se corta ni se devuelve error, solo se informa en 'email_enviado'.
    $emailEnviado = false;
    if (mailHabilitado()) {
        $emailUsuario = $emailInvitado;
        $u = $invitado ? false : $conn->prepare("SELECT email FROM usuarios WHERE id = ?");
        if ($u !== false) {
            $u->bind_param('i', $usuarioId);
            $u->execute();
            $emailUsuario = trim((string) ($u->get_result()->fetch_assoc()['email'] ?? ''));
            $u->close();
        }
        if ($emailUsuario !== '') {
            [$asunto, $html] = correoConfirmacionReserva([
                'codigo'      => $codigo,
                'nombre'      => $nombre,
                'fecha'       => $fecha,
                'hora'        => $hora,
                'personas'    => $personas,
                'mesa_numero' => $mesaNumero,
                'comentario'  => $comentario,
            ]);
            [$emailEnviado] = enviarCorreoBrevo($emailUsuario, $nombre, $asunto, $html);
        }
    }

    echo json_encode([
        'ok'            => true,
        'mensaje'       => $estadoInicial === 'confirmada'
            ? "¡Reserva confirmada para el {$fecha} a las {$hora}hs!"
            : "¡Reserva recibida para el {$fecha} a las {$hora}hs! Te avisamos en cuanto la confirmemos.",
        'estado'        => $estadoInicial,
        'codigo'        => $codigo,
        'nombre'        => $nombre,
        'fecha'         => $fecha,
        'hora'          => $hora,
        'personas'      => $personas,
        'telefono'      => $telefono,
        'mesa'          => $mesaNumero,
        'email_enviado' => $emailEnviado,
        'invitado'      => $invitado,
        'email'         => $invitado ? $emailInvitado : null,
    ]);
} else {
    $stmt->close();
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error interno al crear la reserva. Intentá de nuevo.']);
}
