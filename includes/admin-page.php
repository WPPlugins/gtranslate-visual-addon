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
                <div style="display:flex; align-items:center; gap:14px;">
                    <svg fill="none" height="52" viewBox="0 0 52 52" width="52" xmlns="http://www.w3.org/2000/svg">
                        <rect fill="#DD5656" height="52" rx="10" width="52"></rect>
                        <path d="M16 16H36M26 16V36" stroke="white" stroke-linecap="round" stroke-width="3.5"></path>
                    </svg>
                    <span style="font-family:Inter,sans-serif; font-size:20px; font-weight:700; color:#222; line-height:1.2;">GTranslate<br>Visual Addon</span>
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

        </div><!-- /.gt-app -->
    </div><!-- /.wrap -->
<?php
}
