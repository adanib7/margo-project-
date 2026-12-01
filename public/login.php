<?php
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once '../includes/config.php';
require_once '../includes/check_auth.php';
require_once '../includes/auth.php';
// Cualquier otro valor en la URL vuelve al login.
$titulosModo = ['login' => 'Iniciar sesión', 'registro' => 'Crear cuenta', 'recuperar' => 'Recuperar contraseña', 'verificar' => 'Verificar correo'];
if (!isset($titulosModo[$modo])) {
    $modo = 'login';
}
if ($modo === 'verificar' && $registroEmail === '') {
    $modo = 'registro';
    $mensaje = 'Completá el registro para recibir un código de verificación.';
    $tipo = 'error';
}
$activa = static fn(string $vista) => $vista === $modo ? 'activa' : '';

$pageCSS   = '../assets/css/login.css';
$pageTitle = $titulosModo[$modo] . ' · ' . cfg('local.nombre');
require_once '../includes/header.php';

// Mostrar errores que vengan de google_auth.php
$erroresGoogle = [
    'google'   => 'No se pudo iniciar sesión con Google.',
    'token'    => 'Token de Google inválido.',
    'database' => 'No se pudo conectar con la base de datos.',
    'google_cuenta' => 'Ese correo ya tiene una cuenta que no se puede vincular automáticamente. Iniciá sesión con tu usuario o correo y contraseña.',
];
if (isset($erroresGoogle[$_GET['error'] ?? ''])) {
    $mensaje = $erroresGoogle[$_GET['error']];
    $tipo    = 'error';
}

