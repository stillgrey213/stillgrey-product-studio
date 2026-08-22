<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<button type="button" class="sgps-fe-trigger" data-sgps-fe-open aria-controls="sgps-frontend-editor">
    <span class="dashicons dashicons-edit" aria-hidden="true"></span>
    <span><?php esc_html_e('Edit product', 'stillgrey-product-studio'); ?></span>
</button>

<div class="sgps-fe-overlay" data-sgps-fe-overlay hidden></div>
<aside
    id="sgps-frontend-editor"
    class="sgps-fe-panel"
    data-sgps-fe-panel
    hidden
    aria-label="<?php esc_attr_e('Product editor', 'stillgrey-product-studio'); ?>"
    aria-modal="true"
    role="dialog"
>
    <header class="sgps-fe-panel__header">
        <div>
            <span class="sgps-fe-eyebrow"><?php esc_html_e('Stillgrey Product Studio', 'stillgrey-product-studio'); ?></span>
            <h2><?php esc_html_e('Quick edit product', 'stillgrey-product-studio'); ?></h2>
        </div>
        <button type="button" class="sgps-fe-icon-button" data-sgps-fe-close aria-label="<?php esc_attr_e('Close editor', 'stillgrey-product-studio'); ?>">
            <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
        </button>
    </header>

    <div class="sgps-fe-panel__body" data-sgps-fe-body>
        <div class="sgps-fe-loading">
            <span class="sgps-fe-spinner"></span>
            <?php esc_html_e('Loading product…', 'stillgrey-product-studio'); ?>
        </div>
    </div>

    <footer class="sgps-fe-panel__footer">
        <p class="sgps-fe-status" data-sgps-fe-status aria-live="polite"></p>
        <button type="button" class="sgps-fe-button sgps-fe-button--ghost" data-sgps-fe-close><?php esc_html_e('Cancel', 'stillgrey-product-studio'); ?></button>
        <button type="button" class="sgps-fe-button sgps-fe-button--primary" data-sgps-fe-save><?php esc_html_e('Save changes', 'stillgrey-product-studio'); ?></button>
    </footer>
</aside>

