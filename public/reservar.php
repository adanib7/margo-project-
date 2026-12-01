<?php
/**
 * Reservar sin cuenta (invitado). Usa el mismo formulario de 4 pasos que el
 * panel de usuario; al terminar se ve el código y el comprobante, pero sin
 * cuenta no hay "Mis reservas" para verla o cancelarla después.
 */
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once '../includes/config.php';
require_once '../includes/check_auth.php';
require_once '../includes/reserva_invitado.php';

// Con sesión iniciada se reserva desde el panel, con la reserva ligada a la cuenta.
if (sesionAutenticada()) {
    redirectToDashboard();
}
invitadoIniciar();

$pageTitle = 'Reservar sin cuenta';
$pageCSS = '../assets/css/dashboard.css';
$franjasHorarias = horarioFranjas();
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

require_once '../includes/header.php';
?>
<?php require_once '../includes/nav.php'; ?>

<main class="contenido-principal">
  <header class="seccion-encabezado">
    <div>
      <a href="<?= buildUrl('/public/login.php') ?>" class="enlace-volver">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver a ingresar
      </a>
      <h1 class="titulo-pagina">Reservá sin crear una cuenta</h1>
      <p class="subtitulo-pagina">Elegí el día, el horario y tu mesa. Te mandamos el código por correo.</p>
    </div>
  </header>

  <div class="grilla-tarjetas">
    <a class="tarjeta tarjeta-destacada" href="#" id="btnAbrirReserva">
      <div class="tarjeta-overlay"></div>
      <div class="tarjeta-cabecera">
        <div class="icono icono-destacado">
          <span class="material-symbols-outlined">table_restaurant</span>
        </div>
        <h2>Reservar mesa</h2>
      </div>
      <p class="tarjeta-texto">Elegí el día, el horario y la cantidad de personas para tu reserva.</p>
      <span class="tarjeta-cta">Reservar ahora <span class="material-symbols-outlined">arrow_forward</span></span>
    </a>

    <section class="tarjeta invitado-info" aria-labelledby="invitadoInfoTitulo">
      <div class="tarjeta-cabecera">
        <div class="icono"><span class="material-symbols-outlined">person_off</span></div>
        <h2 id="invitadoInfoTitulo">Sin cuenta podés…</h2>
      </div>
      <ul class="invitado-lista">
        <li class="si"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Reservar y elegir tu mesa en el plano</li>
        <li class="si"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Recibir el código por correo y descargar el comprobante</li>
        <li class="no"><span class="material-symbols-outlined" aria-hidden="true">cancel</span>Ver, cambiar o cancelar tus reservas desde la web (para eso, llamanos al <?= $h(cfg('local.telefono')) ?>)</li>
      </ul>
      <a class="boton-secundario invitado-cuenta" href="<?= buildUrl('/public/login.php?modo=registro') ?>">
        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>Mejor crear una cuenta
      </a>
    </section>
  </div>
</main>

<?php $reservaInvitado = true; require_once '../includes/reserva_modal.php'; ?>

<script>
  const BASE = '<?= BASE_URL ?>';
  const PERSONAS_MAX = <?= cfgInt('reservas.max_personas') ?>;
  // Reglas del panel de Configuración
  const DIAS_CERRADOS   = <?= json_encode(array_map('intval', cfgArray('horario.dias_cerrados'))) ?>;
  const FECHAS_CERRADAS = <?= json_encode(array_values(cfgArray('horario.fechas_cerradas'))) ?>;
  const ANT_MIN_HORAS   = <?= cfgInt('reservas.antelacion_min_horas') ?>;
  const ANT_MAX_DIAS    = <?= cfgInt('reservas.antelacion_max_dias') ?>;
  const USUARIO_NOMBRE  = '';
  const RESERVA_INVITADO = true;
  // Se viene a reservar: el formulario se abre solo.
  document.addEventListener('DOMContentLoaded', () => document.getElementById('btnAbrirReserva').click());
</script>
<script src="<?= jsUrl('user.js') ?>"></script>

<?php require_once '../includes/footer.php'; ?>
