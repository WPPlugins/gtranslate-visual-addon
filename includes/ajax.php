<?php
if (!defined('ABSPATH')) exit;

// ================================================
// AJAX: GUARDAR TRADUCCIÓN DESDE EL FRONTEND
// ================================================
add_action('wp_ajax_gt_addon_save_translation', 'gt_addon_ajax_save_translation');

function gt_addon_ajax_save_translation()
{
    // Security checks FIRST — before any other processing.
    if (!current_user_can('manage_options')) {
        gt_addon_write_log('ERROR', 'ajax-save', 'Usuario no autorizado intentó guardar una traducción');
        wp_send_json_error(['message' => esc_html__('Unauthorized', 'gtranslate-visual-addon')], 403);
        return;
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'gt_addon_editor_nonce')) {
        gt_addon_write_log('ERROR', 'ajax-save', 'Fallo en la validación del nonce de seguridad');
        wp_send_json_error(['message' => esc_html__('Invalid nonce', 'gtranslate-visual-addon')], 403);
        return;
    }

    // Log only specific, sanitized fields — never the full superglobal.
    gt_addon_write_log('DEBUG', 'ajax-save', 'Iniciando guardado de traducción vía AJAX', [
        'lang'       => sanitize_text_field(wp_unslash($_POST['lang']       ?? '')),
        'original'   => sanitize_text_field(wp_unslash($_POST['original']   ?? '')),
        'translated' => sanitize_text_field(wp_unslash($_POST['translated'] ?? '')),
    ]);

    $lang       = isset($_POST['lang'])        ? sanitize_text_field(wp_unslash($_POST['lang']))        : '';
    $original   = isset($_POST['original'])    ? sanitize_text_field(wp_unslash($_POST['original']))    : '';
    $translated = isset($_POST['translated'])  ? sanitize_text_field(wp_unslash($_POST['translated']))  : '';

    if (empty($lang) || empty($original) || empty($translated)) {
        gt_addon_write_log('WARN', 'ajax-save', 'Faltan datos requeridos (lang, original o translated)', ['lang' => $lang, 'original' => $original, 'translated' => $translated]);
        if (ob_get_length()) ob_clean();
        wp_send_json_error(['message' => esc_html__('Incomplete data', 'gtranslate-visual-addon')], 400);
        return;
    }

    $languages = gt_addon_get_languages();
    if (!array_key_exists($lang, $languages)) {
        if (ob_get_length()) ob_clean();
        wp_send_json_error(['message' => esc_html__('Invalid language', 'gtranslate-visual-addon')], 400);
        return;
    }

    if ($original === $translated) {
        if (ob_get_length()) ob_clean();
        wp_send_json_error(['message' => esc_html__('Translation is identical to original', 'gtranslate-visual-addon')], 400);
        return;
    }

    $option_name  = 'gt_addon_translations_' . $lang;
    $translations = get_option($option_name, []);
    if (!is_array($translations)) $translations = [];

    // ================================================
    // LIMITACIÓN CORE LITE: Límite de Idiomas
    // ================================================
    $max_languages = apply_filters('gt_addon_max_languages', 1);

    // Contar los idiomas que actualmente tienen alguna traducción guardada
    $configured_languages = [];
    foreach ($languages as $key => $label) {
        $trans = get_option('gt_addon_translations_' . $key, []);
        if (!empty($trans) && is_array($trans)) {
            $configured_languages[] = $key;
        }
    }

    // Comprobar si el idioma enviado NO estaba configurado, y si configurados >= max
    if (!in_array($lang, $configured_languages) && count($configured_languages) >= $max_languages) {
        gt_addon_write_log('WARN', 'ajax-save', 'Límite de idiomas alcanzado', ['lang' => $lang, 'limite' => $max_languages]);
        if (ob_get_length()) ob_clean();
        wp_send_json_error([
            'message' => esc_html__('You have reached the free version language limit.', 'gtranslate-visual-addon'),
            'code' => 'language_limit_reached'
        ], 403);
    }

    // ================================================
    // LIMITACIÓN CORE LITE: Límite de Cadenas (Traducciones)
    // ================================================
    // Aplicamos el filtro para saber cuántas traducciones se permiten.
    // En Lite es 10, pero Pro puede retornar 99999.
    $max_strings = apply_filters('gt_addon_max_strings', 10);

    // Si la traducción que se intenta guardar NO existe todavía, comprobamos el límite
    if (!isset($translations[$original])) {
        // La traducción del mismo idioma cuenta si este idioma ya existia
        if (count($translations) >= $max_strings) {
            gt_addon_write_log('WARN', 'ajax-save', 'Límite de traducciones alcanzado', ['lang' => $lang, 'limite' => $max_strings]);
            if (ob_get_length()) ob_clean();

            /* translators: %d: Limit of translations allowed in the free version */
            $error_message = sprintf(esc_html__('You have reached the free version limit of %d translations.', 'gtranslate-visual-addon'), (int) $max_strings);

            wp_send_json_error([
                'message' => $error_message,
                'code' => 'limit_reached'
            ], 403);
        }
    }

    $translations[$original] = $translated;
    $updated = update_option($option_name, $translations);
    if ($updated && function_exists('gt_addon_review_notice_increment_saved_count')) {
        gt_addon_review_notice_increment_saved_count();
    }

    gt_addon_write_log('INFO', 'ajax-save', 'Traducción guardada/actualizada', [
        'lang' => $lang,
        'original' => $original,
        'translated' => $translated,
        'db_updated' => $updated
    ]);

    if (ob_get_length()) ob_clean();
    wp_send_json_success([
        'message'    => esc_html__('Translation saved successfully', 'gtranslate-visual-addon'),
        'lang'       => $lang,
        'original'   => $original,
        'translated' => $translated,
    ]);
}

// CSV import is a Pro-only feature, available at https://tuwebmaster.com.ar/precios
// It is not included in the free plugin hosted on WordPress.org.
