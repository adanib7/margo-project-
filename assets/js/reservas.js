(function () {

  // ── Estado ───────────────────────────────────────────────────────────────
  let filtroEstado = '';
  let filtroRango  = 'proximas';
  let busqueda     = '';
  let debounceT    = null;
  let mesas        = [];
  let hayPlano     = false;
  let accionPend   = null;   // { tipo:'cancelar'|'eliminar', id, nombre, codigo }

  const tablaWrap    = document.getElementById('resTablaWrap');
  const modalReserva = document.getElementById('modalReserva');
  const formReserva  = document.getElementById('formReserva');
  const modalConf    = document.getElementById('modalConfirmar');
  const btnSubmit    = document.getElementById('btnSubmitReserva');

  const CAMPOS = {
    nombre:   ['rNombre',   'rErrorNombre'],
    fecha:    ['rFecha',    'rErrorFecha'],
    hora:     ['rHora',     'rErrorHora'],
    personas: ['rPersonas', 'rErrorPersonas'],
    mesa:     ['rMesa',     'rErrorMesa'],
    telefono: ['rTelefono', 'rErrorTelefono'],
    estado:   ['rEstado',   'rErrorEstado'],
  };

  // ── Helpers ──────────────────────────────────────────────────────────────
  const DIAS  = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
  const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

  function fechaCorta(iso) {
    if (!iso) return '—';
    const [a, m, d] = iso.split('-').map(Number);
    const dt = new Date(a, m - 1, d);
    return DIAS[dt.getDay()] + ' ' + d + ' ' + MESES[m - 1];
  }

  function esHoy(iso) {
    const h = new Date();
    const s = h.getFullYear() + '-' + String(h.getMonth() + 1).padStart(2, '0') + '-' + String(h.getDate()).padStart(2, '0');
    return iso === s;
  }

  function labelEstado(e) {
    return { pendiente: 'Pendiente', confirmada: 'Confirmada', cancelada: 'Cancelada' }[e] || e;
  }

  function iniciales(nombre) {
    return String(nombre || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0].toUpperCase()).join('');
  }

  function mostrarEstado(html) {
    tablaWrap.innerHTML = '<div class="gu-estado">' + html + '</div>';
    document.getElementById('resSeleccion').hidden = true;
  }

  // ── Cargar ───────────────────────────────────────────────────────────────
  async function cargar() {
    mostrarEstado('<span class="material-symbols-outlined icono-spin" style="font-size:2rem;color:#264220">progress_activity</span><p>Cargando…</p>');

    const params = new URLSearchParams();
    if (busqueda)     params.set('q', busqueda);
    if (filtroEstado) params.set('estado', filtroEstado);
    if (filtroRango)  params.set('rango', filtroRango);

    try {
      const res  = await fetch(BASE + '/api/listar_reservas.php?' + params);
      const data = await res.json();
      if (!data.ok) throw new Error(data.mensaje || 'Error al cargar.');

      mesas    = data.mesas || [];
      hayPlano = !!data.hay_plano;
      actualizarStats(data.totales);
      llenarSelectMesas();
      renderTabla(data.reservas);
    } catch (e) {
      mostrarEstado('<span class="material-symbols-outlined" style="font-size:2rem;color:#b91c1c">error</span><p>' + escaparHtml(e.message) + '</p>');
    }
  }

  function actualizarStats(t) {
    document.getElementById('statHoy').textContent         = t.hoy ?? 0;
    document.getElementById('statPendientes').textContent  = t.pendientes ?? 0;
    document.getElementById('statConfirmadas').textContent = t.confirmadas ?? 0;
    document.getElementById('statComensales').textContent  = t.comensales_hoy ?? 0;
  }

  function llenarSelectMesas() {
    const sel = document.getElementById('rMesa');
    sel.innerHTML = '<option value="0">Sin asignar</option>'
      + mesas.map(m => '<option value="' + m.id + '">Mesa ' + m.numero + ' · hasta ' + m.capacidad + '</option>').join('');
    sel.disabled = !hayPlano;
  }

  // ── Render tabla ─────────────────────────────────────────────────────────
  function renderTabla(reservas) {
    if (!reservas.length) {
      mostrarEstado('<span class="material-symbols-outlined" style="font-size:2.5rem;color:#73796f">event_busy</span><p>No hay reservas con esos filtros.</p>');
      return;
    }

    const filas = reservas.map(r => {
      const cancelada = r.estado === 'cancelada';
      const acciones = [];

      if (r.estado !== 'confirmada') {
        acciones.push('<button class="btn-tabla btn-confirmar" title="Confirmar" data-id="' + r.id + '">'
          + '<span class="material-symbols-outlined">check_circle</span></button>');
      }
      acciones.push('<button class="btn-tabla btn-editar" title="Editar" data-json=\'' + escaparHtml(JSON.stringify(r)) + '\'>'
        + '<span class="material-symbols-outlined">edit</span></button>');
      if (!cancelada) {
        acciones.push('<button class="btn-tabla btn-cancelar" title="Cancelar" data-id="' + r.id
          + '" data-nombre="' + escaparHtml(r.nombre) + '" data-codigo="' + escaparHtml(r.codigo) + '">'
          + '<span class="material-symbols-outlined">event_busy</span></button>');
      }
      if (ES_SUPERADMIN) {
        acciones.push('<button class="btn-tabla btn-eliminar" title="Eliminar" data-id="' + r.id
          + '" data-nombre="' + escaparHtml(r.nombre) + '" data-codigo="' + escaparHtml(r.codigo) + '">'
          + '<span class="material-symbols-outlined">delete</span></button>');
      }

      const contacto = ([r.telefono, r.email].filter(Boolean).map(escaparHtml).join(' · ') || '—')
        + (r.invitado ? ' <span class="res-chip-invitado" title="Reservó sin crear cuenta">sin cuenta</span>' : '');
      const chipHoy  = esHoy(r.fecha) ? ' <span class="res-chip-hoy">hoy</span>' : '';

      const casilla = cancelada ? '' : '<input type="checkbox" class="res-sel" value="' + r.id + '" aria-label="Seleccionar ' + escaparHtml(r.codigo) + '">';

      return '<tr class="' + (cancelada ? 'res-fila-cancelada' : '') + '">'
        + '<td class="col-sel">' + casilla + '</td>'
        + '<td><span class="res-codigo">' + escaparHtml(r.codigo) + '</span></td>'
        + '<td><div class="gu-usuario-celda">'
        +   '<div class="gu-avatar">' + escaparHtml(iniciales(r.nombre)) + '</div>'
        +   '<div><span class="gu-nombre">' + escaparHtml(r.nombre) + '</span>'
        +   '<div class="res-contacto">' + contacto + '</div></div>'
        + '</div></td>'
        + '<td><span class="res-fecha">' + fechaCorta(r.fecha) + chipHoy + '</span>'
        +   '<div class="res-hora">' + escaparHtml(r.hora) + ' h</div></td>'
        + '<td>' + (r.mesa ? 'Mesa ' + r.mesa : '<span class="res-sin-mesa">sin asignar</span>') + '</td>'
        + '<td>' + r.personas + '</td>'
        + '<td><span class="badge-rol badge-estado-' + escaparHtml(r.estado) + '">' + labelEstado(r.estado) + '</span></td>'
        + '<td class="gu-email res-nota">' + (r.comentario ? escaparHtml(r.comentario) : '—') + '</td>'
        + '<td><div class="gu-acciones">' + acciones.join('') + '</div></td>'
        + '</tr>';
    }).join('');

    tablaWrap.innerHTML =
      '<table class="gu-tabla res-tabla"><thead><tr>'
      + '<th class="col-sel"><input type="checkbox" id="resSelTodas" aria-label="Seleccionar todas"></th>'
      + '<th>Código</th><th>Cliente</th><th>Cuándo</th><th>Mesa</th>'
      + '<th>Pers.</th><th>Estado</th><th>Nota</th><th class="col-acciones">Acciones</th>'
      + '</tr></thead><tbody>' + filas + '</tbody></table>';

    tablaWrap.querySelectorAll('.btn-confirmar').forEach(b =>
      b.addEventListener('click', () => cambiarEstado(b.dataset.id, 'confirmada')));
    tablaWrap.querySelectorAll('.btn-editar').forEach(b =>
      b.addEventListener('click', () => abrirEditar(JSON.parse(b.dataset.json))));
    tablaWrap.querySelectorAll('.btn-cancelar').forEach(b =>
      b.addEventListener('click', () => pedirConfirmacion('cancelar', b.dataset)));
    tablaWrap.querySelectorAll('.btn-eliminar').forEach(b =>
      b.addEventListener('click', () => pedirConfirmacion('eliminar', b.dataset)));

    // Casillas: cada cambio actualiza la barra de "N seleccionadas"
    tablaWrap.querySelectorAll('.res-sel').forEach(c => c.addEventListener('change', actualizarSeleccion));
    document.getElementById('resSelTodas').addEventListener('change', e => {
      tablaWrap.querySelectorAll('.res-sel').forEach(c => { c.checked = e.target.checked; });
      actualizarSeleccion();
    });
    actualizarSeleccion();
  }

  // ── Selección múltiple ───────────────────────────────────────────────────
  function idsSeleccionados() {
    return Array.from(tablaWrap.querySelectorAll('.res-sel:checked')).map(c => parseInt(c.value, 10));
  }

  function actualizarSeleccion() {
    const n = idsSeleccionados().length;
    document.getElementById('resSeleccion').hidden = n === 0;
    document.getElementById('resSeleccionTexto').textContent =
      n === 1 ? '1 reserva seleccionada' : n + ' reservas seleccionadas';
  }

  document.getElementById('btnLimpiarSeleccion').addEventListener('click', () => {
    tablaWrap.querySelectorAll('.res-sel, #resSelTodas').forEach(c => { c.checked = false; });
    actualizarSeleccion();
  });

  document.getElementById('btnCancelarSeleccion').addEventListener('click', () => {
    pedirConfirmacion('cancelar-varias', { ids: idsSeleccionados() });
  });

  // ── Cambiar estado rápido ────────────────────────────────────────────────
  async function cambiarEstado(id, estado) {
    try {
      const res  = await fetch(BASE + '/api/cambiar_estado_reserva.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: parseInt(id, 10), estado: estado }),
      });
      const data = await res.json();
      if (data.ok) {
        mostrarToast(data.mensaje, 'exito');
        cargar();
      } else {
        mostrarToast(data.mensaje || 'No se pudo cambiar el estado.', 'error');
      }
    } catch {
      mostrarToast('No se pudo conectar con el servidor.', 'error');
    }
  }

  // Llegó una reserva nueva (aviso en vivo de avisos.js): refrescamos la tabla.
  document.addEventListener('reservas:nuevas', cargar);

  // ── Filtros ──────────────────────────────────────────────────────────────
  document.getElementById('inputBusqueda').addEventListener('input', e => {
    clearTimeout(debounceT);
    busqueda = e.target.value.trim();
    debounceT = setTimeout(cargar, 320);
  });

  document.querySelectorAll('.filtro-btn[data-estado]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.filtro-btn[data-estado]').forEach(b => b.classList.remove('filtro-activo'));
      btn.classList.add('filtro-activo');
      filtroEstado = btn.dataset.estado;
      cargar();
    });
  });

  document.querySelectorAll('.filtro-btn[data-rango]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.filtro-btn[data-rango]').forEach(b => b.classList.remove('filtro-activo'));
      btn.classList.add('filtro-activo');
      filtroRango = btn.dataset.rango;
      cargar();
    });
  });

  document.getElementById('btnRefrescar').addEventListener('click', cargar);

  // ══════════════════════════════════════════════════════════════════════════
  // MODAL: editar
  // ══════════════════════════════════════════════════════════════════════════
  function abrirModal(m) { m.classList.add('modal-visible'); document.body.classList.add('modal-abierto'); }
  function cerrarModal(m) { m.classList.remove('modal-visible'); document.body.classList.remove('modal-abierto'); }

  function limpiarErrores() {
    document.getElementById('rVerificacionHosting').hidden = true;
    Object.values(CAMPOS).forEach(par => document.getElementById(par[1]).textContent = '');
    modalReserva.querySelectorAll('.campo-wrapper-error').forEach(el => el.classList.remove('campo-wrapper-error'));
  }

  function marcarError(campo, texto) {
    const par = CAMPOS[campo];
    if (!par) return;
    const el = document.getElementById(par[0]);
    const w  = el.closest('.campo-input-wrapper');
    if (w) w.classList.add('campo-wrapper-error');
    document.getElementById(par[1]).textContent = texto;
  }

  function setLoading(on) {
    btnSubmit.disabled = on;
    const ic = btnSubmit.querySelector('.material-symbols-outlined');
    ic.textContent = on ? 'progress_activity' : 'check';
    ic.classList.toggle('icono-spin', on);
  }

  function abrirEditar(r) {
    document.getElementById('rId').value         = r.id;
    document.getElementById('rNombre').value     = r.nombre || '';
    document.getElementById('rFecha').value      = r.fecha || '';
    document.getElementById('rPersonas').value   = r.personas || 1;
    document.getElementById('rTelefono').value   = r.telefono || '';
    document.getElementById('rEstado').value     = r.estado || 'pendiente';
    document.getElementById('rComentario').value = r.comentario || '';

    // La hora guardada puede no estar entre las opciones fijas: la agrego si falta.
    const selHora = document.getElementById('rHora');
    if (r.hora && !Array.from(selHora.options).some(o => o.value === r.hora)) {
      selHora.insertAdjacentHTML('afterbegin', '<option value="' + escaparHtml(r.hora) + '">' + escaparHtml(r.hora) + '</option>');
    }
    selHora.value = r.hora || '';

    llenarSelectMesas();
    const selMesa = document.getElementById('rMesa');
    if (r.mesa_id && r.mesa !== null && !mesas.some(m => m.id === r.mesa_id)) {
      // Solo esta reserva conserva su mesa retirada; no se ofrece en las demás.
      selMesa.add(new Option('Mesa ' + r.mesa + ' · retirada (historial)', String(r.mesa_id)));
    }
    selMesa.value = r.mesa_id || 0;
    document.getElementById('modalReservaSubtitulo').textContent =
      'Reserva ' + r.codigo + (r.email ? ' · ' + r.email : '');

    limpiarErrores();
    setLoading(false);
    abrirModal(modalReserva);
    document.getElementById('rNombre').focus();
  }

  function cerrarModalReserva() {
    cerrarModal(modalReserva);
    limpiarErrores();
    setLoading(false);
  }

  document.getElementById('btnCerrarModalReserva').addEventListener('click', cerrarModalReserva);
  document.getElementById('btnCancelarModalReserva').addEventListener('click', cerrarModalReserva);
  modalReserva.addEventListener('click', e => { if (e.target === modalReserva) cerrarModalReserva(); });

  formReserva.addEventListener('submit', async e => {
    e.preventDefault();
    limpiarErrores();

    const payload = {
      id:         parseInt(document.getElementById('rId').value, 10),
      nombre:     document.getElementById('rNombre').value.trim(),
      fecha:      document.getElementById('rFecha').value,
      hora:       document.getElementById('rHora').value,
      personas:   parseInt(document.getElementById('rPersonas').value, 10) || 0,
      mesa_id:    parseInt(document.getElementById('rMesa').value, 10) || 0,
      telefono:   document.getElementById('rTelefono').value.trim(),
      estado:     document.getElementById('rEstado').value,
      comentario: document.getElementById('rComentario').value.trim(),
    };

    if (!payload.nombre) { marcarError('nombre', 'El nombre es obligatorio.'); return; }
    if (!payload.fecha)  { marcarError('fecha', 'Elegí una fecha.'); return; }
    if (!payload.hora)   { marcarError('hora', 'Elegí un horario.'); return; }

    setLoading(true);
    try {
      const res  = await fetch(BASE + '/api/editar_reserva.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const textoRespuesta = await res.text();
      if (textoRespuesta.trim().startsWith('<') && textoRespuesta.includes('/aes.js') && textoRespuesta.includes('__test=')) {
        document.getElementById('rVerificacionHosting').hidden = false;
        throw new Error('El hosting necesita verificar el navegador. Usá el botón Verificar navegador y después volvé a guardar.');
      }
      let data;
      try {
        data = JSON.parse(textoRespuesta);
      } catch {
        throw new Error(res.ok
          ? 'El servidor devolvió una respuesta inválida al guardar la reserva.'
          : 'No se pudo guardar la reserva. El servidor respondió con un error HTTP ' + res.status + '.');
      }
      if (!data || typeof data !== 'object' || Array.isArray(data)) {
        throw new Error('El servidor devolvió una respuesta inválida al guardar la reserva.');
      }

      if (res.ok && data.ok) {
        cerrarModalReserva();
        mostrarToast(data.mensaje, 'exito');
        cargar();
      } else if (data.errores) {
        Object.keys(data.errores).forEach(c => marcarError(c, data.errores[c]));
      } else {
        mostrarToast(data.mensaje || 'Error inesperado.', 'error');
      }
    } catch (error) {
      console.error('Error al editar la reserva:', error);
      mostrarToast(error instanceof TypeError ? 'No se pudo conectar con el servidor. Comprobá tu conexión.' : error.message, 'error');
    } finally {
      setLoading(false);
    }
  });

  // ══════════════════════════════════════════════════════════════════════════
  // MODAL: confirmar (cancelar / eliminar)
  // ══════════════════════════════════════════════════════════════════════════
  function pedirConfirmacion(tipo, d) {
    accionPend = tipo === 'cancelar-varias'
      ? { tipo: tipo, ids: d.ids }
      : { tipo: tipo, id: parseInt(d.id, 10), nombre: d.nombre, codigo: d.codigo };

    const varias     = tipo === 'cancelar-varias';
    const esCancelar = tipo === 'cancelar' || varias;
    document.getElementById('modalConfirmarIcono').innerHTML =
      '<span class="material-symbols-outlined">' + (esCancelar ? 'event_busy' : 'delete') + '</span>';
    document.getElementById('modalConfirmarTitulo').textContent =
      varias ? 'Cancelar ' + d.ids.length + ' reservas' : (esCancelar ? 'Cancelar reserva' : 'Eliminar reserva');
    document.getElementById('modalConfirmarSubtitulo').textContent =
      esCancelar ? 'La mesa queda libre otra vez.' : 'Se borra del historial. No se puede deshacer.';
    document.getElementById('modalConfirmarTexto').innerHTML = varias
      ? '¿Cancelar las <strong>' + d.ids.length + ' reservas</strong> seleccionadas?'
      : esCancelar
      ? '¿Cancelar la reserva <strong>' + escaparHtml(d.codigo) + '</strong> de <strong>' + escaparHtml(d.nombre) + '</strong>?'
      : '¿Eliminar definitivamente la reserva <strong>' + escaparHtml(d.codigo) + '</strong> de <strong>' + escaparHtml(d.nombre) + '</strong>?';
    document.getElementById('btnAceptarConfirmarTexto').textContent =
      varias ? 'Cancelar ' + d.ids.length : (esCancelar ? 'Cancelar reserva' : 'Eliminar');

    // El aviso por correo solo tiene sentido al anular.
    document.getElementById('bloqueAviso').style.display = esCancelar ? '' : 'none';
    document.getElementById('chkAvisar').checked = true;
    document.getElementById('txtMotivo').value = '';
    document.getElementById('grupoMotivo').style.display = '';

    abrirModal(modalConf);
  }

  document.getElementById('chkAvisar').addEventListener('change', e => {
    document.getElementById('grupoMotivo').style.display = e.target.checked ? '' : 'none';
  });

  function cerrarConfirmar() { cerrarModal(modalConf); accionPend = null; }

  document.getElementById('btnCerrarModalConfirmar').addEventListener('click', cerrarConfirmar);
  document.getElementById('btnCancelarConfirmar').addEventListener('click', cerrarConfirmar);
  modalConf.addEventListener('click', e => { if (e.target === modalConf) cerrarConfirmar(); });

  document.getElementById('btnAceptarConfirmar').addEventListener('click', async () => {
    if (!accionPend) return;
    const btn  = document.getElementById('btnAceptarConfirmar');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined icono-spin">progress_activity</span> Procesando…';

    if (accionPend.tipo === 'cancelar-varias') {
      await cancelarVarias(accionPend.ids);
      btn.disabled = false;
      btn.innerHTML = orig;
      return;
    }

    const esCancelar = accionPend.tipo === 'cancelar';
    const url  = BASE + (esCancelar ? '/api/cambiar_estado_reserva.php' : '/api/eliminar_reserva.php');
    const body = esCancelar
      ? {
          id: accionPend.id,
          estado: 'cancelada',
          avisar: document.getElementById('chkAvisar').checked,
          motivo: document.getElementById('txtMotivo').value.trim(),
        }
      : { id: accionPend.id };

    try {
      const res  = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
      });
      const data = await res.json();
      if (data.ok) {
        cerrarConfirmar();
        mostrarToast(data.mensaje, 'exito');
        cargar();
      } else {
        mostrarToast(data.mensaje || 'No se pudo completar la acción.', 'error');
      }
    } catch {
      mostrarToast('No se pudo conectar con el servidor.', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = orig;
    }
  });

  // Cancela cada reserva seleccionada con la misma API que el botón de una sola.
  async function cancelarVarias(ids) {
    const avisar = document.getElementById('chkAvisar').checked;
    const motivo = document.getElementById('txtMotivo').value.trim();
    let ok = 0;

    for (const id of ids) {
      try {
        const res  = await fetch(BASE + '/api/cambiar_estado_reserva.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: id, estado: 'cancelada', avisar: avisar, motivo: motivo }),
        });
        const data = await res.json();
        if (data.ok) ok++;
      } catch { /* sigue con las demás */ }
    }

    cerrarConfirmar();
    const fallidas = ids.length - ok;
    mostrarToast(
      fallidas === 0 ? ok + ' reservas canceladas.' : ok + ' canceladas, ' + fallidas + ' no se pudieron cancelar.',
      fallidas === 0 ? 'exito' : 'error'
    );
    cargar();
  }

  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (modalReserva.classList.contains('modal-visible')) cerrarModalReserva();
    if (modalConf.classList.contains('modal-visible'))    cerrarConfirmar();
  });

  // ── Toast ────────────────────────────────────────────────────────────────
  cargar();
})();
