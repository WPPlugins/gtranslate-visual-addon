<?php
if (!defined('ABSPATH')) exit;

// ==============================================
// EXPORTAR TRADUCCIONES COMO .JSON
// ==============================================
add_action('admin_post_gt_addon_export_translations', function () {
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));

    if (
        !isset($_POST['gt_addon_export_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gt_addon_export_nonce'])), 'gt_addon_export_translations_action')
    ) {
        wp_die(esc_html__('Invalid nonce', 'gtranslate-visual-addon'));
    }

    $lang = isset($_POST['export_lang']) ? sanitize_text_field(wp_unslash($_POST['export_lang'])) : 'english';
    $translations = gt_addon_authorized_translations()[$lang] ?? [];

    if (empty($translations)) {
        wp_die(esc_html__('No translations to export.', 'gtranslate-visual-addon'));
    }

    $filename = 'gt-addon-' . $lang . '-translations.json';

    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
});

// ==============================================
// IMPORTAR TRADUCCIONES DESDE .JSON
// ==============================================
add_action('admin_post_gt_addon_import_translations', function () {
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));

    if (
        !isset($_POST['gt_addon_import_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gt_addon_import_nonce'])), 'gt_addon_import_translations_action')
    ) {
        wp_die(esc_html__('Invalid nonce', 'gtranslate-visual-addon'));
    }

    if (!isset($_FILES['import_file']['error']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
        wp_die(esc_html__('Error uploading file.', 'gtranslate-visual-addon'));
    }

    $lang = isset($_POST['import_lang']) ? sanitize_text_field(wp_unslash($_POST['import_lang'])) : 'english';
    if (!isset($_FILES['import_file']['tmp_name'])) {
        wp_die(esc_html__('Error uploading file.', 'gtranslate-visual-addon'));
    }
    $file = sanitize_text_field(wp_unslash($_FILES['import_file']['tmp_name']));
    $contents = file_get_contents($file);

    $imported = json_decode($contents, true);
    if (!is_array($imported)) {
        wp_die(esc_html__('The file does not have a valid JSON format.', 'gtranslate-visual-addon'));
    }

    if (strlen($contents)>5*1024*1024 || count($imported)>100000) wp_die(esc_html__('Import is too large.','gtranslate-visual-addon'));
    $safe=[];
    foreach ($imported as $key=>$value) {
        if (!is_scalar($value)) wp_die(esc_html__('Invalid translation.','gtranslate-visual-addon'));
        // Preserve the existing backup format and exact original keys/values.
        // Authorization and scalar validation happen before the atomic merge.
        $safe[$key]=$value;
    }
    $result = gt_addon_with_translation_lock(function () use ($lang, $safe) {
        $merged = gt_addon_merge_permitted_translations($lang,$safe);
        if (is_wp_error($merged)) return $merged;
        return update_option('gt_addon_translations_' . $lang, $merged);
    });
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()));

    wp_safe_redirect(admin_url('admin.php?page=gt-addon&lang=' . $lang));
    exit;
});
