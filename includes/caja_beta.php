<?php
/**
 * Marca de "beta" del módulo de caja y facturación.
 *
 * Para sacar el módulo de beta: poner CAJA_BETA en false. La etiqueta y el
 * aviso desaparecen de todas las pantallas a la vez.
 */
const CAJA_BETA = true;
// Cambiar la versión vuelve a mostrar el aviso a quien ya lo había cerrado
// (útil cuando hay novedades que conviene contar).
const CAJA_BETA_AVISO_VERSION = '1';

/** Etiqueta chica para títulos y tarjetas. */
function cajaBeta(): string
{
    if (!CAJA_BETA) return '';
    return '<span class="cj-beta" title="Módulo en beta: en uso, pero todavía en ajustes">Beta</span>';
}

/** Aviso que explica qué significa beta. Se cierra y no vuelve a salir en ese navegador. */
function cajaBetaAviso(): string
{
    if (!CAJA_BETA) return '';
    $clave = 'caja-beta-aviso-v' . CAJA_BETA_AVISO_VERSION;
    return <<<HTML
<aside class="cj-beta-aviso" id="cjBetaAviso" role="note" aria-labelledby="cjBetaTitulo">
  <span class="material-symbols-outlined" aria-hidden="true">science</span>
  <div class="cj-beta-aviso-texto">
    <strong id="cjBetaTitulo">Caja y facturación está en beta</strong>
    Ya se puede usar en el salón, pero todavía lo estamos ajustando. Los comprobantes son internos y no se envían a DGI
    hasta conectar la facturación electrónica. Si algo no funciona como esperás, avisanos.
  </div>
  <button type="button" class="cj-beta-cerrar" id="cjBetaCerrar">Entendido</button>
</aside>
<script>
  (() => {
    const clave = '{$clave}';
    const aviso = document.getElementById('cjBetaAviso');
    try { if (localStorage.getItem(clave)) aviso.hidden = true; } catch (e) {}
    document.getElementById('cjBetaCerrar').addEventListener('click', () => {
      aviso.hidden = true;
      try { localStorage.setItem(clave, '1'); } catch (e) {}
    });
  })();
</script>
HTML;
}
