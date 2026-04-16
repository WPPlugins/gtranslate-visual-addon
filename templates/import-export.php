<?php
if (!defined('ABSPATH')) exit;

$gt_addon_languages = gt_addon_get_languages();
asort($gt_addon_languages);

// Notificación de importación CSV exitosa
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Variables GET strictly used to render visual confirmation banners after redirect, no nonces needed.
$gt_addon_csv_status = isset($_GET['gt_csv']) ? sanitize_text_field(wp_unslash($_GET['gt_csv'])) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No nonces needed for rendering success banners.
$gt_addon_csv_n      = isset($_GET['gt_csv_n']) ? (int) sanitize_text_field(wp_unslash($_GET['gt_csv_n'])) : 0;
?>
<div class="gt-card-utility">
    <div class="gt-card-header">
        <span class="material-symbols-outlined gt-card-header-icon-dark">import_export</span>
        <h2><?php esc_html_e('Import / Export', 'gtranslate-visual-addon'); ?></h2>
    </div>

    <?php if ($gt_addon_csv_status === 'ok'): ?>
        <div style="background:#f0faf5;border:1px solid #b3e0cc;border-radius:8px;padding:10px 14px;font-size:13px;color:#007a47;margin-bottom:16px;display:flex;align-items:center;gap:8px;">
            <span class="material-symbols-outlined" style="font-size:18px;">check_circle</span>
            <strong>
                <?php
                /* translators: %d: Number of translations imported */
                printf(esc_html__('%d translations successfully imported from CSV.', 'gtranslate-visual-addon'), (int) $gt_addon_csv_n);
                ?>
            </strong>
        </div>
    <?php elseif ($gt_addon_csv_status): ?>
        <div style="background:#fff5f5;border:1px solid #f5c6c6;border-radius:8px;padding:10px 14px;font-size:13px;color:#c0392b;margin-bottom:16px;">
            <?php esc_html_e('Error importing CSV. Verify that the file is valid.', 'gtranslate-visual-addon'); ?>
        </div>
    <?php endif; ?>

    <!-- EXPORTAR JSON (DISPONIBLE EN LITE Y PRO) -->
    <div class="gt-sub-section">
        <h3><?php esc_html_e('Export JSON', 'gtranslate-visual-addon'); ?></h3>
        <p><?php esc_html_e('Complete backup of your saved translations.', 'gtranslate-visual-addon'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="gt_addon_export_translations">
            <?php wp_nonce_field('gt_addon_export_translations_action', 'gt_addon_export_nonce'); ?>
            <div class="gt-inline-row" style="margin-bottom:12px;">
                <select name="export_lang" id="export_lang" class="gt-select">
                    <?php foreach ($gt_addon_languages as $gt_addon_code => $gt_addon_label): ?>
                        <option value="<?php echo esc_attr($gt_addon_code); ?>"><?php echo esc_html($gt_addon_label); ?> (<?php echo esc_html($gt_addon_code); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="gt-btn-outline-blue">
                <span class="material-symbols-outlined" style="font-size:16px;">download</span>
                <?php esc_html_e('Export JSON', 'gtranslate-visual-addon'); ?>
            </button>
        </form>
    </div>

    <!-- IMPORTAR JSON (DISPONIBLE EN LITE Y PRO) -->
    <div class="gt-sub-section">
        <h3><?php esc_html_e('Import JSON', 'gtranslate-visual-addon'); ?></h3>
        <p><?php echo wp_kses_post(__('Import a previously exported <code>.json</code> file.', 'gtranslate-visual-addon')); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
            <input type="hidden" name="action" value="gt_addon_import_translations">
            <?php wp_nonce_field('gt_addon_import_translations_action', 'gt_addon_import_nonce'); ?>
            <div class="gt-inline-row" style="margin-bottom:8px;">
                <select name="import_lang" id="import_lang" class="gt-select">
                    <?php foreach ($gt_addon_languages as $gt_addon_code => $gt_addon_label): ?>
                        <option value="<?php echo esc_attr($gt_addon_code); ?>"><?php echo esc_html($gt_addon_label); ?> (<?php echo esc_html($gt_addon_code); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <input type="file" name="import_file" accept=".json" required class="gt-file-input" style="margin-bottom:12px;">
            <button type="submit" class="gt-btn-icon-blue" style="width:100%;justify-content:center;padding:10px 16px;">
                <span class="material-symbols-outlined" style="font-size:16px;">upload</span>
                <?php esc_html_e('Import JSON', 'gtranslate-visual-addon'); ?>
            </button>
        </form>
    </div>

    <!-- NOTA INFORMATIVA CSV (FREE VERSION) -->
    <!-- CSV import/export is available in GTranslate Visual Addon Pro, sold separately. -->
    <div class="gt-sub-section" style="margin-bottom:0; border:1px solid #dde9ff; background:#f5f8ff;">
        <h3 style="color:#2F67CA;">📋 <?php esc_html_e('CSV Workflow', 'gtranslate-visual-addon'); ?></h3>
        <p><?php esc_html_e('The CSV import/export workflow is available in GTranslate Visual Addon Pro, a separate premium plugin by Tu Web Master.', 'gtranslate-visual-addon'); ?></p>
        <p style="font-size:12px; color:#888; margin:0;">
            <?php esc_html_e('It allows you to manage hundreds of translations in a spreadsheet and upload them in seconds.', 'gtranslate-visual-addon'); ?>
            <a href="https://tuwebmaster.com.ar/product/gtranslate-addon-pro/" target="_blank" rel="noopener" style="color:#2F67CA;"><?php esc_html_e('Learn more →', 'gtranslate-visual-addon'); ?></a>
        </p>
    </div>

</div>