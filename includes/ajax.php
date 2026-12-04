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

    $updated = gt_addon_with_translation_lock(function () use ($lang, $original, $translated) {
        $translations = gt_addon_merge_permitted_translations($lang, [$original=>$translated]);
        if (is_wp_error($translations)) return $translations;
        return update_option('gt_addon_translations_' . $lang, $translations);
    });
    if (is_wp_error($updated)) {
        $status = 'translation_busy' === $updated->get_error_code() ? 409 : 403;
        wp_send_json_error(['message'=>$updated->get_error_message(),'code'=>$updated->get_error_code()],$status);
        return;
    }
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