$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<script src="https://accounts.google.com/gsi/client" async defer></script>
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
<div class="login">
  <!-- ── Mitad izquierda: foto y marca (igual que la portada) ── -->
  <aside class="login-marca">
    <img class="login-foto" src="<?= buildUrl('/assets/img/hero.jpg') ?>" alt="">
    <div class="login-marca-contenido">
      <a href="<?= buildUrl('/') ?>" class="login-volver">
        <span class="material-symbols-outlined">arrow_back</span> Volver al inicio
      </a>
      <img src="<?= buildUrl('/assets/img/logo-horizontal-verde.png') ?>" alt="<?= $h(cfg('local.nombre')) ?>" class="login-logo">
      <span class="login-eyebrow"><?= $h(implode(' · ', array_filter([cfg('local.ciudad'), cfg('local.provincia')]))) ?></span>
      <h1 class="login-titulo">Tu mesa te espera</h1>
      <ul class="login-ventajas">
        <li><span class="material-symbols-outlined">event_available</span> Reservá en un minuto, eligiendo tu mesa en el plano</li>
        <li><span class="material-symbols-outlined">mail</span> Recibí la confirmación por correo</li>
        <li><span class="material-symbols-outlined">receipt_long</span> Descargá tu comprobante cuando quieras</li>
      </ul>
    </div>
  </aside>

  <!-- ── Mitad derecha: los formularios, uno encima del otro ── -->
  <main class="login-panel">
    <div class="login-caja" data-modo="<?= $h($modo) ?>">
      <?php if ($modo === 'verificar' && $mensaje === '' && isset($_SESSION['registro_mensaje'])): ?>
        <?php $mensaje = $_SESSION['registro_mensaje']; $tipo = $_SESSION['registro_tipo'] ?? 'error'; unset($_SESSION['registro_mensaje'], $_SESSION['registro_tipo']); ?>
      <?php endif; ?>
      <div class="login-tabs" role="tablist">
        <span class="login-tabs-indicador" aria-hidden="true"></span>
        <a href="?modo=login"    data-modo="login"    role="tab">Iniciar sesión</a>
        <a href="?modo=registro" data-modo="registro" role="tab">Registrarse</a>
      </div>

      <div class="login-vistas">
        <!-- Iniciar sesión -->
        <form class="login-vista <?= $activa('login') ?>" data-vista="login" method="post" action="?modo=login">
          <h2 class="login-form-titulo">Bienvenido de nuevo</h2>
          <?php if ($mensaje !== '' && $modo === 'login'): ?>
            <div class="login-mensaje <?= $tipo === 'success' ? 'exito' : '' ?>">
              <span class="material-symbols-outlined"><?= $tipo === 'success' ? 'check_circle' : 'error' ?></span>
              <?= $h($mensaje) ?>
            </div>
          <?php endif; ?>
          <input type="hidden" name="accion" value="login">

          <label class="login-label" for="usuario">Usuario o correo electrónico</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">person</span>
            <input type="text" id="usuario" name="usuario" required autocomplete="username"
                   value="<?= $h($modo === 'login' ? ($_POST['usuario'] ?? '') : '') ?>" placeholder="Tu usuario o correo electrónico">
          </div>

          <label class="login-label" for="pass">Contraseña</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">lock</span>
            <input type="password" id="pass" name="contraseña" required autocomplete="current-password" placeholder="Tu contraseña">
            <button type="button" class="login-ojo" aria-label="Mostrar contraseña"><span class="material-symbols-outlined">visibility</span></button>
          </div>
          <a href="?modo=recuperar" data-modo="recuperar" class="login-olvido">¿Olvidaste tu contraseña?</a>

          <button type="submit" class="login-boton">Entrar</button>
          <p class="login-alternativa">¿No tenés cuenta? <a href="?modo=registro" data-modo="registro">Registrate</a></p>

          <p class="login-separador"><span>o continuá con</span></p>
          <div class="login-google g_id_signin" data-type="standard" data-size="large" data-theme="outline"
               data-text="continue_with" data-shape="rectangular" data-logo_alignment="center" data-width="300"></div>

          <a href="<?= buildUrl('/public/reservar.php') ?>" class="login-invitado">
            <span class="material-symbols-outlined login-invitado-icono" aria-hidden="true">event_available</span>
            <span class="login-invitado-texto">
              <strong>Reservar sin cuenta</strong>
              <small>Rápido y sin registrarte. No vas a poder ver ni cancelar tus reservas desde la web.</small>
            </span>
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
          </a>
        </form>

        <!-- Registrarse -->
        <form class="login-vista <?= $activa('registro') ?>" data-vista="registro" method="post" action="?modo=registro">
          <h2 class="login-form-titulo">Creá tu cuenta</h2>
          <?php if ($mensaje !== '' && $modo === 'registro'): ?>
            <div class="login-mensaje <?= $tipo === 'success' ? 'exito' : '' ?>">
              <span class="material-symbols-outlined"><?= $tipo === 'success' ? 'check_circle' : 'error' ?></span>
              <?= $h($mensaje) ?>
            </div>
          <?php endif; ?>
          <input type="hidden" name="accion" value="registro">
          <input type="hidden" name="csrf" value="<?= $h($_SESSION['registro_csrf']) ?>">

          <label class="login-label" for="r-usuario">Usuario</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">person</span>
            <input type="text" id="r-usuario" name="usuario" required autocomplete="username"
                   value="<?= $h($modo === 'registro' ? ($_POST['usuario'] ?? '') : '') ?>" placeholder="Ej: juan99">
          </div>

          <label class="login-label" for="r-email">Email</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">alternate_email</span>
            <input type="email" id="r-email" name="email" required autocomplete="email"
                   value="<?= $h($_POST['email'] ?? '') ?>" placeholder="ejemplo@correo.com">
          </div>

          <label class="login-label" for="r-pass">Contraseña</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">lock</span>
            <input type="password" id="r-pass" name="contraseña" required autocomplete="new-password" placeholder="Mínimo 6 caracteres">
            <button type="button" class="login-ojo" aria-label="Mostrar contraseña"><span class="material-symbols-outlined">visibility</span></button>
          </div>
          <p class="login-ayuda">Al menos 6 caracteres, una mayúscula y un número. Podés incluir símbolos, pero no son obligatorios.</p>

          <label class="login-label" for="r-confirmar">Confirmar contraseña</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">lock</span>
            <input type="password" id="r-confirmar" name="confirmar" required autocomplete="new-password" placeholder="Repetí la contraseña">
            <button type="button" class="login-ojo" aria-label="Mostrar contraseña"><span class="material-symbols-outlined">visibility</span></button>
          </div>

          <p class="login-ayuda">Te enviaremos un código para verificar el correo antes de habilitar tu cuenta.</p>
          <button type="submit" class="login-boton">Recibir código</button>
          <p class="login-ayuda login-legal">Al crear la cuenta aceptás los <a href="<?= buildUrl('/public/terminos.php') ?>" target="_blank" rel="noopener">Términos del servicio</a>
            y la <a href="<?= buildUrl('/public/privacidad.php') ?>" target="_blank" rel="noopener">Política de privacidad</a>.</p>
          <p class="login-alternativa">¿Ya tenés cuenta? <a href="?modo=login" data-modo="login">Iniciá sesión</a></p>
          <?php if ($registroEmail !== ''): ?>
            <p class="login-alternativa"><a href="?modo=verificar" data-modo="verificar">Ya tengo un código pendiente</a></p>
          <?php endif; ?>

          <p class="login-separador"><span>o continuá con</span></p>
          <div class="login-google g_id_signin" data-type="standard" data-size="large" data-theme="outline"
               data-text="continue_with" data-shape="rectangular" data-logo_alignment="center" data-width="300"></div>
        </form>

        <!-- Confirmación del registro: PHP controla los códigos y los límites. -->
        <form class="login-vista <?= $activa('verificar') ?>" data-vista="verificar" method="post" action="?modo=verificar">
          <h2 class="login-form-titulo">Verificá tu correo</h2>
          <p class="login-intro">Ingresá el código enviado a <strong><?= $h($registroEmail) ?></strong>. Revisá también spam.</p>
          <?php if ($mensaje !== '' && $modo === 'verificar'): ?>
            <div class="login-mensaje <?= $tipo === 'success' ? 'exito' : '' ?>" role="status">
              <span class="material-symbols-outlined"><?= $tipo === 'success' ? 'check_circle' : 'error' ?></span>
              <?= $h($mensaje) ?>
            </div>
          <?php endif; ?>
          <input type="hidden" name="csrf" value="<?= $h($_SESSION['registro_csrf']) ?>">
          <label class="login-label" for="registro-codigo">Código de seis números</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">pin</span>
            <input type="text" id="registro-codigo" name="codigo" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000">
          </div>
          <p class="login-ayuda">Vence en 15 minutos. Tenés hasta cinco intentos por código. Para reenviarlo hay que esperar un minuto.</p>
          <button type="submit" class="login-boton" name="accion" value="verificar_registro">Verificar correo</button>
          <button type="submit" class="login-boton login-boton-secundario" name="accion" value="reenviar_registro" formnovalidate>Reenviar código</button>
          <p class="login-alternativa"><a href="?modo=registro" data-modo="registro">Cambiar correo o volver a registrarme</a></p>
        </form>

        <!-- Recuperar contraseña: se maneja con JavaScript (api/recuperar_password.php) -->
        <form class="login-vista <?= $activa('recuperar') ?>" data-vista="recuperar" id="formRecuperar" data-api="<?= buildUrl('/api/recuperar_password.php') ?>" novalidate>
          <h2 class="login-form-titulo">Recuperar contraseña</h2>
          <p class="login-intro" id="recIntro">Escribí el email de tu cuenta y te mandamos un código para elegir una contraseña nueva.</p>
          <div class="login-mensaje" id="recMensaje" hidden></div>

          <label class="login-label" for="rec-email">Email</label>
          <div class="login-campo">
            <span class="material-symbols-outlined">alternate_email</span>
            <input type="email" id="rec-email" name="email" autocomplete="email" placeholder="ejemplo@correo.com">
          </div>
          <span class="login-error" data-error="email"></span>

          <!-- Paso 2: aparece cuando ya se mandó el código -->
          <div class="rec-paso2" id="recPaso2" hidden>
            <label class="login-label" for="rec-codigo">Código de 6 números</label>
            <div class="login-campo">
              <span class="material-symbols-outlined">pin</span>
              <input type="text" id="rec-codigo" name="codigo" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="000000">
            </div>
            <span class="login-error" data-error="codigo"></span>

            <label class="login-label" for="rec-pass">Nueva contraseña</label>
            <div class="login-campo">
              <span class="material-symbols-outlined">lock</span>
              <input type="password" id="rec-pass" name="password" autocomplete="new-password" placeholder="Mínimo 6 caracteres">
              <button type="button" class="login-ojo" aria-label="Mostrar contraseña"><span class="material-symbols-outlined">visibility</span></button>
            </div>
            <span class="login-error" data-error="password"></span>
            <p class="login-ayuda">Al menos 6 caracteres, una mayúscula y un número. Podés incluir símbolos, pero no son obligatorios.</p>

            <label class="login-label" for="rec-confirmar">Confirmar contraseña</label>
            <div class="login-campo">
              <span class="material-symbols-outlined">lock</span>
              <input type="password" id="rec-confirmar" name="confirmar" autocomplete="new-password" placeholder="Repetí la contraseña">
              <button type="button" class="login-ojo" aria-label="Mostrar contraseña"><span class="material-symbols-outlined">visibility</span></button>
            </div>
            <span class="login-error" data-error="confirmar"></span>
          </div>

          <button type="submit" class="login-boton" id="recBoton">Enviarme un código</button>
          <p class="login-alternativa">
            <a href="#" id="recReenviar" hidden>Reenviar código</a>
            <span id="recSeparador" hidden> · </span>
            <a href="?modo=login" data-modo="login">Volver a iniciar sesión</a>
          </p>
        </form>
      </div>

      <div id="g_id_onload"
           data-client_id="<?= GOOGLE_CLIENT_ID ?>"
           data-login_uri="<?= buildUrl('/includes/google_auth.php', true) ?>"
           data-auto_prompt="false">
      </div>
    </div>
  </main>
</div>

<script src="<?= jsUrl('login.js') ?>"></script>
</body>
</html>
