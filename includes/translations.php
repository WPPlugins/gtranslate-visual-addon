<?php
if (!defined('ABSPATH')) exit;

// =========================
// GUARDAR NUEVA TRADUCCIÓN (DINÁMICO)
// =========================
foreach (gt_addon_get_languages() as $gt_addon_code => $gt_addon_label) {
    add_action("admin_post_gt_addon_add_translation_{$gt_addon_code}", function () use ($gt_addon_code) {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));

        $nonce_name = 'gt_addon_nonce_' . $gt_addon_code;
        $nonce_action = 'gt_addon_add_translation_' . $gt_addon_code . '_action';

        if (!isset($_POST[$nonce_name]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_name])), $nonce_action)) {
            wp_die(esc_html__('Invalid nonce', 'gtranslate-visual-addon'));
        }

        if (isset($_POST['gt_addon_original'], $_POST['gt_addon_translation'])) {
            $gt_addon_original = sanitize_text_field(wp_unslash($_POST['gt_addon_original']));
            $gt_addon_translation = sanitize_text_field(wp_unslash($_POST['gt_addon_translation']));

            $gt_addon_result = gt_addon_with_translation_lock(function () use ($gt_addon_code, $gt_addon_original, $gt_addon_translation) {
                $translations = gt_addon_merge_permitted_translations($gt_addon_code, [$gt_addon_original=>$gt_addon_translation]);
                if (is_wp_error($translations)) return $translations;
                return update_option('gt_addon_translations_' . $gt_addon_code, $translations);
            });
            if (is_wp_error($gt_addon_result)) wp_die(esc_html($gt_addon_result->get_error_message()));
        }

        wp_safe_redirect(admin_url('admin.php?page=gt-addon&lang=' . $gt_addon_code));
        exit;
    });
}

// =========================
// ELIMINAR TRADUCCIONES (DINÁMICO)
// =========================
foreach (gt_addon_get_languages() as $gt_addon_code => $gt_addon_label) {
    add_action("admin_post_gt_addon_delete_translations_{$gt_addon_code}", function () use ($gt_addon_code) {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));

        $nonce_name = 'gt_addon_delete_nonce_' . $gt_addon_code;
        $nonce_action = 'gt_addon_delete_translations_' . $gt_addon_code . '_action';

        if (!isset($_POST[$nonce_name]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_name])), $nonce_action)) {
            wp_die(esc_html__('Invalid nonce', 'gtranslate-visual-addon'));
        }

        $field_name = 'gt_addon_delete_original_' . $gt_addon_code;

        if (isset($_POST[$field_name]) && is_array($_POST[$field_name])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- El array se sanea individualmente dentro de array_map en el callback anonimo.
            $raw_post_array = wp_unslash($_POST[$field_name]);
            $originals = array_map(function ($gt_addon_item) {
                return sanitize_text_field($gt_addon_item);
            }, $raw_post_array);
            $gt_addon_result = gt_addon_with_translation_lock(function () use ($gt_addon_code, $originals) {
                $option_name = 'gt_addon_translations_' . $gt_addon_code;
                $translations = get_option($option_name, []);

                $visible = gt_addon_authorized_translations()[$gt_addon_code] ?? [];
                foreach ($originals as $gt_addon_item) {
                    if (!array_key_exists($gt_addon_item,$visible)) wp_die(esc_html__('Translation outside the available set.','gtranslate-visual-addon'));
                }
                foreach ($originals as $gt_addon_item) {
                    unset($translations[$gt_addon_item]);
                }

                return update_option($option_name, $translations);
            });
            if (is_wp_error($gt_addon_result)) wp_die(esc_html($gt_addon_result->get_error_message()));
        }

        wp_safe_redirect(admin_url('admin.php?page=gt-addon&lang=' . $gt_addon_code));
        exit;
    });
}
