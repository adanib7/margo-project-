<?php
// Página no encontrada. La muestra .htaccess cuando la dirección no existe;
// la URL que escribió el visitante no cambia.
http_response_code(404);

// Algunos servidores informan en SCRIPT_NAME la dirección pedida y no este archivo.
// La base del sitio se calcula acá para que estilos y enlaces funcionen en cualquier ruta.
if (!str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', '/404.php')) {
    $raizWeb = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $raizSitio = str_replace('\\', '/', __DIR__);
    $base = $raizWeb !== '' && stripos($raizSitio, $raizWeb) === 0 ? rtrim(substr($raizSitio, strlen($raizWeb)), '/') : '';
    $_SERVER['SCRIPT_NAME'] = $base . '/404.php';
}
require_once __DIR__ . '/includes/config.php';

$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$local = (string) cfg('local.nombre');
$telefono = trim((string) cfg('local.telefono'));

// Quien ya inició sesión vuelve directo a su panel.
$paneles = [
    'usuario' => '/dashboards/user.php',
    'mozo' => '/dashboards/mozo.php',
    'admin' => '/dashboards/admin.php',
    'superadmin' => '/dashboards/superadmin.php',
];
$panel = sesionAutenticada() ? ($paneles[$_SESSION['rol']] ?? null) : null;

$opciones = [];
if ($panel) $opciones[] = ['Mi panel', 'Volver', buildUrl($panel)];
if (cfgBool('carta.web_activa')) $opciones[] = ['La carta', 'Ver platos', buildUrl('/index.php#carta')];
if (!$panel) $opciones[] = ['Una mesa', 'Reservar', buildUrl('/public/login.php')];
$opciones[] = ['Horario y ubicación', 'Cómo llegar', buildUrl('/index.php#ubicacion')];
if ($telefono !== '') $opciones[] = [$telefono, 'Llamar', 'tel:' . localTelefonoLink()];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#1B3B27">
<title>Página no encontrada · <?= $h($local) ?></title>
<link rel="icon" href="<?= buildUrl('/image.ico') ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= buildUrl('/assets/css/colors_and_type.css') ?>">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:var(--verde-900);color:var(--crema-100);font-family:var(--font-body)}
a{color:inherit;text-decoration:none}
a:focus-visible{outline:2px solid var(--dorado-300);outline-offset:4px;border-radius:var(--radius-sm)}
.e-cab{padding:20px 32px}
.e-cab a{display:inline-block}
.e-cab img{display:block;height:64px;width:auto;max-width:100%;object-fit:contain;filter:brightness(0) invert(1)}
main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;width:min(520px,100% - 40px);margin-inline:auto;padding:16px 0 64px;text-align:center}

/* El cero es un plato vacío. */
.e-404{display:flex;align-items:center;justify-content:center;gap:clamp(8px,2.4vw,16px);font-family:var(--font-display);font-weight:700;font-size:clamp(96px,24vw,168px);line-height:1;letter-spacing:-.03em;color:var(--crema-50)}
.e-404 svg{display:block;width:.86em;height:.86em}
h1{margin-top:28px;font-family:var(--font-display);font-weight:700;font-size:clamp(26px,5vw,36px);line-height:1.15;letter-spacing:-.015em;color:var(--crema-50);text-wrap:balance}
.e-texto{margin-top:14px;font-size:17px;line-height:1.6;color:rgba(245,239,224,.75);text-wrap:balance}

/* Mismas líneas que la carta de la portada. */
.e-lista{width:100%;margin-top:32px;list-style:none;text-align:left}
.e-lista li{border-bottom:1px solid rgba(245,239,224,.1)}
.e-lista a{display:flex;align-items:baseline;gap:12px;padding:16px 0}
.e-nombre{font-family:var(--font-display);font-weight:600;font-size:17px;color:var(--crema-50)}
.e-guia{flex:1;min-width:24px;border-bottom:1px dotted rgba(245,239,224,.28);transition:border-color var(--dur-base) var(--ease-out)}
.e-accion{font-family:var(--font-display);font-weight:600;font-size:15px;color:var(--dorado-300);white-space:nowrap;transition:transform var(--dur-base) var(--ease-out)}
@media(hover:hover){
  .e-lista a:hover .e-guia{border-color:var(--dorado-300)}
  .e-lista a:hover .e-accion{transform:translateX(4px)}
  .e-boton:hover{background:var(--dorado-600)}
}
.e-boton{display:inline-flex;align-items:center;justify-content:center;min-height:52px;margin-top:32px;padding:0 32px;border-radius:var(--radius-md);background:var(--dorado-500);color:var(--verde-900);font-family:var(--font-display);font-weight:600;font-size:var(--fs-button);letter-spacing:var(--ls-button);text-transform:uppercase;transition:background var(--dur-base) var(--ease-out),transform var(--dur-fast) var(--ease-out)}
.e-boton:active{transform:scale(.97)}

@keyframes entrar{from{opacity:0;transform:translateY(12px)}}
@keyframes servir{from{opacity:0;transform:translateX(-.5em) rotate(-120deg)}}
@media(prefers-reduced-motion:no-preference){
  .e-404 svg{animation:servir 800ms var(--ease-out) both}
  h1,.e-texto,.e-boton,.e-lista{animation:entrar 500ms var(--ease-out) both}
  h1{animation-delay:120ms}.e-texto{animation-delay:180ms}.e-boton{animation-delay:240ms}.e-lista{animation-delay:300ms}
}
@media(prefers-reduced-motion:reduce){.e-accion,.e-boton{transition:none}}
@media(max-width:560px){.e-cab{padding:16px 20px}.e-cab img{height:52px}}
</style>
</head>
<body>
<header class="e-cab">
  <a href="<?= buildUrl('/') ?>"><img src="<?= buildUrl('/assets/img/logo-horizontal-verde.png') ?>" alt="<?= $h($local) ?>, ir al inicio"></a>
</header>
<main>
  <div class="e-404" aria-hidden="true">
    <span>4</span>
    <svg viewBox="0 0 100 100" fill="none">
      <circle cx="50" cy="50" r="46" fill="#F5EFE0"/>
      <circle cx="50" cy="50" r="41" stroke="#C9962E" stroke-width="1.5"/>
      <circle cx="50" cy="50" r="28" fill="#FBF7EC" stroke="#E0D5B8" stroke-width="1.5"/>
      <path d="M33 50a17 17 0 0 1 9-15" stroke="#E0D5B8" stroke-width="2" stroke-linecap="round"/>
      <circle cx="60" cy="57" r="1.6" fill="#C9962E"/><circle cx="55" cy="62" r="1.1" fill="#C9962E"/><circle cx="64" cy="51" r="1" fill="#C9962E"/>
    </svg>
    <span>4</span>
  </div>
  <h1>Esta página no está en la carta</h1>
  <p class="e-texto">La dirección no existe o cambió de lugar. Revisa que esté bien escrita o elige por dónde seguir.</p>
  <a class="e-boton" href="<?= buildUrl('/') ?>">Volver al inicio</a>
  <ul class="e-lista">
    <?php foreach ($opciones as [$nombre, $accion, $url]): ?>
    <li><a href="<?= $h($url) ?>"><span class="e-nombre"><?= $h($nombre) ?></span><span class="e-guia" aria-hidden="true"></span><span class="e-accion"><?= $h($accion) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</main>
</body>
</html>
