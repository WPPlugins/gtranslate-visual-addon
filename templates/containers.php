<?php
if (!defined('ABSPATH')) exit;

$gt_addon_containers = get_option('gt_addon_containers', []);
if (!is_array($gt_addon_containers)) $gt_addon_containers = [];
?>
<div class="gt-card-utility">
    <div class="gt-card-header">
        <span class="material-symbols-outlined gt-card-header-icon-dark">css</span>
        <h2><?php esc_html_e('Additional CSS Selectors', 'gtranslate-visual-addon'); ?></h2>
    </div>
    <p class="gt-desc">
        <?php echo wp_kses_post(__('Define selectors where the plugin should look for text to translate.<br>Example: <code>#my-id</code> or <code>.my-class</code>', 'gtranslate-visual-addon')); ?>
    </p>

    <!-- NOTA INFORMATIVA (FREE VERSION) -->
    <!-- CSS Selectors management is available in GTranslate Visual Addon Pro, sold separately. -->
    <div style="background:#f8f9ff; border:1px solid #dde9ff; border-radius:8px; padding:16px;">
        <p style="font-size:13px; color:#444; margin:0 0 8px;">
            <?php esc_html_e('The Additional CSS Selectors feature is available in GTranslate Visual Addon Pro, a separate premium plugin.', 'gtranslate-visual-addon'); ?>
        </p>
        <p style="font-size:12px; color:#888; margin:0;">
            <?php esc_html_e('It allows you to define custom CSS selectors so GTranslate can reach text inside sliders, Elementor widgets, and other page builders.', 'gtranslate-visual-addon'); ?>
            <a href="https://tuwebmaster.com.ar/product/gtranslate-addon-pro/" target="_blank" rel="noopener" style="color:#2F67CA;"><?php esc_html_e('Learn more →', 'gtranslate-visual-addon'); ?></a>
        </p>
    </div>

</div>