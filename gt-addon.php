<?php

/**
 * Plugin Name: GTranslate Visual Addon
 * Plugin URI: https://tuwebmaster.com.ar/product/gtranslate-addon-pro/
 * Description: Visual frontend translation editor that expands GTranslate capabilities. Select any text on your website and translate it in real-time. This is the free and limited version.
 * Version: 3.5.4
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: gtranslate
 * Author: Tu WebMaster
 * Author URI: https://tuwebmaster.com.ar/
 * License: GPLv2 or later
 * Text Domain: gtranslate-visual-addon
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define variables globales del Lite
define('GT_ADDON_VERSION', '3.5.4');
define('GT_ADDON_PATH', plugin_dir_path(__FILE__));
define('GT_ADDON_URL', plugin_dir_url(__FILE__));

require_once GT_ADDON_PATH . 'includes/class-telemetry.php';

register_activation_hook(__FILE__, 'gt_addon_register_activation_timestamp');

function gt_addon_register_activation_timestamp()
{
    if (false === get_option('gt_addon_activated_at', false)) {
        add_option('gt_addon_activated_at', time(), '', 'no');
    }
    GT_Addon_Telemetry::activate();
}

register_deactivation_hook(__FILE__, ['GT_Addon_Telemetry', 'deactivate']);

// NOTE: gt_addon_is_pro() has been removed per WordPress.org plugin review guidelines.
// Pro version features are sold and served from the author's own site.

/**
 * Filtro Limite Idiomas (Lite)
 * Permite a la versión Pro anular el límite retornando > 0 o 9999.
 */
function gt_addon_max_languages()
{
    return apply_filters('gt_addon_max_languages', 1); // 1 = Sólo admite la selección de 1 idioma en ajustes.
}

/**
 * Filtro Limite Traducciones Visuales (Lite)
 * Permite a la versión Pro anular el límite retornando > 0 o 9999.
 */
function gt_addon_max_strings()
{
    return apply_filters('gt_addon_max_strings', 10); // 10 = Traducciones máximas permitidas.
}

/**
 * Inicialización principal
 */
add_action('plugins_loaded', 'gt_addon_init');

function gt_addon_init()
{
    // Cargar utilidades y configuraciones base
    require_once GT_ADDON_PATH . 'includes/utils.php';
    require_once GT_ADDON_PATH . 'includes/languages.php';

    // Cargar núcleo de funcionalidades
    require_once GT_ADDON_PATH . 'includes/translations.php';
    require_once GT_ADDON_PATH . 'includes/containers.php';
    require_once GT_ADDON_PATH . 'includes/seo-meta.php';
    require_once GT_ADDON_PATH . 'includes/editor-ui-preferences.php';

    // Cargar procesamiento AJAX y peticiones POST
    require_once GT_ADDON_PATH . 'includes/ajax.php';
    require_once GT_ADDON_PATH . 'includes/debug-ajax.php';

    // Cargar vistas del panel de control
    if (is_admin()) {
        require_once GT_ADDON_PATH . 'includes/review-notice.php';
        require_once GT_ADDON_PATH . 'includes/admin-page.php';
    }
}

// ===============================================
// CARGA DE SCRIPTS Y ESTILOS (Backend y Frontend)
// ===============================================
// EDITOR FRONTEND (solo admins)
// =========================
/**
 * Comprueba si la petición pertenece a un editor visual o a una vista de edición.
 *
 * El motor público de traducciones sigue cargando en estas vistas. Solamente se
 * omiten los controles privados que permiten crear traducciones.
 *
 * @return bool
 */
