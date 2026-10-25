document.addEventListener('DOMContentLoaded', function () {
    const translations = gtAddonSettings.translations || {};
    const containerSelectors = gtAddonSettings.containers || [];

    function currentLanguage() {
        const lang = document.documentElement.lang;
        const aliases = { tl: 'fil', iw: 'he', jw: 'jv' };
        const base = lang.trim().replace(/_/g, '-').toLowerCase().split('-')[0];
        return aliases[base] || lang;
    }

    function escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function replaceText(element, translations) {
        const elements = element ? element.querySelectorAll('*') : document.querySelectorAll('*');
        const currentLang = currentLanguage();

        elements.forEach(el => {
            if (el.nodeName === 'SCRIPT' || el.nodeName === 'STYLE') return;

            el.childNodes.forEach(node => {
                if (node.nodeType === Node.TEXT_NODE) {
                    // Evitar reemplazar múltiples veces el mismo nodo para el mismo idioma
                    if (node._gtProcessedLang === currentLang) return;  // Aquí agregamos la verificación

                    let text = node.nodeValue;
                    Object.keys(translations).forEach(original => {
                        const regex = new RegExp(escapeRegex(original), 'g');
                        text = text.replace(regex, translations[original]);
                    });
                    node.nodeValue = text;
                    node._gtProcessedLang = currentLang; // Marcar el nodo como procesado para este idioma
                }
            });
        });
    }

    function processText() {
        const lang = currentLanguage();
        const currentTranslations = translations[lang];

        if (!currentTranslations) return;

        replaceText(null, currentTranslations);

        containerSelectors.forEach(selector => {
            document.querySelectorAll(selector).forEach(el => {
                replaceText(el, currentTranslations);
            });
        });
    }

    function gtranslateLoaded(callback) {
        const checkInterval = setInterval(() => {
            if (document.documentElement.lang !== 'auto') {
                clearInterval(checkInterval);
                callback();
            }
        }, 500);
    }

    gtranslateLoaded(() => {
        processText();

        // Reparar textos que no fueron traducidos al principio (por carga tardía de elementos)
        setTimeout(processText, 2000);

        const observer = new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        const lang = currentLanguage();
                        const currentTranslations = translations[lang];
                        if (!currentTranslations) return;
                        replaceText(node, currentTranslations);
                    }
                });
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });
    });
});
