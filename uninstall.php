<?php
/**
 * Removes telemetry state without touching saved translations.
 *
 * @package GTranslateVisualAddon
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

$gt_addon_telemetry = get_option('gt_addon_telemetry_settings', []);
$gt_addon_state = get_option('gt_addon_telemetry_state', []);

if (
    is_array($gt_addon_telemetry) &&
    !empty($gt_addon_telemetry['enabled']) &&
    is_array($gt_addon_state) &&
    !empty($gt_addon_state['installation_id']) &&
    wp_is_uuid($gt_addon_state['installation_id'])
) {
    wp_remote_post(
        'https://tuwebmaster.com.ar/wp-json/tuwebmaster/v1/telemetry',
        [
            'timeout' => 10,
            'redirection' => 2,
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode([
                'action' => 'delete',
                'plugin_slug' => 'gtranslate-visual-addon',
                'installation_id' => $gt_addon_state['installation_id'],
            ]),
        ]
    );
}

wp_clear_scheduled_hook('gt_addon_send_telemetry');
delete_option('gt_addon_telemetry_settings');
delete_option('gt_addon_telemetry_state');
