<?php
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once '../includes/config.php';
require_once '../includes/check_auth.php';
require_once '../includes/legal.php';

$L = legalContexto();
$P = $L['p'];
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$uy = $L['pais'] === 'uy';
$contacto = $L['email'] !== '' ? '<a href="mailto:' . $h($L['email']) . '">' . $h($L['email']) . '</a>' : 'los datos de contacto del local';

$pageTitle = 'Política de privacidad · ' . $L['local'];
$pageCSS = '../assets/css/dashboard.css';
require_once '../includes/header.php';
?>
<?php require_once '../includes/nav.php'; ?>

<main class="contenido-principal legal">
  <header class="legal-cabecera">
    <a href="<?= buildUrl('/') ?>" class="enlace-volver"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Volver al inicio</a>
    <p class="legal-eyebrow">Documentos legales</p>
    <h1 class="titulo-pagina">Política de privacidad</h1>
    <p class="legal-fecha">Última actualización: <?= $h($L['actualizado']) ?></p>
    <p class="legal-intro">
      Esta política explica qué datos personales se recogen cuando alguien usa la web de <?= $h($L['local']) ?>
      para reservar una mesa, crear una cuenta o pagar en el local, para qué se usan, con quién se comparten y
      cómo ejercer los derechos que reconoce <?= $P['ley_datos'] ?>.
    </p>
  </header>

  <nav class="legal-indice" aria-label="Contenido">
    <ol>
      <li><a href="#responsable">Quién es responsable</a></li>
      <li><a href="#datos">Qué datos se recogen</a></li>
      <li><a href="#finalidades">Para qué se usan</a></li>
      <li><a href="#destinatarios">Con quién se comparten</a></li>
      <li><a href="#conservacion">Cuánto tiempo se guardan</a></li>
      <li><a href="#derechos">Derechos y cómo ejercerlos</a></li>
      <li><a href="#cookies">Cookies y almacenamiento local</a></li>
      <li><a href="#seguridad">Seguridad</a></li>
      <li><a href="#menores">Menores de edad</a></li>
      <li><a href="#cambios">Cambios en esta política</a></li>
    </ol>
  </nav>

  <article class="legal-cuerpo">
    <section id="responsable">
      <h2>1. Quién es responsable de los datos</h2>
      <dl class="legal-ficha">
        <dt>Responsable</dt><dd><?= $h($L['titular']) ?><?= $L['titular'] !== $L['local'] ? ' (' . $h($L['local']) . ')' : '' ?></dd>
        <?php if ($L['documento'] !== ''): ?><dt><?= $h($P['documento']) ?></dt><dd><?= $h($L['documento']) ?></dd><?php endif; ?>
        <?php if ($L['direccion'] !== ''): ?><dt>Dirección</dt><dd><?= $h($L['direccion']) ?></dd><?php endif; ?>
        <?php if ($L['email'] !== ''): ?><dt>Correo</dt><dd><?= $contacto ?></dd><?php endif; ?>
        <?php if ($L['telefono'] !== ''): ?><dt>Teléfono</dt><dd><?= $h($L['telefono']) ?></dd><?php endif; ?>
      </dl>
      <p>Para cualquier consulta sobre privacidad o para ejercer los derechos de la sección 6, escribir a <?= $contacto ?>.</p>
    </section>

    <section id="datos">
      <h2>2. Qué datos se recogen</h2>
      <h3>Al crear una cuenta</h3>
      <ul>
        <li>Nombre de usuario, correo electrónico y contraseña (se guarda cifrada; nadie puede leerla).</li>
        <li>Si se entra con Google: el identificador de la cuenta de Google, el nombre, el correo y la foto de perfil que Google comparte.</li>
        <li>Un código de verificación temporal que se envía por correo para confirmar la dirección.</li>
      </ul>
      <h3>Al reservar</h3>
      <ul>
        <li>Nombre, teléfono, fecha, hora, cantidad de personas, mesa elegida y, si se escribe, el pedido especial.</li>
        <li>Si se reserva <strong>sin cuenta</strong>: además, el correo electrónico y la dirección IP desde la que se hizo la reserva.</li>
      </ul>
      <p class="legal-nota">El campo «Pedido especial» puede usarse para avisar de alergias o necesidades de accesibilidad. Esa
        información puede ser un dato de salud: se usa solo para atender a quien reserva y se recomienda escribir lo mínimo necesario.</p>
      <h3>Al pagar en el local</h3>
      <ul>
        <li>Lo consumido, el importe, la forma de pago y la propina.</li>
        <li>Si se pide <?= $uy ? 'e-Factura' : 'factura a nombre de una empresa' ?>: <?= $uy ? 'RUT' : 'NIF' ?> y razón social. Si se pide el comprobante por correo: la dirección de correo.</li>
        <li>No se guardan números de tarjeta: los pagos con tarjeta se hacen en el terminal del banco o de la procesadora.</li>
      </ul>
      <h3>Personal del local</h3>
      <ul>
        <li>Para mozos y administradores: nombre, correo y el registro de lo que hacen en el sistema (quién cargó un pedido, quién cobró o anuló algo y por qué), para el control interno.</li>
      </ul>
      <h3>Datos técnicos</h3>
      <ul>
        <li>Una cookie de sesión para mantener la cuenta iniciada (ver sección 7).</li>
        <li>La dirección IP y datos del navegador que el servidor registra al visitar cualquier página, como en toda web.</li>
      </ul>
    </section>

    <section id="finalidades">
      <h2>3. Para qué se usan<?= $uy ? '' : ' y con qué base legal' ?></h2>
      <table class="legal-tabla">
        <thead><tr><th>Finalidad</th><?= $uy ? '' : '<th>Base legal (RGPD)</th>' ?></tr></thead>
        <tbody>
          <tr><td>Gestionar la reserva: guardar la mesa, confirmarla, avisar cambios y atender el día de la visita.</td><?= $uy ? '' : '<td>Ejecución de la reserva solicitada (art. 6.1.b)</td>' ?></tr>
          <tr><td>Crear y mantener la cuenta, verificar el correo y recuperar la contraseña.</td><?= $uy ? '' : '<td>Ejecución del servicio solicitado (art. 6.1.b)</td>' ?></tr>
          <tr><td>Enviar por correo la confirmación, el código de la reserva y, si se pide, el comprobante.</td><?= $uy ? '' : '<td>Ejecución del servicio (art. 6.1.b)</td>' ?></tr>
          <tr><td>Tener en cuenta alergias o necesidades indicadas en el pedido especial.</td><?= $uy ? '' : '<td>Consentimiento explícito de quien lo escribe (art. 9.2.a)</td>' ?></tr>
          <tr><td>Emitir comprobantes de venta y llevar la contabilidad.</td><?= $uy ? '' : '<td>Obligación legal (art. 6.1.c)</td>' ?></tr>
          <tr><td>Evitar reservas falsas o automatizadas (límites por correo, teléfono y dirección IP) y proteger el sistema.</td><?= $uy ? '' : '<td>Interés legítimo en la seguridad del servicio (art. 6.1.f)</td>' ?></tr>
          <tr><td>Control interno del trabajo del personal en la caja (pedidos, cobros y anulaciones).</td><?= $uy ? '' : '<td>Interés legítimo y relación laboral (art. 6.1.b y f)</td>' ?></tr>
        </tbody>
      </table>
      <?php if ($uy): ?>
        <p>Los datos se tratan con el consentimiento de quien los entrega al reservar, registrarse o pedir un comprobante, o
          porque son necesarios para cumplir la reserva o una obligación legal, según la Ley N.º 18.331.</p>
      <?php endif; ?>
      <p>Los datos <strong>no se venden</strong>, no se usan para publicidad de terceros y no se toman decisiones automatizadas que afecten a nadie.</p>
    </section>

    <section id="destinatarios">
      <h2>4. Con quién se comparten</h2>
      <p>Solo con proveedores que hacen falta para que el servicio funcione, que actúan por cuenta del local y no pueden usar los datos para otra cosa:</p>
      <ul>
        <li><strong>Alojamiento web</strong>: el proveedor del servidor donde funcionan la web y la base de datos.</li>
        <li><strong>Brevo</strong> (Sendinblue SAS, Francia): envío de los correos de verificación, confirmación y comprobantes.</li>
        <li><strong>Google</strong> (Google LLC, EE. UU.): solo si se elige «Continuar con Google» para entrar. La web también carga tipografías desde Google Fonts, lo que permite a Google ver la dirección IP del visitante.</li>
        <li><strong>GiveFeedback</strong>: herramienta opcional del panel de clientes para dejar comentarios sobre la web; solo recibe lo que la persona decide escribir en ella.</li>
        <li><strong>Redes de distribución de contenido (CDN)</strong>: algunas librerías de diseño se cargan desde servidores externos, que reciben la dirección IP del visitante.</li>
        <?php if ($uy): ?>
        <li><strong>DGI y proveedor de facturación electrónica</strong>: cuando se emitan comprobantes fiscales electrónicos, los datos del comprobante (incluido el RUT del receptor de una e-Factura) se envían a la DGI, como exige la ley.</li>
        <?php else: ?>
        <li><strong>Administración tributaria</strong>: los datos de las facturas, cuando la ley obliga a comunicarlos.</li>
        <?php endif; ?>
      </ul>
      <p>También se entregarán datos a autoridades públicas cuando una ley o una orden judicial lo exija.</p>
      <p><?= $h($P['transferencias']) ?></p>
    </section>

    <section id="conservacion">
      <h2>5. Cuánto tiempo se guardan</h2>
      <ul>
        <li><strong>Cuenta</strong>: mientras siga activa. Se puede pedir la baja en cualquier momento (sección 6).</li>
        <li><strong>Reservas</strong>: forman parte del historial del local y se conservan mientras sean útiles para atender consultas o reclamos. Quien reservó puede pedir que se borren sus datos.</li>
        <li><strong>Reservas sin cuenta</strong>: el correo, el teléfono y la dirección IP se guardan junto con la reserva y se borran cuando se borra la reserva.</li>
        <li><strong>Comprobantes de venta y caja</strong>: el tiempo que exija la normativa tributaria<?= $uy ? '' : ' y mercantil' ?>; durante ese plazo no se pueden borrar aunque se pida.</li>
        <li><strong>Códigos de verificación</strong>: vencen a los 15 minutos y los registros pendientes se eliminan a las 24 horas.</li>
        <li><strong>Sesión</strong>: se cierra tras 30 minutos sin actividad o 8 horas desde el ingreso.</li>
      </ul>
    </section>

    <section id="derechos">
      <h2>6. Derechos y cómo ejercerlos</h2>
      <p>Cualquier persona puede pedir el <?= $P['derechos'] ?> de sus datos.</p>
      <p>Para hacerlo, escribir a <?= $contacto ?> indicando qué se pide y un dato que permita identificar la cuenta o la reserva
        (por ejemplo, el correo o el código de reserva). Se puede pedir un documento que acredite la identidad para evitar que otra persona acceda a datos ajenos.
        La respuesta se da en un plazo máximo de <?= $h($P['plazo_derechos']) ?>.</p>
      <p>Hoy la baja de una cuenta y la cancelación de reservas se hacen a pedido, por correo<?= $L['telefono'] !== '' ? ' o al ' . $h($L['telefono']) : '' ?>.</p>
      <p>Si la respuesta no conforma, se puede presentar una reclamación ante la
        <a href="<?= $h($P['autoridad_url']) ?>" target="_blank" rel="noopener"><?= $h($P['autoridad']) ?></a>.</p>
    </section>

    <section id="cookies">
      <h2>7. Cookies y almacenamiento local</h2>
      <p>La web no usa cookies de publicidad ni de analítica. Usa solo:</p>
      <ul>
        <li><strong>Cookie de sesión</strong> (técnica, propia): mantiene la sesión iniciada y recuerda una reserva hecha sin cuenta para poder descargar el comprobante. Se borra al cerrar sesión o el navegador.</li>
        <li><strong>Google</strong>: si se usa el botón «Continuar con Google», Google puede guardar sus propias cookies según su política.</li>
        <li><strong>Almacenamiento local del navegador</strong>: el panel del personal recuerda preferencias de pantalla (por ejemplo, un aviso ya cerrado). No sale del dispositivo.</li>
      </ul>
      <?php if (!$uy): ?>
        <p>Por ser cookies técnicas necesarias para el servicio que se pide, no requieren consentimiento (art. 22.2 de la LSSI).</p>
      <?php endif; ?>
    </section>

    <section id="seguridad">
      <h2>8. Seguridad</h2>
      <p>Las contraseñas se guardan cifradas, la conexión a la web va por HTTPS, las sesiones vencen solas y cada persona del
        personal solo accede a lo que su rol necesita. Ningún sistema es infalible: ante un incidente que afecte datos personales,
        se avisará a las personas afectadas y a la autoridad cuando corresponda.</p>
    </section>

    <section id="menores">
      <h2>9. Menores de edad</h2>
      <p>La web está pensada para mayores de <?= (int) $P['edad'] ?> años. Las reservas de menores deben hacerlas sus padres o responsables.
        Si se detecta una cuenta de un menor creada sin autorización, se elimina.</p>
    </section>

    <section id="cambios">
      <h2>10. Cambios en esta política</h2>
      <p>Si esta política cambia, se publica la nueva versión en esta página con su fecha. Si el cambio es importante, se avisa por correo a las personas con cuenta.</p>
      <p>Ver también los <a href="<?= buildUrl('/public/terminos.php') ?>">Términos del servicio</a>.</p>
    </section>
  </article>
</main>

<?php require_once '../includes/footer.php'; ?>
