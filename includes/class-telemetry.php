<?php
/**
 * Optional, consented telemetry for product compatibility decisions.
 *
 * @package GTranslateVisualAddon
 */

defined('ABSPATH') || exit;

final class GT_Addon_Telemetry
{
    const SETTINGS_OPTION = 'gt_addon_telemetry_settings';
    const STATE_OPTION = 'gt_addon_telemetry_state';
    const SETTINGS_GROUP = 'gt_addon_telemetry_group';
    const CRON_HOOK = 'gt_addon_send_telemetry';
    const ENDPOINT = 'https://tuwebmaster.com.ar/wp-json/tuwebmaster/v1/telemetry';
    const PLUGIN_SLUG = 'gtranslate-visual-addon';

    public static function init()
    {
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_filter('cron_schedules', [__CLASS__, 'add_weekly_schedule']);
        add_action(self::CRON_HOOK, [__CLASS__, 'send']);
        add_action('init', [__CLASS__, 'ensure_schedule']);
        add_action('update_option_' . self::SETTINGS_OPTION, [__CLASS__, 'handle_update'], 10, 2);
        add_action('add_option_' . self::SETTINGS_OPTION, [__CLASS__, 'handle_add'], 10, 2);
    }

    public static function activate()
    {
        self::ensure_schedule();
    }

    public static function deactivate()
    {
        wp_clear_scheduled_hook(self::CRON_HOOK);
    }

    public static function register_settings()
    {
        register_setting(
            self::SETTINGS_GROUP,
            self::SETTINGS_OPTION,
            [
                'type' => 'array',
                'sanitize_callback' => [__CLASS__, 'sanitize_settings'],
                'default' => ['enabled' => false],
            ]
        );
    }

    public static function sanitize_settings($input)
    {
        return ['enabled' => is_array($input) && !empty($input['enabled'])];
    }

    public static function add_weekly_schedule($schedules)
    {
        $schedules['gt_addon_weekly'] = [
            'interval' => 7 * DAY_IN_SECONDS,
            'display' => esc_html__('Once weekly', 'gtranslate-visual-addon'),
        ];

        return $schedules;
    }

    public static function handle_add($option, $value)
    {
        unset($option);
        self::apply_consent(false, is_array($value) && !empty($value['enabled']));
    }

    public static function handle_update($old_value, $new_value)
    {
        $was_enabled = is_array($old_value) && !empty($old_value['enabled']);
        $is_enabled = is_array($new_value) && !empty($new_value['enabled']);
        self::apply_consent($was_enabled, $is_enabled);
    }

    private static function apply_consent($was_enabled, $is_enabled)
    {
        if ($is_enabled) {
            $state = self::get_state();
            if (empty($state['installation_id']) || !wp_is_uuid($state['installation_id'])) {
                $state = [
                    'installation_id' => wp_generate_uuid4(),
                    'consented_at' => time(),
                ];
                update_option(self::STATE_OPTION, $state, false);
            }
            self::ensure_schedule();
        } elseif ($was_enabled) {
            self::delete_remote();
            wp_clear_scheduled_hook(self::CRON_HOOK);
            delete_option(self::STATE_OPTION);
        }
    }

    public static function ensure_schedule()
    {
        if (!self::is_enabled()) {
            return;
        }

        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + MINUTE_IN_SECONDS, 'gt_addon_weekly', self::CRON_HOOK);
        }
    }

    public static function send()
    {
        if (!self::is_enabled()) {
            return;
        }

        $state = self::get_state();
        if (empty($state['installation_id']) || !wp_is_uuid($state['installation_id'])) {
            return;
        }

        $response = wp_remote_post(
            self::ENDPOINT,
            [
                'timeout' => 10,
                'redirection' => 2,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'GTranslate-Visual-Addon/' . GT_ADDON_VERSION,
                ],
                'body' => wp_json_encode(self::build_payload($state['installation_id'])),
            ]
        );

        $state['last_attempt'] = time();
        $state['last_status'] = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        update_option(self::STATE_OPTION, $state, false);
    }

    private static function build_payload($installation_id)
    {
        $translation_count = 0;
        $configured_languages = 0;

        if (function_exists('gt_addon_get_languages')) {
            foreach (array_keys(gt_addon_get_languages()) as $language) {
                $translations = get_option('gt_addon_translations_' . $language, []);
                if (is_array($translations) && !empty($translations)) {
                    ++$configured_languages;
                    $translation_count += count($translations);
                }
            }
        }

        return [
            'action' => 'ping',
            'plugin_slug' => self::PLUGIN_SLUG,
            'installation_id' => $installation_id,
            'plugin_version' => GT_ADDON_VERSION,
            'wp_version' => get_bloginfo('version'),
            'php_version' => PHP_VERSION,
            'locale' => get_locale(),
            'metrics' => [
                'configured_languages' => $configured_languages,
                'translations' => $translation_count,
                'gtranslate' => defined('GTRANSLATE_VERSION') ||
                    class_exists('GTranslate') ||
                    in_array('gtranslate/gtranslate.php', (array) get_option('active_plugins', []), true),
                'pro' => defined('GT_ADDON_PRO_VERSION'),
                'elementor' => defined('ELEMENTOR_VERSION'),
                'woocommerce' => defined('WC_VERSION'),
            ],
        ];
    }

    private static function delete_remote()
    {
        $state = self::get_state();
        if (empty($state['installation_id']) || !wp_is_uuid($state['installation_id'])) {
            return;
        }

        wp_remote_post(
            self::ENDPOINT,
            [
                'timeout' => 10,
                'redirection' => 2,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'GTranslate-Visual-Addon/' . GT_ADDON_VERSION,
                ],
                'body' => wp_json_encode([
                    'action' => 'delete',
                    'plugin_slug' => self::PLUGIN_SLUG,
                    'installation_id' => $state['installation_id'],
                ]),
            ]
        );
    }

    public static function is_enabled()
    {
        $settings = get_option(self::SETTINGS_OPTION, []);
        return is_array($settings) && !empty($settings['enabled']);
    }

    public static function get_settings()
    {
        $settings = get_option(self::SETTINGS_OPTION, []);
        return wp_parse_args(is_array($settings) ? $settings : [], ['enabled' => false]);
    }

    private static function get_state()
    {
        $state = get_option(self::STATE_OPTION, []);
        return is_array($state) ? $state : [];
    }
}

GT_Addon_Telemetry::init();
