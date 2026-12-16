<?php
require_once __DIR__ . '/../includes/sesion.php';
iniciarSesion();
require_once '../includes/config.php';
require_once '../includes/check_auth.php';
require_once '../includes/facturacion_db.php';
requireRole('admin', 'superadmin');

$pageTitle = 'Carta';
$pageCSS = '../assets/css/dashboard.css';
$pageCSSExtra = ['caja.css'];
$showDashboardBottomNav = true;
$volverUrl = ($_SESSION['rol'] ?? '') === 'superadmin'
    ? buildUrl('/dashboards/superadmin.php')
    : buildUrl('/dashboards/admin.php');
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

require_once '../includes/header.php';
?>
<?php require_once '../includes/nav.php'; ?>

<main class="contenido-principal cj">
  <header class="cj-encabezado">
    <div>
      <a href="<?= $volverUrl ?>" class="enlace-volver"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Panel principal</a>
      <p class="cj-eyebrow">Página principal</p>
      <h1 class="titulo-pagina">Carta</h1>
      <p class="subtitulo-pagina">La carta que ven los clientes en la página principal.</p>
    </div>
    <div class="ct-cab-acciones">
      <button type="button" class="cj-enlace" id="btnCategorias"><span class="material-symbols-outlined" aria-hidden="true">category</span>Categorías</button>
      <button type="button" class="boton-accion" id="btnNuevoProducto"><span class="material-symbols-outlined" aria-hidden="true">add</span>Nuevo plato</button>
    </div>
  </header>

  <section class="cj-panel ct-web" aria-labelledby="ctWebTit">
    <span class="ct-web-icono material-symbols-outlined" aria-hidden="true">menu_book</span>
    <div class="ct-web-texto">
      <h2 class="cj-panel-titulo" id="ctWebTit">Carta en la página principal</h2>
      <p id="ctWebResumen">Los clientes ven nombre, descripción y precio de los productos visibles. </p>
    </div>
    <div class="ct-web-acciones">
      <a class="cj-enlace" id="ctWebVer" href="<?= buildUrl('/index.php#carta') ?>" target="_blank" rel="noopener" hidden>
        <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>Ver en la web</a>
      <label class="ct-switch">
        <input type="checkbox" role="switch" id="ctWebActiva" disabled aria-describedby="ctWebResumen">
        <span class="ct-switch-pista" aria-hidden="true"></span>
        <span class="ct-switch-texto" id="ctWebEstado">Cargando…</span>
      </label>
    </div>
  </section>

  <div class="gu-barra">
    <div class="campo-input-wrapper gu-busqueda">
      <span class="campo-icono material-symbols-outlined">search</span>
      <input class="campo-input" type="search" id="ctBuscar" placeholder="Buscar plato…" aria-label="Buscar plato">
    </div>
    <div class="filtros-rol" role="group" aria-label="Filtrar por categoría" id="ctFiltros">
      <button type="button" class="filtro-btn filtro-activo" data-cat="">Todas</button>
    </div>
  </div>

  <div class="gu-tabla-wrap" id="ctTabla">
    <div class="gu-estado"><span class="material-symbols-outlined icono-spin" style="font-size:2rem;color:#264220" aria-hidden="true">progress_activity</span><p>Cargando la carta…</p></div>
  </div>

</main>

