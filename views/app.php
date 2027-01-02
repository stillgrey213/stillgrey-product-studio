<?php
if (!defined('ABSPATH')) {
    exit;
}

$sgps_currency_symbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '£';
$sgps_weight_unit = function_exists('get_option') ? get_option('woocommerce_weight_unit', 'kg') : 'kg';
$sgps_dimension_unit = function_exists('get_option') ? get_option('woocommerce_dimension_unit', 'cm') : 'cm';
/* translators: %s: configured WooCommerce weight unit. */
$sgps_weight_label = sprintf(__('Weight (%s)', 'stillgrey-product-studio'), $sgps_weight_unit);
/* translators: %s: configured WooCommerce dimension unit. */
$sgps_length_label = sprintf(__('Length (%s)', 'stillgrey-product-studio'), $sgps_dimension_unit);
/* translators: %s: configured WooCommerce dimension unit. */
$sgps_width_label = sprintf(__('Width (%s)', 'stillgrey-product-studio'), $sgps_dimension_unit);
/* translators: %s: configured WooCommerce dimension unit. */
$sgps_height_label = sprintf(__('Height (%s)', 'stillgrey-product-studio'), $sgps_dimension_unit);
?>
<div id="sgps-app" class="sgps-app" data-od-id="product-manager-app">
    <svg class="sgps-symbols" aria-hidden="true">
        <symbol id="sgps-icon-products" viewBox="0 0 24 24"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/><path d="m4.5 7.5 7.5 4 7.5-4M12 11.5V21"/></symbol>
        <symbol id="sgps-icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="sgps-icon-template" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 9h16M9 9v11"/></symbol>
        <symbol id="sgps-icon-upload" viewBox="0 0 24 24"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v5h14v-5"/></symbol>
        <symbol id="sgps-icon-store" viewBox="0 0 24 24"><path d="M4 9h16l-1.5-5h-13L4 9Z"/><path d="M5 9v11h14V9M9 20v-6h6v6"/></symbol>
        <symbol id="sgps-icon-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 4 4"/></symbol>
        <symbol id="sgps-icon-chevron" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
        <symbol id="sgps-icon-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="m4 17 4.5-4 3.5 3 2.5-2 5.5 5"/></symbol>
        <symbol id="sgps-icon-edit" viewBox="0 0 24 24"><path d="m14.5 5.5 4 4M5 19l3.2-.6L19 7.6 16.4 5 5.6 15.8 5 19Z"/></symbol>
        <symbol id="sgps-icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
        <symbol id="sgps-icon-trash" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"/></symbol>
        <symbol id="sgps-icon-check" viewBox="0 0 24 24"><path d="m5 12.5 4.2 4L19 7"/></symbol>
        <symbol id="sgps-icon-external" viewBox="0 0 24 24"><path d="M14 5h5v5M19 5l-8 8"/><path d="M19 14v5H5V5h5"/></symbol>
        <symbol id="sgps-icon-arrow" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></symbol>
    </svg>

    <aside class="sgps-sidebar" data-od-id="sidebar">
        <a class="sgps-brand" href="<?php echo esc_url('https://stillgrey.dev'); ?>" target="_blank" rel="noreferrer">
            <img class="sgps-brand__logo" src="<?php echo esc_url($sgps_logo_url); ?>" alt="<?php esc_attr_e('Stillgrey Design', 'stillgrey-product-studio'); ?>">
            <small><?php esc_html_e('Product Studio', 'stillgrey-product-studio'); ?></small>
        </a>

        <nav class="sgps-nav" aria-label="<?php esc_attr_e('Product manager navigation', 'stillgrey-product-studio'); ?>">
            <p class="sgps-nav__label"><?php esc_html_e('Workspace', 'stillgrey-product-studio'); ?></p>
            <button class="sgps-nav__item is-active" type="button" data-view="products">
                <svg><use href="#sgps-icon-products"></use></svg>
                <span><?php esc_html_e('Products', 'stillgrey-product-studio'); ?></span>
                <span class="sgps-nav__count" data-product-count>—</span>
            </button>
            <button class="sgps-nav__item" type="button" data-action="new-product">
                <svg><use href="#sgps-icon-plus"></use></svg>
                <span><?php esc_html_e('Add product', 'stillgrey-product-studio'); ?></span>
            </button>
            <button class="sgps-nav__item" type="button" data-action="show-templates">
                <svg><use href="#sgps-icon-template"></use></svg>
                <span><?php esc_html_e('Quick templates', 'stillgrey-product-studio'); ?></span>
            </button>

            <p class="sgps-nav__label"><?php esc_html_e('WooCommerce', 'stillgrey-product-studio'); ?></p>
            <a class="sgps-nav__item" href="<?php echo esc_url(admin_url('edit.php?post_type=product&page=product_importer')); ?>">
                <svg><use href="#sgps-icon-upload"></use></svg>
                <span><?php esc_html_e('Import / export', 'stillgrey-product-studio'); ?></span>
            </a>
            <a class="sgps-nav__item" href="<?php echo esc_url(home_url('/shop/')); ?>" target="_blank" rel="noreferrer">
                <svg><use href="#sgps-icon-store"></use></svg>
                <span><?php esc_html_e('View store', 'stillgrey-product-studio'); ?></span>
                <svg class="sgps-nav__external"><use href="#sgps-icon-external"></use></svg>
            </a>
        </nav>

        <div class="sgps-sidebar__tip">
            <span class="sgps-sidebar__tip-icon">SD</span>
            <strong><?php esc_html_e('Safe by default', 'stillgrey-product-studio'); ?></strong>
            <p><?php esc_html_e('New products start as drafts until you choose to publish.', 'stillgrey-product-studio'); ?></p>
        </div>
    </aside>

    <div class="sgps-shell">
        <header class="sgps-topbar" data-od-id="topbar">
            <div>
                <p class="sgps-eyebrow"><?php echo esc_html(get_bloginfo('name')); ?></p>
                <h1 data-page-title><?php esc_html_e('Products', 'stillgrey-product-studio'); ?></h1>
            </div>
            <div class="sgps-topbar__actions">
                <label class="sgps-search" data-global-search>
                    <svg><use href="#sgps-icon-search"></use></svg>
                    <span class="screen-reader-text"><?php esc_html_e('Search products', 'stillgrey-product-studio'); ?></span>
                    <input type="search" placeholder="<?php esc_attr_e('Search name or SKU…', 'stillgrey-product-studio'); ?>" autocomplete="off">
                    <kbd>/</kbd>
                </label>
                <div class="sgps-user" title="<?php echo esc_attr(wp_get_current_user()->display_name); ?>">
                    <span><?php echo esc_html(strtoupper(substr(wp_get_current_user()->display_name ?: 'ST', 0, 2))); ?></span>
                    <i></i>
                </div>
            </div>
        </header>

        <main class="sgps-main">
            <div class="sgps-live-region" aria-live="polite" aria-atomic="true"></div>

            <section class="sgps-view is-active" data-view-panel="products" data-od-id="products-list">
                <div class="sgps-welcome">
                    <div>
                        <p class="sgps-kicker"><?php esc_html_e('Catalogue workspace', 'stillgrey-product-studio'); ?></p>
                        <h2><?php esc_html_e('Everything your store sells, in one place.', 'stillgrey-product-studio'); ?></h2>
                        <p><?php esc_html_e('Update stock, refine details or build a product with variations without navigating the standard WooCommerce screens.', 'stillgrey-product-studio'); ?></p>
                    </div>
                    <button class="sgps-button sgps-button--primary" type="button" data-action="new-product">
                        <svg><use href="#sgps-icon-plus"></use></svg>
                        <?php esc_html_e('Add product', 'stillgrey-product-studio'); ?>
                    </button>
                </div>

                <div class="sgps-metrics" data-od-id="catalogue-summary">
                    <button class="sgps-metric is-active" type="button" data-status="all" aria-pressed="true">
                        <span class="sgps-metric__icon sgps-metric__icon--green"><svg><use href="#sgps-icon-products"></use></svg></span>
                        <span><span class="sgps-metric__label"><?php esc_html_e('All products', 'stillgrey-product-studio'); ?></span><strong data-count="all">—</strong></span>
                    </button>
                    <button class="sgps-metric" type="button" data-status="publish" aria-pressed="false">
                        <span class="sgps-metric__icon sgps-metric__icon--mint"><svg><use href="#sgps-icon-check"></use></svg></span>
                        <span><span class="sgps-metric__label"><?php esc_html_e('Published', 'stillgrey-product-studio'); ?></span><strong data-count="published">—</strong></span>
                    </button>
                    <button class="sgps-metric" type="button" data-status="draft" aria-pressed="false">
                        <span class="sgps-metric__icon sgps-metric__icon--sand"><svg><use href="#sgps-icon-edit"></use></svg></span>
                        <span><span class="sgps-metric__label"><?php esc_html_e('Drafts', 'stillgrey-product-studio'); ?></span><strong data-count="draft">—</strong></span>
                    </button>
                    <button class="sgps-metric" type="button" data-status="outofstock" aria-pressed="false">
                        <span class="sgps-metric__icon sgps-metric__icon--rose">!</span>
                        <span><span class="sgps-metric__label"><?php esc_html_e('Out of stock', 'stillgrey-product-studio'); ?></span><strong data-count="out_of_stock">—</strong></span>
                    </button>
                </div>

                <section class="sgps-card sgps-catalogue" data-od-id="product-table">
                    <div class="sgps-catalogue__toolbar">
                        <div class="sgps-tabs" role="group" aria-label="<?php esc_attr_e('Product status', 'stillgrey-product-studio'); ?>">
                            <button class="is-active" type="button" data-status="all" aria-pressed="true"><?php esc_html_e('All', 'stillgrey-product-studio'); ?></button>
                            <button type="button" data-status="publish" aria-pressed="false"><?php esc_html_e('Published', 'stillgrey-product-studio'); ?></button>
                            <button type="button" data-status="draft" aria-pressed="false"><?php esc_html_e('Drafts', 'stillgrey-product-studio'); ?></button>
                            <button type="button" data-status="outofstock" aria-pressed="false"><?php esc_html_e('Out of stock', 'stillgrey-product-studio'); ?></button>
                        </div>
                        <div class="sgps-filter-row">
                            <label class="sgps-select-wrap">
                                <span class="screen-reader-text"><?php esc_html_e('Filter by category', 'stillgrey-product-studio'); ?></span>
                                <select data-filter-category><option value=""><?php esc_html_e('All categories', 'stillgrey-product-studio'); ?></option></select>
                            </label>
                            <button class="sgps-button sgps-button--quiet" type="button" data-action="refresh-products">
                                <?php esc_html_e('Refresh', 'stillgrey-product-studio'); ?>
                            </button>
                        </div>
                    </div>

                    <div class="sgps-product-head" aria-hidden="true">
                        <span><?php esc_html_e('Product', 'stillgrey-product-studio'); ?></span>
                        <span><?php esc_html_e('Category', 'stillgrey-product-studio'); ?></span>
                        <span><?php esc_html_e('Stock', 'stillgrey-product-studio'); ?></span>
                        <span><?php esc_html_e('Price', 'stillgrey-product-studio'); ?></span>
                        <span><?php esc_html_e('Status', 'stillgrey-product-studio'); ?></span>
                        <span></span>
                    </div>
                    <div class="sgps-product-list" data-product-list>
                        <div class="sgps-skeleton-row"></div>
                        <div class="sgps-skeleton-row"></div>
                        <div class="sgps-skeleton-row"></div>
                    </div>
                    <div class="sgps-pagination" data-pagination hidden>
                        <button class="sgps-button sgps-button--quiet" type="button" data-page-direction="prev"><?php esc_html_e('Previous', 'stillgrey-product-studio'); ?></button>
                        <span data-page-label></span>
                        <button class="sgps-button sgps-button--quiet" type="button" data-page-direction="next"><?php esc_html_e('Next', 'stillgrey-product-studio'); ?></button>
                    </div>
                </section>
            </section>

            <section class="sgps-view" data-view-panel="editor" data-od-id="product-editor">
                <div class="sgps-editor-bar">
                    <button class="sgps-back" type="button" data-action="back-to-products"><svg><use href="#sgps-icon-arrow"></use></svg><?php esc_html_e('Products', 'stillgrey-product-studio'); ?></button>
                    <div class="sgps-editor-bar__status"><span class="sgps-unsaved-dot"></span><span data-save-state><?php esc_html_e('Not saved', 'stillgrey-product-studio'); ?></span></div>
                    <div class="sgps-editor-bar__actions">
                        <button class="sgps-button sgps-button--quiet" type="button" data-action="save-draft"><?php esc_html_e('Save draft', 'stillgrey-product-studio'); ?></button>
                        <button class="sgps-button sgps-button--primary" type="button" data-action="publish-product"><svg><use href="#sgps-icon-check"></use></svg><span data-publish-label><?php esc_html_e('Publish product', 'stillgrey-product-studio'); ?></span></button>
                    </div>
                </div>

                <div class="sgps-editor-layout">
                    <form class="sgps-editor-form" data-product-form novalidate>
                        <input type="hidden" name="id" value="">
                        <section class="sgps-card sgps-form-card">
                            <div class="sgps-section-heading">
                                <span class="sgps-step">1</span>
                                <div><h2><?php esc_html_e('Product essentials', 'stillgrey-product-studio'); ?></h2><p><?php esc_html_e('The information customers see first.', 'stillgrey-product-studio'); ?></p></div>
                            </div>
                            <div class="sgps-field">
                                <label for="sgps-name"><?php esc_html_e('Product name', 'stillgrey-product-studio'); ?> <em>*</em></label>
                                <input id="sgps-name" name="name" type="text" required placeholder="<?php esc_attr_e('Enter product name', 'stillgrey-product-studio'); ?>">
                                <p class="sgps-field__error" data-error-for="name"></p>
                            </div>
                            <div class="sgps-field">
                                <label for="sgps-short-description"><?php esc_html_e('Short description', 'stillgrey-product-studio'); ?></label>
                                <textarea id="sgps-short-description" name="short_description" rows="3" placeholder="<?php esc_attr_e('A concise benefit shown near the product price.', 'stillgrey-product-studio'); ?>"></textarea>
                                <span class="sgps-character-count" data-count-for="short_description">0 / 220</span>
                            </div>
                            <div class="sgps-field">
                                <label for="sgps-description-editor"><?php esc_html_e('Full description', 'stillgrey-product-studio'); ?></label>
                                <div class="sgps-rich-editor">
                                    <div class="sgps-rich-editor__toolbar" role="toolbar" aria-label="<?php esc_attr_e('Description formatting', 'stillgrey-product-studio'); ?>">
                                        <button type="button" data-action="format-description" data-command="bold" aria-label="<?php esc_attr_e('Bold', 'stillgrey-product-studio'); ?>"><strong>B</strong></button>
                                        <button type="button" data-action="format-description" data-command="italic" aria-label="<?php esc_attr_e('Italic', 'stillgrey-product-studio'); ?>"><em>I</em></button>
                                        <span></span>
                                        <button type="button" data-action="format-description" data-command="formatBlock" data-command-value="h3" aria-label="<?php esc_attr_e('Heading', 'stillgrey-product-studio'); ?>">H3</button>
                                        <button type="button" data-action="format-description" data-command="formatBlock" data-command-value="p" aria-label="<?php esc_attr_e('Paragraph', 'stillgrey-product-studio'); ?>">P</button>
                                        <button type="button" data-action="format-description" data-command="insertUnorderedList" aria-label="<?php esc_attr_e('Bulleted list', 'stillgrey-product-studio'); ?>">• List</button>
                                        <button type="button" data-action="format-description" data-command="removeFormat" aria-label="<?php esc_attr_e('Clear formatting', 'stillgrey-product-studio'); ?>"><?php esc_html_e('Clear', 'stillgrey-product-studio'); ?></button>
                                    </div>
                                    <div
                                        id="sgps-description-editor"
                                        class="sgps-rich-editor__surface"
                                        contenteditable="true"
                                        role="textbox"
                                        aria-multiline="true"
                                        data-description-editor
                                        data-placeholder="<?php esc_attr_e('Care requirements, feeding instructions, compatibility and other useful details.', 'stillgrey-product-studio'); ?>"
                                    ></div>
                                    <textarea id="sgps-description" name="description" hidden></textarea>
                                </div>
                            </div>
                        </section>

                        <section class="sgps-card sgps-form-card">
                            <div class="sgps-section-heading">
                                <span class="sgps-step">2</span>
                                <div><h2><?php esc_html_e('Photos', 'stillgrey-product-studio'); ?></h2><p><?php esc_html_e('Use a clear main image, then add optional gallery photos.', 'stillgrey-product-studio'); ?></p></div>
                            </div>
                            <div class="sgps-media-grid">
                                <button class="sgps-media-upload" type="button" data-action="choose-main-image">
                                    <span class="sgps-media-upload__preview" data-main-image-preview><svg><use href="#sgps-icon-image"></use></svg></span>
                                    <span><strong><?php esc_html_e('Choose main image', 'stillgrey-product-studio'); ?></strong><small><?php esc_html_e('Square WEBP or JPG works best', 'stillgrey-product-studio'); ?></small></span>
                                </button>
                                <div class="sgps-gallery" data-gallery></div>
                                <button class="sgps-gallery-add" type="button" data-action="choose-gallery"><svg><use href="#sgps-icon-plus"></use></svg><span><?php esc_html_e('Add gallery photos', 'stillgrey-product-studio'); ?></span></button>
                            </div>
                        </section>

                        <section class="sgps-card sgps-form-card">
                            <div class="sgps-section-heading">
                                <span class="sgps-step">3</span>
                                <div><h2><?php esc_html_e('Price, stock & variations', 'stillgrey-product-studio'); ?></h2><p><?php esc_html_e('Choose the product structure, then set selling details.', 'stillgrey-product-studio'); ?></p></div>
                            </div>
                            <div class="sgps-type-switch" role="radiogroup" aria-label="<?php esc_attr_e('Product type', 'stillgrey-product-studio'); ?>">
                                <label><input type="radio" name="type" value="simple" checked><span><strong><?php esc_html_e('Simple product', 'stillgrey-product-studio'); ?></strong><small><?php esc_html_e('One option, price and stock level', 'stillgrey-product-studio'); ?></small></span></label>
                                <label><input type="radio" name="type" value="variable"><span><strong><?php esc_html_e('Product with variations', 'stillgrey-product-studio'); ?></strong><small><?php esc_html_e('Different sizes, styles or packs', 'stillgrey-product-studio'); ?></small></span></label>
                            </div>

                            <div class="sgps-simple-fields" data-simple-fields>
                                <div class="sgps-field-grid sgps-field-grid--3">
                                    <div class="sgps-field"><label for="sgps-regular-price"><?php esc_html_e('Regular price', 'stillgrey-product-studio'); ?></label><div class="sgps-money"><span><?php echo esc_html($sgps_currency_symbol); ?></span><input id="sgps-regular-price" name="regular_price" inputmode="decimal" placeholder="0.00"></div></div>
                                    <div class="sgps-field"><label for="sgps-sale-price"><?php esc_html_e('Sale price', 'stillgrey-product-studio'); ?></label><div class="sgps-money"><span><?php echo esc_html($sgps_currency_symbol); ?></span><input id="sgps-sale-price" name="sale_price" inputmode="decimal" placeholder="<?php esc_attr_e('Optional', 'stillgrey-product-studio'); ?>"></div></div>
                                    <div class="sgps-field"><label for="sgps-sku"><?php esc_html_e('SKU', 'stillgrey-product-studio'); ?></label><input id="sgps-sku" name="sku" type="text" placeholder="SKU-001"></div>
                                </div>
                                <label class="sgps-check-row"><input type="checkbox" name="manage_stock" checked><span><strong><?php esc_html_e('Track stock quantity', 'stillgrey-product-studio'); ?></strong><small><?php esc_html_e('Automatically mark the product out of stock at zero.', 'stillgrey-product-studio'); ?></small></span></label>
                                <div class="sgps-field sgps-stock-field"><label for="sgps-stock"><?php esc_html_e('Units in stock', 'stillgrey-product-studio'); ?></label><input id="sgps-stock" name="stock_quantity" type="number" min="0" step="1" value="0"></div>
                            </div>

                            <div class="sgps-variation-builder" data-variable-fields hidden>
                                <div class="sgps-builder-intro">
                                    <div><h3><?php esc_html_e('Variation options', 'stillgrey-product-studio'); ?></h3><p><?php esc_html_e('Add attributes such as Size or Style. We will create every valid combination for you.', 'stillgrey-product-studio'); ?></p></div>
                                    <button class="sgps-button sgps-button--quiet" type="button" data-action="add-attribute"><svg><use href="#sgps-icon-plus"></use></svg><?php esc_html_e('Add attribute', 'stillgrey-product-studio'); ?></button>
                                </div>
                                <div class="sgps-attributes" data-attributes></div>
                                <button class="sgps-button sgps-button--dark" type="button" data-action="generate-variations"><?php esc_html_e('Generate variation combinations', 'stillgrey-product-studio'); ?></button>
                                <div class="sgps-variations" data-variations></div>
                            </div>

                            <div class="sgps-tier-builder" data-product-tier-pricing data-simple-tier-pricing>
                                <div class="sgps-builder-intro">
                                    <div>
                                        <h3><?php esc_html_e('Quantity pricing', 'stillgrey-product-studio'); ?></h3>
                                        <p><?php esc_html_e('Set the price per item from a minimum quantity. Powered by WooCommerce Tiered Price Table.', 'stillgrey-product-studio'); ?></p>
                                    </div>
                                    <button class="sgps-button sgps-button--quiet" type="button" data-action="add-product-tier"><svg><use href="#sgps-icon-plus"></use></svg><?php esc_html_e('Add price tier', 'stillgrey-product-studio'); ?></button>
                                </div>
                                <div class="sgps-tier-rows" data-product-tiers></div>
                                <p class="sgps-tier-note"><?php esc_html_e('For variable products these are the default tiers. Add different tiers inside a variation to override them.', 'stillgrey-product-studio'); ?></p>
                            </div>
                        </section>

                        <section class="sgps-card sgps-form-card">
                            <div class="sgps-section-heading">
                                <span class="sgps-step">4</span>
                                <div><h2><?php esc_html_e('Organisation & delivery', 'stillgrey-product-studio'); ?></h2><p><?php esc_html_e('Help customers find the item and provide physical dimensions.', 'stillgrey-product-studio'); ?></p></div>
                            </div>
                            <div class="sgps-field">
                                <label><?php esc_html_e('Categories', 'stillgrey-product-studio'); ?></label>
                                <div class="sgps-category-picker" data-category-picker></div>
                                <div class="sgps-category-create">
                                    <input type="text" data-new-category-input aria-label="<?php esc_attr_e('Add a new category', 'stillgrey-product-studio'); ?>" placeholder="<?php esc_attr_e('e.g. Aquarium plants', 'stillgrey-product-studio'); ?>">
                                    <select data-new-category-parent aria-label="<?php esc_attr_e('Parent category', 'stillgrey-product-studio'); ?>"><option value=""><?php esc_html_e('No parent', 'stillgrey-product-studio'); ?></option></select>
                                    <button class="sgps-button sgps-button--quiet" type="button" data-action="add-category"><?php esc_html_e('Add category', 'stillgrey-product-studio'); ?></button>
                                </div>
                                <small><?php esc_html_e('Select existing categories or create a new one.', 'stillgrey-product-studio'); ?></small>
                            </div>
                            <div class="sgps-field sgps-tag-field">
                                <label><?php esc_html_e('Product tags', 'stillgrey-product-studio'); ?></label>
                                <input type="search" data-tag-search aria-label="<?php esc_attr_e('Search product tags', 'stillgrey-product-studio'); ?>" placeholder="<?php esc_attr_e('Search existing tags…', 'stillgrey-product-studio'); ?>">
                                <div class="sgps-tag-picker" data-tag-picker></div>
                                <div class="sgps-tag-create">
                                    <input type="text" data-new-tag-input aria-label="<?php esc_attr_e('Add a new tag', 'stillgrey-product-studio'); ?>" placeholder="<?php esc_attr_e('e.g. New arrival', 'stillgrey-product-studio'); ?>">
                                    <button class="sgps-button sgps-button--quiet" type="button" data-action="add-tag"><?php esc_html_e('Add tag', 'stillgrey-product-studio'); ?></button>
                                </div>
                                <small><?php esc_html_e('Select existing tags or create a new one.', 'stillgrey-product-studio'); ?></small>
                            </div>
                            <div class="sgps-field-grid sgps-field-grid--2 sgps-shipping-options">
                                <div class="sgps-field">
                                    <label for="sgps-shipping-class"><?php esc_html_e('Shipping class', 'stillgrey-product-studio'); ?></label>
                                    <select id="sgps-shipping-class" name="shipping_class_id" data-shipping-class-select></select>
                                </div>
                                <label class="sgps-check-row" data-simple-shipping>
                                    <input type="checkbox" name="virtual">
                                    <span><strong><?php esc_html_e('Virtual product', 'stillgrey-product-studio'); ?></strong><small><?php esc_html_e('No physical shipping is required.', 'stillgrey-product-studio'); ?></small></span>
                                </label>
                            </div>
                            <?php foreach (SGPS_Product_Manager::product_options() as $sgps_option_key => $sgps_option) : ?>
                                <label class="sgps-check-row">
                                    <input type="checkbox" data-product-option="<?php echo esc_attr($sgps_option_key); ?>">
                                    <span><strong><?php echo esc_html($sgps_option['label']); ?></strong><small><?php echo esc_html($sgps_option['help']); ?></small></span>
                                </label>
                            <?php endforeach; ?>
                            <div class="sgps-field-grid sgps-field-grid--4">
                                <div class="sgps-field"><label for="sgps-weight"><?php echo esc_html($sgps_weight_label); ?></label><input id="sgps-weight" name="weight" inputmode="decimal" placeholder="0.00"></div>
                                <div class="sgps-field"><label for="sgps-length"><?php echo esc_html($sgps_length_label); ?></label><input id="sgps-length" name="length" inputmode="decimal"></div>
                                <div class="sgps-field"><label for="sgps-width"><?php echo esc_html($sgps_width_label); ?></label><input id="sgps-width" name="width" inputmode="decimal"></div>
                                <div class="sgps-field"><label for="sgps-height"><?php echo esc_html($sgps_height_label); ?></label><input id="sgps-height" name="height" inputmode="decimal"></div>
                            </div>
                        </section>
                        <section class="sgps-card sgps-form-card">
                            <h3 data-water-heading><?php esc_html_e('Water parameters & size', 'stillgrey-product-studio'); ?></h3>
                            <p><?php esc_html_e('Leave empty to hide. Uses the existing pH and temperature custom meta fields.', 'stillgrey-product-studio'); ?></p>
                            <div class="sgps-field-grid sgps-field-grid--2">
                                <?php foreach (SGPS_Water_Parameters::fields() as $key => $field) : ?>
                                    <div class="sgps-field" data-water-field="<?php echo esc_attr($key); ?>" hidden>
                                        <label for="sgps-<?php echo esc_attr($key); ?>"><?php echo esc_html($field['label']); ?></label>
                                        <input id="sgps-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" type="number" inputmode="decimal" min="0" max="<?php echo esc_attr($field['max']); ?>" step="any">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </form>

                    <aside class="sgps-editor-rail" data-od-id="editor-preview">
                        <section class="sgps-card sgps-preview-card">
                            <div class="sgps-preview-card__head"><p><?php esc_html_e('Store preview', 'stillgrey-product-studio'); ?></p><span><?php esc_html_e('Live', 'stillgrey-product-studio'); ?></span></div>
                            <div class="sgps-product-preview__image" data-preview-image><svg><use href="#sgps-icon-image"></use></svg></div>
                            <div class="sgps-product-preview__body">
                                <p class="sgps-product-preview__category" data-preview-category><?php esc_html_e('Uncategorised', 'stillgrey-product-studio'); ?></p>
                                <h3 data-preview-name><?php esc_html_e('Your product name', 'stillgrey-product-studio'); ?></h3>
                                <p class="sgps-product-preview__price" data-preview-price><?php echo esc_html($sgps_currency_symbol); ?>0.00</p>
                                <p class="sgps-product-preview__copy" data-preview-copy><?php esc_html_e('A short product description will appear here.', 'stillgrey-product-studio'); ?></p>
                            </div>
                        </section>

                        <section class="sgps-card sgps-publish-card">
                            <h3><?php esc_html_e('Ready to publish?', 'stillgrey-product-studio'); ?></h3>
                            <ul data-completion-list>
                                <li data-check="name"><svg><use href="#sgps-icon-check"></use></svg><span><?php esc_html_e('Product name', 'stillgrey-product-studio'); ?></span></li>
                                <li data-check="price"><svg><use href="#sgps-icon-check"></use></svg><span><?php esc_html_e('Price set', 'stillgrey-product-studio'); ?></span></li>
                                <li data-check="image"><svg><use href="#sgps-icon-check"></use></svg><span><?php esc_html_e('Main photo', 'stillgrey-product-studio'); ?></span></li>
                                <li data-check="category"><svg><use href="#sgps-icon-check"></use></svg><span><?php esc_html_e('Category selected', 'stillgrey-product-studio'); ?></span></li>
                            </ul>
                            <label class="sgps-check-row"><input type="checkbox" name="featured" form=""><span><strong><?php esc_html_e('Featured product', 'stillgrey-product-studio'); ?></strong><small><?php esc_html_e('Show in featured sections on the store.', 'stillgrey-product-studio'); ?></small></span></label>
                            <div class="sgps-publish-card__actions">
                                <button class="sgps-button sgps-button--primary sgps-button--block" type="button" data-action="publish-product"><?php esc_html_e('Publish product', 'stillgrey-product-studio'); ?></button>
                                <button class="sgps-button sgps-button--quiet sgps-button--block" type="button" data-action="save-draft"><?php esc_html_e('Save as draft', 'stillgrey-product-studio'); ?></button>
                            </div>
                        </section>
                    </aside>
                </div>
            </section>
        </main>
    </div>

    <div class="sgps-modal" data-template-modal hidden>
        <button class="sgps-modal__backdrop" type="button" data-action="close-templates" aria-label="<?php esc_attr_e('Close templates', 'stillgrey-product-studio'); ?>"></button>
        <section class="sgps-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="sgps-template-title">
            <div class="sgps-modal__head"><div><p class="sgps-kicker"><?php esc_html_e('Start faster', 'stillgrey-product-studio'); ?></p><h2 id="sgps-template-title"><?php esc_html_e('Choose a product template', 'stillgrey-product-studio'); ?></h2></div><button type="button" data-action="close-templates" aria-label="<?php esc_attr_e('Close', 'stillgrey-product-studio'); ?>"><svg><use href="#sgps-icon-close"></use></svg></button></div>
            <div class="sgps-template-grid" data-template-grid></div>
        </section>
    </div>
</div>
