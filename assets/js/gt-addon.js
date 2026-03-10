document.addEventListener('DOMContentLoaded', function () {
    const translations = gtAddonSettings.translations || {};
    const containerSelectors = gtAddonSettings.containers || [];

    function escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function replaceText(element, translations) {
        const elements = element ? element.querySelectorAll('*') : document.querySelectorAll('*');

        elements.forEach(el => {
            if (el.nodeName === 'SCRIPT' || el.nodeName === 'STYLE') return;

            el.childNodes.forEach(node => {
                if (node.nodeType === Node.TEXT_NODE) {
                    const currentLang = document.documentElement.lang;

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
        const lang = document.documentElement.lang;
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
                        const lang = document.documentElement.lang;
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
