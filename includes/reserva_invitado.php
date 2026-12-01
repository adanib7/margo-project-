<?php
/**
 * Reservas sin cuenta ("invitado").
 *
 * Quien entra a /reservar sin iniciar sesión recibe una sesión de invitado: no
 * está autenticado (no ve el panel ni "Mis reservas"), pero puede consultar el
 * plano y crear reservas. Los códigos que reserva quedan en su sesión para que
 * pueda ver y descargar el comprobante en ese momento.
 *
 * Contra las reservas falsas:
 *   - correo y teléfono obligatorios, con los mismos límites que un usuario
 *     (Configuración → reservas activas y por día);
 *   - como máximo INVITADO_MAX_POR_HORA reservas por IP en una hora;
 *   - campo trampa invisible y tiempo mínimo para completar el formulario.
 */

require_once __DIR__ . '/sesion.php';

const INVITADO_MAX_POR_HORA = 5;
const INVITADO_SEGUNDOS_MINIMOS = 3;
const INVITADO_DURACION = 2 * 60 * 60;

/** Empieza (o renueva) la sesión de invitado. No hace nada si hay alguien logueado. */
function invitadoIniciar(): void
{
    if (sesionAutenticada()) {
        return;
    }
    $actual = $_SESSION['invitado'] ?? null;
    if (!is_array($actual) || time() - (int) ($actual['desde'] ?? 0) > INVITADO_DURACION) {
        $_SESSION['invitado'] = ['desde' => time(), 'codigos' => []];
    }
}

function esInvitado(): bool
{
    return !sesionAutenticada()
        && is_array($_SESSION['invitado'] ?? null)
        && time() - (int) ($_SESSION['invitado']['desde'] ?? 0) <= INVITADO_DURACION;
}

/** ¿Este invitado hizo la reserva con ese código en esta sesión? */
function invitadoPuedeVer(string $codigo): bool
{
    return esInvitado() && in_array($codigo, $_SESSION['invitado']['codigos'] ?? [], true);
}

function invitadoRecordar(string $codigo): void
{
    $_SESSION['invitado']['codigos'][] = $codigo;
    $_SESSION['invitado']['codigos'] = array_slice(array_unique($_SESSION['invitado']['codigos']), -10);
}

function invitadoIp(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/** Datos de contacto de las reservas de invitados (la tabla `reservas` no tiene correo). */
function ensureReservasInvitadoTable(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS reservas_invitado (
        reserva_id INT NOT NULL PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        telefono VARCHAR(50) DEFAULT NULL,
        ip VARCHAR(45) DEFAULT NULL,
        creado_en DATETIME NOT NULL,
        INDEX idx_inv_email (email),
        INDEX idx_inv_telefono (telefono),
        INDEX idx_inv_ip (ip, creado_en)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

/**
 * Valida los controles anti-abuso del invitado. Devuelve [código HTTP, mensaje]
 * si hay que rechazar, o null si puede reservar.
 */
function invitadoRechazo(mysqli $conn, array $body, string $email, string $telefono, string $fecha): ?array
{
    // Campo trampa: los bots completan todo, las personas no lo ven.
    if (trim((string) ($body['sitio_web'] ?? '')) !== '') {
        return [422, 'No pudimos procesar la reserva.'];
    }
    if (time() - (int) ($_SESSION['invitado']['desde'] ?? 0) < INVITADO_SEGUNDOS_MINIMOS) {
        return [429, 'Fuiste muy rápido. Esperá unos segundos e intentá de nuevo.'];
    }

    $hace1h = date('Y-m-d H:i:s', time() - 3600);
    $ip = invitadoIp();
    $stmt = $conn->prepare("SELECT COUNT(*) n FROM reservas_invitado WHERE ip = ? AND creado_en > ?");
    $stmt->bind_param('ss', $ip, $hace1h);
    $stmt->execute();
    $porIp = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($porIp >= INVITADO_MAX_POR_HORA) {
        return [429, 'Se hicieron demasiadas reservas desde esta conexión. Probá más tarde o llamanos al ' . cfg('local.telefono') . '.'];
    }

    // Mismos límites que una cuenta, contando por correo o por teléfono.
    $maxActivas = cfgInt('reservas.max_activas_usuario');
    $maxPorDia = cfgInt('reservas.max_por_dia_usuario');
    $hoy = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) activas, COALESCE(SUM(r.fecha = ?), 0) ese_dia
        FROM reservas_invitado i JOIN reservas r ON r.id = i.reserva_id
        WHERE (i.email = ? OR i.telefono = ?) AND r.estado <> 'cancelada' AND r.fecha >= ?");
    $stmt->bind_param('ssss', $fecha, $email, $telefono, $hoy);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($maxActivas > 0 && (int) $c['activas'] >= $maxActivas) {
        return [429, "Ya hay {$maxActivas} reservas activas con ese correo o teléfono, que es el máximo. "
            . 'Si necesitás otra, llamanos al ' . cfg('local.telefono') . ' o creá una cuenta para gestionarlas.'];
    }
    if ($maxPorDia > 0 && (int) $c['ese_dia'] >= $maxPorDia) {
        return [429, $maxPorDia === 1
            ? 'Ya hay una reserva para ese día con ese correo o teléfono. Elegí otra fecha.'
            : "Ya hay {$maxPorDia} reservas para ese día con ese correo o teléfono. Elegí otra fecha."];
    }
    return null;
}

function invitadoGuardar(mysqli $conn, int $reservaId, string $email, string $telefono): void
{
    $ip = invitadoIp();
    $ahora = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO reservas_invitado (reserva_id, email, telefono, ip, creado_en) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $reservaId, $email, $telefono, $ip, $ahora);
    $stmt->execute();
    $stmt->close();
}
