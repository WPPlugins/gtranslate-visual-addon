<?php
if (!defined('ABSPATH')) exit;

// ======================================
// TRADUCCIÓN DE <title> Y METADESCRIPCIÓN
// La versión gratuita no incluye lógica de traducción SEO.
// Los filtros son inyectados y gestionados exclusivamente por la versión Pro.
// ======================================


// ======================================
// FUNCION PARA OBTENER EL IDIOMA ACTUAL
// ======================================
function gt_addon_get_current_lang()
{
    // Obtener el locale actual de WordPress (ej: 'es_ES', 'en_US', 'pt_BR')
    $locale = get_locale();

    // Extraer solo el código de idioma base (antes del _)
    $locale_parts = explode('_', $locale);
    $lang_code = strtolower($locale_parts[0]);

    // Mapeo de locales especiales que no coinciden directamente
    $locale_to_gt = [
        'zh' => 'zh-CN', // Chino simplificado por defecto
    ];

    if (isset($locale_to_gt[$lang_code])) {
        $lang_code = $locale_to_gt[$lang_code];
    }

    // Verificar que el código existe en los idiomas soportados
    $languages = gt_addon_get_languages();
    if (array_key_exists($lang_code, $languages)) {
        return $lang_code;
    }

    // Fallback: intentar con el locale completo (ej: 'zh-TW' desde 'zh_TW')
    $full_code = str_replace('_', '-', $locale);
    if (array_key_exists($full_code, $languages)) {
        return $full_code;
    }

    // Si no se encuentra, devolver 'en' como fallback
    return 'en';
}
