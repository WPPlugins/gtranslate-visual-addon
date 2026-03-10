<?php
if (!defined('ABSPATH')) exit;

// ---- Rutas ----
define('GT_ADDON_DEBUG_LOG', WP_CONTENT_DIR . '/uploads/gt-addon-debug.log');

// ---- Helper Global para LOGS PHP ----
if (!function_exists('gt_addon_write_log')) {
    function gt_addon_write_log($level, $module, $message, $data = null)
    {
        // Solo registrar si el debug está activo
        if (!get_option('gt_addon_debug_enabled', 0)) {
            return;
        }

        $timestamp = current_time('Y-m-d H:i:s');
        $linea     = "[{$timestamp}] [{$level}] [{$module}] {$message}";
        if ($data !== null) {
            $formatted_data = is_array($data) || is_object($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : (string)$data;
            if ($formatted_data !== '') {
                $linea .= "\n  DATA: " . $formatted_data;
            }
        }
        $linea .= "\n";

        // Usar LOCK_EX para prevenir colisiones si hay req. concurrentes
        file_put_contents(GT_ADDON_DEBUG_LOG, $linea, FILE_APPEND | LOCK_EX);
    }
}

// ---- Habilitar / Deshabilitar debug ----
add_action('wp_ajax_gt_addon_debug_toggle', 'gt_addon_debug_toggle');
function gt_addon_debug_toggle()
{
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));
    check_ajax_referer('gt_addon_debug_nonce', 'nonce');

    $enable = isset($_POST['enable']) && $_POST['enable'] === '1';
    update_option('gt_addon_debug_enabled', $enable ? 1 : 0);

    // Al desactivar: borrar log existente
    if (!$enable && file_exists(GT_ADDON_DEBUG_LOG)) {
        wp_delete_file(GT_ADDON_DEBUG_LOG);
    }

    wp_send_json_success(['enabled' => $enable]);
}

// ---- Recibir entradas de log desde JS ----
add_action('wp_ajax_gt_addon_debug_log', 'gt_addon_debug_log_entry');
function gt_addon_debug_log_entry()
{
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));
    if (!get_option('gt_addon_debug_enabled', 0)) wp_send_json_error('debug_off');

    check_ajax_referer('gt_addon_debug_nonce', 'nonce');

    $nivel   = sanitize_text_field(wp_unslash($_POST['level']   ?? 'INFO'));
    $modulo  = sanitize_text_field(wp_unslash($_POST['module']  ?? 'editor'));
    $mensaje = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
    $data    = isset($_POST['data']) ? sanitize_text_field(wp_unslash($_POST['data'])) : '';

    $timestamp = current_time('Y-m-d H:i:s');
    $linea     = "[{$timestamp}] [{$nivel}] [{$modulo}] {$mensaje}";
    if ($data) $linea .= "\n  DATA: {$data}";
    $linea .= "\n";

    file_put_contents(GT_ADDON_DEBUG_LOG, $linea, FILE_APPEND | LOCK_EX);
    wp_send_json_success();
}

// ---- Leer log (para el panel) ----
add_action('wp_ajax_gt_addon_debug_read', 'gt_addon_debug_read');
function gt_addon_debug_read()
{
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));
    check_ajax_referer('gt_addon_debug_nonce', 'nonce');

    $log = file_exists(GT_ADDON_DEBUG_LOG)
        ? file_get_contents(GT_ADDON_DEBUG_LOG)
        : '';

    wp_send_json_success(['log' => $log, 'enabled' => (bool) get_option('gt_addon_debug_enabled', 0)]);
}

// ---- Limpiar log ----
add_action('wp_ajax_gt_addon_debug_clear', 'gt_addon_debug_clear');
function gt_addon_debug_clear()
{
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));
    check_ajax_referer('gt_addon_debug_nonce', 'nonce');

    if (file_exists(GT_ADDON_DEBUG_LOG)) wp_delete_file(GT_ADDON_DEBUG_LOG);
    wp_send_json_success();
}

// ---- Descargar log ----
add_action('admin_post_gt_addon_debug_download', 'gt_addon_debug_download');
function gt_addon_debug_download()
{
    if (!current_user_can('manage_options')) wp_die(esc_html__('Unauthorized', 'gtranslate-visual-addon'));
    check_admin_referer('gt_addon_debug_download');

    if (!file_exists(GT_ADDON_DEBUG_LOG)) {
        wp_die(esc_html__('Log is not available.', 'gtranslate-visual-addon'));
    }

    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="gt-addon-debug-' . gmdate('Ymd-His') . '.log"');

    global $wp_filesystem;
    if (empty($wp_filesystem)) {
        require_once ABSPATH . '/wp-admin/includes/file.php';
        WP_Filesystem();
    }

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The output is raw text log data downloaded as a text/plain attachment, escaping would corrupt JSON entries.
    echo $wp_filesystem->get_contents(GT_ADDON_DEBUG_LOG);
    exit;
}
