<?php
/**
 * Datos que usan la Política de privacidad y los Términos del servicio.
 * El país se elige en Configuración → Datos legales y cambia la ley citada,
 * la autoridad de control y los plazos.
 *
 * Al cambiar el contenido de las páginas, actualizar LEGAL_ACTUALIZADO.
 */

const LEGAL_ACTUALIZADO = '2026-12-01';

function legalContexto(): array
{
    $pais = cfg('legal.pais') === 'uy' ? 'uy' : 'es';
    $titular = trim((string) cfg('legal.titular'));
    $documento = trim((string) cfg('legal.documento'));
    if ($pais === 'uy') {
        // En Uruguay se reutilizan los datos fiscales de la caja si no se cargaron aparte.
        $titular = $titular !== '' ? $titular : trim((string) cfg('facturacion.razon_social'));
        $documento = $documento !== '' ? $documento : trim((string) cfg('facturacion.rut'));
    }
    $local = (string) cfg('local.nombre');

    $paises = [
        'uy' => [
            'nombre' => 'Uruguay',
            'ley_datos' => 'la Ley N.º 18.331 de Protección de Datos Personales y Acción de Habeas Data y su Decreto reglamentario N.º 414/009',
            'autoridad' => 'Unidad Reguladora y de Control de Datos Personales (URCDP)',
            'autoridad_url' => 'https://www.gub.uy/unidad-reguladora-control-datos-personales',
            'documento' => 'RUT',
            'plazo_derechos' => 'cinco días hábiles',
            'derechos' => 'acceso, rectificación, actualización, inclusión y supresión',
            'edad' => 18,
            'ley_consumo' => 'la Ley N.º 17.250 de Relaciones de Consumo',
            'ley_aplicable' => 'las leyes de la República Oriental del Uruguay',
            'comprobantes' => 'los comprobantes fiscales electrónicos (e-Ticket o e-Factura) que exige la Dirección General Impositiva (DGI)',
            'transferencias' => 'Cuando un proveedor guarda datos fuera de Uruguay, se procura que el país de destino ofrezca un nivel de protección adecuado o que existan garantías contractuales, según el artículo 23 de la Ley N.º 18.331.',
        ],
        'es' => [
            'nombre' => 'España',
            'ley_datos' => 'el Reglamento (UE) 2016/679 General de Protección de Datos (RGPD) y la Ley Orgánica 3/2018 de Protección de Datos Personales y garantía de los derechos digitales (LOPDGDD)',
            'autoridad' => 'Agencia Española de Protección de Datos (AEPD)',
            'autoridad_url' => 'https://www.aepd.es',
            'documento' => 'NIF',
            'plazo_derechos' => 'un mes',
            'derechos' => 'acceso, rectificación, supresión, oposición, limitación del tratamiento y portabilidad, y retirar el consentimiento en cualquier momento',
            'edad' => 14,
            'ley_consumo' => 'el Real Decreto Legislativo 1/2007, que aprueba el texto refundido de la Ley General para la Defensa de los Consumidores y Usuarios',
            'ley_aplicable' => 'la legislación española',
            'comprobantes' => 'las facturas y tiques que exige la normativa tributaria',
            'transferencias' => 'Cuando un proveedor trata datos fuera del Espacio Económico Europeo, se hace con las garantías del RGPD: decisiones de adecuación (como el Marco de Privacidad de Datos UE-EE. UU.) o cláusulas contractuales tipo aprobadas por la Comisión Europea.',
        ],
    ];

    $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime(LEGAL_ACTUALIZADO);

    return [
        'pais' => $pais,
        'p' => $paises[$pais],
        'local' => $local,
        'titular' => $titular !== '' ? $titular : $local,
        'documento' => $documento,
        'direccion' => localDireccion(', ', true),
        'ciudad' => trim((string) cfg('local.ciudad')),
        'email' => trim((string) cfg('local.email')),
        'telefono' => trim((string) cfg('local.telefono')),
        'sitio' => localDominio(),
        'actualizado' => (int) date('j', $t) . ' de ' . $meses[(int) date('n', $t)] . ' de ' . date('Y', $t),
        'duracion' => max(1, cfgInt('reservas.duracion_horas')),
        'cortesia' => max(0, cfgInt('reservas.cortesia_min')),
        'antelacion_min' => max(0, cfgInt('reservas.antelacion_min_horas')),
        'antelacion_max' => max(0, cfgInt('reservas.antelacion_max_dias')),
        'max_personas' => max(1, cfgInt('reservas.max_personas')),
        'max_activas' => max(0, cfgInt('reservas.max_activas_usuario')),
        'auto_confirmar' => cfgBool('reservas.auto_confirmar'),
    ];
}
