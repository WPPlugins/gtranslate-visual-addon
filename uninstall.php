<?php
/**
 * Removes all data created by GTranslate Visual Addon.
 *
 * @package GTranslateVisualAddon
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

/**
 * Remove plugin data from the current site.
 */
function gt_addon_uninstall_cleanup_site() {
    $telemetry = get_option('gt_addon_telemetry_settings', []);
    $state     = get_option('gt_addon_telemetry_state', []);

    if (
        is_array($telemetry) &&
        ! empty($telemetry['enabled']) &&
        is_array($state) &&
        ! empty($state['installation_id']) &&
        wp_is_uuid($state['installation_id'])
    ) {
        wp_remote_post(
            'https://tuwebmaster.com.ar/wp-json/tuwebmaster/v1/telemetry',
            [
                'timeout'     => 10,
                'redirection' => 2,
                'headers'     => ['Content-Type' => 'application/json'],
                'body'        => wp_json_encode(
                    [
                        'action'          => 'delete',
                        'plugin_slug'     => 'gtranslate-visual-addon',
                        'installation_id' => $state['installation_id'],
                    ]
                ),
            ]
        );
    }

    wp_clear_scheduled_hook('gt_addon_send_telemetry');

    $options = [
        'gt_addon_activated_at',
        'gt_addon_containers',
        'gt_addon_debug_enabled',
        'gt_addon_review_notice_saved_count',
        'gt_addon_review_notice_dismissed',
        'gt_addon_review_notice_remind_at',
        'gt_addon_telemetry_settings',
        'gt_addon_telemetry_state',
    ];

    foreach ($options as $option) {
        delete_option($option);
    }

    global $wpdb;
    $translation_prefix = $wpdb->esc_like('gt_addon_translations_') . '%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Permanent uninstall must discover every language option by prefix.
    $translation_options = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
            $translation_prefix
        )
    );

    foreach ($translation_options as $translation_option) {
        delete_option($translation_option);
    }

    delete_metadata('user', 0, 'gt_addon_editor_ui_dismissed', '', true);
}

if (is_multisite()) {
    $gt_addon_site_ids = get_sites(['fields' => 'ids']);

    foreach ($gt_addon_site_ids as $gt_addon_site_id) {
        switch_to_blog($gt_addon_site_id);
        gt_addon_uninstall_cleanup_site();
        restore_current_blog();
    }
} else {
    gt_addon_uninstall_cleanup_site();
}

$gt_addon_debug_log = WP_CONTENT_DIR . '/uploads/gt-addon-debug.log';
if (file_exists($gt_addon_debug_log)) {
    wp_delete_file($gt_addon_debug_log);
}

$gt_addon_update_plugins = get_site_transient('update_plugins');
if (is_object($gt_addon_update_plugins)) {
    $gt_addon_plugin_file = 'gtranslate-visual-addon/gt-addon.php';

    foreach (['checked', 'response', 'no_update'] as $gt_addon_bucket) {
        if (isset($gt_addon_update_plugins->{$gt_addon_bucket}) && is_array($gt_addon_update_plugins->{$gt_addon_bucket})) {
            unset($gt_addon_update_plugins->{$gt_addon_bucket}[$gt_addon_plugin_file]);
        }
    }

    set_site_transient('update_plugins', $gt_addon_update_plugins);
}
