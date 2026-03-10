<?php
if (!defined('ABSPATH')) exit;
?>
<div class="wrap">
    <div class="gt-app">

        <!-- HEADER -->
        <header class="gt-header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <svg fill="none" height="52" viewBox="0 0 52 52" width="52" xmlns="http://www.w3.org/2000/svg">
                    <rect fill="#2F67CA" height="52" rx="10" width="52"></rect>
                    <path d="M16 16H36M26 16V36" stroke="white" stroke-linecap="round" stroke-width="3.5"></path>
                </svg>
                <h1 style="font-size: 22px; font-weight: 700; color: #222; margin: 0;"><?php esc_html_e('GTranslate Visual Addon Documentation', 'gtranslate-visual-addon'); ?></h1>
            </div>
            <div>
                <p style="color:#666; margin-top:8px;"><?php esc_html_e('Learn how to use GTranslate Visual Addon to customize your GTranslate translations like a pro.', 'gtranslate-visual-addon'); ?></p>
            </div>
        </header>

        <!-- DOCS GRID -->
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:24px; margin-top:20px;">

            <!-- CARD 1: Editor Frontend -->
            <div class="gt-card-utility">
                <div class="gt-card-header">
                    <span class="material-symbols-outlined gt-card-header-icon-blue">edit_note</span>
                    <h2><?php esc_html_e('Frontend Editor', 'gtranslate-visual-addon'); ?></h2>
                </div>
                <div class="gt-sub-section">
                    <p><?php esc_html_e('The Frontend Editor allows you to correct translations directly on the live site.', 'gtranslate-visual-addon'); ?></p>
                    <ol style="margin-top:10px; padding-left:18px; color:#444;">
                        <li><?php esc_html_e('Navigate to the frontend of your site while logged in as admin.', 'gtranslate-visual-addon'); ?></li>
                        <li><?php echo wp_kses_post(__('In the Admin Bar, click on <strong>✏️ Translation Mode</strong>.', 'gtranslate-visual-addon')); ?></li>
                        <li><?php esc_html_e('Look for the blue underlined texts (already translated) or select any new text.', 'gtranslate-visual-addon'); ?></li>
                        <li><?php esc_html_e('Write the custom translation in the popup and save.', 'gtranslate-visual-addon'); ?></li>
                    </ol>
                </div>
            </div>

            <!-- CARD 2: Flujo con Clientes -->
            <div class="gt-card-utility">
                <div class="gt-card-header">
                    <span class="material-symbols-outlined gt-card-header-icon-dark">group</span>
                    <h2><?php esc_html_e('Client Workflow (CSV)', 'gtranslate-visual-addon'); ?></h2>
                </div>
                <div class="gt-sub-section">
                    <p><?php esc_html_e('Ideal for when the client wants to review and complete the vocabulary in Excel.', 'gtranslate-visual-addon'); ?></p>
                    <ol style="margin-top:10px; padding-left:18px; color:#444;">
                        <li><?php esc_html_e('Change the site language with GTranslate to the target language.', 'gtranslate-visual-addon'); ?></li>
                        <li><?php echo wp_kses_post(__('In the Admin Bar, under "Translation Mode", click on <strong>📋 Export site texts</strong>.', 'gtranslate-visual-addon')); ?></li>
                        <li><?php esc_html_e('Send the generated CSV to the client. They complete it in Excel and return it to you.', 'gtranslate-visual-addon'); ?></li>
                        <li><?php esc_html_e('Import the CSV from the Import/Export section in this dashboard.', 'gtranslate-visual-addon'); ?></li>
                    </ol>
                </div>
            </div>

            <!-- CARD 3: Contenedores CSS -->
            <div class="gt-card-utility">
                <div class="gt-card-header">
                    <span class="material-symbols-outlined gt-card-header-icon-red">code</span>
                    <h2><?php esc_html_e('CSS Containers', 'gtranslate-visual-addon'); ?></h2>
                </div>
                <div class="gt-sub-section">
                    <p><?php esc_html_e('Force the translation of dynamic elements that usually remain untranslated.', 'gtranslate-visual-addon'); ?></p>
                    <p style="color:#444; font-size:13px; margin-top:10px;"><?php echo wp_kses_post(__('In the main tab, add the CSS selector of the container (e.g. <code>.product-title</code> or <code>#footer-widgets</code>). GTranslate Visual Addon will force GTranslate to process the text inside those elements.', 'gtranslate-visual-addon')); ?></p>
                </div>
            </div>

            <!-- CARD 4: Importación/Exportación -->
            <div class="gt-card-utility">
                <div class="gt-card-header">
                    <span class="material-symbols-outlined gt-card-header-icon-dark">sync_alt</span>
                    <h2><?php esc_html_e('Backup and Synchronization', 'gtranslate-visual-addon'); ?></h2>
                </div>
                <div class="gt-sub-section">
                    <p><?php echo wp_kses_post(__('Use <strong>JSON</strong> files to make complete backups of your translations per language.', 'gtranslate-visual-addon')); ?></p>
                    <p style="color:#444; font-size:13px; margin-top:10px;"><?php esc_html_e('This is useful for migrating configurations between staging and production sites without losing your work.', 'gtranslate-visual-addon'); ?></p>
                </div>
            </div>

        </div>

        <!-- FOOTER INFO -->
        <footer style="margin-top:40px; border-top:1px solid #ddd; padding-top:20px; color:#777; font-size:13px;">
            <?php echo wp_kses_post(__('Developed by <strong>Sasha Herscovich | Tu WebMaster</strong><br>', 'gtranslate-visual-addon')); ?>
            <?php echo wp_kses_post(__('Support:', 'gtranslate-visual-addon')) . ' <a href="mailto:info@tuwebmaster.com.ar" style="color:#2F67CA; text-decoration:none;">info@tuwebmaster.com.ar</a><br>'; ?>
            <?php echo wp_kses_post(__('Web:', 'gtranslate-visual-addon')) . ' <a href="https://www.tuwebmaster.com.ar" target="_blank" style="color:#2F67CA; text-decoration:none;">www.tuwebmaster.com.ar</a>'; ?>
        </footer>

    </div>
</div>