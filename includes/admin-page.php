<?php
if (!defined('ABSPATH')) exit;

// ==========================================
// REGISTRO DEL MENÚ EN EL ADMIN
// ==========================================
add_action('admin_menu', 'gt_addon_register_menu');

function gt_addon_register_menu()
{
    add_menu_page(
        'GTranslate Visual Addon',
        'GTranslate Visual Addon',
        'manage_options',
        'gt-addon',
        'gt_addon_render_page',
        'dashicons-translation',
        80
    );

    add_submenu_page(
        'gt-addon',
        esc_html__('Tools', 'gtranslate-visual-addon'),
        esc_html__('Tools', 'gtranslate-visual-addon'),
        'manage_options',
        'gt-addon-tools',
        'gt_addon_render_tools'
    );

    add_submenu_page(
        'gt-addon',
        esc_html__('Documentation', 'gtranslate-visual-addon'),
        esc_html__('Documentation', 'gtranslate-visual-addon'),
        'manage_options',
        'gt-addon-docs',
        'gt_addon_render_docs'
    );

    add_submenu_page(
        'gt-addon',
        '<span style="color: #00a32a; font-weight: bold;"><span class="dashicons dashicons-rocket" style="font-size: 16px; margin-top: 3px;"></span> ' . esc_html__('Upgrade to Pro', 'gtranslate-visual-addon') . '</span>',
        '<span style="color: #00a32a; font-weight: bold;"><span class="dashicons dashicons-rocket" style="font-size: 16px; margin-top: 3px;"></span> ' . esc_html__('Upgrade to Pro', 'gtranslate-visual-addon') . '</span>',
        'manage_options',
        'gt-addon-pro',
        'gt_addon_render_pro_info'
    );
}

function gt_addon_render_tools()
{
    include GT_ADDON_PATH . 'includes/debug-page.php';
}

function gt_addon_render_docs()
{
    include GT_ADDON_PATH . 'templates/documentation.php';
}

function gt_addon_render_pro_info()
{
    include GT_ADDON_PATH . 'templates/pro-info.php';
}

