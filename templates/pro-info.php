<?php
if (!defined('ABSPATH')) exit;
?>

<div class="wrap">
    <div class="gt-app">
        <!-- HEADER -->
        <header class="gt-header" style="justify-content:center; text-align:center; flex-direction:column; padding: 40px 20px;">
            <div style="background:#FEE2E2;color:#DC2626;width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                <span class="dashicons dashicons-awards" style="font-size:40px;width:40px;height:40px;line-height:40px;" aria-hidden="true"></span>
            </div>
            <h1 style="font-size:32px; margin-bottom:12px;"><?php esc_html_e('Discover GTranslate Visual Addon Pro', 'gtranslate-visual-addon'); ?></h1>
            <p style="font-size:16px; max-width:600px; margin:0 auto; color:#555;"><?php esc_html_e('GTranslate Visual Addon Pro is a separate premium plugin by Tu Web Master. It adds extended features for agencies and larger multilingual sites: no limits on translations, multiple languages, international SEO, and CSV workflow.', 'gtranslate-visual-addon'); ?></p>
        </header>

        <!-- TABLA COMPARATIVA --->
        <section style="background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.05); overflow:hidden; margin:0 auto; max-width:800px; padding:0;">
            <table style="width:100%; border-collapse:collapse; text-align:left;">
                <thead>
                    <tr style="background:#F8FAFC; border-bottom:1px solid #E2E8F0;">
                        <th style="padding:20px 24px; font-weight:600; color:#333; font-size:16px;"><?php esc_html_e('Feature', 'gtranslate-visual-addon'); ?></th>
                        <th style="padding:20px 24px; font-weight:600; color:#666; font-size:16px; text-align:center; width:22%;"><?php esc_html_e('Free', 'gtranslate-visual-addon'); ?></th>
                        <th style="padding:20px 24px; font-weight:700; color:#DD5656; font-size:16px; text-align:center; width:33%;"><?php esc_html_e('PRO', 'gtranslate-visual-addon'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:1px solid #F1F5F9;">
                        <td style="padding:16px 24px; color:#444;"><?php esc_html_e('Frontend Visual Editor', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; color:#666; font-weight:600;"><?php esc_html_e('Basic (Texts only)', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; color:#10B981; font-weight:700;"><?php esc_html_e('Full (Menus, Alt, and Attributes)', 'gtranslate-visual-addon'); ?></td>
                    </tr>
                    <tr style="border-bottom:1px solid #F1F5F9;">
                        <td style="padding:16px 24px; color:#444;"><?php esc_html_e('Custom translations', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; font-weight:600; color:#666;"><?php esc_html_e('Up to 10 (ideal for targeted fixes)', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; font-weight:700; color:#10B981;"><?php esc_html_e('Unlimited', 'gtranslate-visual-addon'); ?></td>
                    </tr>
                    <tr style="border-bottom:1px solid #F1F5F9;">
                        <td style="padding:16px 24px; color:#444;"><?php esc_html_e('Languages supported', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; font-weight:600; color:#666;"><?php esc_html_e('1 language', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; font-weight:700; color:#10B981;"><?php esc_html_e('Unlimited', 'gtranslate-visual-addon'); ?></td>
                    </tr>
                    <tr style="border-bottom:1px solid #F1F5F9;">
                        <td style="padding:16px 24px; color:#444;"><?php esc_html_e('Builder Bypass (CSS Selectors for Elementor/Sliders)', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; color:#EF4444;"><span aria-hidden="true">&times;</span><span class="screen-reader-text"><?php esc_html_e('Not included', 'gtranslate-visual-addon'); ?></span></td>
                        <td style="padding:16px 24px; text-align:center; color:#10B981; font-weight:600;"><span aria-hidden="true" style="margin-right:4px;">&#10003;</span><?php esc_html_e('(Full Access)', 'gtranslate-visual-addon'); ?></td>
                    </tr>
                    <tr style="border-bottom:1px solid #F1F5F9;">
                        <td style="padding:16px 24px; color:#444;"><?php esc_html_e('International SEO (Meta Titles, Descriptions and OpenGraph)', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; color:#EF4444;"><span aria-hidden="true">&times;</span><span class="screen-reader-text"><?php esc_html_e('Not included', 'gtranslate-visual-addon'); ?></span></td>
                        <td style="padding:16px 24px; text-align:center; color:#10B981; font-weight:600;"><span aria-hidden="true" style="margin-right:4px;">&#10003;</span><?php esc_html_e('(Ranks on Google)', 'gtranslate-visual-addon'); ?></td>
                    </tr>
                    <tr style="border-bottom:1px solid #F1F5F9;">
                        <td style="padding:16px 24px; color:#444;"><?php esc_html_e('Agency Flow: Mass Import / Export in CSV', 'gtranslate-visual-addon'); ?></td>
                        <td style="padding:16px 24px; text-align:center; color:#EF4444;"><span aria-hidden="true">&times;</span><span class="screen-reader-text"><?php esc_html_e('Not included', 'gtranslate-visual-addon'); ?></span></td>
                        <td style="padding:16px 24px; text-align:center; color:#10B981; font-weight:600;"><span aria-hidden="true" style="margin-right:4px;">&#10003;</span><?php esc_html_e('(Saves hours)', 'gtranslate-visual-addon'); ?></td>
                    </tr>
                </tbody>
            </table>
            <div style="padding:32px; background:#F8FAFC; text-align:center;">
                <h3 style="margin-top:0; font-size:20px; color:#222; margin-bottom:20px;"><?php esc_html_e('Need more? Try GTranslate Visual Addon Pro — a separate plugin with extended features.', 'gtranslate-visual-addon'); ?></h3>
                <a href="https://tuwebmaster.com.ar/product/gtranslate-addon-pro/" target="_blank" style="display:inline-flex; align-items:center; gap:8px; background:#DD5656; color:#FFF; padding:16px 32px; border-radius:8px; text-decoration:none; font-weight:600; font-family:Inter,sans-serif; font-size:18px; box-shadow:0 4px 15px rgba(221,86,86,0.3); transition:all 0.2s;">
                    <?php esc_html_e('Discover GTranslate Visual Addon Pro 🛒', 'gtranslate-visual-addon'); ?>
                </a>
                <p style="margin-top:16px; font-size:13px; color:#888;"><?php esc_html_e('GTranslate Visual Addon Pro is sold and distributed by Tu Web Master, independently from WordPress.org.', 'gtranslate-visual-addon'); ?></p>
            </div>
        </section>

    </div><!-- /.gt-app -->
</div><!-- /.wrap -->
