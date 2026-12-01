<?php
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once '../includes/config.php';
require_once '../includes/check_auth.php';
require_once '../includes/config_app.php';
requireLogin();
$pageTitle = 'Dashboard de Usuario';
$pageCSS = '../assets/css/dashboard.css';
$showDashboardBottomNav = true;
require_once '../includes/header.php';

$franjasHorarias = horarioFranjas();
?>
<?php require_once '../includes/nav.php'; ?>

<main class="contenido-principal">
  <header class="seccion-encabezado">
    <script type="text/javascript">
(function(g,i,v,e){
  i.gfConfig={token:"32d9710e-6f72-43d7-9d09-ae80372f9147"};
  v=g.getElementsByTagName('head')[0];
  e=g.createElement('script');
  e.async=true;
  e.src="https://app.givefeedback.io/extension/givefeedback.min.js";
  v.appendChild(e);
})(document,window);
</script>
    <div>
      <h1 class="titulo-pagina">¡Bienvenido, <?= htmlspecialchars($_SESSION['usuario_logueado'], ENT_QUOTES, 'UTF-8') ?>!</h1>
      <p class="subtitulo-pagina">Gestiona tus reservas y tu información de cuenta.</p>
    </div>
  </header>

  <div class="grilla-tarjetas">
    <a class="tarjeta tarjeta-destacada" href="#" id="btnAbrirReserva">
      <div class="tarjeta-overlay"></div>
      <div class="tarjeta-cabecera">
        <div class="icono icono-destacado">
         <span class="material-symbols-outlined">table_restaurant</span>
        </div>
        <h2>Reservar Mesa</h2>
      </div>
      <p class="tarjeta-texto">Elegí el día, el horario y la cantidad de personas para tu reserva.</p>
      <span class="tarjeta-cta">Reservar ahora <span class="material-symbols-outlined">arrow_forward</span></span>
    </a>

    <a class="tarjeta" href="<?= buildUrl('/dashboards/mis-reservas.php') ?>">
      <div class="tarjeta-overlay"></div>
      <div class="tarjeta-cabecera">
        <div class="icono icono-primary">
         <span class="material-symbols-outlined">event</span>
        </div>
        <h2>Mis Reservas</h2>
      </div>
      <p class="tarjeta-texto">Revisa tus reservas.</p>
    </a>

    <a class="tarjeta" href="<?= buildUrl('/dashboards/mi_perfil.php') ?>">
      <div class="tarjeta-overlay"></div>
      <div class="tarjeta-cabecera">
        <div class="icono">
          <span class="material-symbols-outlined">person</span>
        </div>
        <h2>Mi Perfil</h2>
      </div>
      <p class="tarjeta-texto">Actualiza tus datos y revisa tu información de cuenta.</p>
    </a>
  </div>
</main>

<?php $reservaInvitado = false; require_once '../includes/reserva_modal.php'; ?>

<script>
  const BASE = '<?= BASE_URL ?>';
  const PERSONAS_MAX = <?= cfgInt('reservas.max_personas') ?>;
  // Reglas del panel de Configuración
  const DIAS_CERRADOS   = <?= json_encode(array_map('intval', cfgArray('horario.dias_cerrados'))) ?>;
  const FECHAS_CERRADAS = <?= json_encode(array_values(cfgArray('horario.fechas_cerradas'))) ?>;
  const ANT_MIN_HORAS   = <?= cfgInt('reservas.antelacion_min_horas') ?>;
  const ANT_MAX_DIAS    = <?= cfgInt('reservas.antelacion_max_dias') ?>;
  const USUARIO_NOMBRE = <?= json_encode($_SESSION['usuario_logueado']) ?>;
</script>
<script src="<?= jsUrl('user.js') ?>"></script>

<?php require_once '../includes/footer.php'; ?>
