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
$llamar = $L['telefono'] !== '' ? 'al ' . $h($L['telefono']) : 'al local';

$pageTitle = 'Términos del servicio · ' . $L['local'];
$pageCSS = '../assets/css/dashboard.css';
require_once '../includes/header.php';
?>
<?php require_once '../includes/nav.php'; ?>

<main class="contenido-principal legal">
  <header class="legal-cabecera">
    <a href="<?= buildUrl('/') ?>" class="enlace-volver"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Volver al inicio</a>
    <p class="legal-eyebrow">Documentos legales</p>
    <h1 class="titulo-pagina">Términos del servicio</h1>
    <p class="legal-fecha">Última actualización: <?= $h($L['actualizado']) ?></p>
    <p class="legal-intro">
      Estas condiciones regulan el uso de la web de <?= $h($L['local']) ?><?= $L['sitio'] !== '' ? ' (' . $h($L['sitio']) . ')' : '' ?>
      para reservar mesas y, para el personal del local, el uso del panel de gestión. Al reservar o crear una cuenta se aceptan estas
      condiciones y la <a href="<?= buildUrl('/public/privacidad.php') ?>">Política de privacidad</a>.
    </p>
  </header>

  <nav class="legal-indice" aria-label="Contenido">
    <ol>
      <li><a href="#quien">Quién ofrece el servicio</a></li>
      <li><a href="#cuentas">Cuentas</a></li>
      <li><a href="#reservas">Reservas</a></li>
      <li><a href="#sin-cuenta">Reservar sin cuenta</a></li>
      <li><a href="#cambios-reserva">Cambios y cancelaciones</a></li>
      <li><a href="#local">En el local: consumo y pagos</a></li>
      <li><a href="#uso">Uso correcto de la web</a></li>
      <li><a href="#personal">Panel del personal</a></li>
      <li><a href="#responsabilidad">Disponibilidad y responsabilidad</a></li>
      <li><a href="#propiedad">Propiedad intelectual</a></li>
      <li><a href="#modificaciones">Cambios en estos términos</a></li>
      <li><a href="#ley">Ley aplicable y contacto</a></li>
    </ol>
  </nav>

  <article class="legal-cuerpo">
    <section id="quien">
      <h2>1. Quién ofrece el servicio</h2>
      <p>El servicio lo presta <?= $h($L['titular']) ?><?= $L['documento'] !== '' ? ', ' . $h($P['documento']) . ' ' . $h($L['documento']) : '' ?><?= $L['direccion'] !== '' ? ', con domicilio en ' . $h($L['direccion']) : '' ?>.
        Contacto: <?= $contacto ?><?= $L['telefono'] !== '' ? ' o ' . $h($L['telefono']) : '' ?>.</p>
      <p>La web es gratuita: reservar no tiene costo y no obliga a consumir un importe mínimo, salvo que el local lo informe antes para una fecha especial.</p>
    </section>

    <section id="cuentas">
      <h2>2. Cuentas</h2>
      <ul>
        <li>Para crear una cuenta hay que dar datos verdaderos y un correo propio, que se verifica con un código.</li>
        <li>La cuenta es personal. Quien la tiene es responsable de cuidar su contraseña y de lo que se haga con ella.</li>
        <li>Se puede entrar también con una cuenta de Google.</li>
        <li>El local puede suspender o eliminar cuentas que incumplan estos términos (sección 7).</li>
        <li>Para dar de baja una cuenta, pedirlo a <?= $contacto ?>.</li>
      </ul>
    </section>

    <section id="reservas">
      <h2>3. Reservas</h2>
      <ul>
        <li>Las reservas están sujetas a disponibilidad. La mesa elegida en el plano se guarda al confirmar la reserva, no antes.</li>
        <li><?= $L['auto_confirmar']
              ? 'La reserva queda confirmada al terminar el formulario y se envía un correo con su código.'
              : 'La reserva queda pendiente hasta que el local la confirma; se avisa por correo.' ?></li>
        <?php if ($L['antelacion_min'] > 0 || $L['antelacion_max'] > 0): ?>
        <li>Se puede reservar<?= $L['antelacion_min'] > 0 ? ' con al menos ' . $L['antelacion_min'] . ($L['antelacion_min'] === 1 ? ' hora' : ' horas') . ' de anticipación' : '' ?><?= $L['antelacion_min'] > 0 && $L['antelacion_max'] > 0 ? ' y' : '' ?><?= $L['antelacion_max'] > 0 ? ' hasta ' . $L['antelacion_max'] . ' días antes' : '' ?>, en los horarios de servicio que muestra el formulario.</li>
        <?php endif; ?>
        <li>Cada reserva admite hasta <?= (int) $L['max_personas'] ?> personas y no puede superar la capacidad de la mesa elegida. Para grupos más grandes, consultar <?= $llamar ?>.</li>
        <li>La mesa se reserva por <?= (int) $L['duracion'] ?> <?= $L['duracion'] === 1 ? 'hora' : 'horas' ?> desde la hora elegida, porque después puede estar reservada por otras personas.</li>
        <?php if ($L['cortesia'] > 0): ?>
        <li><strong>Tolerancia</strong>: la mesa se guarda <?= (int) $L['cortesia'] ?> minutos después de la hora de la reserva. Pasado ese tiempo sin aviso, el local puede darla a otras personas.</li>
        <?php endif; ?>
        <?php if ($L['max_activas'] > 0): ?>
        <li>Para que haya lugar para todos, cada cliente puede tener hasta <?= (int) $L['max_activas'] ?> reservas activas a la vez.</li>
        <?php endif; ?>
        <li>El local puede cambiar la mesa asignada por otra equivalente cuando sea necesario para organizar el salón.</li>
      </ul>
    </section>

    <section id="sin-cuenta">
      <h2>4. Reservar sin cuenta</h2>
      <ul>
        <li>Se puede reservar sin registrarse dando nombre, teléfono y correo reales. Con esos datos se aplican los mismos límites que a una cuenta.</li>
        <li>Al terminar se muestra el código y se puede descargar el comprobante en ese momento. Después no se puede ver ni cancelar la reserva desde la web.</li>
        <li>Para evitar abusos, hay un máximo de reservas sin cuenta por conexión y por hora.</li>
      </ul>
    </section>

    <section id="cambios-reserva">
      <h2>5. Cambios y cancelaciones</h2>
      <ul>
        <li>Para cambiar o cancelar una reserva, avisar <?= $llamar ?> o escribir a <?= $contacto ?> con el código de la reserva, con la mayor anticipación posible.</li>
        <li>Cancelar no tiene costo.</li>
        <li>El local puede cancelar una reserva por causas de fuerza mayor o cierre imprevisto; en ese caso avisa por teléfono o correo lo antes posible.</li>
        <li>Quien no se presenta repetidas veces sin avisar puede perder la posibilidad de reservar por la web.</li>
      </ul>
    </section>

    <section id="local">
      <h2>6. En el local: consumo y pagos</h2>
      <ul>
        <li>La web no cobra nada. Lo consumido se paga en el local, con los medios de pago que el local acepte.</li>
        <li>Los precios de la carta incluyen los impuestos que correspondan. La propina es voluntaria.</li>
        <li>Por cada pago se entrega <?= $P['comprobantes'] ?>.</li>
        <li><strong>Alergias</strong>: el pedido especial de la reserva ayuda a preparar la visita, pero no reemplaza avisar al personal al llegar. El local informa sobre los alérgenos de sus platos cuando se le consulta.</li>
      </ul>
    </section>

    <section id="uso">
      <h2>7. Uso correcto de la web</h2>
      <p>No está permitido:</p>
      <ul>
        <li>Hacer reservas falsas, a nombre de otra persona sin su permiso o para bloquear mesas.</li>
        <li>Usar programas automáticos para reservar o consultar la web de forma masiva.</li>
        <li>Intentar acceder a cuentas ajenas, al panel del personal o a datos que no corresponden, o afectar el funcionamiento de la web.</li>
      </ul>
      <p>Si eso pasa, el local puede cancelar las reservas afectadas, bloquear la cuenta o el acceso y, si corresponde, avisar a las autoridades.</p>
    </section>

    <section id="personal">
      <h2>8. Panel del personal</h2>
      <p>Las cuentas de mozos y administradores son personales y solo pueden usarse para trabajar en el local. Lo que se hace en la caja
        (pedidos, cobros, anulaciones y cierres) queda registrado con el nombre de quien lo hizo. Los datos de clientes que se ven en el
        panel son confidenciales y no pueden copiarse ni usarse para otra cosa.</p>
      <?php if ($uy): ?>
        <p>Mientras la facturación electrónica no esté conectada con la DGI, los comprobantes que emite la caja son internos y no tienen validez fiscal.</p>
      <?php endif; ?>
    </section>

    <section id="responsabilidad">
      <h2>9. Disponibilidad y responsabilidad</h2>
      <ul>
        <li>Se procura que la web funcione siempre, pero puede haber cortes por mantenimiento, fallas de internet o del proveedor de alojamiento.</li>
        <li>Una reserva vale cuando se muestra su código o llega el correo de confirmación. Ante cualquier duda, confirmar <?= $llamar ?>.</li>
        <li>El local no responde por daños causados por un mal uso de la web, por la falta de acceso a internet de quien la usa o por causas ajenas a su control.</li>
        <li>Nada de esto limita los derechos que la ley reconoce a los consumidores, en particular <?= $P['ley_consumo'] ?>.</li>
      </ul>
    </section>

    <section id="propiedad">
      <h2>10. Propiedad intelectual</h2>
      <p>El nombre, el logo, las fotos y los textos de la web pertenecen a <?= $h($L['titular']) ?> o a quienes los cedieron, y no pueden usarse sin permiso.</p>
    </section>

    <section id="modificaciones">
      <h2>11. Cambios en estos términos</h2>
      <p>Estos términos pueden actualizarse; la versión vigente es la publicada en esta página con su fecha. Las reservas ya hechas se rigen por los términos vigentes al momento de hacerlas.</p>
    </section>

    <section id="ley">
      <h2>12. Ley aplicable y contacto</h2>
      <p>Estos términos se rigen por <?= $h($P['ley_aplicable']) ?>.
        <?php if ($uy): ?>
          Cualquier diferencia se intentará resolver primero de forma directa con el local; si no es posible, serán competentes los tribunales de <?= $h($L['ciudad'] !== '' ? $L['ciudad'] : 'Montevideo') ?>, sin perjuicio de los derechos del consumidor ante el Área de Defensa del Consumidor.
        <?php else: ?>
          Cualquier diferencia se intentará resolver primero de forma directa con el local. Si quien reclama es consumidor, podrá acudir a los tribunales de su domicilio.
        <?php endif; ?>
      </p>
      <p>Consultas: <?= $contacto ?><?= $L['telefono'] !== '' ? ' · ' . $h($L['telefono']) : '' ?>.</p>
    </section>
  </article>
</main>

<?php require_once '../includes/footer.php'; ?>
