<?php
if (!defined('ABSPATH')) {
    exit;
}

const GT_ADDON_REVIEW_NOTICE_MIN_SAVES = 3;
const GT_ADDON_REVIEW_NOTICE_REMIND_SECONDS = 30 * DAY_IN_SECONDS;
const GT_ADDON_REVIEW_NOTICE_MIN_ACTIVE_SECONDS = 7 * DAY_IN_SECONDS;

add_action('admin_init', 'gt_addon_review_notice_ensure_activation_timestamp');
add_action('admin_post_gt_addon_review_notice', 'gt_addon_handle_review_notice_action');

function gt_addon_review_notice_ensure_activation_timestamp()
{
    if (false === get_option('gt_addon_activated_at', false)) {
        add_option('gt_addon_activated_at', time(), '', 'no');
    }
}

function gt_addon_review_notice_increment_saved_count()
{
    $saved_count = absint(get_option('gt_addon_review_notice_saved_count', 0));
    update_option('gt_addon_review_notice_saved_count', $saved_count + 1, 'no');
}

function gt_addon_review_notice_should_render()
{
    if (!current_user_can('manage_options')) {
        return false;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && 'toplevel_page_gt-addon' !== $screen->id) {
        return false;
    }

    if ('yes' === get_option('gt_addon_review_notice_dismissed', 'no')) {
        return false;
    }

    $remind_at = absint(get_option('gt_addon_review_notice_remind_at', 0));
    if ($remind_at > time()) {
        return false;
    }

    $saved_count = absint(get_option('gt_addon_review_notice_saved_count', 0));
    if ($saved_count >= GT_ADDON_REVIEW_NOTICE_MIN_SAVES) {
        return true;
    }

    $activated_at = absint(get_option('gt_addon_activated_at', 0));
    if (!$activated_at) {
        add_option('gt_addon_activated_at', time(), '', 'no');
        return false;
    }

    return (time() - $activated_at) >= GT_ADDON_REVIEW_NOTICE_MIN_ACTIVE_SECONDS;
}

function gt_addon_maybe_render_review_notice()
{
    if (!gt_addon_review_notice_should_render()) {
        return;
    }

    $review_url = 'https://wordpress.org/support/plugin/gtranslate-visual-addon/reviews/#new-post';
    $support_url = 'https://wordpress.org/support/plugin/gtranslate-visual-addon/';
?>
    <aside class="gt-addon-review-notice" aria-labelledby="gt-addon-review-title">
        <div class="gt-addon-review-logo" aria-hidden="true">
            <img src="<?php echo esc_url(GT_ADDON_URL . 'assets/images/gt-addon-icon.jpg'); ?>" alt="" width="64" height="64">
        </div>

        <div class="gt-addon-review-content">
            <span class="gt-addon-review-eyebrow">
                <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
                <?php esc_html_e('A small gesture, a huge boost', 'gtranslate-visual-addon'); ?>
            </span>
            <h2 id="gt-addon-review-title"><?php esc_html_e('GTranslate Visual Addon helped you fix a translation?', 'gtranslate-visual-addon'); ?></h2>
            <p><?php esc_html_e('A quick WordPress.org review helps other site owners find this plugin. If something did not work as expected, open a support topic and we will review it.', 'gtranslate-visual-addon'); ?></p>
            <p class="gt-addon-review-human-note"><?php esc_html_e('Every review makes a real difference to us. It gives us a wonderful boost of motivation to keep releasing updates and making the plugin better for everyone.', 'gtranslate-visual-addon'); ?></p>

            <div class="gt-addon-review-actions">
                <a class="gt-addon-review-button gt-addon-review-button-primary" href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer">
                    <span class="material-symbols-outlined" aria-hidden="true">rate_review</span>
                    <?php esc_html_e('Leave a review', 'gtranslate-visual-addon'); ?>
                </a>
                <a class="gt-addon-review-button gt-addon-review-button-secondary" href="<?php echo esc_url($support_url); ?>" target="_blank" rel="noopener noreferrer">
                    <span class="material-symbols-outlined" aria-hidden="true">forum</span>
                    <?php esc_html_e('Need help?', 'gtranslate-visual-addon'); ?>
                </a>
            </div>

            <div class="gt-addon-review-preferences">
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('gt_addon_review_notice_action'); ?>
                    <input type="hidden" name="action" value="gt_addon_review_notice">
                    <input type="hidden" name="gt_addon_review_notice_action" value="remind_later">
                    <button type="submit" class="gt-addon-review-link"><?php esc_html_e('Remind me later', 'gtranslate-visual-addon'); ?></button>
                </form>
                <span aria-hidden="true">&bull;</span>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('gt_addon_review_notice_action'); ?>
                    <input type="hidden" name="action" value="gt_addon_review_notice">
                    <input type="hidden" name="gt_addon_review_notice_action" value="dismiss">
                    <button type="submit" class="gt-addon-review-link"><?php esc_html_e("Don't ask again", 'gtranslate-visual-addon'); ?></button>
                </form>
            </div>
        </div>
    </aside>
<?php
}

function gt_addon_handle_review_notice_action()
{
    if (!current_user_can('manage_options')) {
        wp_die(
            esc_html__('Unauthorized', 'gtranslate-visual-addon'),
            esc_html__('Unauthorized', 'gtranslate-visual-addon'),
            ['response' => 403]
        );
    }

    check_admin_referer('gt_addon_review_notice_action');

    $notice_action = isset($_POST['gt_addon_review_notice_action'])
        ? sanitize_key(wp_unslash($_POST['gt_addon_review_notice_action']))
        : '';

    if ('remind_later' === $notice_action) {
        update_option('gt_addon_review_notice_remind_at', time() + GT_ADDON_REVIEW_NOTICE_REMIND_SECONDS, 'no');
    } elseif ('dismiss' === $notice_action) {
        update_option('gt_addon_review_notice_dismissed', 'yes', 'no');
    }

    $redirect_url = wp_get_referer();
    if (!$redirect_url) {
        $redirect_url = admin_url('admin.php?page=gt-addon');
    }

    wp_safe_redirect($redirect_url);
    exit;
}
