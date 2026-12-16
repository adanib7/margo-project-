// Carta de la página principal: visibilidad, descripciones y categorías.
// Comparte productos y precios con la caja (carta.js).
(() => {
  const { api, plata, abrirModal, cerrarModal } = Caja;
  const e = escaparHtml;
  const $ = id => document.getElementById(id);
  let datos = null, categoria = '', busqueda = '';

  async function cargar() {
    try {
      datos = await api('/api/carta.php?todos=1');
    } catch (err) {
      $('ctTabla').innerHTML = `<div class="gu-estado"><p>${e(err.message)}</p></div>`;
      return;
    }
    if (categoria && !datos.categorias[categoria]) categoria = '';
    pintarCategorias();
    pintar();
    pintarWeb(datos.web_activa);
  }

  // Bloque "Carta en la página principal": interruptor y resumen.
  function pintarWeb(activa) {
    const visibles = datos.productos.filter(p => p.activo && p.en_web).length;
    $('ctWebActiva').checked = activa;
    $('ctWebActiva').disabled = false;
    $('ctWebEstado').textContent = activa ? 'Visible' : 'Oculta';
    $('ctWebVer').hidden = !activa;
    document.querySelector('.ct-web').classList.toggle('encendida', activa);
    $('ctWebResumen').textContent = activa
      ? `Los clientes ven ${visibles} ${visibles === 1 ? 'producto' : 'productos'} con nombre, descripción y precio. Los pausados y los ocultos no aparecen.`
      : 'Encendela para que los clientes vean la carta en la página principal.';
  }

  /* ── Categorías: filtros, selector del producto y modal ── */
  const cantidadEn = clave => datos.productos.filter(p => p.categoria === clave).length;

  function pintarCategorias() {
    const cats = Object.entries(datos.categorias);
    $('ctFiltros').innerHTML = [['', 'Todas'], ...cats].map(([k, n]) =>
      `<button type="button" class="filtro-btn ${k === categoria ? 'filtro-activo' : ''}" data-cat="${e(k)}">${e(n)}</button>`).join('');
    const elegida = $('prCategoria').value;
    $('prCategoria').innerHTML = cats.map(([k, n]) => `<option value="${e(k)}">${e(n)}</option>`).join('');
    if (datos.categorias[elegida]) $('prCategoria').value = elegida;
    pintarListaCategorias();
  }

  function pintarListaCategorias() {
    const cats = Object.entries(datos.categorias);
    $('catLista').innerHTML = cats.map(([k, n], i) => {
      const cant = cantidadEn(k);
      const bloqueo = cant ? `Tiene ${cant} ${cant === 1 ? 'producto' : 'productos'}: pasalos a otra categoría para borrarla` : '';
      return `<li class="ct-cat" data-clave="${e(k)}">
        <span class="ct-cat-orden">
          <button type="button" class="btn-tabla btn-editar" data-subir aria-label="Subir ${e(n)}" ${i === 0 ? 'disabled' : ''}><span class="material-symbols-outlined">arrow_upward</span></button>
          <button type="button" class="btn-tabla btn-editar" data-bajar aria-label="Bajar ${e(n)}" ${i === cats.length - 1 ? 'disabled' : ''}><span class="material-symbols-outlined">arrow_downward</span></button>
        </span>
        <div class="campo-input-wrapper ct-cat-nombre">
          <input class="campo-input" type="text" maxlength="40" value="${e(n)}" data-original="${e(n)}" aria-label="Nombre de la categoría ${e(n)}">
        </div>
        <span class="ct-cat-cuenta">${cant} ${cant === 1 ? 'producto' : 'productos'}</span>
        <button type="button" class="btn-tabla btn-eliminar" data-borrar aria-label="Eliminar ${e(n)}" title="${e(bloqueo || 'Eliminar categoría')}" ${cant || cats.length === 1 ? 'disabled' : ''}><span class="material-symbols-outlined">delete</span></button>
      </li>`;
    }).join('');
  }

  async function accionCategoria(cuerpo) {
    try {
      const r = await api('/api/carta.php', cuerpo);
      mostrarToast(r.mensaje, 'exito');
      await cargar();
      return r;
    } catch (err) {
      mostrarToast(err.message, 'error');
      return null;
    }
  }

  async function renombrar(input) {
    const nombre = input.value.trim();
    if (nombre === input.dataset.original) return;
    if (!nombre) { input.value = input.dataset.original; return; }
    const clave = input.closest('.ct-cat').dataset.clave;
    if (!await accionCategoria({ accion: 'categoria_guardar', clave, nombre })) input.value = input.dataset.original;
  }

  $('btnCategorias').addEventListener('click', () => {
    $('catErrorNueva').textContent = '';
    pintarListaCategorias();
    abrirModal('modalCategorias');
  });

  $('formCategoria').addEventListener('submit', async ev => {
    ev.preventDefault();
    const nombre = $('catNueva').value.trim();
    $('catErrorNueva').textContent = '';
    try {
      const r = await api('/api/carta.php', { accion: 'categoria_guardar', nombre });
      mostrarToast(r.mensaje, 'exito');
      $('catNueva').value = '';
      await cargar();
      $('catLista').querySelector(`[data-clave="${CSS.escape(r.clave)}"]`)?.scrollIntoView({ block: 'nearest' });
    } catch (err) {
      $('catErrorNueva').textContent = err.datos?.errores?.nombre || err.message;
    }
    $('catNueva').focus();
  });

  $('catLista').addEventListener('keydown', ev => {
    if (ev.key === 'Enter' && ev.target.matches('input')) { ev.preventDefault(); ev.target.blur(); }
    if (ev.key === 'Escape' && ev.target.matches('input')) { ev.stopPropagation(); ev.target.value = ev.target.dataset.original; ev.target.blur(); }
  });
  $('catLista').addEventListener('focusout', ev => { if (ev.target.matches('input')) renombrar(ev.target); });

  $('catLista').addEventListener('click', async ev => {
    const b = ev.target.closest('button');
    if (!b || b.disabled) return;
    const clave = b.closest('.ct-cat').dataset.clave;
    const claves = Object.keys(datos.categorias);
    const i = claves.indexOf(clave);
    if (b.hasAttribute('data-borrar')) {
      if (confirm(`¿Eliminar la categoría "${datos.categorias[clave]}"?`)) await accionCategoria({ accion: 'categoria_eliminar', clave });
      return;
    }
    const j = b.hasAttribute('data-subir') ? i - 1 : i + 1;
    [claves[i], claves[j]] = [claves[j], claves[i]];
    const boton = b.hasAttribute('data-subir') ? 'data-subir' : 'data-bajar';
    if (await accionCategoria({ accion: 'categoria_orden', claves })) {
      // El foco sigue a la categoría movida, para poder seguir subiéndola o bajándola.
      const fila = $('catLista').querySelector(`[data-clave="${CSS.escape(clave)}"]`);
      const destino = fila?.querySelector(`[${boton}]:not(:disabled)`) || fila?.querySelector('input');
      destino?.focus();
    }
  });

  function pintar() {
    const q = busqueda.trim().toLowerCase();
    const lista = datos.productos.filter(p => (!categoria || p.categoria === categoria) && (!q || p.nombre.toLowerCase().includes(q)));
    if (!lista.length) {
      $('ctTabla').innerHTML = '<div class="gu-estado"><span class="material-symbols-outlined" style="font-size:2.5rem;color:#73796f" aria-hidden="true">restaurant_menu</span><p>No hay platos en esta vista.</p></div>';
      return;
    }
    $('ctTabla').innerHTML = `<table class="gu-tabla ct-tabla"><thead><tr><th>Plato</th><th>Categoría</th><th>Precio</th><th>En la web</th><th class="col-acciones"><span class="sr-only">Acciones</span></th></tr></thead><tbody>
      ${lista.map(p => `<tr class="${p.activo && p.en_web ? '' : 'ct-pausado'}">
        <td><span class="gu-nombre">${e(p.nombre)}</span>
          ${p.descripcion ? `<span class="ct-desc" title="${e(p.descripcion)}">${e(p.descripcion)}</span>` : ''}</td>
        <td>${e(datos.categorias[p.categoria] || p.categoria)}</td>
        <td class="cj-mono">${plata(p.precio)}</td>
        <td>${!p.activo ? '<span title="Está pausado en Caja y facturación: no aparece hasta que se vuelva a ofrecer">Pausado en caja</span>' : p.en_web ? 'Visible' : 'Oculto'}</td>
        <td><div class="gu-acciones">
          <button type="button" class="btn-tabla" data-editar="${p.id}" aria-label="Editar ${e(p.nombre)}"><span class="material-symbols-outlined">edit</span></button>
          <button type="button" class="btn-tabla" data-web="${p.id}" aria-label="${p.en_web ? 'Ocultar' : 'Mostrar'} ${e(p.nombre)}" title="${p.en_web ? 'Ocultar de la página principal' : 'Mostrar en la página principal'}"><span class="material-symbols-outlined">${p.en_web ? 'visibility' : 'visibility_off'}</span></button>
        </div></td></tr>`).join('')}
      </tbody></table>`;
  }

  function abrirProducto(p) {
    $('prTitulo').textContent = p ? 'Editar plato' : 'Nuevo plato';
    $('prId').value = p?.id || '';
    $('prNombre').value = p?.nombre || '';
    $('prCategoria').value = p?.categoria || categoria || Object.keys(datos.categorias)[0];
    $('prPrecio').value = p ? p.precio : '';
    // El IVA y dónde se prepara se editan en Caja y facturación.
    $('prDestino').value = p?.destino || 'cocina';
    $('prGrupoDestino').hidden = !!p;
    $('prEnWeb').checked = p ? p.en_web : true;
    $('prDescripcion').value = p?.descripcion || '';
    $('prDescContador').textContent = $('prDescripcion').value.length;
    ['prErrorNombre', 'prErrorPrecio', 'prErrorDescripcion', 'prErrorCategoria'].forEach(id => { $(id).textContent = ''; });
    abrirModal('modalProducto');
  }

  async function guardar(p) {
    try {
      const r = await api('/api/carta.php', { accion: 'guardar', ...p });
      mostrarToast(r.mensaje, 'exito');
      return true;
    } catch (err) {
      const errores = err.datos?.errores || {};
      $('prErrorNombre').textContent = errores.nombre || '';
      $('prErrorPrecio').textContent = errores.precio || '';
      $('prErrorDescripcion').textContent = errores.descripcion || '';
      $('prErrorCategoria').textContent = errores.categoria || '';
      mostrarToast(err.message, 'error');
      return false;
    }
  }

  $('btnNuevoProducto').addEventListener('click', () => abrirProducto(null));
  $('formProducto').addEventListener('submit', async ev => {
    ev.preventDefault();
    const id = Number($('prId').value) || 0;
    const previo = datos.productos.find(x => x.id === id) || { iva: 'basica', activo: true };
    const ok = await guardar({
      ...previo, id, nombre: $('prNombre').value, categoria: $('prCategoria').value,
      precio: $('prPrecio').value, destino: $('prDestino').value,
      descripcion: $('prDescripcion').value, en_web: $('prEnWeb').checked,
    });
    if (ok) { cerrarModal('modalProducto'); cargar(); }
  });
  $('ctTabla').addEventListener('click', async ev => {
    const b = ev.target.closest('button');
    if (!b) return;
    const p = datos.productos.find(x => x.id === Number(b.dataset.editar || b.dataset.web));
    if (!p) return;
    if (b.dataset.editar) return abrirProducto(p);
    if (await guardar({ ...p, en_web: !p.en_web })) cargar();
  });

  $('ctFiltros').addEventListener('click', ev => {
    const b = ev.target.closest('[data-cat]');
    if (!b) return;
    categoria = b.dataset.cat;
    document.querySelectorAll('#ctFiltros .filtro-btn').forEach(x => x.classList.toggle('filtro-activo', x === b));
    pintar();
  });
  $('ctBuscar').addEventListener('input', ev => { busqueda = ev.target.value; if (datos) pintar(); });

  $('prDescripcion').addEventListener('input', ev => { $('prDescContador').textContent = ev.target.value.length; });

  $('ctWebActiva').addEventListener('change', async ev => {
    const activa = ev.target.checked;
    ev.target.disabled = true;
    try {
      const r = await api('/api/carta.php', { accion: 'web', activa });
      datos.web_activa = r.activa;
      mostrarToast(r.mensaje, 'exito');
    } catch (err) {
      mostrarToast(err.message, 'error');
    }
    pintarWeb(datos.web_activa);
  });

  cargar();
})();
