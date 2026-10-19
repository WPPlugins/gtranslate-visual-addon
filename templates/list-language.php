<?php
if (!defined('ABSPATH')) exit;

$gt_addon_option_name   = 'gt_addon_translations_' . $lang;
$gt_addon_nonce_action  = 'gt_addon_delete_translations_' . $lang . '_action';
$gt_addon_nonce_name    = 'gt_addon_delete_nonce_' . $lang;
$gt_addon_action        = 'gt_addon_delete_translations_' . $lang;
$gt_addon_translations  = (gt_addon_authorized_translations()[$lang] ?? []);
$gt_addon_language_name = gt_addon_get_languages()[$lang] ?? ucfirst($lang);
$gt_addon_count         = count($gt_addon_translations);
?>
<div class="gt-card-list">
    <div class="gt-list-header">
        <div class="gt-list-header-left">
            <span class="material-symbols-outlined gt-card-header-icon-blue">table_view</span>
            <h2 style="font-size:16px;font-weight:700;color:#111;margin:0;">
                <?php
                /* translators: %s: Language name */
                printf(esc_html__('Saved translations — %s', 'gtranslate-visual-addon'), esc_html($gt_addon_language_name));
                ?>
            </h2>
        </div>
        <span class="gt-list-count">
            <?php
            /* translators: %d: Number of saved translations */
            printf(esc_html__('%d items', 'gtranslate-visual-addon'), (int) $gt_addon_count);
            ?>
        </span>
    </div>

    <?php if (empty($gt_addon_translations)) : ?>
        <div class="gt-empty-state">
            <span class="material-symbols-outlined" style="font-size:32px;color:#ddd;display:block;margin-bottom:8px;">translate</span>
            <?php esc_html_e('No translations for this language.', 'gtranslate-visual-addon'); ?>
        </div>
    <?php else : ?>
        <!-- Formulario bulk (para "Eliminar seleccionadas") -->
        <form method="post" action="admin-post.php" id="gt-bulk-delete-<?php echo esc_attr($lang); ?>">
            <?php wp_nonce_field($gt_addon_nonce_action, $gt_addon_nonce_name); ?>
            <input type="hidden" name="action" value="<?php echo esc_attr($gt_addon_action); ?>">

            <div class="gt-table-wrap">
                <table class="gt-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Original', 'gtranslate-visual-addon'); ?></th>
                            <th><?php esc_html_e('Translation', 'gtranslate-visual-addon'); ?></th>
                            <th style="text-align:right;"><?php esc_html_e('Action', 'gtranslate-visual-addon'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gt_addon_translations as $gt_addon_original => $gt_addon_translated) : ?>
                            <tr>
                                <td><?php echo esc_html($gt_addon_original); ?></td>
                                <td><?php echo esc_html($gt_addon_translated); ?></td>
                                <td>
                                    <!-- Delete individual: checkbox oculto + submit per fila -->
                                    <button
                                        type="submit"
                                        class="gt-btn-delete"
                                        title="<?php esc_attr_e('Delete', 'gtranslate-visual-addon'); ?>"
                                        onclick="document.getElementById('del-<?php echo esc_attr(md5($lang . $gt_addon_original)); ?>').checked=true;">
                                        <span class="material-symbols-outlined" style="font-size:18px;">delete</span>
                                    </button>
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr('gt_addon_delete_original_' . $lang); ?>[]"
                                        value="<?php echo esc_attr($gt_addon_original); ?>"
                                        id="del-<?php echo esc_attr(md5($lang . $gt_addon_original)); ?>"
                                        style="display:none;" />
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
    <?php endif; ?>
</div>