function gt_addon_is_editor_context()
{
    if (is_admin() || is_customize_preview()) {
        return true;
    }

    $editor_query_flags = [
        'elementor-preview',
        'et_fb',
        'et_bfb',
        'et_pb_preview',
        'fl_builder',
        'brizy-edit-iframe',
        'ct_builder',
        'ct_inner',
        'oxygen_iframe',
        'tve',
        'tcbf',
        'vc_editable',
        'vc_action',
        'cornerstone_preview',
        'cs-render-element',
        'breakdance',
        'breakdance_iframe',
        'bricks',
        'bricks_preview',
        'zionbuilder-preview',
    ];

    foreach ($editor_query_flags as $editor_query_flag) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only context detection; no request data is processed or changed.
        if (isset($_GET[$editor_query_flag])) {
            return true;
        }
    }

    if (
        did_action('elementor/loaded')
        && class_exists('\Elementor\Plugin')
        && isset(\Elementor\Plugin::$instance->preview)
        && \Elementor\Plugin::$instance->preview->is_preview_mode()
    ) {
        return true;
    }

    if (function_exists('et_fb_is_enabled') && et_fb_is_enabled()) {
        return true;
    }

    if (class_exists('FLBuilderModel') && \FLBuilderModel::is_builder_active()) {
        return true;
    }

    /**
     * Permite que otros constructores excluyan sus propias vistas de edición.
     *
     * @param bool $is_editor_context Si la petición actual es un editor.
     */
    return (bool) apply_filters('gt_addon_is_editor_context', false);
}

/**
 * Indica si los controles privados del editor visual deben estar disponibles.
 *
 * @return bool
 */
function gt_addon_should_load_visual_editor()
{
    return current_user_can('manage_options') && !gt_addon_is_editor_context();
}

add_action('admin_bar_menu', 'gt_addon_add_toolbar_button', 100);
function gt_addon_add_toolbar_button($wp_admin_bar)
{
    if (!is_admin_bar_showing() || !gt_addon_should_load_visual_editor()) {
        return;
    }

    // Botón principal (El botón hijo CSV se inyecta vía el Addon Pro)
    $wp_admin_bar->add_node([
        'id'    => 'gt-addon-editor',
        'title' => '✏️ ' . esc_html__('Translation Mode', 'gtranslate-visual-addon'),
        'href'  => '#',
        'meta'  => ['title' => esc_attr__('Activate GTranslate Visual Addon translation editor', 'gtranslate-visual-addon')],
    ]);
}

add_action('admin_enqueue_scripts', 'gt_addon_enqueue_admin_assets');
add_action('wp_enqueue_scripts', 'gt_addon_enqueue_frontend_assets');

function gt_addon_enqueue_admin_assets($hook)
{
    if (!in_array($hook, ['toplevel_page_gt-addon', 'gt-addon_page_gt-addon-tools'])) {
        return;
    }

    wp_enqueue_style('gt-addon-font-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap', [], '1.0.0');
    wp_enqueue_style('gt-addon-material-symbols', 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200', [], '1.0.0');

    if ($hook === 'toplevel_page_gt-addon') {
        wp_enqueue_style('gt-addon-admin-style', GT_ADDON_URL . 'assets/css/admin.css', ['gt-addon-font-inter', 'gt-addon-material-symbols'], GT_ADDON_VERSION);
    } elseif ($hook === 'gt-addon_page_gt-addon-tools') {
        wp_enqueue_style('gt-addon-debug-style', GT_ADDON_URL . 'assets/css/gt-addon-debug.css', ['gt-addon-font-inter', 'gt-addon-material-symbols'], GT_ADDON_VERSION);
        wp_enqueue_script('gt-addon-debug-script', GT_ADDON_URL . 'assets/js/gt-addon-debug.js', [], GT_ADDON_VERSION, true);
        wp_localize_script('gt-addon-debug-script', 'gtAddonDebug', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('gt_addon_debug_nonce'),
            'i18n'    => [
                'confirm_clear' => __('Clear the log?', 'gtranslate-visual-addon'),
                'no_entries'    => __('No entries.', 'gtranslate-visual-addon'),
            ],
        ]);
    }
}

