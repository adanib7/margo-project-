// Carta de la portada: pestañas por categoría y movimiento con Motion.
// Sin JavaScript (o sin Motion) la carta se ve completa, categoría por categoría.
(() => {
  const seccion = document.getElementById('carta');
  if (!seccion) return;
  const M = window.Motion;
  const reducido = window.matchMedia('(prefers-reduced-motion: reduce)');
  const EASE = [0.16, 1, 0.3, 1]; // --ease-out del sistema
  const conMovimiento = () => !!M && !reducido.matches;

  const caja = seccion.querySelector('[data-carta-tabs]');
  const tabs = caja ? [...caja.querySelectorAll('[role="tab"]')] : [];
  let capa = null;
  const contenedor = seccion.querySelector('.carta-paneles');
  const paneles = [...seccion.querySelectorAll('.carta-panel')];
  let actual = 0;
  let animaciones = [];

  function detener() {
    animaciones.forEach(a => a.stop());
    animaciones = [];
  }

  /* ── Pestañas ── */
  // Copia de las etiquetas en oscuro sobre dorado. Recortarla a la pestaña
  // elegida hace que el texto cambie de color justo donde pasa la píldora.
  function armarCapa() {
    capa?.remove();
    capa = document.createElement('div');
    capa.className = 'carta-tabs-capa';
    capa.setAttribute('aria-hidden', 'true');
    tabs.forEach(t => {
      const copia = document.createElement('span');
      copia.className = 'carta-tab';
      copia.textContent = t.textContent;
      copia.style.display = 'inline-flex';
      copia.style.alignItems = 'center';
      capa.append(copia);
    });
    caja.append(capa);
  }

  function moverIndicador(animar) {
    const tab = tabs[actual];
    if (!tab || !capa) return;
    capa.style.width = caja.scrollWidth + 'px';
    const derecha = caja.scrollWidth - tab.offsetLeft - tab.offsetWidth;
    const recorte = `inset(4px ${derecha}px 4px ${tab.offsetLeft}px round 999px)`;
    caja.classList.toggle('desborda', caja.scrollWidth > caja.clientWidth + 1);
    if (M && animar && conMovimiento()) {
      M.animate(capa, { clipPath: recorte }, { duration: 0.42, ease: EASE });
    } else {
      if (M) M.animate(capa, { clipPath: recorte }, { duration: 0 });
      capa.style.clipPath = recorte;
    }
  }

  // En pantallas chicas las pestañas se desplazan: la elegida queda centrada.
  function centrarTab(tab) {
    const izquierda = tab.offsetLeft - (caja.clientWidth - tab.offsetWidth) / 2;
    caja.scrollTo({ left: Math.max(0, izquierda), behavior: conMovimiento() ? 'smooth' : 'auto' });
  }

  function seleccionar(indice, enfocar) {
    if (indice === actual || !paneles[indice]) return;
    const anterior = paneles[actual];
    const siguiente = paneles[indice];
    actual = indice;

    tabs.forEach((t, i) => {
      t.setAttribute('aria-selected', String(i === indice));
      t.tabIndex = i === indice ? 0 : -1;
    });
    if (enfocar) tabs[indice].focus();
    moverIndicador(true);
    centrarTab(tabs[indice]);

    detener();
    if (!conMovimiento()) {
      anterior.hidden = true;
      siguiente.hidden = false;
      if (M) animaciones.push(M.animate(siguiente, { opacity: [0, 1] }, { duration: 0.18 }));
      return;
    }

    // El alto del bloque acompaña el cambio, así la página no salta.
    const altoInicial = contenedor.getBoundingClientRect().height;
    contenedor.style.height = '';
    anterior.hidden = true;
    siguiente.hidden = false;
    const altoFinal = contenedor.getBoundingClientRect().height;
    contenedor.style.overflow = 'hidden';
    const alto = M.animate(contenedor, { height: [altoInicial + 'px', altoFinal + 'px'] }, { duration: 0.4, ease: EASE });
    alto.then(() => {
      contenedor.style.height = '';
      contenedor.style.overflow = '';
    });

    const platos = siguiente.querySelectorAll('.carta-item');
    animaciones.push(alto, M.animate(platos, { opacity: [0, 1], y: [10, 0] }, {
      duration: 0.4,
      ease: EASE,
      delay: i => 0.04 + Math.min(i, 10) * 0.03,
    }));
  }

  if (tabs.length && tabs.length === paneles.length) {
    seccion.classList.add('carta--tabs');
    caja.hidden = false;
    paneles.forEach((panel, i) => {
      panel.setAttribute('role', 'tabpanel');
      panel.setAttribute('aria-labelledby', tabs[i].id);
      panel.tabIndex = 0;
      panel.hidden = i !== 0;
    });
    tabs.forEach((t, i) => {
      t.setAttribute('aria-selected', String(i === 0));
      t.tabIndex = i === 0 ? 0 : -1;
      t.addEventListener('click', () => seleccionar(i, false));
    });
    caja.addEventListener('keydown', ev => {
      const ultimo = tabs.length - 1;
      const destino = { ArrowRight: actual === ultimo ? 0 : actual + 1, ArrowLeft: actual === 0 ? ultimo : actual - 1, Home: 0, End: ultimo }[ev.key];
      if (destino === undefined) return;
      ev.preventDefault();
      seleccionar(destino, true);
    });

    armarCapa();
    moverIndicador(false);
    // Los textos cambian de ancho con la fuente, el idioma o el tamaño de pantalla.
    document.fonts?.ready.then(() => moverIndicador(false));
    document.addEventListener('portada:idioma', () => { armarCapa(); moverIndicador(false); });
    if ('ResizeObserver' in window) new ResizeObserver(() => moverIndicador(false)).observe(caja);
  }

  /* ── Aparición al llegar a la carta ── */
  if (!conMovimiento() || !('IntersectionObserver' in window)) return;
  // Si la carta ya está a la vista (recarga a mitad de página, enlace #carta), no se oculta.
  if (seccion.getBoundingClientRect().top < window.innerHeight * 0.85) return;

  const cabecera = [...seccion.querySelectorAll('.sec-head > *')];
  const resto = [
    seccion.querySelector('.carta-tabs-wrap'),
    ...(paneles[actual] || seccion).querySelectorAll('.carta-item'),
    seccion.querySelector('.carta-nota'),
  ].filter(Boolean);
  const piezas = [...cabecera, ...resto];
  M.animate(piezas, { opacity: 0, y: 14 }, { duration: 0 });

  let mostrado = false;
  function mostrar(inmediato) {
    if (mostrado) return;
    mostrado = true;
    dejarDeMirar();
    if (inmediato) {
      M.animate(piezas, { opacity: 1, y: 0 }, { duration: 0 });
      return;
    }
    M.animate(cabecera, { opacity: 1, y: 0 }, { duration: 0.5, ease: EASE, delay: M.stagger(0.06) });
    M.animate(resto, { opacity: 1, y: 0 }, {
      duration: 0.5,
      ease: EASE,
      delay: i => 0.18 + Math.min(i, 12) * 0.035,
    });
  }
  const dejarDeMirar = M.inView(seccion, () => mostrar(false), { amount: 0.15 });
  // Quien llega con el teclado ve todo al instante.
  seccion.addEventListener('focusin', () => mostrar(true));
  reducido.addEventListener('change', () => mostrar(true));
})();
