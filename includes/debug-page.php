<?php
if (!defined('ABSPATH')) exit;

// ---- Render del panel -----
// Esta función ahora es llamada desde `gt_addon_render_tools()` en `admin-page.php`
$gt_addon_enabled  = (bool) get_option('gt_addon_debug_enabled', 0);
$gt_addon_log      = file_exists(GT_ADDON_DEBUG_LOG) ? file_get_contents(GT_ADDON_DEBUG_LOG) : '';
$gt_addon_post_url = admin_url('admin-post.php');
?>

<div class="wrap">
    <h1><?php esc_html_e('Tools and Diagnostics', 'gtranslate-visual-addon'); ?></h1>
    <p><?php esc_html_e('Use this section to monitor the behavior of the translation engine and detect frontend issues.', 'gtranslate-visual-addon'); ?></p>

    <div class="gt-debug-wrap" id="gt-debug-panel">
        <!-- HEADER -->
        <div class="gt-debug-header">
            <div class="gt-debug-title">
                <h2><?php esc_html_e('Debug Log Console', 'gtranslate-visual-addon'); ?></h2>
            </div>
            <div class="gt-debug-status">
                <span class="gt-debug-dot <?php echo $gt_addon_enabled ? 'active' : ''; ?>" id="gt-debug-dot"></span>
                <span class="gt-debug-status-text <?php echo $gt_addon_enabled ? 'active' : ''; ?>" id="gt-debug-status-text">
                    <?php echo $gt_addon_enabled ? esc_html__('Log Active', 'gtranslate-visual-addon') : esc_html__('Log Inactive', 'gtranslate-visual-addon'); ?>
                </span>
            </div>
        </div>

        <!-- CONTROLS -->
        <div class="gt-debug-controls">
            <?php if (!$gt_addon_enabled): ?>
                <button class="button button-primary gt-dbtn-enable" onclick="gtDebugToggle(1)"><?php esc_html_e('Enable Debugging', 'gtranslate-visual-addon'); ?></button>
            <?php else: ?>
                <button class="button button-secondary gt-dbtn-disable" onclick="gtDebugToggle(0)"><?php esc_html_e('Disable Debugging', 'gtranslate-visual-addon'); ?></button>
            <?php endif; ?>
            <button class="button button-secondary gt-dbtn-clear" onclick="gtDebugClear()"><?php esc_html_e('Clear Log', 'gtranslate-visual-addon'); ?></button>
            <button class="button button-secondary gt-dbtn-refresh" onclick="gtDebugRefresh()">↻ <?php esc_html_e('Refresh', 'gtranslate-visual-addon'); ?></button>
            <?php if ($gt_addon_log): ?>
                <form method="post" action="<?php echo esc_url($gt_addon_post_url); ?>" style="display:inline;">
                    <input type="hidden" name="action" value="gt_addon_debug_download">
                    <?php wp_nonce_field('gt_addon_debug_download', '_wpnonce', true, true); ?>
                    <button type="submit" class="button button-secondary gt-dbtn-download">↓ <?php esc_html_e('Download .log', 'gtranslate-visual-addon'); ?></button>
                </form>
            <?php endif; ?>
            <label class="gt-debug-autorefresh" style="margin-left:auto; display:flex; align-items:center; gap:5px;">
                <input type="checkbox" id="gt-autorefresh" onchange="gtAutoRefreshToggle(this.checked)">
                <?php esc_html_e('Auto-refresh (3s)', 'gtranslate-visual-addon'); ?>
            </label>
        </div>

        <!-- TERMINAL WINDOW -->
        <div class="gt-debug-terminal">
            <div class="gt-debug-terminal-bar">
                <span class="gt-terminal-title"><?php esc_html_e('File:', 'gtranslate-visual-addon'); ?> gt-addon-debug.log — <?php esc_html_e('Size:', 'gtranslate-visual-addon'); ?> <?php echo file_exists(GT_ADDON_DEBUG_LOG) ? esc_html(size_format(filesize(GT_ADDON_DEBUG_LOG))) : '0 B'; ?></span>
            </div>
            <pre class="gt-debug-log" id="gt-log-output"><?php
                                                            if (!$gt_addon_log) {
                                                                echo '<div class="gt-debug-empty">' . esc_html__('No registered events. Enable debug and browse the site to capture interactions.', 'gtranslate-visual-addon') . '</div>';
                                                            } else {
                                                                echo esc_html($gt_addon_log);
                                                            }
                                                            ?></pre>
        </div>

    </div><!-- /.gt-debug-wrap -->
</div><!-- /.wrap -->