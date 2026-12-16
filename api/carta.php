<?php
/**
 * Carta (productos que se venden) y datos fiscales del local.
 *   GET                       → productos activos (mozo y caja); ?todos=1 incluye pausados (caja)
 *   POST {accion:"guardar", id?, nombre, categoria, precio, iva, destino, activo, descripcion, en_web}
 *   POST {accion:"eliminar", id}   → si ya se vendió, se pausa en lugar de borrarse
 *   POST {accion:"ajustes", razon_social, rut, propina_sugerida, fondo_sugerido}
 *   POST {accion:"web", activa}    → muestra u oculta la carta en la portada
 *   POST {accion:"categoria_guardar", clave?, nombre}  → crea o renombra una categoría
 *   POST {accion:"categoria_orden", claves:[…]}        → nuevo orden de las categorías
 *   POST {accion:"categoria_eliminar", clave}          → solo si no tiene productos
 */
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/check_auth.php';
require_once __DIR__ . '/../includes/facturacion_db.php';

$conn = facIniciarApi(FAC_ROLES_SALON);
$esCaja = in_array($_SESSION['rol'], FAC_ROLES_CAJA, true);

facEjecutar($conn, function () use ($conn, $esCaja) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $todos = $esCaja && ($_GET['todos'] ?? '') === '1';
        $sql = "SELECT id, nombre, categoria, precio, iva, destino, activo, descripcion, en_web FROM carta_productos"
            . ($todos ? '' : ' WHERE activo = 1');
        $res = $conn->query($sql);
        $categorias = cartaCategorias($conn);
        $productos = [];
        while ($r = $res->fetch_assoc()) {
            $productos[] = [
                'id' => (int) $r['id'], 'nombre' => $r['nombre'], 'categoria' => $r['categoria'],
                'precio' => (float) $r['precio'], 'iva' => $r['iva'], 'destino' => $r['destino'], 'activo' => (bool) $r['activo'],
                'descripcion' => (string) $r['descripcion'], 'en_web' => (bool) $r['en_web'],
            ];
        }
        $productos = cartaOrdenarProductos($productos, $categorias);
        $respuesta = ['ok' => true, 'productos' => $productos, 'categorias' => $categorias, 'iva' => array_map(fn($t) => $t['label'], FAC_IVA), 'destinos' => FAC_DESTINOS];
        if ($esCaja) {
            $respuesta['ajustes'] = [
                'razon_social' => cfg('facturacion.razon_social'),
                'rut' => cfg('facturacion.rut'),
                'propina_sugerida' => cfg('facturacion.propina_sugerida'),
                'fondo_sugerido' => cfg('facturacion.fondo_sugerido'),
            ];
            $respuesta['web_activa'] = cfgBool('carta.web_activa');
        }
        facJson($respuesta);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') facJson(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
    if (!$esCaja) facJson(['ok' => false, 'mensaje' => 'Acceso denegado.'], 403);

    $body = facCuerpo();
    $accion = (string) ($body['accion'] ?? '');

    if ($accion === 'guardar') {
        $id = (int) ($body['id'] ?? 0);
        $nombre = trim((string) ($body['nombre'] ?? ''));
        $categoria = (string) ($body['categoria'] ?? '');
        $iva = (string) ($body['iva'] ?? 'basica');
        $destino = (string) ($body['destino'] ?? 'cocina');
        $precio = $body['precio'] ?? null;
        $activo = !empty($body['activo']) ? 1 : 0;
        // Caja y facturación no manda descripción ni visibilidad: se conservan las guardadas.
        if ($id > 0 && (!array_key_exists('descripcion', $body) || !array_key_exists('en_web', $body))) {
            $stmt = $conn->prepare("SELECT descripcion, en_web FROM carta_productos WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $body += $stmt->get_result()->fetch_assoc() ?: [];
            $stmt->close();
        }
        $descripcion = trim(preg_replace('/\s+/u', ' ', (string) ($body['descripcion'] ?? '')));
        $enWeb = !array_key_exists('en_web', $body) || !empty($body['en_web']) ? 1 : 0;
        $errores = [];
        if ($nombre === '') $errores['nombre'] = 'El nombre es obligatorio.';
        elseif (mb_strlen($nombre) > 120) $errores['nombre'] = 'Máximo 120 caracteres.';
        if (mb_strlen($descripcion) > 255) $errores['descripcion'] = 'Máximo 255 caracteres.';
        if (!isset(cartaCategorias($conn)[$categoria])) $errores['categoria'] = 'Elegí una categoría.';
        if (!isset(FAC_IVA[$iva])) $errores['iva'] = 'Elegí la tasa de IVA.';
        if (!isset(FAC_DESTINOS[$destino])) $errores['destino'] = 'Elegí a dónde va el pedido.';
        if ($precio === null || $precio === '' || !is_numeric($precio) || (float) $precio < 0 || (float) $precio > 1000000) $errores['precio'] = 'Ingresá un precio válido.';
        if ($errores) facJson(['ok' => false, 'mensaje' => 'Revisá los datos.', 'errores' => $errores], 422);
        $precio = round((float) $precio, 2);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE carta_productos SET nombre = ?, categoria = ?, precio = ?, iva = ?, destino = ?, activo = ?, descripcion = ?, en_web = ? WHERE id = ?");
            $stmt->bind_param('ssdssisii', $nombre, $categoria, $precio, $iva, $destino, $activo, $descripcion, $enWeb, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO carta_productos (nombre, categoria, precio, iva, destino, activo, descripcion, en_web) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssdssisi', $nombre, $categoria, $precio, $iva, $destino, $activo, $descripcion, $enWeb);
        }
        $stmt->execute();
        $stmt->close();
        // Los pedidos ya cargados conservan el precio con el que se pidieron.
        facJson(['ok' => true, 'mensaje' => $id > 0 ? 'Producto actualizado.' : 'Producto agregado a la carta.']);
    }

    if ($accion === 'eliminar') {
        $id = (int) ($body['id'] ?? 0);
        $stmt = $conn->prepare("SELECT 1 FROM cuenta_items WHERE producto_id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->store_result();
        $vendido = $stmt->num_rows > 0;
        $stmt->close();
        $stmt = $conn->prepare($vendido ? "UPDATE carta_productos SET activo = 0 WHERE id = ?" : "DELETE FROM carta_productos WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        facJson(['ok' => true, 'mensaje' => $vendido ? 'Ya tiene ventas: quedó pausado en lugar de borrarse.' : 'Producto eliminado.']);
    }

    if ($accion === 'ajustes') {
        $rut = preg_replace('/\D/', '', (string) ($body['rut'] ?? ''));
        $razon = mb_substr(trim((string) ($body['razon_social'] ?? '')), 0, 150);
        $propina = (int) ($body['propina_sugerida'] ?? 10);
        $fondo = (float) ($body['fondo_sugerido'] ?? 0);
        $errores = [];
        if ($rut !== '' && !facRutValido($rut)) $errores['rut'] = 'El RUT no es válido (12 dígitos con su dígito verificador).';
        if ($propina < 0 || $propina > 30) $errores['propina_sugerida'] = 'Entre 0 y 30 %.';
        if ($fondo < 0) $errores['fondo_sugerido'] = 'No puede ser negativo.';
        if ($errores) facJson(['ok' => false, 'mensaje' => 'Revisá los datos.', 'errores' => $errores], 422);
        [$ok] = cfgGuardar($conn, [
            'facturacion.rut' => $rut,
            'facturacion.razon_social' => $razon,
            'facturacion.propina_sugerida' => (string) $propina,
            'facturacion.fondo_sugerido' => (string) round($fondo, 2),
        ]);
        facJson(['ok' => $ok, 'mensaje' => $ok ? 'Datos de facturación guardados.' : 'No se pudieron guardar.'], $ok ? 200 : 500);
    }

    if ($accion === 'web') {
        $activa = !empty($body['activa']);
        [$ok] = cfgGuardar($conn, ['carta.web_activa' => $activa ? '1' : '0']);
        facJson([
            'ok' => $ok,
            'activa' => $activa,
            'mensaje' => !$ok ? 'No se pudo guardar.' : ($activa ? 'La carta ya se ve en la página principal.' : 'La carta quedó oculta en la página principal.'),
        ], $ok ? 200 : 500);
    }

    if ($accion === 'categoria_guardar') {
        $clave = (string) ($body['clave'] ?? '');
        $nombre = trim(preg_replace('/\s+/u', ' ', (string) ($body['nombre'] ?? '')));
        $categorias = cartaCategorias($conn);
        $error = null;
        if ($nombre === '') $error = 'Escribí un nombre.';
        elseif (mb_strlen($nombre) > 40) $error = 'Máximo 40 caracteres.';
        elseif ($clave !== '' && !isset($categorias[$clave])) $error = 'La categoría ya no existe.';
        else {
            foreach ($categorias as $k => $n) {
                if ($k !== $clave && mb_strtolower($n) === mb_strtolower($nombre)) { $error = 'Ya hay una categoría con ese nombre.'; break; }
            }
        }
        if ($error) facJson(['ok' => false, 'mensaje' => $error, 'errores' => ['nombre' => $error]], 422);
        if ($clave !== '') {
            $stmt = $conn->prepare("UPDATE carta_categorias SET nombre = ? WHERE clave = ?");
            $stmt->bind_param('ss', $nombre, $clave);
            $mensaje = 'Categoría renombrada.';
        } else {
            $clave = cartaClaveCategoria($nombre, $categorias);
            $stmt = $conn->prepare("INSERT INTO carta_categorias (clave, nombre, orden) SELECT ?, ?, COALESCE(MAX(orden), 0) + 10 FROM carta_categorias");
            $stmt->bind_param('ss', $clave, $nombre);
            $mensaje = 'Categoría agregada.';
        }
        $stmt->execute();
        $stmt->close();
        facJson(['ok' => true, 'mensaje' => $mensaje, 'clave' => $clave]);
    }

    if ($accion === 'categoria_orden') {
        $claves = array_values(array_filter((array) ($body['claves'] ?? []), 'is_string'));
        $categorias = cartaCategorias($conn);
        if (count($claves) !== count($categorias) || array_diff($claves, array_keys($categorias))) {
            facJson(['ok' => false, 'mensaje' => 'La lista de categorías cambió. Recargá la página.'], 409);
        }
        $conn->begin_transaction();
        $stmt = $conn->prepare("UPDATE carta_categorias SET orden = ? WHERE clave = ?");
        foreach ($claves as $i => $clave) {
            $orden = ($i + 1) * 10;
            $stmt->bind_param('is', $orden, $clave);
            $stmt->execute();
        }
        $stmt->close();
        $conn->commit();
        facJson(['ok' => true, 'mensaje' => 'Orden guardado.']);
    }

    if ($accion === 'categoria_eliminar') {
        $clave = (string) ($body['clave'] ?? '');
        $stmt = $conn->prepare("SELECT COUNT(*) FROM carta_productos WHERE categoria = ?");
        $stmt->bind_param('s', $clave);
        $stmt->execute();
        $usados = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();
        if ($usados > 0) {
            facJson(['ok' => false, 'mensaje' => "Tiene {$usados} " . ($usados === 1 ? 'producto' : 'productos') . '. Pasalos a otra categoría antes de borrarla.'], 409);
        }
        if (count(cartaCategorias($conn)) <= 1) facJson(['ok' => false, 'mensaje' => 'La carta necesita al menos una categoría.'], 409);
        $stmt = $conn->prepare("DELETE FROM carta_categorias WHERE clave = ?");
        $stmt->bind_param('s', $clave);
        $stmt->execute();
        $stmt->close();
        facJson(['ok' => true, 'mensaje' => 'Categoría eliminada.']);
    }

    facJson(['ok' => false, 'mensaje' => 'Acción desconocida.'], 400);
});
