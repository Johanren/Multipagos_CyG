/* Multipagos C&G — comportamiento de la interfaz (sin dependencias).
 *
 * - Ventanas modales para crear, editar y ver detalle (sin recargar la página).
 * - Envío en segundo plano de todos los formularios de acción, con la misma
 *   validación, confirmación (RN-GEN-04), CSRF y protección de doble envío del servidor.
 * - Listados por bloques de 100 registros, 10 por página.
 */
(function () {
  'use strict';
  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
  var miles = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
  var digitos = function (s) { return String(s || '').replace(/\D/g, ''); };
  var una = function (el, clave) { // evita enlazar dos veces el mismo elemento
    if (el.dataset['ok' + clave]) { return false; }
    el.dataset['ok' + clave] = '1';
    return true;
  };

  /* =================================================================== avisos flotantes */
  var pila = null;
  function avisar(tipo, mensaje) {
    if (!pila) {
      pila = document.createElement('div');
      pila.className = 'toasts';
      pila.setAttribute('aria-live', 'polite');
      document.body.appendChild(pila);
    }
    var t = document.createElement('div');
    t.className = 'toast toast-' + (tipo || 'exito');
    t.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
    var txt = document.createElement('span');
    txt.textContent = mensaje;
    var x = document.createElement('button');
    x.type = 'button'; x.className = 'toast-x'; x.setAttribute('aria-label', 'Cerrar'); x.textContent = '×';
    x.addEventListener('click', function () { t.remove(); });
    t.appendChild(txt); t.appendChild(x);
    pila.appendChild(t);
    setTimeout(function () { t.classList.add('sale'); setTimeout(function () { t.remove(); }, 400); }, tipo === 'error' ? 9000 : 5500);
  }

  /* =================================================================== confirmación (RN-GEN-04) */
  var confirmar = $('#modal-confirmar');
  var pendiente = null;
  function preguntar(texto, alAceptar) {
    if (!confirmar) { if (window.confirm(texto)) { alAceptar(); } return; }
    pendiente = alAceptar;
    $('[data-modal-texto]', confirmar).textContent = texto;
    confirmar.hidden = false;
    $('[data-modal-aceptar]', confirmar).focus();
  }
  function cerrarConfirmar() { if (confirmar) { confirmar.hidden = true; } pendiente = null; }
  if (confirmar) {
    $('[data-modal-aceptar]', confirmar).addEventListener('click', function () {
      var fn = pendiente;
      cerrarConfirmar();
      if (fn) { fn(); }
    });
    $('[data-modal-cancelar]', confirmar).addEventListener('click', cerrarConfirmar);
    confirmar.addEventListener('click', function (e) { if (e.target === confirmar) { cerrarConfirmar(); } });
  }

  /* =================================================================== ventana modal de formularios */
  var ventana = null, cuerpoVentana = null, tituloVentana = null, urlVentana = null, focoPrevio = null;
  function crearVentana() {
    if (ventana) { return; }
    ventana = document.createElement('div');
    ventana.className = 'modal modal-form';
    ventana.hidden = true;
    ventana.setAttribute('role', 'dialog');
    ventana.setAttribute('aria-modal', 'true');
    ventana.setAttribute('aria-labelledby', 'modal-form-titulo');
    ventana.innerHTML = '<div class="modal-ventana"><header class="modal-cab"><h2 id="modal-form-titulo"></h2>'
      + '<button type="button" class="modal-cerrar" aria-label="Cerrar">×</button></header>'
      + '<div class="modal-cuerpo" data-modal-cuerpo></div></div>';
    document.body.appendChild(ventana);
    cuerpoVentana = $('[data-modal-cuerpo]', ventana);
    tituloVentana = $('#modal-form-titulo', ventana);
    $('.modal-cerrar', ventana).addEventListener('click', cerrarVentana);
    ventana.addEventListener('mousedown', function (e) { if (e.target === ventana) { cerrarVentana(); } });
  }
  function cerrarVentana() {
    if (!ventana || ventana.hidden) { return; }
    ventana.hidden = true;
    document.body.classList.remove('con-modal');
    while (cuerpoVentana.firstChild) { cuerpoVentana.removeChild(cuerpoVentana.firstChild); }
    urlVentana = null;
    if (focoPrevio && document.contains(focoPrevio)) { focoPrevio.focus(); }
  }
  function mostrarEnVentana(html, titulo, mantenerPosicion) {
    var posicion = cuerpoVentana ? cuerpoVentana.scrollTop : 0;
    crearVentana();
    if (titulo) { tituloVentana.textContent = titulo; }
    var doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
    var nodo = doc.body.firstChild;
    $$('script:not([type="application/json"])', nodo).forEach(function (s) { s.remove(); });
    if (!titulo) { // al pasar de un formulario al detalle, el título toma el nombre del registro
      var h = $('.ficha-cab h2, .banda-id h2', nodo);
      if (h) { tituloVentana.textContent = h.textContent; }
    }
    while (cuerpoVentana.firstChild) { cuerpoVentana.removeChild(cuerpoVentana.firstChild); }
    while (nodo.firstChild) { cuerpoVentana.appendChild(document.importNode(nodo.firstChild, true)); nodo.removeChild(nodo.firstChild); }
    if (ventana.hidden) {
      focoPrevio = document.activeElement;
      ventana.hidden = false;
      document.body.classList.add('con-modal');
    }
    cuerpoVentana.scrollTop = mantenerPosicion ? posicion : 0;
    iniciar(cuerpoVentana);
    if (mantenerPosicion) { return; } // tras guardar no se salta al primer campo
    var campo = $('input:not([type=hidden]):not([readonly]):not([disabled]), select, textarea', cuerpoVentana);
    if (campo) { campo.focus({ preventScroll: true }); } else { $('.modal-cerrar', ventana).focus(); }
  }
  function esLogin(r) { return /[?&]r=login\b|[?&]a=login\b/.test(r.url || ''); }
  function abrirEnVentana(url, titulo, mantenerPosicion) {
    crearVentana();
    if (ventana.hidden) {
      tituloVentana.textContent = titulo || '';
      while (cuerpoVentana.firstChild) { cuerpoVentana.removeChild(cuerpoVentana.firstChild); }
      var c = document.createElement('p'); c.className = 'vacio'; c.textContent = 'Cargando…';
      cuerpoVentana.appendChild(c);
      focoPrevio = document.activeElement;
      ventana.hidden = false;
      document.body.classList.add('con-modal');
    } else {
      cuerpoVentana.classList.add('cargando');
    }
    return fetch(url, { credentials: 'same-origin', headers: { 'X-Modal': '1' } }).then(function (r) {
      if (esLogin(r)) { window.location.href = r.url; return; }
      return r.text().then(function (html) {
        cuerpoVentana.classList.remove('cargando');
        urlVentana = url;
        mostrarEnVentana(html, titulo, mantenerPosicion);
      });
    }).catch(function () {
      cuerpoVentana.classList.remove('cargando');
      avisar('error', 'No se pudo abrir la ventana. Revise la conexión e intente de nuevo.');
    });
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-modal]') : null;
    if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0) {
      e.preventDefault();
      abrirEnVentana(a.href, a.getAttribute('data-modal') || a.textContent.trim());
      return;
    }
    var c = e.target.closest ? e.target.closest('[data-cancelar]') : null;
    if (c && ventana && ventana.contains(c)) { e.preventDefault(); cerrarVentana(); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    if (confirmar && !confirmar.hidden) { cerrarConfirmar(); return; }
    if (ventana && !ventana.hidden) { cerrarVentana(); return; }
    document.body.classList.remove('menu-abierto');
  });

  /* =================================================================== refresco del contenido */
  function mismaPagina(url) {
    try {
      var a = new URL(url, location.href), b = new URL(location.href);
      return a.pathname === b.pathname && a.search === b.search;
    } catch (e) { return false; }
  }
  function refrescar() {
    var cont = $('[data-contenido]');
    if (!cont) { return Promise.resolve(); }
    var y = window.scrollY;
    return fetch(location.href, { credentials: 'same-origin' }).then(function (r) {
      if (esLogin(r)) { window.location.href = r.url; return; }
      return r.text().then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nuevo = doc.querySelector('[data-contenido]');
        if (!nuevo) { return; }
        $$('[data-flash]', nuevo).forEach(function (f) { f.remove(); });
        while (cont.firstChild) { cont.removeChild(cont.firstChild); }
        while (nuevo.firstChild) { cont.appendChild(document.importNode(nuevo.firstChild, true)); nuevo.removeChild(nuevo.firstChild); }
        iniciar(cont);
        window.scrollTo(0, y);
        // El menú lateral puede cambiar (p. ej. módulo apagado o permisos)
        var menuNuevo = doc.querySelector('.nav'), menu = $('.nav');
        if (menuNuevo && menu) { menu.innerHTML = menuNuevo.innerHTML; }
      });
    });
  }

  /* =================================================================== envío de formularios */
  function bloquear(form, si) {
    $$('button[type=submit], input[type=submit]', form).forEach(function (b) {
      b.disabled = si;
      if (si) { b.setAttribute('aria-busy', 'true'); } else { b.removeAttribute('aria-busy'); }
    });
    form.dataset.enviando = si ? '1' : '';
  }
  /* Botón que envió el formulario: los listados usan UN formulario con un solo token y botones por fila
     (form="…", formaction y name/value), para no generar un token por cada fila. */
  function enviarNormal(form, boton) {
    bloquear(form, true);
    if (boton && boton.name) {
      var h = document.createElement('input');
      h.type = 'hidden'; h.name = boton.name; h.value = boton.value;
      form.appendChild(h);
    }
    if (boton && boton.hasAttribute('formaction')) { form.action = boton.formAction; }
    HTMLFormElement.prototype.submit.call(form);
  }
  function enviarAjax(form, boton) {
    var enVentana = ventana && ventana.contains(form);
    bloquear(form, true);
    form.classList.add('enviando');
    var datos = new FormData(form);
    if (boton && boton.name) { datos.append(boton.name, boton.value); }
    fetch(boton && boton.hasAttribute('formaction') ? boton.formAction : form.action, { method: 'POST', body: datos, credentials: 'same-origin', headers: { 'X-Modal': '1' } })
      .then(function (r) {
        if (esLogin(r)) { window.location.href = r.url; return; }
        var tipo = r.headers.get('Content-Type') || '';
        if (tipo.indexOf('application/json') === 0) {
          return r.json().then(function (d) {
            (d.avisos || []).forEach(function (a) { avisar(a.tipo, a.mensaje); });
            if (!d.ok) {
              if (d.error) { avisar('aviso', d.error); }
              if (enVentana && urlVentana) { abrirEnVentana(urlVentana); } else { refrescar(); }
              return;
            }
            refrescar();
            if (enVentana) {
              if (d.quedarse && d.destino) { abrirEnVentana(d.destino, tituloVentana.textContent, true); }
              else if (d.destino && !mismaPagina(d.destino)) { abrirEnVentana(d.destino); } else { cerrarVentana(); }
            }
          });
        }
        // HTML: el formulario volvió con errores de validación, o una página de error.
        return r.text().then(function (html) {
          if (!enVentana && form.hasAttribute('data-en-linea') && r.status < 400 && reemplazarEnLinea(form, html)) { return; }
          if (enVentana) { mostrarEnVentana(html); }
          else { mostrarEnVentana(html, r.status >= 400 ? 'No se pudo completar' : 'Revise los datos'); }
        });
      })
      .catch(function () {
        bloquear(form, false);
        form.classList.remove('enviando');
        avisar('error', 'No se pudo enviar. Revise la conexión e intente de nuevo; no se guardó nada nuevo.');
      });
  }
  function reemplazarEnLinea(form, html) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var nf = doc.querySelector('form[data-en-linea]');
    if (!nf) { return false; }
    var nuevo = document.importNode(nf, true);
    form.parentNode.replaceChild(nuevo, form);
    iniciar(nuevo.parentNode);
    var err = $('.con-error input:not([type=hidden]), .con-error select, .con-error textarea, .aviso-duplicado input', nuevo);
    if (err) {
      var visible = err.hidden && err.closest('.campo') ? $('.autocompletar-entrada', err.closest('.campo')) : err;
      (visible || err).focus();
    }
    avisar('aviso', $('.aviso-duplicado', nuevo) ? 'Posible registro duplicado: revise y confirme.' : 'Revise los datos marcados en el formulario.');
    return true;
  }
  /* Texto de confirmación con el resumen de lo que se va a registrar (RN-GEN-04) */
  function resumenOperacion(form) {
    var lineas = [];
    $$('[data-resumen]', form).forEach(function (el) {
      var v;
      if (el.tagName === 'SELECT') { v = el.selectedIndex > 0 ? el.options[el.selectedIndex].textContent.trim() : ''; }
      else { v = el.value; if (el.closest('.con-prefijo') && v !== '' && v !== '—') { v = '$' + v; } }
      if (v) { lineas.push(el.getAttribute('data-resumen') + ': ' + v); }
    });
    $$('[data-resumen-radio]:checked', form).forEach(function (el) {
      lineas.push(el.getAttribute('data-resumen-radio') + ': ' + el.getAttribute('data-nombre'));
    });
    return lineas.length ? '\n\n' + lineas.join('\n') : '';
  }
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset.enviando === '1') { e.preventDefault(); return; } // doble clic
    var metodo = (form.getAttribute('method') || 'get').toLowerCase();
    var ajax = metodo === 'post' && !form.hasAttribute('data-normal') && window.fetch && window.FormData;
    var boton = e.submitter && e.submitter.form === form && e.submitter !== form ? e.submitter : null;
    var accion = function () { if (ajax) { enviarAjax(form, boton); } else { enviarNormal(form, boton); } };
    var pregunta = boton && boton.hasAttribute('data-confirmar') ? boton.getAttribute('data-confirmar') : form.getAttribute('data-confirmar');
    if (pregunta !== null) {
      e.preventDefault();
      preguntar(pregunta + (form.hasAttribute('data-operacion') ? resumenOperacion(form) : ''), accion);
      return;
    }
    if (ajax) { e.preventDefault(); enviarAjax(form, boton); return; }
    if (form.hasAttribute('data-envio-unico')) { form.dataset.enviando = '1'; setTimeout(function () { bloquear(form, true); }, 0); }
  });
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { $$('form').forEach(function (f) { bloquear(f, false); }); }
  });

  /* =================================================================== autocompletar (input + lista)
     Convierte un <select data-autocompletar> en un campo donde se escribe para
     filtrar y se elige de la lista. El <select> original sigue en el formulario
     (oculto) y es el que se envía: el servidor valida igual que antes. */
  var autoId = 0;
  function autocompletar(sel) {
    autoId++;
    var vacioTxt = sel.options.length && sel.options[0].value === '' ? sel.options[0].textContent : '';
    var opciones = Array.prototype.slice.call(sel.options).map(function (o) {
      return { valor: o.value, texto: o.textContent.trim(), clave: normalizar(o.textContent), el: o };
    });
    // Una opción deshabilitada (p. ej. un tipo que no es de la plataforma elegida) no se ofrece
    var habilitada = function (o) { return !o.el.disabled; };
    var caja = document.createElement('div');
    caja.className = 'autocompletar';
    var entrada = document.createElement('input');
    entrada.type = 'text';
    entrada.className = 'autocompletar-entrada';
    entrada.setAttribute('role', 'combobox');
    entrada.setAttribute('aria-autocomplete', 'list');
    entrada.setAttribute('aria-expanded', 'false');
    entrada.setAttribute('aria-controls', 'auto-lista-' + autoId);
    entrada.setAttribute('autocomplete', 'off');
    entrada.setAttribute('spellcheck', 'false');
    entrada.placeholder = sel.getAttribute('data-autocompletar') || 'Escriba para buscar…';
    var etiqueta = sel.closest('label');
    if (etiqueta && etiqueta.querySelector('span')) { entrada.setAttribute('aria-label', etiqueta.querySelector('span').textContent.replace('*', '').trim()); }
    var abrirBtn = document.createElement('button');
    abrirBtn.type = 'button';
    abrirBtn.className = 'autocompletar-abrir';
    abrirBtn.tabIndex = -1;
    abrirBtn.setAttribute('aria-label', 'Ver todas las opciones');
    abrirBtn.textContent = '▾';
    var lista = document.createElement('ul');
    lista.className = 'autocompletar-lista';
    lista.id = 'auto-lista-' + autoId;
    lista.setAttribute('role', 'listbox');
    lista.hidden = true;
    caja.appendChild(entrada); caja.appendChild(abrirBtn); caja.appendChild(lista);
    sel.insertAdjacentElement('afterend', caja);
    sel.hidden = true;
    sel.tabIndex = -1;
    // Dentro de un <label>, el clic en la lista no debe re-enfocar el select oculto
    if (etiqueta) { etiqueta.addEventListener('click', function (e) { if (caja.contains(e.target)) { e.preventDefault(); } }); }

    var visibles = [], activo = -1;
    var textoActual = function () {
      var o = opciones.filter(function (x) { return x.valor === sel.value; })[0];
      return o && o.valor !== '' ? o.texto : '';
    };
    var cerrar = function () {
      lista.hidden = true;
      entrada.setAttribute('aria-expanded', 'false');
      entrada.removeAttribute('aria-activedescendant');
    };
    var marcar = function (i) {
      activo = i;
      $$('li', lista).forEach(function (li, j) {
        var si = j === i;
        li.classList.toggle('activo', si);
        li.setAttribute('aria-selected', si ? 'true' : 'false');
        if (si) { entrada.setAttribute('aria-activedescendant', li.id); li.scrollIntoView({ block: 'nearest' }); }
      });
    };
    var pintarLista = function (filtro) {
      var n = normalizar(filtro || '');
      visibles = opciones.filter(function (o) { return habilitada(o) && (!n || o.valor === '' || o.clave.indexOf(n) !== -1); });
      while (lista.firstChild) { lista.removeChild(lista.firstChild); }
      visibles.forEach(function (o, i) {
        var li = document.createElement('li');
        li.id = lista.id + '-' + i;
        li.setAttribute('role', 'option');
        if (o.valor === '') { li.className = 'autocompletar-todas'; }
        if (o.valor === sel.value) { li.classList.add('elegido'); }
        var k = n && o.valor !== '' ? o.clave.indexOf(n) : -1;
        if (k >= 0) { // resalta la coincidencia
          li.appendChild(document.createTextNode(o.texto.slice(0, k)));
          var b = document.createElement('mark'); b.textContent = o.texto.slice(k, k + n.length); li.appendChild(b);
          li.appendChild(document.createTextNode(o.texto.slice(k + n.length)));
        } else { li.textContent = o.texto; }
        li.addEventListener('mousedown', function (e) { e.preventDefault(); elegir(o); });
        lista.appendChild(li);
      });
      if (visibles.length === (vacioTxt ? 1 : 0)) {
        var nada = document.createElement('li');
        nada.className = 'autocompletar-nada';
        nada.textContent = 'Sin coincidencias para «' + filtro + '»';
        lista.appendChild(nada);
      }
      lista.hidden = false;
      entrada.setAttribute('aria-expanded', 'true');
      var inicio = visibles.length > 1 && visibles[0].valor === '' && n ? 1 : 0;
      marcar(visibles.length ? inicio : -1);
    };
    var elegir = function (o) {
      sel.value = o.valor;
      entrada.value = o.valor === '' ? '' : o.texto;
      caja.classList.toggle('con-valor', o.valor !== '');
      cerrar();
      sel.dispatchEvent(new Event('change', { bubbles: true }));
    };
    entrada.value = textoActual();
    caja.classList.toggle('con-valor', sel.value !== '');
    if (sel.form) {
      sel.form.addEventListener('reset', function () {
        setTimeout(function () { entrada.value = textoActual(); caja.classList.toggle('con-valor', sel.value !== ''); }, 0);
      });
    }
    if (vacioTxt && !entrada.value) { entrada.placeholder = vacioTxt + ' · escriba para buscar'; }
    // Cuando otro control cambia el valor del select (o sus opciones), se refresca el texto
    sel.addEventListener('autocompletar:refrescar', function () { entrada.value = textoActual(); caja.classList.toggle('con-valor', sel.value !== ''); });

    entrada.addEventListener('focus', function () { entrada.select(); pintarLista(''); });
    entrada.addEventListener('input', function () { pintarLista(entrada.value); });
    entrada.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (lista.hidden) { pintarLista(entrada.value); } else { marcar(Math.min(activo + 1, visibles.length - 1)); } }
      else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(Math.max(activo - 1, 0)); }
      else if (e.key === 'Enter') {
        if (!lista.hidden && activo >= 0 && visibles[activo]) { e.preventDefault(); elegir(visibles[activo]); }
      } else if (e.key === 'Escape') {
        if (!lista.hidden) { e.preventDefault(); e.stopPropagation(); entrada.value = textoActual(); cerrar(); }
      } else if (e.key === 'Tab' && !lista.hidden && entrada.value.trim() && activo >= 0 && visibles[activo] && visibles[activo].valor !== '') {
        elegir(visibles[activo]);
      }
    });
    entrada.addEventListener('blur', function () {
      // Si lo escrito coincide exactamente con una opción, se elige; si no, vuelve al valor anterior.
      var n = normalizar(entrada.value.trim());
      var exacta = opciones.filter(function (o) { return o.valor !== '' && habilitada(o) && o.clave === n; })[0];
      if (exacta) { if (exacta.valor !== sel.value) { elegir(exacta); } else { cerrar(); } }
      else if (!n && vacioTxt) { if (sel.value !== '') { elegir(opciones[0]); } else { cerrar(); } }
      else { entrada.value = textoActual(); cerrar(); }
    });
    abrirBtn.addEventListener('mousedown', function (e) {
      e.preventDefault();
      if (lista.hidden) { entrada.focus(); } else { cerrar(); }
    });
  }

  /* =================================================================== varias opciones separadas por coma
     <select data-autocompletar data-varios="3,5">: se escriben uno o varios nombres separados
     por coma («Llaveros, Gorras»). Los códigos viajan en un campo oculto con el mismo nombre
     del select («3,5»); el servidor los vuelve a validar. */
  function autocompletarVarios(sel) {
    autoId++;
    var oculto = document.createElement('input');
    oculto.type = 'hidden';
    oculto.name = sel.getAttribute('name');
    oculto.value = sel.getAttribute('data-varios') || '';
    sel.removeAttribute('name');
    var opciones = Array.prototype.slice.call(sel.options).filter(function (o) { return o.value !== ''; }).map(function (o) {
      return { valor: o.value, texto: o.textContent.trim(), clave: normalizar(o.textContent.trim()) };
    });
    var caja = document.createElement('div');
    caja.className = 'autocompletar';
    var entrada = document.createElement('input');
    entrada.type = 'text';
    entrada.className = 'autocompletar-entrada';
    entrada.setAttribute('role', 'combobox');
    entrada.setAttribute('aria-autocomplete', 'list');
    entrada.setAttribute('aria-expanded', 'false');
    entrada.setAttribute('aria-controls', 'auto-lista-' + autoId);
    entrada.setAttribute('autocomplete', 'off');
    entrada.setAttribute('spellcheck', 'false');
    entrada.placeholder = sel.getAttribute('data-autocompletar') || 'Todas';
    entrada.title = 'Escriba una o varias opciones separadas por coma';
    var etiqueta = sel.closest('label');
    if (etiqueta && etiqueta.querySelector('span')) { entrada.setAttribute('aria-label', etiqueta.querySelector('span').textContent.trim() + ' (separe varias con coma)'); }
    var abrirBtn = document.createElement('button');
    abrirBtn.type = 'button';
    abrirBtn.className = 'autocompletar-abrir';
    abrirBtn.tabIndex = -1;
    abrirBtn.setAttribute('aria-label', 'Ver todas las opciones');
    abrirBtn.textContent = '▾';
    var lista = document.createElement('ul');
    lista.className = 'autocompletar-lista';
    lista.id = 'auto-lista-' + autoId;
    lista.setAttribute('role', 'listbox');
    lista.setAttribute('aria-multiselectable', 'true');
    lista.hidden = true;
    caja.appendChild(entrada); caja.appendChild(abrirBtn); caja.appendChild(lista);
    sel.insertAdjacentElement('afterend', caja);
    caja.insertAdjacentElement('afterend', oculto);
    sel.hidden = true;
    sel.tabIndex = -1;
    if (etiqueta) { etiqueta.addEventListener('click', function (e) { if (caja.contains(e.target)) { e.preventDefault(); } }); }

    var porValor = function (v) { return opciones.filter(function (o) { return o.valor === v; })[0]; };
    // Lo escrito → opciones: nombre exacto o, si no, la única opción que contiene el texto
    var leer = function (texto) {
      var r = [];
      (texto === undefined ? entrada.value : texto).split(',').forEach(function (t) {
        var n = normalizar(t.trim());
        if (!n) { return; }
        var o = opciones.filter(function (x) { return x.clave === n; })[0];
        if (!o) { var c = opciones.filter(function (x) { return x.clave.indexOf(n) !== -1; }); if (c.length === 1) { o = c[0]; } }
        if (o && r.indexOf(o) === -1) { r.push(o); }
      });
      return r;
    };
    var mostrar = function (elegidas, abierta) {
      oculto.value = elegidas.map(function (o) { return o.valor; }).join(',');
      entrada.value = elegidas.map(function (o) { return o.texto; }).join(', ') + (abierta && elegidas.length ? ', ' : '');
      caja.classList.toggle('con-valor', elegidas.length > 0);
    };
    var confirmar = function () { mostrar(leer(), false); };
    var visibles = [], activo = -1;
    var cerrar = function () { lista.hidden = true; entrada.setAttribute('aria-expanded', 'false'); entrada.removeAttribute('aria-activedescendant'); };
    var marcar = function (i) {
      activo = i;
      $$('li', lista).forEach(function (li, j) {
        li.classList.toggle('activo', j === i);
        if (j === i) { entrada.setAttribute('aria-activedescendant', li.id); li.scrollIntoView({ block: 'nearest' }); }
      });
    };
    var pintarLista = function () {
      var partes = entrada.value.split(',');
      var ultimo = normalizar(partes[partes.length - 1].trim());
      var ya = leer(partes.slice(0, -1).join(',')); // solo las ya completas (antes de la última coma)
      visibles = opciones.filter(function (o) { return !ultimo || o.clave.indexOf(ultimo) !== -1; });
      while (lista.firstChild) { lista.removeChild(lista.firstChild); }
      visibles.forEach(function (o, i) {
        var li = document.createElement('li');
        li.id = lista.id + '-' + i;
        li.setAttribute('role', 'option');
        var si = ya.indexOf(o) !== -1;
        li.setAttribute('aria-selected', si ? 'true' : 'false');
        if (si) { li.classList.add('elegido'); }
        li.textContent = o.texto;
        li.addEventListener('mousedown', function (e) { e.preventDefault(); alternar(o); });
        lista.appendChild(li);
      });
      if (!visibles.length) {
        var nada = document.createElement('li');
        nada.className = 'autocompletar-nada';
        nada.textContent = 'Sin coincidencias';
        lista.appendChild(nada);
      }
      lista.hidden = false;
      entrada.setAttribute('aria-expanded', 'true');
      marcar(visibles.length && ultimo ? 0 : -1);
    };
    // Agrega la opción (o la quita si ya estaba) y deja la lista abierta para escoger otra
    var alternar = function (o) {
      var r = leer(entrada.value.split(',').slice(0, -1).join(',')), k = r.indexOf(o); // sin lo que se estaba escribiendo
      if (k === -1) { r.push(o); } else { r.splice(k, 1); }
      mostrar(r, true);
      pintarLista();
    };
    mostrar(oculto.value ? oculto.value.split(',').map(porValor).filter(Boolean) : [], false);
    if (sel.form) { sel.form.addEventListener('submit', confirmar, true); }

    entrada.addEventListener('focus', function () { if (entrada.value && !/,\s*$/.test(entrada.value)) { entrada.value += ', '; } pintarLista(); });
    entrada.addEventListener('input', pintarLista);
    entrada.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (lista.hidden) { pintarLista(); } else { marcar(Math.min(activo + 1, visibles.length - 1)); } }
      else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(Math.max(activo - 1, 0)); }
      else if (e.key === 'Enter') { if (!lista.hidden && activo >= 0 && visibles[activo]) { e.preventDefault(); alternar(visibles[activo]); } }
      else if (e.key === 'Escape') { if (!lista.hidden) { e.preventDefault(); e.stopPropagation(); cerrar(); } }
    });
    entrada.addEventListener('blur', function () { confirmar(); cerrar(); });
    abrirBtn.addEventListener('mousedown', function (e) { e.preventDefault(); if (lista.hidden) { entrada.focus(); } else { cerrar(); } });
  }

  /* =================================================================== operaciones (Sprint 2)
     Solo muestran el cálculo mientras se digita. El servidor recalcula todo al
     guardar (tarifa, totales, stock) e ignora lo que envíe el navegador (RN-GEN-01). */
  var entero = function (inp) { return inp ? parseInt(digitos(inp.value) || '0', 10) : 0; };
  var elegida = function (sel) { return sel && sel.selectedIndex >= 0 && sel.value !== '' ? sel.options[sel.selectedIndex] : null; };
  function iniciarOperacion(form) {
    var tipo = form.getAttribute('data-operacion');
    var cont = form.closest('[data-contenido]') || document;
    var cant = $('[data-cantidad]', form), unit = $('[data-unitario]', form), total = $('[data-total]', form);
    var prod = $('select[data-producto]', form), stockTxt = $('[data-stock-txt]', form);
    var calc = function () {};
    if (tipo === 'transaccion') {
      var valor = $('[data-valor-transaccion]', form), serv = $('[data-valor-servicio]', form);
      var alerta = $('[data-alerta-maximo]', form), tabla = $('[data-tarifa]', cont);
      var selTipo = $('select[name=tipo_id]', form), campoServ = $('[data-campo-servicio]', form);
      var etqServ = $('[data-etq-servicio]', form), ayudaServ = $('[data-regla-servicio]', form);
      var reglaPrevia = null;
      // Regla del tipo elegido: rangos (tabla), cero ($0), porcentaje (p. ej. giros 8 %) o manual (SOAT: lo digita el usuario)
      var aplicarRegla = function () {
        var o = elegida(selTipo), regla = o ? o.getAttribute('data-regla') || 'rangos' : 'rangos';
        var manual = regla === 'manual';
        if (regla !== reglaPrevia) {
          serv.readOnly = !manual;
          if (manual) { serv.removeAttribute('tabindex'); if (reglaPrevia !== null) { serv.value = '0'; } } else { serv.setAttribute('tabindex', '-1'); }
          if (campoServ) { campoServ.classList.toggle('campo-ro', !manual); campoServ.classList.toggle('campo-calc', !manual); }
          if (etqServ) { etqServ.textContent = manual ? 'Valor del servicio * (digitado)' : 'Valor del servicio (calculado)'; }
          reglaPrevia = regla;
        }
        if (ayudaServ) { ayudaServ.textContent = o ? o.getAttribute('data-regla-txt') : 'Según la tabla por rangos.'; }
        return { regla: regla, pct: o ? parseFloat(o.getAttribute('data-porcentaje')) || 0 : 0 };
      };
      calc = function () {
        var r = aplicarRegla();
        var v = entero(valor), fila = null, max = tabla ? v > parseInt(tabla.getAttribute('data-maximo'), 10) : false;
        if (tabla) {
          $$('tr[data-desde]', tabla).forEach(function (tr) {
            var si = v >= parseInt(tr.getAttribute('data-desde'), 10) && v <= parseInt(tr.getAttribute('data-hasta'), 10);
            tr.classList.toggle('activa', si && v > 0);
            if (si) { fila = tr; }
          });
        }
        if (alerta) { alerta.hidden = !max; }
        valor.closest('.campo').classList.toggle('con-error', max);
        if (tabla) { tabla.classList.toggle('inactiva', r.regla !== 'rangos'); }
        if (r.regla === 'manual') { return; }
        if (max) { serv.value = '—'; }
        else if (r.regla === 'cero') { serv.value = '0'; }
        else if (r.regla === 'porcentaje') { serv.value = miles(Math.floor((v * Math.round(r.pct * 100) + 5000) / 10000)); }
        else { serv.value = fila ? miles(fila.getAttribute('data-valor')) : '0'; }
      };
      valor.addEventListener('input', calc);
      if (selTipo) { selTipo.addEventListener('change', calc); }
    } else if (tipo === 'otro') {
      var radios = $$('input[name=servicio_id]', form);
      var campoUnit = unit ? unit.closest('.campo') : null, etqUnit = $('[data-etq-unitario]', form);
      var libre = false;
      // Servicios de tipo «Otro» (data-libre): el valor unitario lo digita el usuario y es obligatorio;
      // los de papelería usan el precio parametrizado (solo lectura). El total = cantidad × unitario.
      var aplicarLibre = function (inicial) {
        var r = radios.filter(function (x) { return x.checked; })[0];
        var nuevo = !!(r && r.getAttribute('data-libre') === '1');
        if (nuevo !== libre || inicial) {
          libre = nuevo;
          unit.readOnly = !libre;
          if (libre) { unit.removeAttribute('tabindex'); } else { unit.setAttribute('tabindex', '-1'); }
          if (campoUnit) { campoUnit.classList.toggle('campo-ro', !libre); campoUnit.classList.toggle('campo-calc', !libre); }
          if (etqUnit) { etqUnit.textContent = libre ? 'Valor unitario *' : 'Valor unitario'; }
        }
        if (!inicial && r) {
          unit.value = miles(parseInt(r.getAttribute('data-precio'), 10) || 0);
        }
      };
      calc = function () {
        var r = radios.filter(function (x) { return x.checked; })[0];
        var u = !r ? 0 : (libre ? entero(unit) : parseInt(r.getAttribute('data-precio'), 10));
        if (!libre) { unit.value = miles(u); }
        total.value = miles(u * entero(cant));
      };
      radios.forEach(function (r) { r.addEventListener('change', function () { aplicarLibre(false); calc(); }); });
      unit.addEventListener('input', calc);
      aplicarLibre(true);
    } else if (tipo === 'venta') {
      var val = $('[data-validacion-stock]', form);
      calc = function () {
        var o = elegida(prod), n = entero(cant);
        if (!o) { stockTxt.value = '—'; unit.value = '0'; total.value = '0'; val.hidden = true; return; }
        var st = parseInt(o.getAttribute('data-stock'), 10), pr = parseInt(o.getAttribute('data-precio'), 10);
        stockTxt.value = miles(st) + ' unidades';
        unit.value = miles(pr);
        total.value = miles(pr * n);
        val.hidden = n <= 0;
        if (n > st) {
          val.className = 'validacion-stock mal';
          val.textContent = 'Cantidad superior al stock. No se permite confirmar. Existencias disponibles: ' + miles(st) + '.';
        } else {
          val.className = 'validacion-stock bien';
          val.textContent = '✓ Existencias suficientes' + (st - n <= parseInt(o.getAttribute('data-minimo'), 10) ? ' · quedará en el mínimo o por debajo (alerta de reposición)' : '');
        }
      };
    } else if (tipo === 'entrada' || tipo === 'salida') {
      var tipoMov = $('[data-tipo-mov]', form), costo = $('[data-costo-entrada]', form), obsEtq = $('[data-etq-obs]', form);
      var ef = $('[data-efecto]', cont);
      calc = function (e) {
        var o = elegida(prod), n = entero(cant), om = elegida(tipoMov);
        var sentido = om ? parseInt(om.getAttribute('data-sentido'), 10) : (tipo === 'entrada' ? 1 : 0);
        var st = o ? parseInt(o.getAttribute('data-stock'), 10) : null;
        stockTxt.value = st === null ? '—' : miles(st) + ' unidades';
        if (costo && e && e.target === prod && o) { costo.value = miles(o.getAttribute('data-costo')); }
        if (costo && total) { total.value = miles(entero(costo) * n); }
        if (ef) {
          var nuevo = st === null || !sentido ? null : st + sentido * n, delta = $('[data-efecto-delta]', ef);
          $('[data-efecto-actual]', ef).textContent = st === null ? '—' : miles(st);
          delta.textContent = (sentido > 0 ? '+' : (sentido < 0 ? '−' : '±')) + miles(n);
          delta.className = sentido > 0 ? 't-verde' : (sentido < 0 ? 't-rojo' : '');
          $('[data-efecto-nuevo]', ef).textContent = nuevo === null ? '—' : (nuevo < 0 ? '−' + miles(-nuevo) : miles(nuevo));
          $('[data-efecto-nuevo]', ef).className = nuevo !== null && nuevo < 0 ? 't-rojo' : '';
          $('[data-efecto-negativo]', ef).hidden = !(nuevo !== null && nuevo < 0);
        }
        if (obsEtq && tipo === 'entrada') {
          obsEtq.textContent = om && om.getAttribute('data-obs') === '1' ? 'Observación (motivo) *' : 'Observación (proveedor, factura o novedad)';
        }
      };
      tipoMov.addEventListener('change', calc);
      if (costo) { costo.addEventListener('input', calc); }
    }
    if (prod) { prod.addEventListener('change', calc); }
    if (cant) { cant.addEventListener('input', calc); }
    form.addEventListener('reset', function () { setTimeout(calc, 0); });
    calc();
  }

  /* =================================================================== arqueo (Sprint 3)
     Total en vivo y semáforo: verde si META ≤ total ≤ META + TOLERANCIA (8.3).
     El servidor recalcula el total y el estado al guardar. */
  function iniciarArqueo(form) {
    var meta = parseInt(form.getAttribute('data-meta'), 10), tol = parseInt(form.getAttribute('data-tolerancia'), 10);
    var cifra = $('[data-arqueo-total]', form), estado = $('[data-arqueo-estado]', form);
    var alerta = $('[data-arqueo-alerta]', form), alertaTxt = $('[data-arqueo-alerta-txt]', form);
    var base = form.getAttribute('data-confirmar');
    var calc = function () {
      var t = 0;
      $$('[data-arqueo-valor]', form).forEach(function (i) { t += entero(i); });
      var ok = t >= meta && t <= meta + tol;
      cifra.textContent = '$' + miles(t);
      cifra.className = 'arqueo-cifra ' + (ok ? 't-verde' : 't-rojo');
      estado.textContent = ok ? '✓ Cuadrado' : 'Con diferencia';
      estado.className = 'arqueo-estado ' + (ok ? 't-verde' : 't-rojo');
      alerta.hidden = ok;
      if (!ok) {
        alertaTxt.textContent = t < meta ? 'Faltan $' + miles(meta - t) + ' para llegar a $' + miles(meta) + '.'
          : 'Sobran $' + miles(t - meta - tol) + ' por encima de $' + miles(meta + tol) + '.';
      }
      form.setAttribute('data-confirmar', base + '\n\nTotal: $' + miles(t) + ' · ' + (ok ? 'cuadrado' : 'CON DIFERENCIA'));
    };
    form.addEventListener('input', function (e) { if (e.target.hasAttribute('data-arqueo-valor')) { calc(); } });
    var agregar = $('[data-agregar-extra]', form);
    if (agregar) {
      agregar.addEventListener('click', function () {
        var filas = $$('tr[data-fila-extra]', form);
        if (filas.length >= 10) { avisar('aviso', 'Máximo 10 conceptos adicionales.'); return; }
        var nueva = filas[filas.length - 1].cloneNode(true), n = filas.length;
        $$('input', nueva).forEach(function (i) {
          i.value = '';
          i.name = i.name.replace(/extra\[\d+\]/, 'extra[' + n + ']');
          Object.keys(i.dataset).forEach(function (k) { if (/^ok/.test(k)) { delete i.dataset[k]; } });
        });
        $$('.error-campo, .campo-error', nueva).forEach(function (x) { x.remove(); });
        filas[filas.length - 1].parentNode.appendChild(nueva);
        iniciarCampos(nueva.parentNode);
        $('input', nueva).focus();
      });
    }
    calc();
  }

  /* =================================================================== campos */
  function iniciarCampos(ctx) {
    $$('[data-dinero]', ctx).forEach(function (inp) {
      if (!una(inp, 'Din')) { return; }
      var formatear = function () {
        var d = digitos(inp.value).replace(/^0+(?=\d)/, '').slice(0, 10);
        inp.value = d === '' ? '' : miles(d);
      };
      inp.addEventListener('input', formatear);
      inp.addEventListener('focus', function () { if (inp.value === '0') { inp.select(); } });
      formatear();
    });
    $$('[data-entero]', ctx).forEach(function (inp) {
      if (una(inp, 'Ent')) { inp.addEventListener('input', function () { inp.value = digitos(inp.value).slice(0, 7); }); }
    });
    $$('[data-mayus]', ctx).forEach(function (inp) {
      if (una(inp, 'May')) { inp.addEventListener('input', function () { inp.value = inp.value.toUpperCase().replace(/[^A-Z]/g, ''); }); }
    });
    $$('[data-minus]', ctx).forEach(function (inp) {
      if (una(inp, 'Min')) { inp.addEventListener('input', function () { inp.value = inp.value.toLowerCase().replace(/[^a-z0-9._-]/g, ''); }); }
    });
    $$('[data-contador]', ctx).forEach(function (inp) {
      var max = parseInt(inp.getAttribute('maxlength'), 10);
      if (!max || !una(inp, 'Con')) { return; }
      var c = document.createElement('small');
      c.className = 'contador';
      inp.insertAdjacentElement('afterend', c);
      var act = function () { c.textContent = inp.value.length + ' / ' + max; };
      inp.addEventListener('input', act);
      act();
    });
    // Servicios: el precio solo aplica a Papelería
    var radiosTipo = $$('[data-tipo-servicio]', ctx);
    var bloquePrecio = $('[data-precio-papeleria]', ctx);
    if (radiosTipo.length && bloquePrecio && una(bloquePrecio, 'Tip')) {
      var actTipo = function () {
        var sel = radiosTipo.filter(function (r) { return r.checked; })[0];
        bloquePrecio.hidden = !sel || sel.value === 'Billetera';
        // El precio solo es obligatorio en Papelería; en «Otro» es opcional (ciclo de pruebas 3, 22/12/2026)
        var oblig = $('[data-precio-obligatorio]', bloquePrecio), opc = $('[data-precio-opcional]', bloquePrecio);
        var opcional = !!sel && sel.value === 'Otro';
        if (oblig) { oblig.hidden = opcional; }
        if (opc) { opc.hidden = !opcional; }
      };
      radiosTipo.forEach(function (r) { r.addEventListener('change', actTipo); });
      actTipo();
    }
    // PYG: la descripción del gasto solo se habilita para «Otros»
    var concGasto = $('[data-concepto-gasto]', ctx), descOtros = $('[data-descripcion-otros]', ctx);
    if (concGasto && descOtros && una(concGasto, 'Gas')) {
      var actGasto = function () {
        var otros = concGasto.value === 'otros', inp = $('input', descOtros);
        descOtros.classList.toggle('campo-ro', !otros);
        inp.disabled = !otros;
        if (!otros) { inp.value = ''; }
      };
      concGasto.addEventListener('change', actGasto);
      actGasto();
    }
    // Productos: margen bruto en vivo
    var costo = $('[data-margen-costo]', ctx), precio = $('[data-margen-precio]', ctx), margen = $('[data-margen]', ctx);
    if (costo && precio && margen && una(margen, 'Mar')) {
      var calc = function () {
        var c = parseInt(digitos(costo.value) || '0', 10), p = parseInt(digitos(precio.value) || '0', 10);
        if (!p) { margen.hidden = true; return; }
        var m = p - c, v = $('[data-margen-valor]', margen);
        margen.hidden = false;
        v.textContent = (m < 0 ? '-$' : '$') + miles(Math.abs(m)) + ' (' + Math.round(m * 100 / p) + ' %)';
        v.className = m < 0 ? 't-rojo' : 't-verde';
      };
      costo.addEventListener('input', calc);
      precio.addEventListener('input', calc);
      calc();
    }
    $$('[data-ver-clave]', ctx).forEach(function (b) {
      if (!una(b, 'Ver')) { return; }
      b.addEventListener('click', function () {
        var inp = b.parentNode.querySelector('input'), ver = inp.type === 'password';
        var txt = ver ? 'Ocultar contraseña' : 'Mostrar contraseña';
        inp.type = ver ? 'text' : 'password';
        b.setAttribute('aria-label', txt);
        b.title = txt;
        b.classList.toggle('viendo', ver);
      });
    });
    // Parámetros de la contraseña: cada regla se marca al cumplirse, mientras se escribe
    $$('[data-reglas-clave]', ctx).forEach(function (ul) {
      if (!una(ul, 'Reg')) { return; }
      var f = ul.closest('form'), nueva = $('[data-clave-nueva]', f), confirma = $('[data-clave-confirma]', f);
      if (!nueva || !confirma) { return; }
      var revisar = function () {
        var v = nueva.value, ok = {
          largo: v.length >= parseInt(ul.getAttribute('data-minimo'), 10),
          mezcla: /[a-záéíóúñ]/.test(v) && /[A-ZÁÉÍÓÚÑ]/.test(v) && /[0-9]/.test(v)
            && (ul.getAttribute('data-simbolo') !== '1' || /[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9]/.test(v)),
          igual: v !== '' && v === confirma.value
        };
        $$('[data-regla]', ul).forEach(function (li) { li.classList.toggle('cumple', ok[li.getAttribute('data-regla')]); });
      };
      nueva.addEventListener('input', revisar);
      confirma.addEventListener('input', revisar);
      revisar();
    });
    $$('[data-medidor]', ctx).forEach(function (inp) {
      var barra = inp.closest('.campo').querySelector('[data-medidor-barra]');
      if (!barra || !una(inp, 'Med')) { return; }
      inp.addEventListener('input', function () {
        var v = inp.value, n = 0;
        if (v.length >= 10) { n++; }
        if (/[A-ZÁÉÍÓÚÑ]/.test(v) && /[a-záéíóúñ]/.test(v)) { n++; }
        if (/\d/.test(v)) { n++; }
        if (/[^A-Za-z0-9ÁÉÍÓÚÑáéíóúñ]/.test(v) || v.length >= 16) { n++; }
        barra.className = 'medidor' + (v ? ' n' + Math.max(1, n) : '');
      });
    });
    $$('[data-copiar]', ctx).forEach(function (b) {
      if (!una(b, 'Cop')) { return; }
      b.addEventListener('click', function () {
        var origen = b.parentNode.querySelector('[data-copiar-origen]');
        if (!origen || !navigator.clipboard) { return; }
        navigator.clipboard.writeText(origen.textContent.trim()).then(function () {
          var t = b.lastChild.textContent;
          b.lastChild.textContent = '¡Copiada!';
          setTimeout(function () { b.lastChild.textContent = t; }, 1800);
        });
      });
    });
    // Plataforma → tipos de transacción: solo se ofrecen los tipos que contienen la palabra clave
    // de la plataforma elegida (data-claves="PUNTORED, …"). El servidor valida igual.
    $$('select[data-filtrar]', ctx).forEach(function (plat) {
      if (!una(plat, 'Fil') || !plat.form) { return; }
      var destino = plat.form.elements[plat.getAttribute('data-filtrar')];
      if (!destino) { return; }
      var aplicar = function () {
        var op = plat.options[plat.selectedIndex];
        var claves = (op && op.getAttribute('data-claves') || '').split(',').map(function (c) { return normalizar(c.trim()); }).filter(Boolean);
        // Sin palabra clave (p. ej. «NO APLICA»): solo los tipos que no son de ninguna otra plataforma
        var todas = (plat.getAttribute('data-todas-claves') || '').split(',').map(function (c) { return normalizar(c.trim()); }).filter(Boolean);
        var tiene = function (o, lista) { return lista.some(function (c) { return normalizar(o.textContent).indexOf(c) !== -1; }); };
        Array.prototype.forEach.call(destino.options, function (o) {
          if (o.value === '' || !op || op.value === '') { o.disabled = false; return; }
          o.disabled = claves.length > 0 ? !tiene(o, claves) : tiene(o, todas);
        });
        if (destino.selectedIndex >= 0 && destino.options[destino.selectedIndex].disabled) {
          destino.value = '';
          destino.dispatchEvent(new Event('change', { bubbles: true }));
        }
        destino.dispatchEvent(new Event('autocompletar:refrescar'));
      };
      plat.addEventListener('change', aplicar);
      plat.form.addEventListener('reset', function () { setTimeout(aplicar, 0); });
      aplicar();
    });
    $$('select[data-autocompletar]', ctx).forEach(function (sel) {
      if (una(sel, 'Aut')) { if (sel.hasAttribute('data-varios')) { autocompletarVarios(sel); } else { autocompletar(sel); } }
    });
    $$('form[data-operacion]', ctx).forEach(function (f) { if (una(f, 'Ope')) { iniciarOperacion(f); } });
    $$('form[data-arqueo]', ctx).forEach(function (f) { if (una(f, 'Arq')) { iniciarArqueo(f); } });
    $$('[data-cerrar-aviso]', ctx).forEach(function (b) {
      if (una(b, 'Avi')) { b.addEventListener('click', function () { b.closest('.aviso').remove(); }); }
    });
    $$('[data-flash].aviso-exito, [data-flash].c-aviso-exito', ctx).forEach(function (a) {
      if (!una(a, 'Fla')) { return; }
      setTimeout(function () { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 450); }, 6000);
    });
  }

  /* =================================================================== listados por bloques
     Páginas 1–10 = bloque 0 (registros 1–100). Al llegar a la 11 se pide el
     bloque 1 (101–200). Mientras llega, los registros actuales siguen en
     pantalla y el paginador no se mueve. Máximo 6 bloques en memoria.
     Búsqueda: primero en lo cargado; si no está todo cargado, en la base de datos. */
  var normalizar = function (t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  function iniciarBloques(ctx) {
    $$('[data-bloques]', ctx).forEach(function (raiz) {
      if (!una(raiz, 'Blo')) { return; }
      var urlBase = raiz.getAttribute('data-url');
      var TAM = parseInt(raiz.getAttribute('data-tam'), 10);
      var POR = parseInt(raiz.getAttribute('data-por'), 10);
      // Cantidad por página escogida por el usuario (se recuerda en este navegador). Solo cambia
      // cuántas filas se pintan: los bloques de TAM registros se piden igual que antes.
      var OPCIONES = (raiz.getAttribute('data-opciones') || '').split(',').map(function (x) { return parseInt(x, 10); });
      var selPor = $('[data-bloques-por]', raiz);
      // La cantidad viene del servidor: la última que el usuario dejó en este módulo.
      var guardarPor = function (n) {
        var nombre = raiz.getAttribute('data-pref'), ruta = raiz.getAttribute('data-pref-ruta');
        if (!nombre || !ruta) { return; }
        var actual = (document.cookie.split('; ').filter(function (c) { return c.indexOf(nombre + '=') === 0; })[0] || '').slice(nombre.length + 1);
        var v = new URLSearchParams(decodeURIComponent(actual));
        v.set(ruta, String(n));
        var partes = [];
        v.forEach(function (val, k) { partes.push(encodeURIComponent(k) + '=' + encodeURIComponent(val)); });
        document.cookie = nombre + '=' + encodeURIComponent(partes.join('&')) + '; path=' + (raiz.getAttribute('data-pref-camino') || '/')
          + '; max-age=' + (365 * 86400) + '; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
      };
      if (selPor) { selPor.value = String(POR); }
      var COLS = parseInt(raiz.getAttribute('data-columnas'), 10);
      var vacio = raiz.getAttribute('data-vacio');
      var cuerpo = $('[data-bloques-cuerpo]', raiz);
      var info = $('[data-bloques-info]', raiz);
      var nav = $('[data-bloques-nav]', raiz);
      var plantilla = $('template[data-iconos]', raiz);
      var contenedor = raiz.closest('[data-modal-cuerpo]') || raiz.closest('[data-contenido]') || document;
      var buscador = $('[data-bloques-buscar]', contenedor);
      var enModal = !!raiz.closest('[data-modal-cuerpo]');
      var inicial = JSON.parse($('script[data-bloque-inicial]', raiz).textContent);

      var conjuntos = {};
      var crear = function (clave, q) { conjuntos[clave] = { q: q, total: null, bloques: {}, orden: [] }; return conjuntos[clave]; };
      var guardar = function (cj, b, filas) {
        if (!cj.bloques[b]) { cj.orden.push(b); }
        cj.bloques[b] = filas;
        while (cj.orden.length > 6) { delete cj.bloques[cj.orden.shift()]; }
      };
      var qInicial = buscador ? buscador.value.trim() : '';
      var actual = crear(qInicial ? 'q:' + qInicial : '', qInicial);
      actual.total = inicial.total;
      guardar(actual, 0, inicial.filas);
      var normal = qInicial ? crear('', '') : actual;
      var local = null, pagina = 1, pidiendo = null, pintada = false;

      var vaciar = function (el) { while (el.firstChild) { el.removeChild(el.firstChild); } };
      var icono = function (n) {
        var el = plantilla && plantilla.content.querySelector('[data-i="' + n + '"] svg');
        return el ? el.cloneNode(true) : document.createTextNode('·');
      };
      var celda = function (c) {
        var td = document.createElement('td'), span;
        switch (c.t) {
          case 'codigo': span = document.createElement('span'); span.className = 'codigo'; span.textContent = c.v; td.appendChild(span); break;
          case 'fuerte': span = document.createElement('strong'); span.textContent = c.v; td.appendChild(span); break;
          case 'num':
            td.className = 'num';
            if (c.b) { span = document.createElement('b'); span.textContent = c.v; if (c.c) { span.className = c.c; } td.appendChild(span); }
            else { td.textContent = c.v; }
            break;
          case 'chip': span = document.createElement('span'); span.className = 'chip chip-' + c.c; span.textContent = c.v; td.appendChild(span); break;
          case 'estado': span = document.createElement('span'); span.className = 'estado estado-' + (c.on ? 'on' : 'off'); span.textContent = c.v; td.appendChild(span); break;
          case 'acciones':
            td.className = 'acciones-col';
            (c.a || []).forEach(function (a) {
              var l = document.createElement('a');
              l.className = 'btn-ico'; l.href = a.u; l.title = a.l; l.setAttribute('aria-label', a.l);
              if (a.m) { l.setAttribute('data-modal', a.m); }
              l.appendChild(icono(a.i));
              td.appendChild(l);
            });
            break;
          default: td.textContent = c.v;
        }
        return td;
      };
      var filaMensaje = function (txt) {
        var tr = document.createElement('tr'), td = document.createElement('td');
        td.colSpan = COLS; td.className = 'vacio'; td.textContent = txt;
        tr.appendChild(td);
        return tr;
      };
      var pintar = function (filas) {
        var frag = document.createDocumentFragment();
        filas.forEach(function (f) {
          var tr = document.createElement('tr');
          if (f.c) { tr.className = f.c; }
          f.d.forEach(function (c) { tr.appendChild(celda(c)); });
          frag.appendChild(tr);
        });
        if (!filas.length) { frag.appendChild(filaMensaje(vacio)); }
        vaciar(cuerpo);
        cuerpo.appendChild(frag);
      };
      var boton = function (txt, p, deshab, etq) {
        var b = document.createElement('button');
        b.type = 'button'; b.textContent = txt;
        if (etq) { b.setAttribute('aria-label', etq); }
        if (p === pagina && !etq) { b.className = 'actual'; b.setAttribute('aria-current', 'page'); }
        if (deshab) { b.disabled = true; } else { b.addEventListener('click', function () { ir(p); }); }
        return b;
      };
      var puntos = function () { var s = document.createElement('span'); s.className = 'puntos'; s.textContent = '…'; return s; };
      var paginador = function (total, extra) {
        var paginas = Math.max(1, Math.ceil(total / POR));
        var desde = total ? (pagina - 1) * POR + 1 : 0, hasta = Math.min(total, pagina * POR);
        info.textContent = (total ? miles(desde) + '–' + miles(hasta) + ' de ' + miles(total) : '0 registros')
          + ' · página ' + miles(pagina) + ' de ' + miles(paginas) + (extra || '');
        vaciar(nav);
        nav.appendChild(boton('‹', pagina - 1, pagina <= 1, 'Página anterior'));
        var ini = Math.max(1, pagina - 2), fin = Math.min(paginas, pagina + 2);
        if (ini > 1) { nav.appendChild(boton('1', 1)); if (ini > 2) { nav.appendChild(puntos()); } }
        for (var i = ini; i <= fin; i++) { nav.appendChild(boton(miles(i), i)); }
        if (fin < paginas) { if (fin < paginas - 1) { nav.appendChild(puntos()); } nav.appendChild(boton(miles(paginas), paginas)); }
        nav.appendChild(boton('›', pagina + 1, pagina >= paginas, 'Página siguiente'));
      };
      var obtener = function (cj, b) {
        if (cj.bloques[b]) { return Promise.resolve(cj.bloques[b]); }
        var url = urlBase + '&bloque=' + b + (cj.q ? '&q=' + encodeURIComponent(cj.q) : '');
        var desde = b * TAM + 1;
        // Los registros actuales se quedan en pantalla (atenuados) hasta que llegue el bloque nuevo.
        raiz.classList.add('cargando');
        $$('button', nav).forEach(function (x) { x.disabled = true; });
        info.textContent = cj.q ? 'Buscando «' + cj.q + '» en la base de datos…'
          : 'Cargando registros ' + miles(desde) + '–' + miles(desde + TAM - 1) + '…';
        var p = fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) {
          var tipo = r.headers.get('Content-Type') || '';
          if (!r.ok || tipo.indexOf('application/json') !== 0) { throw new Error(r.ok ? 'sesion' : 'http'); }
          return r.json();
        }).then(function (d) {
          cj.total = d.total;
          guardar(cj, b, d.filas);
          return d.filas;
        });
        p.then(function () { raiz.classList.remove('cargando'); }, function () { raiz.classList.remove('cargando'); });
        return p;
      };
      var ir = function (p) {
        if (local) {
          var pags = Math.max(1, Math.ceil(local.length / POR));
          pagina = Math.min(Math.max(1, p), pags);
          pintar(local.slice((pagina - 1) * POR, pagina * POR));
          paginador(local.length, ' · coincidencias');
          return;
        }
        var cj = actual;
        var paginas = Math.max(1, Math.ceil((cj.total || 0) / POR));
        p = Math.min(Math.max(1, p), paginas);
        var ini = (p - 1) * POR, b = Math.floor(ini / TAM);
        // Con 15 o 30 por página, una página puede quedar entre dos bloques: se piden los dos.
        var b2 = Math.floor((Math.min(ini + POR, Math.max(cj.total || 0, 1)) - 1) / TAM);
        var token = pidiendo = {}, paginaPrevia = pagina, inicial = !pintada;
        obtener(cj, b).then(function (filas) {
          return b2 > b ? obtener(cj, b2).then(function (mas) { return filas.concat(mas); }) : filas;
        }).then(function (filas) {
          if (token !== pidiendo) { return; }
          var antes = nav.getBoundingClientRect().top; // el paginador no se mueve
          pagina = p; pintada = true;
          var off = ini - b * TAM;
          pintar(filas.slice(off, off + POR));
          paginador(cj.total, cj.q ? ' · resultado de la base de datos' : '');
          var despues = nav.getBoundingClientRect().top;
          // Solo al cambiar de página se deja quieto el paginador; al cargar la pantalla (entrar,
          // reordenar o refrescar) no se mueve el desplazamiento: la pantalla queda donde estaba.
          if (!inicial && antes !== despues && !enModal) { window.scrollBy(0, despues - antes); }
          var foco = $('button.actual', nav);
          if (foco && raiz.contains(document.activeElement)) { foco.focus({ preventScroll: true }); }
          if (cj === normal && !enModal) { try { history.replaceState(null, '', '#p=' + pagina); } catch (e) {} }
        }, function (err) {
          if (token !== pidiendo) { return; }
          pagina = paginaPrevia;
          paginador(cj.total, '');
          info.textContent = err.message === 'sesion'
            ? 'Su sesión expiró. Recargue la página para ingresar de nuevo.'
            : 'No se pudo cargar la página ' + miles(p) + '. Se mantienen los registros actuales; intente de nuevo.';
        });
      };
      var buscar = function (texto) {
        texto = texto.trim();
        local = null;
        if (!texto) { actual = normal; if (normal.total === null) { normal.total = TAM; } ir(1); return; }
        var n = normalizar(texto), encontrados = [], cargados = 0;
        normal.orden.forEach(function (b) {
          (normal.bloques[b] || []).forEach(function (f) {
            cargados++;
            if (normalizar(f.d.map(function (c) { return c.v || ''; }).join(' ')).indexOf(n) !== -1) { encontrados.push(f); }
          });
        });
        if (normal.total !== null && cargados >= normal.total) { local = encontrados; ir(1); return; }
        var clave = 'q:' + texto;
        actual = conjuntos[clave] || crear(clave, texto);
        if (actual.total === null) { actual.total = TAM; }
        ir(1);
      };
      if (buscador && una(buscador, 'Bus')) {
        var espera = null;
        buscador.addEventListener('input', function () {
          clearTimeout(espera);
          espera = setTimeout(function () { buscar(buscador.value); }, 300);
        });
        buscador.addEventListener('keydown', function (e) {
          if (e.key === 'Enter') { e.preventDefault(); clearTimeout(espera); buscar(buscador.value); }
        });
      }
      if (selPor) {
        selPor.addEventListener('change', function () {
          var nuevo = parseInt(selPor.value, 10);
          if (OPCIONES.indexOf(nuevo) === -1 || nuevo === POR) { return; }
          var primero = (pagina - 1) * POR; // se conserva el primer registro que se estaba viendo
          POR = nuevo;
          guardarPor(POR);
          ir(Math.floor(primero / POR) + 1);
        });
      }
      var h = /#p=(\d+)/.exec(location.hash);
      ir(h && !qInicial && !enModal ? parseInt(h[1], 10) : 1);
    });
  }

  /* Cifras de las tarjetas del panel: si una cifra grande no cabe junto al ícono,
     se reduce su tamaño hasta que quepa (mínimo 14 px), en cualquier ancho de pantalla. */
  function ajustarCifras(ctx) {
    $$('.kpi strong', ctx).forEach(function (s) {
      s.style.fontSize = '';
      var t = parseFloat(getComputedStyle(s).fontSize);
      while (s.scrollWidth > s.clientWidth && t > 14) {
        t -= 1;
        s.style.fontSize = t + 'px';
      }
    });
  }
  var esperaCifras = null;
  window.addEventListener('resize', function () {
    clearTimeout(esperaCifras);
    esperaCifras = setTimeout(function () { ajustarCifras(document); }, 120);
  });

  /* Paginador del servidor (usuarios, bitácora): al escoger otra cantidad por página se envía el filtro. */
  function iniciarPorPagina(ctx) {
    $$('select[data-auto-enviar]', ctx).forEach(function (sel) {
      if (!una(sel, 'Aut')) { return; }
      sel.addEventListener('change', function () { if (sel.form) { sel.form.submit(); } });
    });
  }

  /* Paramétrica de tipos de transacción: el porcentaje solo aplica a la regla «porcentaje». */
  function iniciarReglaCobro(ctx) {
    $$('form[data-regla-cobro]', ctx).forEach(function (form) {
      if (!una(form, 'Reg')) { return; }
      var campo = $('[data-solo-porcentaje]', form);
      var ver = function () {
        var r = $('input[name=regla]:checked', form);
        if (campo) { campo.hidden = !r || r.value !== 'porcentaje'; }
      };
      $$('input[name=regla]', form).forEach(function (x) { x.addEventListener('change', ver); });
      ver();
    });
  }

  function iniciar(ctx) {
    iniciarPorPagina(ctx);
    iniciarReglaCobro(ctx);
    iniciarCampos(ctx);
    iniciarBloques(ctx);
    ajustarCifras(ctx);
  }

  /* =================================================================== elementos fijos */
  var abrir = $('[data-abrir-menu]');
  if (abrir) {
    abrir.addEventListener('click', function () { document.body.classList.add('menu-abierto'); });
    $$('[data-cerrar-menu]').forEach(function (v) {
      v.addEventListener('click', function () { document.body.classList.remove('menu-abierto'); });
    });
  }
  var reloj = $('[data-reloj-txt]');
  if (reloj && window.Intl) {
    var fmt = new Intl.DateTimeFormat('es-CO', { timeZone: 'America/Bogota', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false });
    var tic = function () {
      var p = {};
      fmt.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
      reloj.textContent = p.day + '/' + p.month + '/' + p.year + ' · ' + p.hour + ':' + p.minute;
    };
    tic();
    setInterval(tic, 15000);
    var fmtSeg = new Intl.DateTimeFormat('es-CO', { timeZone: 'America/Bogota', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
    setInterval(function () {
      var campos = $$('[data-ahora]');
      if (!campos.length) { return; }
      var p = {};
      fmtSeg.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
      var t = p.day + '/' + p.month + '/' + p.year + ' ' + p.hour + ':' + p.minute + ':' + p.second;
      campos.forEach(function (c) { c.value = t; });
    }, 1000);
  }

  // Orden por columna: el clic en el encabezado vuelve a pedir la pantalla con ?o=&d= (lo ordena la
  // base de datos) y la refresca en el mismo lugar, conservando filtros y posición en pantalla.
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-ordenar]') : null;
    if (!a || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) { return; }
    e.preventDefault();
    if (ventana && ventana.contains(a)) { abrirEnVentana(a.href); return; }
    try { history.replaceState(null, '', a.href); } catch (er) { window.location.href = a.href; return; }
    refrescar();
  });

  // Búsqueda al escribir en los listados paginados por el servidor (tipos, conceptos, usuarios,
  // bitácora…): igual que en las tablas por bloques, la tabla se filtra mientras se escribe, sin
  // botón. Se piden los mismos filtros del formulario y se refresca el contenido en el mismo lugar.
  var esperaVivo = null, pedidoVivo = 0;
  function buscarVivo(inp) {
    var form = inp.form;
    if (!form) { return; }
    var u = new URL(form.getAttribute('action') || location.href, location.href), actual = new URL(location.href);
    new FormData(form).forEach(function (v, k) { if (typeof v === 'string' && v !== '') { u.searchParams.set(k, v); } });
    ['o', 'd'].forEach(function (k) { if (actual.searchParams.get(k)) { u.searchParams.set(k, actual.searchParams.get(k)); } });
    var pedido = inp.value, nombre = inp.name, token = ++pedidoVivo;
    try { history.replaceState(null, '', u.toString()); } catch (e) { return; }
    refrescar().then(function () {
      if (token !== pedidoVivo) { return; }
      var nuevo = document.querySelector('input[data-buscar-vivo][name="' + nombre + '"]');
      if (!nuevo) { return; }
      nuevo.value = inp.value; // lo que se siguió escribiendo mientras llegaba la respuesta
      nuevo.focus({ preventScroll: true });
      try { nuevo.setSelectionRange(nuevo.value.length, nuevo.value.length); } catch (e) {}
      if (inp.value !== pedido) { buscarVivo(nuevo); }
    });
  }
  document.addEventListener('input', function (e) {
    var inp = e.target.closest ? e.target.closest('input[data-buscar-vivo]') : null;
    if (!inp) { return; }
    clearTimeout(esperaVivo);
    esperaVivo = setTimeout(function () { buscarVivo(inp); }, 350);
  });

  // Excel: el botón lleva los filtros y el orden; aquí se agrega lo escrito en el buscador de la tabla.
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-excel]') : null;
    if (!a || e.button !== 0) { return; }
    var buscador = $('[data-bloques-buscar], input[data-buscar-vivo]');
    if (!buscador || !buscador.name) { return; }
    var u = new URL(a.href, location.href);
    if (buscador.value.trim() !== '') { u.searchParams.set(buscador.name, buscador.value.trim()); } else { u.searchParams.delete(buscador.name); }
    a.href = u.toString();
  });

  // Al entrar a un módulo la pantalla empieza siempre arriba: el navegador no restaura el
  // desplazamiento anterior (al volver o recargar). Guardar en la ventana emergente sí
  // conserva la posición, porque solo se refresca el contenido.
  try { if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; } } catch (e) {}
  window.scrollTo(0, 0);

  iniciar(document);
})();
