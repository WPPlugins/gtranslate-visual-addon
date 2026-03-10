<?php
if (!defined('ABSPATH')) exit;

$gt_addon_option_name  = 'gt_addon_translations_' . $lang;
$gt_addon_action       = 'gt_addon_add_translation_' . $lang;
$gt_addon_nonce_action = 'gt_addon_add_translation_' . $lang . '_action';
$gt_addon_nonce_name   = 'gt_addon_nonce_' . $lang;
$gt_addon_language_name = gt_addon_get_languages()[$lang] ?? ucfirst($lang);
?>
<div class="gt-card-new">
    <div class="gt-card-header">
        <span class="material-symbols-outlined gt-card-header-icon-red">add_circle</span>
        <h2><?php esc_html_e('New translation', 'gtranslate-visual-addon'); ?></h2>
    </div>

    <form method="post" action="admin-post.php">
        <input type="hidden" name="action" value="<?php echo esc_attr($gt_addon_action); ?>">
        <?php wp_nonce_field($gt_addon_nonce_action, $gt_addon_nonce_name); ?>

        <div class="gt-field">
            <label for="gt_original_<?php echo esc_attr($lang); ?>"><?php esc_html_e('Original text (GTranslate)', 'gtranslate-visual-addon'); ?></label>
            <input
                class="gt-input"
                type="text"
                id="gt_original_<?php echo esc_attr($lang); ?>"
                name="gt_addon_original"
                placeholder="<?php esc_attr_e('Ex: Contact', 'gtranslate-visual-addon'); ?>"
                required />
        </div>

        <div class="gt-field">
            <label for="gt_translation_<?php echo esc_attr($lang); ?>"><?php esc_html_e('Your custom translation', 'gtranslate-visual-addon'); ?></label>
            <input
                class="gt-input"
                type="text"
                id="gt_translation_<?php echo esc_attr($lang); ?>"
                name="gt_addon_translation"
                placeholder="<?php esc_attr_e('Ex: Let\'s talk', 'gtranslate-visual-addon'); ?>"
                required />
        </div>

        <button type="submit" class="gt-btn-primary" style="margin-top:8px;">
            <span class="material-symbols-outlined" style="font-size:18px;">save</span>
            <?php esc_html_e('Save translation', 'gtranslate-visual-addon'); ?>
        </button>
    </form>
</div>