// ==========================================
// RENDER DE LA PÁGINA PRINCIPAL DEL PLUGIN
// ==========================================
function gt_addon_render_page()
{
    $available_languages = gt_addon_get_languages();
    $telemetry_settings = GT_Addon_Telemetry::get_settings();
    $website_url = 'https://tuwebmaster.com.ar/';
    $whatsapp_url = 'https://wa.me/5493544579655';
    $privacy_url = 'https://tuwebmaster.com.ar/politica-privacidad/';
    $editor_ui_dismissed = '1' === get_user_meta(get_current_user_id(), 'gt_addon_editor_ui_dismissed', true);

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only result flag after a nonce-protected admin-post action.
    $editor_ui_restored = isset($_GET['gt_editor_ui']) && 'restored' === sanitize_text_field(wp_unslash($_GET['gt_editor_ui']));

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- $_GET['lang'] is used strictly for safe view navigation.
    $lang_param = isset($_GET['lang']) ? sanitize_text_field(wp_unslash($_GET['lang'])) : '';
    $current_lang = ($lang_param && array_key_exists($lang_param, $available_languages))
        ? $lang_param
        : 'en';

    // Ordenar idiomas A→Z por nombre
    asort($available_languages);

    // ==========================================
    // LIMITACIÓN CORE LITE: Límite de Idiomas
    // ==========================================
    $max_languages = apply_filters('gt_addon_max_languages', 1);

    // Buscar qué idiomas ya tienen traducciones guardadas
    $configured_languages = [];
    foreach ($available_languages as $key => $label) {
        $trans = get_option('gt_addon_translations_' . $key, []);
        if (!empty($trans) && is_array($trans)) {
            $configured_languages[] = $key;
        }
    }

    // Si ya alcanzó el límite, bloquear los idiomas "nuevos"
    $limit_reached = count($configured_languages) >= $max_languages;
    // Obligar a que la vista se quede en uno de los idiomas configurados si el seleccionado actual está bloqueado
    if ($limit_reached && !in_array($current_lang, $configured_languages)) {
        $current_lang = !empty($configured_languages) ? $configured_languages[0] : 'en';
    }

    $lang = $current_lang;
?>
    <div class="wrap">
        <div class="gt-app">

            <!-- ===== SECTION 1: HEADER ===== -->
            <header class="gt-header">
                <div class="gt-brand">
                    <img class="gt-brand-logo" src="<?php echo esc_url(GT_ADDON_URL . 'assets/images/gt-addon-icon.jpg'); ?>" alt="" width="52" height="52">
                    <span class="gt-brand-name">GTranslate<br>Visual Addon</span>
                </div>
                <div>
                    <h1><?php esc_html_e('Custom Translations', 'gtranslate-visual-addon'); ?></h1>
                    <p><?php esc_html_e('Manage text substitutions for GTranslate centrally.', 'gtranslate-visual-addon'); ?></p>
                </div>
            </header>

            <?php
            if (function_exists('gt_addon_maybe_render_review_notice')) {
                gt_addon_maybe_render_review_notice();
            }
            ?>

            <div class="gt-admin-layout">
                <main class="gt-admin-main">

            <!-- ===== SECTION 2: CONTROL STRIP ===== -->
            <section class="gt-control-strip">
                <div class="gt-control-strip-left">
                    <span class="material-symbols-outlined">translate</span>
                    <label for="gt-lang-select"><?php esc_html_e('Active language:', 'gtranslate-visual-addon'); ?></label>
                </div>
                <form method="get" style="margin:0;">
                    <input type="hidden" name="page" value="gt-addon">
                    <select name="lang" id="gt-lang-select" class="gt-lang-select" onchange="this.form.submit()">
                        <?php foreach ($available_languages as $key => $label): ?>
                            <?php
                            $is_configured = in_array($key, $configured_languages);
                            // When the limit is reached, skip non-configured languages entirely
                            // (we don't show disabled options to avoid any appearance of locked features)
                            if ($limit_reached && !$is_configured) continue;
                            ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($current_lang, $key); ?>>
                                <?php echo esc_html($label); ?> (<?php echo esc_html($key); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php if ($limit_reached): ?>
                    <span style="font-size:12px; color:#777; margin-left:10px; display:inline-flex; align-items:center;">
                        <span class="material-symbols-outlined" style="font-size:14px; margin-right:4px;">info</span>
                        <?php
                        /* translators: %d: Number of languages supported in the free version */
                        printf(esc_html__('This version supports %d configured language. See GTranslate Visual Addon Pro for multi-language support.', 'gtranslate-visual-addon'), (int) $max_languages);
                        ?>
                    </span>
                <?php endif; ?>
            </section>

            <!-- ===== SECTION 3: TRANSLATIONS GRID ===== -->
            <section class="gt-grid-2">
                <?php
                if (file_exists(GT_ADDON_PATH . 'templates/form-language.php')) {
                    include GT_ADDON_PATH . 'templates/form-language.php';
                }
                if (file_exists(GT_ADDON_PATH . 'templates/list-language.php')) {
                    include GT_ADDON_PATH . 'templates/list-language.php';
                }
                ?>
            </section>

            <!-- ===== SECTION 4: UTILITIES GRID ===== -->
            <section class="gt-grid-2">
                <?php
                if (file_exists(GT_ADDON_PATH . 'templates/import-export.php')) {
                    include GT_ADDON_PATH . 'templates/import-export.php';
                }
                if (file_exists(GT_ADDON_PATH . 'templates/containers.php')) {
                    include GT_ADDON_PATH . 'templates/containers.php';
                }
                ?>
            </section>

                </main>

                <aside class="gt-admin-aside">
                    <section class="gt-sidebar-card gt-editor-ui-card">
                        <span class="material-symbols-outlined" aria-hidden="true">edit_note</span>
                        <h2><?php esc_html_e('Frontend editor controls', 'gtranslate-visual-addon'); ?></h2>
                        <?php if ($editor_ui_restored): ?>
                            <div class="notice notice-success inline">
                                <p><?php esc_html_e('The quick-start guide and floating button have been enabled again.', 'gtranslate-visual-addon'); ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($editor_ui_dismissed): ?>
                            <p><?php esc_html_e('The quick-start guide and floating Translation Mode button are hidden for your user.', 'gtranslate-visual-addon'); ?></p>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <input type="hidden" name="action" value="gt_addon_restore_editor_ui">
                                <?php wp_nonce_field('gt_addon_restore_editor_ui_action', 'gt_addon_restore_editor_ui_nonce'); ?>
                                <?php submit_button(__('Show guide and floating button again', 'gtranslate-visual-addon'), 'secondary', 'submit', false); ?>
                            </form>
                        <?php else: ?>
                            <p><?php esc_html_e('The quick-start guide and floating Translation Mode button are enabled for your user.', 'gtranslate-visual-addon'); ?></p>
                        <?php endif; ?>
                    </section>

                    <section class="gt-sidebar-card gt-services-card">
                        <span class="material-symbols-outlined" aria-hidden="true">handyman</span>
                        <h2><?php esc_html_e('Professional WordPress services', 'gtranslate-visual-addon'); ?></h2>
                        <p><?php esc_html_e('Web design, custom development, maintenance plans, performance improvements, and technical support from Tu WebMaster.', 'gtranslate-visual-addon'); ?></p>
                        <div class="gt-sidebar-actions">
                            <a class="button button-primary" href="<?php echo esc_url($website_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Visit Tu WebMaster', 'gtranslate-visual-addon'); ?></a>
                            <a class="button" href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('WhatsApp support', 'gtranslate-visual-addon'); ?></a>
                        </div>
                    </section>

                    <section class="gt-sidebar-card gt-telemetry-card">
                        <span class="material-symbols-outlined" aria-hidden="true">monitoring</span>
                        <h2><?php esc_html_e('Help improve GTranslate Visual Addon', 'gtranslate-visual-addon'); ?></h2>
                        <p><?php esc_html_e('Optional anonymous telemetry helps prioritize compatibility and product improvements. Disabled by default.', 'gtranslate-visual-addon'); ?></p>
                        <form method="post" action="options.php">
                            <?php settings_fields(GT_Addon_Telemetry::SETTINGS_GROUP); ?>
                            <label class="gt-telemetry-consent">
                                <input type="checkbox" name="<?php echo esc_attr(GT_Addon_Telemetry::SETTINGS_OPTION); ?>[enabled]" value="1" <?php checked(!empty($telemetry_settings['enabled'])); ?>>
                                <span>
                                    <strong><?php esc_html_e('I consent to anonymous weekly telemetry.', 'gtranslate-visual-addon'); ?></strong>
                                    <small><?php esc_html_e('Shared: random installation ID, WordPress/PHP/plugin versions, locale, translation and configured-language counts, plus compatibility flags for GTranslate, Pro, Elementor, and WooCommerce.', 'gtranslate-visual-addon'); ?></small>
                                </span>
                            </label>
                            <div class="gt-telemetry-details">
                                <p><strong><?php esc_html_e('Never shared:', 'gtranslate-visual-addon'); ?></strong> <?php esc_html_e('site URL, users, visitors, translation text, container selectors, license data, or browser user agents.', 'gtranslate-visual-addon'); ?></p>
                                <p><?php esc_html_e('Sent weekly to tuwebmaster.com.ar; retained up to 180 days. Disabling requests remote deletion.', 'gtranslate-visual-addon'); ?></p>
                                <p><a href="<?php echo esc_url($privacy_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Privacy policy', 'gtranslate-visual-addon'); ?></a></p>
                            </div>
                            <?php submit_button(__('Save telemetry preference', 'gtranslate-visual-addon'), 'secondary', 'submit', false); ?>
                        </form>
                    </section>
                </aside>
            </div>

        </div><!-- /.gt-app -->
    </div><!-- /.wrap -->
<?php
}
