<?php
/**
 * Per-user preferences for the frontend editor helper interface.
 *
 * @package GTranslateVisualAddon
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_ajax_gt_addon_save_editor_ui_preference', 'gt_addon_save_editor_ui_preference');
add_action('admin_post_gt_addon_restore_editor_ui', 'gt_addon_restore_editor_ui');

/**
 * Persist dismissal of the frontend editor helper interface for current user.
 *
 * @return void
 */
function gt_addon_save_editor_ui_preference()
{
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => __('You must be logged in.', 'gtranslate-visual-addon')], 401);
    }

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('You are not allowed to change this preference.', 'gtranslate-visual-addon')], 403);
    }

    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'gt_addon_editor_ui_preference_nonce')) {
        wp_send_json_error(['message' => __('Security check failed.', 'gtranslate-visual-addon')], 403);
    }

    $dismissed = isset($_POST['dismissed']) ? sanitize_text_field(wp_unslash($_POST['dismissed'])) : '';
    if ('1' !== $dismissed) {
        wp_send_json_error(['message' => __('Invalid preference value.', 'gtranslate-visual-addon')], 400);
    }

    $user_id = get_current_user_id();
    $updated = update_user_meta($user_id, 'gt_addon_editor_ui_dismissed', '1');

    if (false === $updated && '1' !== get_user_meta($user_id, 'gt_addon_editor_ui_dismissed', true)) {
        wp_send_json_error(['message' => __('The preference could not be saved.', 'gtranslate-visual-addon')], 500);
    }

    wp_send_json_success();
}

/**
 * Restore the frontend editor helper interface for current user.
 *
 * @return void
 */
function gt_addon_restore_editor_ui()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to change this preference.', 'gtranslate-visual-addon'));
    }

    check_admin_referer('gt_addon_restore_editor_ui_action', 'gt_addon_restore_editor_ui_nonce');
    delete_user_meta(get_current_user_id(), 'gt_addon_editor_ui_dismissed');

    $redirect_url = add_query_arg(
        [
            'page'         => 'gt-addon',
            'gt_editor_ui' => 'restored',
        ],
        admin_url('admin.php')
    );

    wp_safe_redirect($redirect_url);
    exit;
}