function gt_addon_enqueue_frontend_assets()
{
    // 1. Encolar el script PÚBLICO que aplica las traducciones a todos los visitantes
    wp_enqueue_script('gt-addon-js', GT_ADDON_URL . 'assets/js/gt-addon.js', [], GT_ADDON_VERSION, true);

    $all_translations = [];
    foreach (gt_addon_get_languages() as $code => $label) {
        $all_translations[$code] = get_option("gt_addon_translations_{$code}", []);
    }

    wp_localize_script('gt-addon-js', 'gtAddonSettings', [
        'translations' => $all_translations,
        'containers'   => get_option('gt_addon_containers', [])
    ]);

    // 2. Encolar los scripts PRIVADOS solo para administradores en el frontend público.
    if (gt_addon_should_load_visual_editor()) {
        // Encolar tipografías necesarias para el UI del editor visual
        wp_enqueue_style('gt-addon-font-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap', [], '1.0.0');
        wp_enqueue_style('gt-addon-material-symbols', 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200', [], '1.0.0');

        // TODO: En Fase 4, la versión Pro decidirá si encolar el script completo SEO, etc.
        wp_enqueue_style('gt-addon-editor-style', GT_ADDON_URL . 'assets/css/gt-addon-editor.css', ['gt-addon-font-inter', 'gt-addon-material-symbols'], GT_ADDON_VERSION);
        wp_enqueue_script('gt-addon-editor-script', GT_ADDON_URL . 'assets/js/gt-addon-editor.js', [], GT_ADDON_VERSION, true);

        $max_languages = apply_filters('gt_addon_max_languages', 1);
        $configured_languages = [];
        foreach (gt_addon_get_languages() as $key => $label) {
            $trans = get_option('gt_addon_translations_' . $key, []);
            if (!empty($trans) && is_array($trans)) {
                $configured_languages[] = $key;
            }
        }

        // Preparar el objeto Settings completo para el Editor JavaScript
        $editor_settings = [
            'ajaxUrl'      => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce('gt_addon_editor_nonce'),
            'languages'    => gt_addon_get_languages(),
            'debugEnabled' => get_option('gt_addon_debug_enabled', 'no') === 'yes',
            'debugNonce'   => wp_create_nonce('gt_addon_debug_nonce'),
            'editorUiDismissed' => '1' === get_user_meta(get_current_user_id(), 'gt_addon_editor_ui_dismissed', true),
            'editorUiPreferenceNonce' => wp_create_nonce('gt_addon_editor_ui_preference_nonce'),
            'translations' => $all_translations,
            'containers'   => get_option('gt_addon_containers', []),
            'maxLanguages' => $max_languages,
            'configuredLanguages' => $configured_languages,
            'i18n'         => [
                'translation_mode_on' => esc_html__('✏️ Translation Mode ON', 'gtranslate-visual-addon'),
                'translation_mode'    => esc_html__('✏️ Translation Mode', 'gtranslate-visual-addon'),
                'fallback_guide_title' => esc_html__('How to use Translation Mode', 'gtranslate-visual-addon'),
                'fallback_step_language' => esc_html__('Choose the target language in GTranslate.', 'gtranslate-visual-addon'),
                'fallback_step_mode'  => esc_html__('Turn Translation Mode on.', 'gtranslate-visual-addon'),
                'fallback_step_translate' => esc_html__('Select text and add your custom translation.', 'gtranslate-visual-addon'),
                'fallback_step_finish' => esc_html__('Press Translation Mode again when you finish editing.', 'gtranslate-visual-addon'),
                'fallback_step_existing' => esc_html__('When you return to Translation Mode, existing custom translations will appear underlined.', 'gtranslate-visual-addon'),
                'fallback_button_location' => esc_html__('Use the floating Translation Mode button in the lower-right corner.', 'gtranslate-visual-addon'),
                'fallback_close'      => esc_attr__('Close instructions', 'gtranslate-visual-addon'),
                'fallback_dismiss'    => esc_attr__('Hide Translation Mode controls', 'gtranslate-visual-addon'),
                'editor_ui_dialog_title' => esc_html__('Hide the Translation Mode controls?', 'gtranslate-visual-addon'),
                'editor_ui_dialog_description' => esc_html__('The quick-start guide and floating button will be hidden. Translation Mode will still be available from the WordPress admin bar.', 'gtranslate-visual-addon'),
                'editor_ui_dialog_restore' => esc_html__('You can show them again at any time from WordPress Dashboard → GTranslate Visual Addon → Frontend editor controls.', 'gtranslate-visual-addon'),
                'editor_ui_dialog_remember' => esc_html__('Remember my decision and hide both the guide and floating button on future pages.', 'gtranslate-visual-addon'),
                'editor_ui_dialog_hide' => esc_html__('Hide controls', 'gtranslate-visual-addon'),
                'editor_ui_dialog_error' => esc_html__('Your preference could not be saved. Please try again.', 'gtranslate-visual-addon'),
                'custom_translation'  => esc_html__('Custom translation', 'gtranslate-visual-addon'),
                'selected_fragments'  => esc_html__('selected fragments', 'gtranslate-visual-addon'),
                'already_customized'  => esc_html__('✓ Already customized: "', 'gtranslate-visual-addon'),
                'gtranslate_text'     => esc_html__('GTranslate Text', 'gtranslate-visual-addon'),
                'your_translation'    => esc_html__('Your translation', 'gtranslate-visual-addon'),
                'your_translation_ph' => esc_attr__('Your translation...', 'gtranslate-visual-addon'),
                'close'               => esc_html__('Close', 'gtranslate-visual-addon'),
                'cancel'              => esc_html__('Cancel', 'gtranslate-visual-addon'),
                'save'                => esc_html__('💾 Save', 'gtranslate-visual-addon'),
                'limit_reached_free'  => esc_html__('You have reached the language limit of the free version. New language translations cannot be saved.', 'gtranslate-visual-addon'),
                'saving'              => esc_html__('⏳ Saving...', 'gtranslate-visual-addon'),
                'limit_reached'       => esc_html__('Limit reached', 'gtranslate-visual-addon'),
                'saved'               => esc_html__('✓ Saved', 'gtranslate-visual-addon'),
                'partial'             => esc_html__('⚠ Partial', 'gtranslate-visual-addon'),
                'network_error'       => esc_html__('✖ Network error', 'gtranslate-visual-addon'),
                'language_unknown'    => esc_html__('The active language could not be determined. Choose a language and select the text again.', 'gtranslate-visual-addon'),
                'language_changed'    => esc_html__('The language changed after you opened the editor. Select the text again before saving.', 'gtranslate-visual-addon'),
                'modal_title'         => esc_html__('You have unleashed its full potential!', 'gtranslate-visual-addon'),
                'modal_desc1'         => esc_html__('You have reached the 10 translations limit of the free version.', 'gtranslate-visual-addon'),
                'modal_pro_unlocks'   => esc_html__('The Pro version unlocks:', 'gtranslate-visual-addon'),
                'modal_feat1'         => esc_html__('✨ Unlimited visual translations', 'gtranslate-visual-addon'),
                'modal_feat2'         => esc_html__('✨ Multiple simultaneous languages', 'gtranslate-visual-addon'),
                'modal_feat3'         => esc_html__('✨ Meta Titles and OpenGraph SEO translation', 'gtranslate-visual-addon'),
                'modal_feat4'         => esc_html__('✨ Custom CSS Selectors (Ideal for Sliders and Elementor)', 'gtranslate-visual-addon'),
                'modal_feat5'         => esc_html__('✨ Mass import (CSV)', 'gtranslate-visual-addon'),
                'modal_btn'           => esc_html__('Get GTranslate Visual Addon Pro', 'gtranslate-visual-addon'),
            ]
        ];

        // El JS original buscaba `window.gtAddonSettings.translations` y `window.gtAddonEditorSettings` (mezclado)
        // Localizamos ambos para asegurar máxima retrocompatibilidad con el JS no-tocado.
        wp_localize_script('gt-addon-editor-script', 'gtAddonEditorSettings', $editor_settings);
        wp_localize_script('gt-addon-editor-script', 'gtAddonSettings', $editor_settings);
    }
}