<div class="modal-fondo" id="modalProducto" role="dialog" aria-modal="true" aria-labelledby="prTitulo">
  <div class="modal-contenedor">
    <div class="modal-encabezado">
      <div class="modal-icono"><span class="material-symbols-outlined">restaurant_menu</span></div>
      <div>
        <h2 class="modal-titulo" id="prTitulo">Nuevo plato</h2>
        <p class="modal-subtitulo">El nombre y el precio son los mismos que usan la caja y el mozo.</p>
      </div>
      <button type="button" class="modal-cerrar" data-cerrar="modalProducto" aria-label="Cerrar"><span class="material-symbols-outlined">close</span></button>
    </div>
    <form class="modal-form" id="formProducto" novalidate>
      <input type="hidden" id="prId">
      <div class="campo-grupo">
        <label class="campo-etiqueta" for="prNombre">Nombre</label>
        <div class="campo-input-wrapper"><span class="campo-icono material-symbols-outlined">label</span>
          <input class="campo-input" type="text" id="prNombre" maxlength="120" required></div>
        <span class="campo-error" id="prErrorNombre"></span>
      </div>
      <div class="campo-grupo">
        <label class="campo-etiqueta" for="prDescripcion">Descripción para la carta <span class="ct-opcional">(opcional)</span></label>
        <textarea class="campo-textarea" id="prDescripcion" maxlength="255" rows="2" placeholder="Ej. Ternera asturiana rellena de jamón y queso. Para compartir."></textarea>
        <span class="campo-ayuda"><span id="prDescContador">0</span>/255 · Se ve debajo del nombre en la página principal.</span>
        <span class="campo-error" id="prErrorDescripcion"></span>
      </div>
      <div class="inv-form-fila">
        <div class="campo-grupo">
          <label class="campo-etiqueta" for="prCategoria">Categoría</label>
          <div class="campo-input-wrapper"><span class="campo-icono material-symbols-outlined">category</span>
            <select class="campo-input campo-select" id="prCategoria"></select></div>
          <span class="campo-error" id="prErrorCategoria"></span>
        </div>
        <div class="campo-grupo">
          <label class="campo-etiqueta" for="prPrecio">Precio con IVA ($)</label>
          <div class="campo-input-wrapper"><span class="campo-icono material-symbols-outlined">sell</span>
            <input class="campo-input" type="number" id="prPrecio" min="0" step="0.01" inputmode="decimal" required></div>
          <span class="campo-error" id="prErrorPrecio"></span>
        </div>
      </div>
      <div id="prGrupoDestino">
        <div class="campo-grupo">
          <label class="campo-etiqueta" for="prDestino">Se prepara en</label>
          <div class="campo-input-wrapper"><span class="campo-icono material-symbols-outlined">soup_kitchen</span>
            <select class="campo-input campo-select" id="prDestino">
              <?php foreach (FAC_DESTINOS as $k => $label): ?><option value="<?= $h($k) ?>"><?= $h($label) ?></option><?php endforeach; ?>
            </select></div>
          <span class="campo-ayuda">El plato nuevo también queda disponible en la caja y para el mozo.</span>
        </div>
      </div>
      <label class="res-check"><input type="checkbox" id="prEnWeb" checked><span>Mostrar en la página principal</span></label>
      <div class="modal-acciones">
        <button type="button" class="boton-secundario" data-cerrar="modalProducto">Cancelar</button>
        <button type="submit" class="boton-accion boton-modal-submit"><span class="material-symbols-outlined">check</span>Guardar</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-fondo" id="modalCategorias" role="dialog" aria-modal="true" aria-labelledby="catTitulo">
  <div class="modal-contenedor">
    <div class="modal-encabezado">
      <div class="modal-icono"><span class="material-symbols-outlined">category</span></div>
      <div>
        <h2 class="modal-titulo" id="catTitulo">Categorías de la carta</h2>
        <p class="modal-subtitulo">El orden es el mismo en la caja, el mozo y la página principal.</p>
      </div>
      <button type="button" class="modal-cerrar" data-cerrar="modalCategorias" aria-label="Cerrar"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="modal-form">
      <ol class="ct-cats" id="catLista" aria-label="Categorías"></ol>
      <form class="ct-cat-alta" id="formCategoria" novalidate>
        <div class="campo-grupo">
          <label class="campo-etiqueta" for="catNueva">Nueva categoría</label>
          <div class="ct-cat-alta-fila">
            <div class="campo-input-wrapper"><span class="campo-icono material-symbols-outlined">add_circle</span>
              <input class="campo-input" type="text" id="catNueva" maxlength="40" placeholder="Ej. Para compartir"></div>
            <button type="submit" class="boton-accion"><span class="material-symbols-outlined" aria-hidden="true">add</span>Agregar</button>
          </div>
          <span class="campo-error" id="catErrorNueva"></span>
        </div>
      </form>
      <div class="modal-acciones">
        <button type="button" class="boton-secundario" data-cerrar="modalCategorias">Listo</button>
      </div>
    </div>
  </div>
</div>

<script>
  const BASE = '<?= BASE_URL ?>';
</script>
<script src="<?= jsUrl('caja_comun.js') ?>"></script>
<script src="<?= jsUrl('carta_web.js') ?>"></script>

<?php require_once '../includes/footer.php'; ?>
