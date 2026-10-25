/**
 * GT Addon — Editor de Traducciones (Frontend)
 * Solo carga para administradores logueados.
 *
 * Mejoras incluidas:
 * - Detección automática del idioma activo en tiempo real (#3)
 * - Selector de idioma en el popup (#2)
 * - Resaltado de traducciones existentes al activar el modo (#1)
 */
(function () {
    'use strict';

    const settings = window.gtAddonEditorSettings || {};
    const ajaxUrl = settings.ajaxUrl || '';
    const nonce = settings.nonce || '';
    const editorUiDismissed = settings.editorUiDismissed === true || settings.editorUiDismissed === 1 || settings.editorUiDismissed === '1';

    const i18n = Object.assign({
        translation_mode_on: '✏️ Translation Mode ON',
        translation_mode: '✏️ Translation Mode',
        fallback_guide_title: 'How to use Translation Mode',
        fallback_step_language: 'Choose the target language in GTranslate.',
        fallback_step_mode: 'Turn Translation Mode on.',
        fallback_step_translate: 'Select text and add your custom translation.',
        fallback_step_finish: 'Press Translation Mode again when you finish editing.',
        fallback_step_existing: 'When you return to Translation Mode, existing custom translations will appear underlined.',
        fallback_button_location: 'Use the floating Translation Mode button in the lower-right corner.',
        fallback_close: 'Close instructions',
        fallback_dismiss: 'Hide Translation Mode controls',
        editor_ui_dialog_title: 'Hide the Translation Mode controls?',
        editor_ui_dialog_description: 'The quick-start guide and floating button will be hidden. Translation Mode will still be available from the WordPress admin bar.',
        editor_ui_dialog_restore: 'You can show them again at any time from WordPress Dashboard → GTranslate Visual Addon → Frontend editor controls.',
        editor_ui_dialog_remember: 'Remember my decision and hide both the guide and floating button on future pages.',
        editor_ui_dialog_hide: 'Hide controls',
        editor_ui_dialog_error: 'Your preference could not be saved. Please try again.',
        custom_translation: 'Custom translation',
        selected_fragments: 'selected fragments',
        already_customized: '✓ Already customized: "',
        gtranslate_text: 'GTranslate Text',
        your_translation: 'Your translation',
        your_translation_ph: 'Your translation...',
        close: 'Close',
        cancel: 'Cancel',
        save: '💾 Save',
        limit_reached_free: 'You have reached the language limit of the free version. New language translations cannot be saved.',
        saving: '⏳ Saving...',
        limit_reached: 'Limit reached',
        saved: '✓ Saved',
        partial: '⚠ Partial',
        network_error: '✖ Network error',
        language_unknown: 'The active language could not be determined. Choose a language and select the text again.',
        language_changed: 'The language changed after you opened the editor. Select the text again before saving.',
        modal_title: 'You have unleashed its full potential!',
        modal_desc1: 'You have reached the 10 translations limit of the free version.',
        modal_pro_unlocks: 'The Pro version unlocks:',
        modal_feat1: '✨ Unlimited visual translations',
        modal_feat2: '✨ Multiple simultaneous languages',
        modal_feat3: '✨ Meta Titles and OpenGraph SEO translation',
        modal_feat4: '✨ Custom CSS Selectors (Ideal for Sliders and Elementor)',
        modal_feat5: '✨ Mass import (CSV)',
        modal_btn: 'Get GT Addon Pro'
    }, settings.i18n || {});

    // Mapa completo código → nombre, pasado desde PHP via wp_localize_script
    // Ordenado alfabéticamente por nombre para el selector
    const langMap = (function () {
        const raw = settings.languages || {};
        return Object.keys(raw)
            .map(function (code) { return { code: code, name: raw[code] }; })
            .sort(function (a, b) { return a.name.localeCompare(b.name); });
    })();

    // ---- Estado ----
    let modoActivo = false;
    let popupEl = null;
    let badgeEl = null;
    let fallbackUiEl = null;
    let fallbackControlsEl = null;
    let fallbackButtonEl = null;
    let fallbackDismissEl = null;
    let fallbackConfirmationEl = null;
    let fallbackGuideEl = null;
    let fallbackArrowEl = null;
    let fallbackArrowOutlineEl = null;
    let fallbackArrowPathEl = null;
    let editorInitialized = false;
    let adminBarControlVisible = false;
    let langActual = gtAddonResolveCurrentLang();
    let popupLang = null;

    // ====================================================
    // DEBUG HELPER — envia log al backend si debug ON
    // ====================================================
    const debugEnabled = !!(settings.debugEnabled);
    const debugNonce = settings.debugNonce || '';

    function gtDebug(level, module, message, data) {
        if (!debugEnabled) return;
        var body = new URLSearchParams({
            action: 'gt_addon_debug_log',
            nonce: debugNonce,
            level: level,
            module: module,
            message: message,
            data: data !== undefined ? JSON.stringify(data) : ''
        });
        fetch(settings.ajaxUrl || '', { method: 'POST', body: body }).catch(function () { });
    }

    // ====================================================
    // #3 — IDIOMA ACTIVO: HTML primero, cookie antigua como respaldo
    // ====================================================
    function gtAddonNormalizeLang(value) {
        if (typeof value !== 'string') return null;
        const normalized = value.trim().replace(/_/g, '-').toLowerCase();
        if (!/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/.test(normalized)) return null;
        const codes = Object.keys(settings.languages || {});
        const exact = codes.find(function (code) { return code.toLowerCase() === normalized; });
        if (exact) return exact;
        // GTranslate uses legacy Google codes; keep the stored PHP language keys.
        const aliases = { tl: 'fil', iw: 'he', jw: 'jv' };
        const rawBase = normalized.split('-')[0];
        const base = aliases[rawBase] || rawBase;
        return codes.find(function (code) { return code.toLowerCase() === base; }) || null;
    }

    function gtAddonReadHtmlLang() {
        return gtAddonNormalizeLang(document.documentElement && document.documentElement.lang);
    }

    function gtAddonReadLegacyCookieLang() {
        try {
            const match = document.cookie.match(/(?:^|;\s*)googtrans=([^;]+)/);
            if (match) {
                const parts = decodeURIComponent(match[1]).split('/');
                if (parts.length === 3 && parts[0] === '' && parts[1]) {
                    return gtAddonNormalizeLang(parts[2]);
                }
            }
        } catch (e) { /* silencioso */ }
        return null;
    }

    function gtAddonResolveCurrentLang() {
        return gtAddonReadHtmlLang() || gtAddonReadLegacyCookieLang();
    }

    function actualizarLang() {
        langActual = gtAddonResolveCurrentLang();
        // Actualizar badge si está visible
        const badgeLang = document.querySelector('#gt-editor-badge .gt-badge-lang');
        if (badgeLang) badgeLang.textContent = langActual || '—';
    }

    // ====================================================
    // INICIALIZACIÓN al cargar el DOM
    // ====================================================
    function initEditor() {
        if (editorInitialized) return;
        editorInitialized = true;

        crearBadge();
        crearPopup();
        if (!editorUiDismissed) {
            crearFallbackUi();
        }
        hookearBotonAdminBar();
        hookearBotonExportTextos();

        // Fase de captura (true) para interceptar el evento antes que Elementor/temas
        document.addEventListener('mouseup', onMouseUp, true);
        document.addEventListener('touchend', onMouseUp, true);

        // Prevenir que otros scripts bloqueen el mousedown e impidan seleccionar
        document.addEventListener('mousedown', protegerSeleccion, true);
        document.addEventListener('touchstart', protegerSeleccion, { capture: true, passive: false });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && fallbackConfirmationEl) {
                cerrarConfirmacionFallback(true);
                return;
            }
            if (e.key === 'Escape') cerrarPopup();
        });
        window.addEventListener('resize', sincronizarControlAlternativo);

        // Vigilar el idioma activo (GTranslate puede cambiarlo sin recargar).
        setInterval(actualizarLang, 1000);

        gtDebug('INFO', 'init', 'Editor cargado', {
            debugEnabled: debugEnabled,
            langActual: langActual,
            cookie: document.cookie,
            translations_keys: window.gtAddonSettings
                ? Object.keys(window.gtAddonSettings.translations || {})
                : 'gtAddonSettings no disponible'
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEditor, { once: true });
    } else {
        initEditor();
    }

    // ====================================================
    // HOOK AL BOTÓN DE LA ADMIN BAR (toggle modo edición)
    // ====================================================
    function hookearBotonAdminBar() {
        let attempts = 0;

        function bind() {
            const btn = document.getElementById('wp-admin-bar-gt-addon-editor');
            if (btn && !btn.dataset.gtAddonBound) {
                btn.dataset.gtAddonBound = '1';
                gtDebug('INFO', 'adminbar', 'Botón admin bar encontrado, listener registrado');
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    gtDebug('INFO', 'adminbar', 'Click en botón toggle', { modoAntes: modoActivo });
                    toggleModo();
                });
            }

            sincronizarControlAlternativo();
            attempts++;
            return !!btn || attempts >= 10;
        }

        if (bind()) return;
        const check = setInterval(function () {
            if (bind()) clearInterval(check);
        }, 200);
    }

    // ====================================================
    // HOOK AL BOTÓN DE EXPORTAR TEXTOS
    // ====================================================
    function hookearBotonExportTextos() {
        let attempts = 0;
        const check = setInterval(function () {
            const btn = document.getElementById('wp-admin-bar-gt-addon-export-texts');
            if (btn) {
                clearInterval(check);
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    const textos = capturarTextosDelDom();
                    exportarCSV(textos);
                });
            }
            attempts++;
            if (attempts >= 10) clearInterval(check);
        }, 200);
    }

    // ====================================================
    // CAPTURA DE TEXTOS DEL DOM (para exportar CSV)
    // ====================================================
    function capturarTextosDelDom() {
        var vistos = {};
        var resultado = [];

        // Selector único con todos los contenedores a excluir
        var EXCLUIR = [
            '#gt-editor-popup',
            '#gt-editor-badge',
            '#gt-editor-fallback-ui',
            '#wpadminbar',
            '.skiptranslate',      // widget de GTranslate (selector de idioma + feedback)
            '.notranslate',        // zonas marcadas como no traducibles
            '[id*="goog"]',        // cualquier elemento GTranslate por ID
            '[class*="goog-"]',    // cualquier elemento GTranslate por clase
            '[data-notr]',         // convención custom de no-traducir
        ].join(',');

        // Helper: recorre ancestros comprobando display/visibility (max 10 niveles)
        function estaOculto(el) {
            var nivel = 0;
            while (el && el.tagName && nivel < 10) {
                var st = window.getComputedStyle(el);
                if (st.display === 'none' || st.visibility === 'hidden') return true;
                el = el.parentElement;
                nivel++;
            }
            return false;
        }

        var walker = document.createTreeWalker(
            document.body,
            NodeFilter.SHOW_TEXT,
            {
                acceptNode: function (node) {
                    var parent = node.parentNode;
                    if (!parent || !parent.tagName) return NodeFilter.FILTER_REJECT;

                    var tag = parent.tagName.toUpperCase();
                    if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'TEXTAREA') {
                        return NodeFilter.FILTER_REJECT;
                    }

                    // Excluir por contexto DOM
                    if (parent.closest && parent.closest(EXCLUIR)) {
                        return NodeFilter.FILTER_REJECT;
                    }

                    // Excluir si el elemento o algún padre está oculto
                    if (estaOculto(parent)) return NodeFilter.FILTER_REJECT;

                    return NodeFilter.FILTER_ACCEPT;
                }
            },
            false
        );

        var nodo;
        while ((nodo = walker.nextNode())) {
            var texto = nodo.nodeValue.replace(/\s+/g, ' ').trim();

            // --- Filtros de calidad ---
            if (texto.length < 3) continue;              // muy corto
            if (/^[\d\s\W]+$/.test(texto)) continue;     // solo números/símbolos
            if (vistos[texto]) continue;                  // duplicado

            // Exigir al menos 2 palabras O ≥15 chars para excluir nombres de idioma sueltos
            // (ej: "Albanés", "Búlgaro") pero conservar frases cortas reales ("Contact", "Blog")
            var palabras = texto.split(/\s+/).filter(Boolean);
            if (palabras.length < 2 && texto.length < 15) continue;

            vistos[texto] = true;
            resultado.push(texto);
        }

        return resultado.sort();
    }

    // ====================================================
    // EXPORTAR CSV (UTF-8 BOM para compatibilidad Excel)
    // ====================================================
    function exportarCSV(textos) {
        var lang = gtAddonResolveCurrentLang();
        if (!lang) {
            alert(i18n.language_unknown);
            return;
        }
        var BOM = '\uFEFF';
        var encabezado = 'Texto original (GTranslate),Mi traducción\n';
        var filas = textos.map(function (t) {
            // Escapar comillas dobles dentro del texto
            var escaped = t.replace(/"/g, '""');
            return '"' + escaped + '",""';
        }).join('\n');

        var contenido = BOM + encabezado + filas;
        var blob = new Blob([contenido], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', 'textos-para-traducir-' + lang + '.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    // ====================================================
    // ACTIVAR / DESACTIVAR MODO TRADUCCIÓN
    // ====================================================
    function toggleModo() {
        modoActivo = !modoActivo;
        gtDebug('INFO', 'toggle', 'toggleModo() ejecutado', { modoActivo: modoActivo, langActual: langActual });
        document.body.classList.toggle('gt-editor-active', modoActivo);

        if (badgeEl) badgeEl.classList.toggle('visible', modoActivo && adminBarControlVisible);

        if (fallbackButtonEl) {
            fallbackButtonEl.textContent = modoActivo ? i18n.translation_mode_on : i18n.translation_mode;
            fallbackButtonEl.classList.toggle('active', modoActivo);
            fallbackButtonEl.setAttribute('aria-pressed', modoActivo ? 'true' : 'false');
        }

        // Actualizar texto del botón en la admin bar
        const label = document.querySelector('#wp-admin-bar-gt-addon-editor .ab-item');
        if (label) {
            label.textContent = modoActivo ? i18n.translation_mode_on : i18n.translation_mode;
        }

        if (modoActivo) {
            actualizarLang();
            document.addEventListener('click', bloquearNavegacion, true);
            // #1 — Resaltar traducciones existentes
            resaltarTraduccionesExistentes();
        } else {
            document.removeEventListener('click', bloquearNavegacion, true);
            gtDebug('INFO', 'toggle', 'removeEventListener bloquearNavegacion llamado');
            // #1 — Quitar resaltados
            quitarResaltados();
            cerrarPopup();
        }
    }

    // ====================================================
    // BLOQUEAR CLICS EN LINKS Y BOTONES (fase de captura)
    // ====================================================
    function bloquearNavegacion(e) {
        if (popupEl && popupEl.contains(e.target)) return;
        // BUG FIX: excluir el botón de toggle de la admin bar y el modal pro
        if (e.target.closest('#wp-admin-bar-gt-addon-editor') || e.target.closest('#gt-addon-pro-modal') || e.target.closest('#gt-editor-fallback-ui')) {
            gtDebug('DEBUG', 'bloquear', 'Click en admin bar o modal excluido (correcto)', { target: e.target.outerHTML });
            return;
        }
        const interactivo = e.target.closest('a, button, [type="submit"], [type="button"], [role="button"]');
        if (interactivo) {
            gtDebug('WARN', 'bloquear', 'Click BLOQUEADO en elemento interactivo', { target: interactivo.outerHTML.substring(0, 120) });
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }

    // ====================================================
    // PROTEGER MOUSE DOWN (EVITAR QUE ELEMENTOR CANCELE LA SELECCIÓN)
    // ====================================================
    function protegerSeleccion(e) {
        if (!modoActivo) return;
        if (popupEl && popupEl.contains(e.target)) return;
        if (e.target.closest('#wpadminbar')) return; // ignorar barra de admin
        if (e.target.closest('#gt-editor-fallback-ui')) return;

        // Detener la propagación en fase de captura.
        // Elementor y muchos sliders interceptan mousedown/touchstart y llaman a preventDefault()
        // para habilitar el arrastre o animaciones, lo cual destruye la habilidad nativa del
        // navegador de "sombrear" o seleccionar el texto. Al frenar la propagación aquí,
        // aseguramos que el navegador haga lo suyo sin problemas.
        // NOTA: NO llamamos a preventDefault(), solo stopPropagation().
        e.stopPropagation();
    }

    // ====================================================
    // #1 — RESALTADO DE TRADUCCIONES EXISTENTES (optimizado)
    // ====================================================
    function resaltarTraduccionesExistentes() {
        actualizarLang();
        const traducciones = window.gtAddonSettings && window.gtAddonSettings.translations
            ? (window.gtAddonSettings.translations[langActual] || {})
            : {};

        const claves = Object.keys(traducciones);
        gtDebug('INFO', 'resaltar', 'resaltarTraduccionesExistentes iniciado', {
            langActual: langActual,
            totalClaves: claves.length,
            claves: claves.slice(0, 10),
            gtAddonSettingsOK: !!(window.gtAddonSettings)
        });
        if (!claves.length) {
            gtDebug('WARN', 'resaltar', 'Sin claves para resaltar - retornando temprano');
            return;
        }

        // BUG FIX: resaltar los VALORES (texto que GTranslate muestra en pantalla)
        const valoresUnicos = {};
        claves.forEach(function (k) {
            if (traducciones[k]) valoresUnicos[traducciones[k]] = k;
        });
        const clavesParaResaltar = Object.keys(valoresUnicos);
        gtDebug('INFO', 'resaltar', 'Valores para resaltar en DOM (texto traducido visible)', {
            valores: clavesParaResaltar.slice(0, 10)
        });
        if (!clavesParaResaltar.length) {
            gtDebug('WARN', 'resaltar', 'Sin valores para resaltar');
            return;
        }

        // Optimización #1: un solo RegExp con todos los VALORES traducidos
        const regexStr = clavesParaResaltar.map(function (k) { return escapeRegex(k); }).join('|');
        const regex = new RegExp('(' + regexStr + ')', 'g');

        const walker = document.createTreeWalker(
            document.body,
            NodeFilter.SHOW_TEXT,
            {
                acceptNode: function (node) {
                    const parent = node.parentNode;
                    if (!parent) return NodeFilter.FILTER_REJECT;
                    const tag = parent.tagName && parent.tagName.toUpperCase();
                    if (tag === 'SCRIPT' || tag === 'STYLE') return NodeFilter.FILTER_REJECT;
                    if (parent.closest && (
                        parent.closest('#gt-editor-popup') ||
                        parent.closest('#gt-editor-badge') ||
                        parent.closest('#gt-editor-fallback-ui') ||
                        parent.closest('mark.gt-addon-translated')
                    )) { return NodeFilter.FILTER_REJECT; }
                    return NodeFilter.FILTER_ACCEPT;
                }
            },
            false
        );

        // Optimización #2: recopilar nodos ANTES de tocar el DOM
        // (modificar el DOM con el walker activo puede invalidarlo)
        const mutaciones = [];
        let nodo;
        while ((nodo = walker.nextNode())) {
            const texto = nodo.nodeValue;
            // Optimización #3: skip rápido de nodos vacíos
            if (!texto.trim()) continue;
            if (!regex.test(texto)) { regex.lastIndex = 0; continue; }
            regex.lastIndex = 0;
            mutaciones.push(nodo);
        }

        if (!mutaciones.length) return;

        // Optimización #2: aplicar todas las mutaciones en un solo frame (cero reflows intermedios)
        requestAnimationFrame(function () {
            mutaciones.forEach(function (nodo) {
                try {
                    const parent = nodo.parentNode;
                    if (!parent) return;

                    // split() con un grupo de captura devuelve los matches intercalados:
                    // 'Hello world' con /(world)/ → ['Hello ', 'world', '']
                    const partes = nodo.nodeValue.split(regex);
                    if (partes.length <= 1) return;

                    // DocumentFragment: una sola inserción en el DOM por nodo
                    const frag = document.createDocumentFragment();
                    partes.forEach(function (parte, i) {
                        if (!parte) return;
                        if (i % 2 === 1) {
                            // Índices impares = grupos de captura = valores matched
                            const mark = document.createElement('mark');
                            mark.className = 'gt-addon-translated';
                            // Guardamos tanto el valor visible como la clave original
                            mark.setAttribute('data-gt-original', valoresUnicos[parte] || parte);
                            mark.setAttribute('data-gt-valor', parte);
                            mark.textContent = parte;
                            frag.appendChild(mark);
                        } else {
                            frag.appendChild(document.createTextNode(parte));
                        }
                    });

                    parent.replaceChild(frag, nodo);
                } catch (e) { /* DOM no modificable, ignorar */ }
            });
        });
    }

    // Escapa caracteres especiales de RegExp
    function escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }


    function quitarResaltados() {
        document.querySelectorAll('mark.gt-addon-translated').forEach(function (mark) {
            const parent = mark.parentNode;
            if (!parent) return;
            // Reemplazar el <mark> con su contenido de texto
            const texto = document.createTextNode(mark.textContent);
            parent.replaceChild(texto, mark);
            parent.normalize(); // fusionar text nodes adyacentes
        });
    }

    // ====================================================
    // CAPTURA DE SELECCIÓN (mouseup)
    // ====================================================
    function onMouseUp(e) {
        if (!modoActivo) return;
        if (popupEl && popupEl.contains(e.target)) return;
        actualizarLang();

        const selection = window.getSelection();
        if (!selection || selection.isCollapsed || selection.rangeCount === 0) return;

        let range = selection.getRangeAt(0);
        let textoSeleccionado = selection.toString();
        if (!textoSeleccionado || !textoSeleccionado.trim()) return;

        // Una marca representa una traduccion guardada completa. Si la seleccion
        // toca una sola marca, editar siempre su clave canonica y seleccionar todo.
        const marcasTocadas = Array.prototype.filter.call(
            document.querySelectorAll('mark.gt-addon-translated[data-gt-original]'),
            function (mark) {
                try { return range.intersectsNode(mark); } catch (err) { return false; }
            }
        );

        if (marcasTocadas.length === 1) {
            const mark = marcasTocadas[0];
            const original = normalizar(mark.getAttribute('data-gt-original') || '');
            const traducciones = window.gtAddonSettings && window.gtAddonSettings.translations
                ? (window.gtAddonSettings.translations[langActual] || {})
                : {};
            const existente = traducciones[original] || normalizar(mark.textContent || '');

            if (original && existente) {
                range = document.createRange();
                range.selectNodeContents(mark);
                selection.removeAllRanges();
                selection.addRange(range);

                gtDebug('INFO', 'editor-selection', 'Reedicion de traduccion existente', {
                    original: original,
                    existente: existente
                });

                mostrarPopup([{
                    original: original,
                    existente: existente,
                    node: mark,
                    start: 0,
                    end: existente.length,
                    isBlock: false,
                    isExistingMark: true
                }], mark.getBoundingClientRect());
                return;
            }
        }

        // Limpiar ruido
        textoSeleccionado = normalizar(textoSeleccionado);
        gtDebug('INFO', 'editor-selection', 'Texto seleccionado por el usuario', { textoSeleccionado });

        // Nodos iniciales de la selección
        let node = range.commonAncestorContainer;
        if (node.nodeType === Node.TEXT_NODE) {
            node = node.parentNode;
        }

        // ======================================================================
        // BUG FIX CORE: GTranslate anida textos en `<font><font>Texto</font></font>`
        // Si el usuario selecciona una palabra ahí adentro, no va a matchear con
        // la clave completa del diccionario (que suele ser el párrafo o título entero).
        // 
        // ESTRATEGIA: Subir en el DOM hasta encontrar el "Contenedor Lógico" real
        // (como un H1, H2, P, LI, o un DIV/SPAN que no sea puramente de GTranslate).
        // ======================================================================
        let containerLogico = node;
        while (containerLogico && containerLogico !== document.body) {
            const tag = containerLogico.tagName ? containerLogico.tagName.toUpperCase() : '';

            // Si es un <font> introducido por GTranslate, o un <mark> nuestro, subir.
            if (tag === 'FONT' || tag === 'MARK') {
                containerLogico = containerLogico.parentNode;
                continue;
            }

            // Si es una etiqueta semántica estructural, llegamos al tope lógico.
            if (['P', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'LI', 'A', 'BUTTON', 'LABEL'].indexOf(tag) !== -1) {
                break;
            }

            // Si es un SPAN o DIV, ver si es parte estructural del theme (suele tener clases 
            // no relacionadas con GTranslate).
            if ((tag === 'SPAN' || tag === 'DIV')) {
                // Elementor title wrappers, etc.
                if (containerLogico.className && typeof containerLogico.className === 'string' &&
                    (containerLogico.className.indexOf('elementor-') !== -1 ||
                        containerLogico.className.indexOf('title') !== -1 ||
                        containerLogico.className.indexOf('text') !== -1)) {
                    break;
                }
            }

            // Si no sabemos qué es, subimos por las dudas si el texto no matchea.
            containerLogico = containerLogico.parentNode;
        }

        if (!containerLogico || containerLogico === document.body) {
            containerLogico = node; // Fallback al nodo original si no encontramos nada útil
        }

        gtDebug('INFO', 'editor-selection', 'Contenedor Lógico detectado', {
            tag: containerLogico.tagName,
            clase: containerLogico.className,
            textoCompleto: normalizar(containerLogico.textContent)
        });

        const fragmentos = capturarFragmentosLogicos(containerLogico, textoSeleccionado, node);

        if (fragmentos.length === 0) {
            gtDebug('WARN', 'editor-selection', 'No se pudieron capturar fragmentos válidos del DOM para la selección', { texto: textoSeleccionado });
            return;
        }

        const rect = range.getBoundingClientRect();
        mostrarPopup(fragmentos, rect);
    }

    // ====================================================
    // CAPTURA BASADA EN CONTENEDOR LOGICO
    // ====================================================
    function capturarFragmentosLogicos(containerLogico, textoSeleccionadoUsuario, nodoOriginal) {
        // En lugar de iterar nodo por nodo con un Range (que se rompe con los múltiples <font>),
        // tomamos el texto COMPLETO del contenedor lógico. 
        // Esto asume que GTranslate tradujo el bloque entero como una sola clave.
        let textoCompleto = containerLogico.textContent || '';
        textoCompleto = normalizar(textoCompleto);

        if (!textoCompleto) return [];

        const fragmentos = [];

        const traducciones = window.gtAddonSettings && window.gtAddonSettings.translations
            ? (window.gtAddonSettings.translations[langActual] || {})
            : {};

        // 1. Intentar hacer match del bloque COMPLETO.
        let matchEncontrado = false;
        let claveOriginal = textoCompleto;
        let existente = traducciones[textoCompleto] || '';

        // Busqueda inversa
        if (!existente) {
            const entradaInversa = Object.keys(traducciones).find(function (k) {
                return normalizar(traducciones[k]) === textoCompleto;
            });
            if (entradaInversa) {
                claveOriginal = entradaInversa;
                existente = textoCompleto;
                matchEncontrado = true;
            }
        } else {
            matchEncontrado = true;
        }

        // 2. Si el bloque completo matchea (sea directo o inverso), 
        // O si simplemente vamos a forzar una nueva traducción para todo el bloque:
        // devolvemos un único fragmento apuntando a este contenedor.

        // Si no matcheó el contenedor completo, es posible que el usuario haya agarrado una palabra suelta 
        // que sí está mapeada suelta, probemos con la selección literal exacta como plan B.
        if (!matchEncontrado && traducciones[textoSeleccionadoUsuario]) {
            claveOriginal = textoSeleccionadoUsuario;
            existente = traducciones[textoSeleccionadoUsuario];
            // El nodo a modificar será el específico que clickeó, no el contnedor padre entero
            fragmentos.push({
                original: claveOriginal,
                existente: existente,
                node: nodoOriginal.nodeType === Node.TEXT_NODE ? nodoOriginal : nodoOriginal.firstChild || nodoOriginal,
                start: 0,
                end: textoSeleccionadoUsuario.length,
                isBlock: false
            });
            return fragmentos;
        }

        const entradaInversaLiteral = Object.keys(traducciones).find(function (k) {
            return normalizar(traducciones[k]) === textoSeleccionadoUsuario;
        });
        if (!matchEncontrado && entradaInversaLiteral) {
            claveOriginal = entradaInversaLiteral;
            existente = textoSeleccionadoUsuario;
            fragmentos.push({
                original: claveOriginal,
                existente: existente,
                node: nodoOriginal.nodeType === Node.TEXT_NODE ? nodoOriginal : nodoOriginal.firstChild || nodoOriginal,
                start: 0,
                end: textoSeleccionadoUsuario.length,
                isBlock: false
            });
            return fragmentos;
        }

        // 3. Fallback final: Si nada matchea, propondremos traducir exactamente lo que el usuario seleccionó.
        // Anteriormente se forzaba la propuesta del contenedor lógico entero (textoCompleto), pero a petición 
        // del usuario restauramos la capacidad de traducir substrings/palabras sueltas si así lo eligen.
        fragmentos.push({
            original: textoSeleccionadoUsuario,
            existente: existente,
            node: nodoOriginal.nodeType === Node.TEXT_NODE ? nodoOriginal : nodoOriginal.firstChild || nodoOriginal,
            start: 0,
            end: textoSeleccionadoUsuario.length,
            isBlock: false
        });

        return fragmentos;
    }

    function normalizar(str) {
        return str.replace(/\s+/g, ' ').trim();
    }

    // ====================================================
    // CREAR BADGE DE ESTADO
    // ====================================================
    function crearBadge() {
        badgeEl = document.createElement('div');
        badgeEl.id = 'gt-editor-badge';
        badgeEl.className = 'notranslate';
        badgeEl.innerHTML = '✏️ Modo Traducción activo <span class="gt-badge-lang">' + (langActual || '—') + '</span>';
        document.body.appendChild(badgeEl);
    }

    // ====================================================
    // GUIA CENTRAL Y CONTROL FLOTANTE
    // ====================================================
    function crearFallbackUi() {
        fallbackUiEl = document.createElement('div');
        fallbackUiEl.id = 'gt-editor-fallback-ui';
        fallbackUiEl.className = 'notranslate';

        fallbackGuideEl = document.createElement('aside');
        fallbackGuideEl.id = 'gt-editor-fallback-guide';
        fallbackGuideEl.setAttribute('role', 'dialog');
        fallbackGuideEl.setAttribute('aria-modal', 'false');
        fallbackGuideEl.setAttribute('aria-labelledby', 'gt-editor-fallback-title');

        const close = document.createElement('button');
        close.type = 'button';
        close.id = 'gt-editor-fallback-close';
        close.setAttribute('aria-label', i18n.fallback_close);
        close.textContent = '×';
        close.addEventListener('click', function () {
            fallbackGuideEl.remove();
            if (fallbackArrowEl) fallbackArrowEl.remove();
        });

        const title = document.createElement('strong');
        title.id = 'gt-editor-fallback-title';
        title.textContent = i18n.fallback_guide_title;

        const location = document.createElement('p');
        location.id = 'gt-editor-fallback-location';
        location.textContent = i18n.fallback_button_location;

        const steps = document.createElement('ol');
        [
            i18n.fallback_step_language,
            i18n.fallback_step_mode,
            i18n.fallback_step_translate,
            i18n.fallback_step_finish,
            i18n.fallback_step_existing
        ].forEach(function (step) {
            const item = document.createElement('li');
            item.textContent = step;
            steps.appendChild(item);
        });

        fallbackGuideEl.appendChild(close);
        fallbackGuideEl.appendChild(title);
        fallbackGuideEl.appendChild(location);
        fallbackGuideEl.appendChild(steps);

        const svgNs = 'http://www.w3.org/2000/svg';
        fallbackArrowEl = document.createElementNS(svgNs, 'svg');
        fallbackArrowEl.id = 'gt-editor-fallback-arrow';
        fallbackArrowEl.setAttribute('aria-hidden', 'true');

        fallbackArrowOutlineEl = document.createElementNS(svgNs, 'path');
        fallbackArrowOutlineEl.classList.add('gt-editor-arrow-outline');
        fallbackArrowEl.appendChild(fallbackArrowOutlineEl);

        fallbackArrowPathEl = document.createElementNS(svgNs, 'path');
        fallbackArrowPathEl.classList.add('gt-editor-arrow-brand');
        fallbackArrowEl.appendChild(fallbackArrowPathEl);

        fallbackControlsEl = document.createElement('div');
        fallbackControlsEl.id = 'gt-editor-fallback-controls';

        fallbackButtonEl = document.createElement('button');
        fallbackButtonEl.type = 'button';
        fallbackButtonEl.id = 'gt-editor-fallback-toggle';
        fallbackButtonEl.textContent = i18n.translation_mode;
        fallbackButtonEl.setAttribute('aria-pressed', 'false');
        fallbackButtonEl.addEventListener('click', toggleModo);

        fallbackDismissEl = document.createElement('button');
        fallbackDismissEl.type = 'button';
        fallbackDismissEl.id = 'gt-editor-fallback-dismiss';
        fallbackDismissEl.setAttribute('aria-label', i18n.fallback_dismiss);
        fallbackDismissEl.setAttribute('title', i18n.fallback_dismiss);
        fallbackDismissEl.textContent = '×';
        fallbackDismissEl.addEventListener('click', mostrarConfirmacionFallback);

        fallbackControlsEl.appendChild(fallbackButtonEl);
        fallbackControlsEl.appendChild(fallbackDismissEl);
        fallbackUiEl.appendChild(fallbackArrowEl);
        fallbackUiEl.appendChild(fallbackGuideEl);
        fallbackUiEl.appendChild(fallbackControlsEl);
        document.body.appendChild(fallbackUiEl);

        requestAnimationFrame(actualizarFlechaGuia);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(actualizarFlechaGuia);
        }
    }

    function mostrarConfirmacionFallback() {
        if (fallbackConfirmationEl || !fallbackUiEl) return;

        fallbackConfirmationEl = document.createElement('section');
        fallbackConfirmationEl.id = 'gt-editor-fallback-confirmation';
        fallbackConfirmationEl.className = 'notranslate';
        fallbackConfirmationEl.setAttribute('role', 'dialog');
        fallbackConfirmationEl.setAttribute('aria-modal', 'false');
        fallbackConfirmationEl.setAttribute('aria-labelledby', 'gt-editor-fallback-confirmation-title');

        const title = document.createElement('h2');
        title.id = 'gt-editor-fallback-confirmation-title';
        title.textContent = i18n.editor_ui_dialog_title;

        const description = document.createElement('p');
        description.textContent = i18n.editor_ui_dialog_description;

        const restore = document.createElement('p');
        restore.className = 'gt-editor-fallback-restore';
        restore.textContent = i18n.editor_ui_dialog_restore;

        const rememberLabel = document.createElement('label');
        rememberLabel.className = 'gt-editor-fallback-remember';
        const remember = document.createElement('input');
        remember.type = 'checkbox';
        const rememberText = document.createElement('span');
        rememberText.textContent = i18n.editor_ui_dialog_remember;
        rememberLabel.appendChild(remember);
        rememberLabel.appendChild(rememberText);

        const error = document.createElement('p');
        error.className = 'gt-editor-fallback-error';
        error.setAttribute('role', 'alert');
        error.setAttribute('aria-live', 'assertive');
        error.hidden = true;

        const actions = document.createElement('div');
        actions.className = 'gt-editor-fallback-actions';

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'gt-editor-fallback-cancel';
        cancel.textContent = i18n.cancel;
        cancel.addEventListener('click', function () {
            cerrarConfirmacionFallback(true);
        });

        const confirm = document.createElement('button');
        confirm.type = 'button';
        confirm.className = 'gt-editor-fallback-confirm';
        confirm.textContent = i18n.editor_ui_dialog_hide;
        confirm.addEventListener('click', function () {
            confirmarDescartarFallbackUi(remember.checked, confirm, error);
        });

        actions.appendChild(cancel);
        actions.appendChild(confirm);
        fallbackConfirmationEl.appendChild(title);
        fallbackConfirmationEl.appendChild(description);
        fallbackConfirmationEl.appendChild(restore);
        fallbackConfirmationEl.appendChild(rememberLabel);
        fallbackConfirmationEl.appendChild(error);
        fallbackConfirmationEl.appendChild(actions);
        fallbackUiEl.appendChild(fallbackConfirmationEl);
        cancel.focus();
    }

    function cerrarConfirmacionFallback(restaurarFoco) {
        if (!fallbackConfirmationEl) return;

        fallbackConfirmationEl.remove();
        fallbackConfirmationEl = null;

        if (restaurarFoco && fallbackDismissEl && document.body.contains(fallbackDismissEl)) {
            fallbackDismissEl.focus();
        }
    }

    function confirmarDescartarFallbackUi(recordar, confirm, error) {
        if (!recordar) {
            descartarFallbackUi();
            return;
        }

        confirm.disabled = true;
        error.hidden = true;
        error.textContent = '';

        const body = new URLSearchParams({
            action: 'gt_addon_save_editor_ui_preference',
            nonce: settings.editorUiPreferenceNonce || '',
            dismissed: '1'
        });

        fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (result) {
                if (!result || !result.success) throw new Error('Preference not saved');
                descartarFallbackUi();
            })
            .catch(function () {
                if (!fallbackConfirmationEl) return;
                error.textContent = i18n.editor_ui_dialog_error;
                error.hidden = false;
                confirm.disabled = false;
                confirm.focus();
            });
    }

    function actualizarFlechaGuia() {
        if (
            !fallbackGuideEl ||
            !fallbackArrowEl ||
            !fallbackArrowPathEl ||
            !fallbackArrowOutlineEl
        ) return;
        if (!document.body.contains(fallbackGuideEl) || !fallbackButtonEl) return;

        const guideRect = fallbackGuideEl.getBoundingClientRect();
        const buttonRect = fallbackButtonEl.getBoundingClientRect();
        if (!guideRect.width || !buttonRect.width) return;

        const buttonCenterX = buttonRect.left + (buttonRect.width / 2);
        const startX = Math.max(guideRect.left + 40, Math.min(buttonCenterX, guideRect.right - 40));
        const startY = guideRect.bottom + 4;
        const endX = buttonCenterX;
        const endY = buttonRect.top - 12;
        const distanceY = Math.max(40, endY - startY);
        const controlY1 = startY + (distanceY * 0.45);
        const controlY2 = endY - (distanceY * 0.35);
        const path = 'M ' + startX + ' ' + startY +
            ' C ' + startX + ' ' + controlY1 +
            ', ' + endX + ' ' + controlY2 +
            ', ' + endX + ' ' + endY;

        fallbackArrowOutlineEl.setAttribute('d', path);
        fallbackArrowPathEl.setAttribute('d', path);
    }

    function descartarFallbackUi() {
        if (modoActivo) {
            toggleModo();
        } else {
            cerrarPopup();
        }

        if (fallbackUiEl) {
            fallbackUiEl.remove();
        }

        fallbackUiEl = null;
        fallbackControlsEl = null;
        fallbackButtonEl = null;
        fallbackDismissEl = null;
        fallbackConfirmationEl = null;
        fallbackGuideEl = null;
        fallbackArrowEl = null;
        fallbackArrowOutlineEl = null;
        fallbackArrowPathEl = null;
    }

    function elementoVisible(element) {
        if (!element) return false;
        const style = window.getComputedStyle(element);
        const rect = element.getBoundingClientRect();
        return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
    }

    function sincronizarControlAlternativo() {
        const adminBarButton = document.getElementById('wp-admin-bar-gt-addon-editor');
        adminBarControlVisible = elementoVisible(adminBarButton);

        if (badgeEl) {
            badgeEl.classList.toggle('visible', modoActivo && adminBarControlVisible);
        }
        actualizarFlechaGuia();
    }

    // ====================================================
    // CREAR POPUP (una vez, reutilizable)
    // ====================================================
    function crearPopup() {
        popupEl = document.createElement('div');
        popupEl.id = 'gt-editor-popup';
        popupEl.className = 'notranslate';
        document.body.appendChild(popupEl);

        document.addEventListener('mousedown', function (e) {
            if (popupEl.classList.contains('visible') && !popupEl.contains(e.target)) {
                cerrarPopup();
            }
        });
    }

    // ====================================================
    // MOSTRAR POPUP CON LOS FRAGMENTOS
    // ====================================================
    function mostrarPopup(fragmentos, rect) {
        actualizarLang();
        popupLang = langActual;
        const POPUP_W = 460;
        const POPUP_H = 300;
        const MARGIN = 10;

        let top = rect.bottom + 8;
        let left = rect.left;

        if (top + POPUP_H > window.innerHeight - MARGIN) {
            top = Math.max(MARGIN, rect.top - POPUP_H - 8);
        }
        left = Math.max(MARGIN, Math.min(left, window.innerWidth - POPUP_W - MARGIN));

        popupEl.style.top = top + 'px';
        popupEl.style.left = left + 'px';

        const titulo = fragmentos.length === 1
            ? i18n.custom_translation
            : fragmentos.length + ' ' + i18n.selected_fragments;

        // Nombre completo del idioma activo para mostrar en el badge
        const langNombre = (function () {
            const map = settings.languages || {};
            return map[popupLang] ? map[popupLang] + ' (' + popupLang + ')' : '—';
        })();

        // Filas de fragmentos (con traducción existente pre-cargada si la hay)
        let filasHTML = '';
        fragmentos.forEach(function (frag, i) {
            if (i > 0) filasHTML += '<hr class="gt-fragment-divider">';
            const existenteClass = frag.existente ? ' gt-has-existing' : '';
            const existenteHint = frag.existente
                ? `<span class="gt-existing-hint">${i18n.already_customized}${escaped(frag.existente)}"</span>`
                : '';
            filasHTML += `
                <div class="gt-fragment-row${existenteClass}" data-index="${i}">
                    <label>${i18n.gtranslate_text}</label>
                    <div class="gt-original-text" title="${escaped(frag.original)}">${escaped(frag.original)}</div>
                    ${existenteHint}
                    <label>${i18n.your_translation}</label>
                    <input class="gt-translation-input"
                           type="text"
                           placeholder="${i18n.your_translation_ph}"
                           data-original="${escaped(frag.original)}"
                           value="${escaped(frag.existente)}"
                           autocomplete="off"
                    />
                </div>`;
        });

        popupEl.innerHTML = `
            <div class="gt-popup-header">
                <h4>${titulo}</h4>
                <div style="display:flex;align-items:center;gap:6px;">
                    <span class="gt-popup-lang-tag" title="Idioma activo detectado de GTranslate">${langNombre}</span>
                    <button class="gt-popup-close" title="${i18n.close}">×</button>
                </div>
            </div>
            <div class="gt-fragment-list">${filasHTML}</div>
            <div class="gt-popup-footer">
                <button class="gt-btn-cancel">${i18n.cancel}</button>
                <button class="gt-btn-save">${i18n.save}</button>
            </div>`;

        popupEl.querySelector('.gt-popup-close').addEventListener('click', cerrarPopup);
        popupEl.querySelector('.gt-btn-cancel').addEventListener('click', cerrarPopup);
        popupEl.querySelector('.gt-btn-save').addEventListener('click', function () {
            guardarFragmentos(fragmentos, popupEl);
        });

        popupEl.classList.add('visible');
        const primerInput = popupEl.querySelector('.gt-translation-input');
        if (primerInput) setTimeout(function () { primerInput.focus(); }, 50);
    }

    function escaped(str) {
        if (!str) return '';
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ====================================================
    // CERRAR POPUP
    // ====================================================
    function cerrarPopup() {
        if (popupEl) popupEl.classList.remove('visible');
        popupLang = null;
    }

    // ====================================================
    // GUARDAR FRAGMENTOS VÍA AJAX
    // ====================================================
    function guardarFragmentos(fragmentos, popup) {
        const langDestino = gtAddonResolveCurrentLang();
        if (!langDestino || !popupLang) {
            alert(i18n.language_unknown);
            return;
        }
        if (popupLang !== langDestino) {
            alert(i18n.language_changed);
            return;
        }
        actualizarLang();

        // Validar límite (Lite)
        const maxConfigured = settings.maxLanguages || 1;
        const configuredLangs = settings.configuredLanguages || [];
        if (configuredLangs.indexOf(langDestino) === -1 && configuredLangs.length >= maxConfigured) {
            gtDebug('WARN', 'editor-save', 'Bloqueado guardado: Límite de idiomas excedido', { langDestino: langDestino, configured: configuredLangs });
            alert(i18n.limit_reached_free);
            return;
        }

        const inputs = popup.querySelectorAll('.gt-translation-input');
        const btnSave = popup.querySelector('.gt-btn-save');

        const pares = [];
        inputs.forEach(function (input, i) {
            const original = input.dataset.original || '';
            const translated = input.value.trim();
            if (translated && translated !== original && fragmentos[i]) {
                pares.push({
                    original: original,
                    translated: translated,
                    node: fragmentos[i].node,
                    isBlock: !!fragmentos[i].isBlock,
                    isExistingMark: !!fragmentos[i].isExistingMark
                });
            }
        });

        if (pares.length === 0) {
            gtDebug('WARN', 'editor-save', 'Bloqueado guardado: No hay pares de traducción válidos o son iguales al original');
            shakeButton(btnSave);
            return;
        }

        gtDebug('INFO', 'editor-save', 'Enviando traducciones al backend', { cantidad: pares.length, pares: pares.map(p => ({ o: p.original, t: p.translated })) });

        btnSave.disabled = true;
        btnSave.textContent = i18n.saving;

        const promesas = pares.map(function (par) {
            const body = new URLSearchParams({
                action: 'gt_addon_save_translation',
                nonce: nonce,
                lang: langDestino,
                original: par.original,
                translated: par.translated,
            });
            return fetch(ajaxUrl, { method: 'POST', body: body })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        // Actualizar cache local de traducciones
                        if (window.gtAddonSettings && window.gtAddonSettings.translations) {
                            if (!window.gtAddonSettings.translations[langDestino]) {
                                window.gtAddonSettings.translations[langDestino] = {};
                            }
                            window.gtAddonSettings.translations[langDestino][par.original] = par.translated;
                        }
                        // Actualizar DOM solo si coincide con el idioma actual
                        if (langDestino === langActual && par.node) {
                            try {
                                if (par.isExistingMark && par.node.nodeType === Node.ELEMENT_NODE) {
                                    par.node.textContent = par.translated;
                                    par.node.setAttribute('data-gt-original', par.original);
                                    par.node.setAttribute('data-gt-valor', par.translated);
                                } else if (par.isBlock) {
                                    // Es un contenedor lógico, modificar todo su interior o innerHTML
                                    par.node.textContent = '';
                                    const mark = document.createElement('mark');
                                    mark.className = 'gt-addon-translated';
                                    mark.setAttribute('data-gt-original', par.original);
                                    mark.setAttribute('data-gt-valor', par.translated);
                                    mark.textContent = par.translated;
                                    par.node.appendChild(mark);
                                } else if (par.node.parentNode) {
                                    // Es un text node o un elemento simple
                                    if (par.node.nodeType === Node.TEXT_NODE) {
                                        par.node.nodeValue = par.node.nodeValue.replace(par.original, par.translated);
                                    } else if (par.node.nodeType === Node.ELEMENT_NODE) {
                                        par.node.innerHTML = par.node.innerHTML.replace(par.original, par.translated);
                                    }
                                }
                            } catch (domErr) {
                                gtDebug('WARN', 'editor-save', 'Error al intentar actualizar el DOM visualmente, se reflejará al recargar', { err: domErr.toString() });
                            }
                        }
                    } else {
                        gtDebug('ERROR', 'editor-save', 'Error devuelto por el servidor al guardar un par', { par: par.original, error: data.data });

                        // Si el error es por límite de suscripción Free, pasarlo directo al resultado
                        if (data.data && data.data.code === 'limit_reached') {
                            return data; // Dejarlo pasar para atraparlo en el Promise.all
                        }
                    }
                    return data;
                });
        });

        Promise.all(promesas)
            .then(function (resultados) {
                const limitError = resultados.find(function (r) { return r.success === false && r.data && r.data.code === 'limit_reached'; });

                if (limitError) {
                    gtDebug('WARN', 'editor-save', 'Límite de traducciones alcanzado en el frontend');
                    btnSave.disabled = false;
                    btnSave.textContent = i18n.limit_reached;
                    btnSave.classList.add('error');
                    cerrarPopup();
                    mostrarModalPro(limitError.data.message);
                    return;
                }

                const todosOk = resultados.every(function (r) { return r.success; });
                gtDebug(todosOk ? 'INFO' : 'WARN', 'editor-save', 'Promesas de guardado resueltas', { todosOk: todosOk });

                btnSave.disabled = false;
                btnSave.textContent = todosOk ? i18n.saved : i18n.partial;
                btnSave.classList.add(todosOk ? 'saved' : 'error');
                setTimeout(function () { cerrarPopup(); }, 1500);
            })
            .catch(function (error) {
                gtDebug('ERROR', 'editor-save', 'Excepción de red al guardar', { error: error.toString() });
                btnSave.disabled = false;
                btnSave.textContent = i18n.network_error;
                btnSave.classList.add('error');
            });
    }

    function shakeButton(btn) {
        btn.style.transform = 'translateX(-4px)';
        setTimeout(function () { btn.style.transform = 'translateX(4px)'; }, 80);
        setTimeout(function () { btn.style.transform = ''; }, 160);
    }

    // ====================================================
    // LITE CORE: POPUP DE PROMOCIÓN PRO (Límite alcanzado)
    // ====================================================
    function mostrarModalPro(mensaje) {
        // Remover si ya existe
        const existente = document.getElementById('gt-addon-pro-modal');
        if (existente) existente.remove();

        const modalHtml = `
            <div id="gt-addon-pro-modal" class="notranslate" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.8);z-index:999999;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(3px);">
                <div style="background:#fff;border-radius:12px;width:90%;max-width:480px;padding:32px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,0.3);position:relative;">
                    <button id="gt-pro-modal-close" style="position:absolute;top:16px;right:16px;background:transparent;border:none;font-size:24px;color:#999;cursor:pointer;line-height:1;">&times;</button>
                    <div style="background:#FFF3E0;color:#F97316;width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                        <span class="material-symbols-outlined notranslate" style="font-size:32px;">workspace_premium</span>
                    </div>
                    <h2 style="margin:0 0 16px;font-family:Inter,sans-serif;font-size:24px;color:#111;">${i18n.modal_title}</h2>
                    <p style="font-size:15px;color:#555;line-height:1.6;margin-bottom:24px;">${i18n.modal_desc1}</p>
                    <p style="font-size:14px;color:#666;line-height:1.6;margin-bottom:24px;background:#F8FAFC;padding:16px;border-radius:8px;border:1px solid #E2E8F0;text-align:left;">
                        <strong style="display:block;margin-bottom:8px;text-align:center;">${i18n.modal_pro_unlocks}</strong>
                        ${i18n.modal_feat1}<br>
                        ${i18n.modal_feat2}<br>
                        ${i18n.modal_feat3}<br>
                        ${i18n.modal_feat4}<br>
                        ${i18n.modal_feat5}
                    </p>
                    <a href="https://tuwebmaster.com.ar/product/gtranslate-addon-pro/" target="_blank" style="display:inline-block;background:#DD5656;color:#FFF;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:600;font-family:Inter,sans-serif;font-size:16px;box-shadow:0 4px 12px rgba(221,86,86,0.3);transition:all 0.2s;">${i18n.modal_btn}</a>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);

        document.getElementById('gt-pro-modal-close').addEventListener('click', function () {
            document.getElementById('gt-addon-pro-modal').remove();
        });
    }

})();
