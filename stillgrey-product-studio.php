<?php
/**
 * Plugin Name: Stillgrey Product Manager for WooCommerce
 * Plugin URI: https://github.com/stillgrey213/stillgrey-product-studio
 * Description: A user-friendly WooCommerce product editor for adding products, managing stock and editing from the frontend or WordPress admin.
 * Version: 1.4.1
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author: Stillgrey Design
 * Author URI: https://stillgrey.dev
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: stillgrey-product-studio
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/class-sgps-tiered-pricing-integration.php';
require_once __DIR__ . '/includes/class-sgps-water-parameters.php';

final class SGPS_Product_Manager {
    public const VERSION = '1.4.1';
    private const PAGE_SLUG = 'stillgrey-product-studio';
    private const NONCE_ACTION = 'sgps_admin';
    private static int $frontend_product_id = 0;

    public static function boot(): void {
        add_action('admin_menu', [__CLASS__, 'register_menu']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('admin_notices', [__CLASS__, 'standalone_frontend_notice']);
        add_action('wp', [__CLASS__, 'detect_frontend_product']);
        add_action('admin_bar_menu', [__CLASS__, 'add_frontend_toolbar_button'], 999);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_frontend_assets']);
        add_action('wp_footer', [__CLASS__, 'render_frontend_editor']);

        foreach (['bootstrap', 'list_products', 'get_product', 'save_product', 'delete_product', 'create_category', 'frontend_bootstrap'] as $action) {
            add_action('wp_ajax_sgps_' . $action, [__CLASS__, 'ajax_' . $action]);
        }
    }

    public static function register_menu(): void {
        add_menu_page(
            __('Product Studio', 'stillgrey-product-studio'),
            __('Product Studio', 'stillgrey-product-studio'),
            'edit_products',
            self::PAGE_SLUG,
            [__CLASS__, 'render_page'],
            'dashicons-products',
            55
        );
    }

    public static function enqueue_assets(string $hook): void {
        if ($hook !== 'toplevel_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style(
            'sgps-admin',
            plugin_dir_url(__FILE__) . 'assets/admin.css',
            [],
            self::VERSION
        );
        wp_enqueue_script(
            'sgps-admin',
            plugin_dir_url(__FILE__) . 'assets/admin.js',
            ['wp-i18n'],
            self::VERSION,
            true
        );

        wp_set_script_translations('sgps-admin', 'stillgrey-product-studio');

        wp_localize_script('sgps-admin', 'SGPS', [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce(self::NONCE_ACTION),
            'currency'    => function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '£',
            'siteUrl'     => home_url('/'),
            'siteName'    => get_bloginfo('name'),
            'locale'      => get_user_locale(),
            'weightUnit'  => get_option('woocommerce_weight_unit', 'kg'),
            'dimensionUnit' => get_option('woocommerce_dimension_unit', 'cm'),
            'canPublish'   => current_user_can('publish_products'),
            'newProductMeta' => SGPS_Water_Parameters::new_product_defaults(),
            'shopUrl'     => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/'),
            'nativeImportUrl' => admin_url('edit.php?post_type=product&page=product_importer'),
            'tierPricingAvailable' => SGPS_Tiered_Pricing_Integration::is_available(),
            'preview'     => false,
        ]);
    }

    public static function render_page(): void {
        if (!current_user_can('edit_products')) {
            wp_die(esc_html__('You do not have permission to manage products.', 'stillgrey-product-studio'));
        }

        $view_path = __DIR__ . '/views/app.php';

        if (!is_readable($view_path)) {
            ?>
            <div class="wrap">
                <h1><?php esc_html_e('Stillgrey Design Product Studio', 'stillgrey-product-studio'); ?></h1>
                <div class="notice notice-error">
                    <p><strong><?php esc_html_e('The product manager interface could not be loaded.', 'stillgrey-product-studio'); ?></strong></p>
                    <p><?php esc_html_e('Please reinstall the plugin from the original ZIP file. The installation is missing views/app.php.', 'stillgrey-product-studio'); ?></p>
                </div>
            </div>
            <?php
            return;
        }

        $sgps_logo_url = plugin_dir_url(__FILE__) . 'assets/stillgrey-design-logo-white.png';
        include $view_path;
    }

    public static function standalone_frontend_notice(): void {
        if (!class_exists('SGFPE_Plugin', false) || !current_user_can('activate_plugins')) {
            return;
        }
        ?>
        <div class="notice notice-warning">
            <p><strong><?php esc_html_e('Stillgrey Product Studio now includes frontend product editing.', 'stillgrey-product-studio'); ?></strong></p>
            <p><?php esc_html_e('Deactivate the separate Stillgrey Frontend Product Editor plugin to use the integrated editor and avoid duplicate controls.', 'stillgrey-product-studio'); ?></p>
        </div>
        <?php
    }

    public static function detect_frontend_product(): void {
        self::$frontend_product_id = 0;

        if (
            is_admin()
            || class_exists('SGFPE_Plugin', false)
            || !function_exists('is_product')
            || !is_product()
            || !current_user_can('edit_products')
        ) {
            return;
        }

        $product_id = get_queried_object_id();
        if (!$product_id || !current_user_can('edit_post', $product_id)) {
            return;
        }

        $product = wc_get_product($product_id);
        if ($product instanceof WC_Product && self::is_supported_product($product)) {
            self::$frontend_product_id = $product_id;
        }
    }

    public static function add_frontend_toolbar_button(WP_Admin_Bar $admin_bar): void {
        if (!self::$frontend_product_id) {
            return;
        }

        $admin_bar->add_node([
            'id'    => 'sgps-frontend-trigger',
            'title' => __('Quick edit product', 'stillgrey-product-studio'),
            'href'  => '#sgps-frontend-editor',
        ]);
    }

    public static function enqueue_frontend_assets(): void {
        if (!self::$frontend_product_id) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style('dashicons');
        wp_enqueue_style(
            'sgps-frontend-editor',
            plugin_dir_url(__FILE__) . 'assets/frontend-editor.css',
            [],
            self::VERSION
        );
        wp_enqueue_script(
            'sgps-frontend-editor',
            plugin_dir_url(__FILE__) . 'assets/frontend-editor.js',
            [],
            self::VERSION,
            true
        );
        wp_localize_script('sgps-frontend-editor', 'SGPS_FRONTEND', [
            'ajaxUrl'       => admin_url('admin-ajax.php'),
            'nonce'         => wp_create_nonce(self::NONCE_ACTION),
            'productId'     => self::$frontend_product_id,
            'currency'      => function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '£',
            'weightUnit'    => get_option('woocommerce_weight_unit', 'kg'),
            'dimensionUnit' => get_option('woocommerce_dimension_unit', 'cm'),
            'canManageTerms'=> current_user_can('manage_product_terms'),
            'waterFields'   => SGPS_Water_Parameters::fields(),
            'productOptions' => self::product_options(),
            'strings'       => [
                'loading'       => __('Loading product…', 'stillgrey-product-studio'),
                'saving'        => __('Saving…', 'stillgrey-product-studio'),
                'saved'         => __('Product saved.', 'stillgrey-product-studio'),
                'save'          => __('Save changes', 'stillgrey-product-studio'),
                'error'         => __('The product could not be saved.', 'stillgrey-product-studio'),
                'confirmDelete' => __('Delete the selected variations when saving?', 'stillgrey-product-studio'),
                'mediaTitle'    => __('Choose main product image', 'stillgrey-product-studio'),
                'mediaButton'   => __('Use this photo', 'stillgrey-product-studio'),
                'galleryTitle'  => __('Choose gallery photos', 'stillgrey-product-studio'),
                'galleryButton' => __('Add photos', 'stillgrey-product-studio'),
                'variationMediaTitle' => __('Choose variation image', 'stillgrey-product-studio'),
                'shippingClass' => __('Shipping class', 'stillgrey-product-studio'),
                'noShippingClass' => __('No shipping class', 'stillgrey-product-studio'),
                'waterParameters' => __('Water parameters & size', 'stillgrey-product-studio'),
                'waterHelp' => __('Leave empty to hide. Uses the existing pH and temperature custom meta fields.', 'stillgrey-product-studio'),
            ],
        ]);
    }

    public static function render_frontend_editor(): void {
        if (!self::$frontend_product_id) {
            return;
        }

        $view_path = __DIR__ . '/views/frontend-editor.php';
        if (is_readable($view_path)) {
            include $view_path;
        }
    }

    /**
     * Extra yes/no product options supplied by the store, for example "Special order".
     * Nothing is shown unless the sgps_product_options filter returns at least one option.
     *
     * @return array<string, array{label: string, help: string}> Options keyed by product meta key.
     */
    public static function product_options(): array {
        $options = [];
        foreach ((array) apply_filters('sgps_product_options', []) as $key => $option) {
            if (!is_string($key) || $key === '' || $key !== sanitize_key($key) || !is_array($option) || empty($option['label'])) {
                continue;
            }
            $options[$key] = [
                'label' => (string) $option['label'],
                'help'  => (string) ($option['help'] ?? ''),
            ];
        }
        return $options;
    }

    /** @return array<string, bool> */
    private static function read_product_options(WC_Product $product): array {
        $values = [];
        foreach (self::product_options() as $key => $option) {
            $values[$key] = $product->get_meta($key, true, 'edit') === 'yes';
        }
        return $values;
    }

    /** Omitted options are left untouched. @param array<string, mixed> $payload */
    private static function apply_product_options(WC_Product $product, array $payload): void {
        $values = is_array($payload['product_options'] ?? null) ? $payload['product_options'] : [];
        foreach (self::product_options() as $key => $option) {
            if (array_key_exists($key, $values)) {
                $product->update_meta_data($key, $values[$key] === true ? 'yes' : 'no');
            }
        }
    }

    private static function guard_ajax(): void {
        check_ajax_referer(self::NONCE_ACTION, 'nonce');

        if (!current_user_can('edit_products')) {
            wp_send_json_error(['message' => __('You do not have permission to manage products.', 'stillgrey-product-studio')], 403);
        }

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(['message' => __('WooCommerce must be active.', 'stillgrey-product-studio')], 409);
        }
    }

    /** @return array<string, mixed> */
    private static function request_payload(): array {
        // Every caller runs guard_ajax() first. JSON must be decoded before its nested values can be sanitized.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Type validation happens before wp_unslash(); the decoded tree is sanitized immediately below and rich-text descriptions use wp_kses_post().
        $posted_payload = $_POST['payload'] ?? '{}';
        if (!is_string($posted_payload)) {
            return [];
        }

        $raw = wp_unslash($posted_payload);
        $payload = json_decode($raw, true);

        if (!is_array($payload)) {
            return [];
        }

        $rich_text = [];
        foreach (['description', 'short_description'] as $field) {
            if (array_key_exists($field, $payload)) {
                $rich_text[$field] = is_string($payload[$field]) ? wp_kses_post($payload[$field]) : '';
            }
        }

        $payload = map_deep($payload, static function ($value) {
            return is_string($value) ? sanitize_text_field($value) : $value;
        });

        foreach ($rich_text as $field => $value) {
            $payload[$field] = $value;
        }

        return $payload;
    }

    public static function ajax_bootstrap(): void {
        self::guard_ajax();

        $result = self::query_products([
            'page' => 1,
            'per_page' => 30,
        ]);
        $result['categories'] = self::get_categories();
        $result['tags'] = self::get_product_tags();
        $result['shipping_classes'] = self::get_shipping_classes();
        $result['counts'] = self::get_product_counts();
        $result['templates'] = self::get_templates();

        wp_send_json_success($result);
    }

    public static function ajax_list_products(): void {
        self::guard_ajax();
        $payload = self::request_payload();
        $result = self::query_products($payload);

        if (!empty($payload['include_counts'])) {
            $result['counts'] = self::get_product_counts();
        }

        wp_send_json_success($result);
    }

    public static function ajax_get_product(): void {
        self::guard_ajax();
        $payload = self::request_payload();
        $product_id = absint($payload['id'] ?? 0);
        $product = wc_get_product($product_id);

        if (!$product) {
            wp_send_json_error(['message' => __('Product not found.', 'stillgrey-product-studio')], 404);
        }

        if (!current_user_can('edit_post', $product_id)) {
            wp_send_json_error(['message' => __('You do not have permission to edit this product.', 'stillgrey-product-studio')], 403);
        }

        if (!self::is_supported_product($product)) {
            wp_send_json_error([
                'message'  => __('This product uses a type or global attribute that must be edited in the native WooCommerce editor.', 'stillgrey-product-studio'),
                'edit_url' => get_edit_post_link($product_id, 'raw'),
            ], 409);
        }

        wp_send_json_success(['product' => self::serialize_product($product)]);
    }

    public static function ajax_frontend_bootstrap(): void {
        self::guard_ajax();
        $payload = self::request_payload();
        $product_id = absint($payload['id'] ?? 0);
        $product = wc_get_product($product_id);

        if (!$product instanceof WC_Product) {
            wp_send_json_error(['message' => __('Product not found.', 'stillgrey-product-studio')], 404);
        }
        if (!current_user_can('edit_post', $product_id)) {
            wp_send_json_error(['message' => __('You do not have permission to edit this product.', 'stillgrey-product-studio')], 403);
        }
        if (!self::is_supported_product($product)) {
            wp_send_json_error([
                'message'  => __('This product must be edited in the native WooCommerce editor.', 'stillgrey-product-studio'),
                'edit_url' => get_edit_post_link($product_id, 'raw'),
            ], 409);
        }

        wp_send_json_success([
            'product'    => self::serialize_product($product),
            'categories' => self::get_categories(),
            'tags'       => self::get_product_tags(),
            'shipping_classes' => self::get_shipping_classes(),
        ]);
    }

    public static function ajax_save_product(): void {
        self::guard_ajax();
        $payload = self::request_payload();

        try {
            $product = self::save_product($payload);
            $result = [
                'message' => __('Product saved successfully.', 'stillgrey-product-studio'),
                'product' => self::serialize_product($product),
                'summary' => self::serialize_product_summary($product),
                'tags'    => self::get_product_tags(),
            ];

            if (!empty($payload['include_counts'])) {
                $result['counts'] = self::get_product_counts();
            }

            wp_send_json_success($result);
        } catch (Throwable $error) {
            wp_send_json_error([
                'message' => $error->getMessage() ?: __('The product could not be saved.', 'stillgrey-product-studio'),
            ], 422);
        }
    }

    public static function ajax_delete_product(): void {
        self::guard_ajax();
        $payload = self::request_payload();
        $product_id = absint($payload['id'] ?? 0);
        $product = wc_get_product($product_id);

        if (!$product instanceof WC_Product) {
            wp_send_json_error(['message' => __('Product not found.', 'stillgrey-product-studio')], 404);
        }

        if (!current_user_can('delete_post', $product_id)) {
            wp_send_json_error([
                'message' => __('You do not have permission to delete this product.', 'stillgrey-product-studio'),
            ], 403);
        }

        if (defined('EMPTY_TRASH_DAYS') && !EMPTY_TRASH_DAYS) {
            wp_send_json_error([
                'message' => __('WordPress Trash is disabled. The product was not deleted.', 'stillgrey-product-studio'),
            ], 409);
        }

        if (!wp_trash_post($product_id)) {
            wp_send_json_error([
                'message' => __('The product could not be moved to Trash.', 'stillgrey-product-studio'),
            ], 422);
        }

        wc_delete_product_transients($product_id);

        wp_send_json_success([
            'message' => __('Product moved to Trash.', 'stillgrey-product-studio'),
            'counts'  => self::get_product_counts(),
        ]);
    }

    public static function ajax_create_category(): void {
        self::guard_ajax();

        if (!current_user_can('manage_product_terms')) {
            wp_send_json_error([
                'message' => __('You do not have permission to create product categories.', 'stillgrey-product-studio'),
            ], 403);
        }

        $payload = self::request_payload();
        $category_name = $payload['name'] ?? '';
        $name = is_string($category_name) ? sanitize_text_field($category_name) : '';
        $parent_id = absint($payload['parent'] ?? 0);
        if ($name === '') {
            wp_send_json_error([
                'message' => __('Category name is required.', 'stillgrey-product-studio'),
            ], 422);
        }

        if ($parent_id) {
            $parent = get_term($parent_id, 'product_cat');
            if (is_wp_error($parent) || !$parent instanceof WP_Term) {
                wp_send_json_error([
                    'message' => __('The selected parent category does not exist.', 'stillgrey-product-studio'),
                ], 422);
            }
        }

        $existing = term_exists($name, 'product_cat', $parent_id);
        if ($existing) {
            $term_id = is_array($existing) ? (int) $existing['term_id'] : (int) $existing;
            $term = get_term($term_id, 'product_cat');
        } else {
            $created = wp_insert_term($name, 'product_cat', ['parent' => $parent_id]);
            if (is_wp_error($created)) {
                wp_send_json_error([
                    'message' => $created->get_error_message(),
                ], 422);
            }
            $term = get_term((int) $created['term_id'], 'product_cat');
        }

        if (!$term instanceof WP_Term) {
            wp_send_json_error([
                'message' => __('The product category could not be loaded.', 'stillgrey-product-studio'),
            ], 422);
        }

        wp_send_json_success([
            'message'  => __('Category added.', 'stillgrey-product-studio'),
            'category' => self::serialize_category($term),
        ]);
    }

    /** @param array<string, mixed> $args @return array<string, mixed> */
    private static function query_products(array $args): array {
        $page = max(1, absint($args['page'] ?? 1));
        $per_page = min(50, max(10, absint($args['per_page'] ?? 30)));
        $status = sanitize_key($args['status'] ?? 'all');

        $query_args = [
            'post_type'      => 'product',
            'post_status'    => in_array($status, ['all', 'outofstock'], true) ? ['publish', 'draft', 'pending', 'private'] : [$status],
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => ['date' => 'DESC', 'ID' => 'DESC'],
            'order'          => 'DESC',
        ];

        if (!current_user_can('edit_others_products')) {
            $query_args['author'] = get_current_user_id();
        }

        if (!empty($args['search'])) {
            $product_data_store = WC_Data_Store::load('product');
            $matching_ids = $product_data_store->search_products(sanitize_text_field($args['search']), '', false, true);
            $query_args['post__in'] = $matching_ids ? array_map('absint', $matching_ids) : [0];
        }

        if (!empty($args['category'])) {
            $query_args['tax_query'] = [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Product categories are an indexed WooCommerce taxonomy and this filter is explicitly requested by the user.
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => [absint($args['category'])],
            ]];
        }

        if ($status === 'outofstock') {
            $query_args['meta_query'] = [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- WooCommerce stores stock status in product metadata and this paginated filter is explicitly requested by the user.
                'key'   => '_stock_status',
                'value' => 'outofstock',
            ]];
        }

        $query = new WP_Query($query_args);
        $products = [];

        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if ($product) {
                $products[] = self::serialize_product_summary($product);
            }
        }

        return [
            'products' => $products,
            'page'     => $page,
            'pages'    => max(1, (int) $query->max_num_pages),
            'total'    => (int) $query->found_posts,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function get_categories(): array {
        $terms = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if (is_wp_error($terms)) {
            return [];
        }

        return array_map([__CLASS__, 'serialize_category'], $terms);
    }

    /** @return array<string, mixed> */
    private static function serialize_category(WP_Term $term): array {
        $path_names = [];
        $ancestor_ids = array_reverse(get_ancestors($term->term_id, 'product_cat', 'taxonomy'));
        foreach ($ancestor_ids as $ancestor_id) {
            $ancestor = get_term($ancestor_id, 'product_cat');
            if ($ancestor instanceof WP_Term) {
                $path_names[] = self::decode_display_text($ancestor->name);
            }
        }
        $path_names[] = self::decode_display_text($term->name);

        return [
            'id'     => (int) $term->term_id,
            'name'   => self::decode_display_text($term->name),
            'parent' => (int) $term->parent,
            'count'  => (int) $term->count,
            'path'   => implode(' → ', $path_names),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function get_product_tags(): array {
        $terms = get_terms([
            'taxonomy'   => 'product_tag',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if (is_wp_error($terms)) {
            return [];
        }

        return array_map(static function (WP_Term $term): array {
            return [
                'id'   => (int) $term->term_id,
                'name' => self::decode_display_text($term->name),
                'slug' => $term->slug,
            ];
        }, $terms);
    }

    /** @return array<int, array<string, mixed>> */
    private static function get_shipping_classes(): array {
        $terms = get_terms([
            'taxonomy'   => 'product_shipping_class',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if (is_wp_error($terms)) {
            return [];
        }

        return array_map(static function (WP_Term $term): array {
            return [
                'id'   => (int) $term->term_id,
                'name' => self::decode_display_text($term->name),
                'slug' => $term->slug,
            ];
        }, $terms);
    }

    /** @return array<string, int> */
    private static function get_product_counts(): array {
        $scope = [];

        if (current_user_can('edit_others_products')) {
            $status_counts = wp_count_posts('product', 'readable');
            $published = (int) ($status_counts->publish ?? 0);
            $draft = (int) ($status_counts->draft ?? 0);
            $pending = (int) ($status_counts->pending ?? 0);
            $private = (int) ($status_counts->private ?? 0);
        } else {
            $scope = ['author' => get_current_user_id()];
            $count_status = static function (string $status) use ($scope): int {
                $query = new WP_Query(array_merge([
                    'post_type'      => 'product',
                    'post_status'    => $status,
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                ], $scope));

                return (int) $query->found_posts;
            };

            $published = $count_status('publish');
            $draft = $count_status('draft');
            $pending = $count_status('pending');
            $private = $count_status('private');
        }

        $out_of_stock = new WP_Query(array_merge([
            'post_type'      => 'product',
            'post_status'    => ['publish', 'draft', 'pending', 'private'],
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- WooCommerce stores stock status in product metadata; this permission-scoped query requests only one ID and uses found_posts for the dashboard count.
                'key'   => '_stock_status',
                'value' => 'outofstock',
            ]],
        ], $scope));

        return [
            'all'          => $published + $draft + $pending + $private,
            'published'    => $published,
            'draft'        => $draft,
            'out_of_stock' => (int) $out_of_stock->found_posts,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function get_templates(): array {
        return [
            [
                'id' => 'simple-product',
                'name' => __('Simple product', 'stillgrey-product-studio'),
                'description' => __('One price and one stock value.', 'stillgrey-product-studio'),
                'type' => 'simple',
                'attributes' => [],
            ],
            [
                'id' => 'size-options',
                'name' => __('Size options', 'stillgrey-product-studio'),
                'description' => __('A variable product with a flexible size attribute.', 'stillgrey-product-studio'),
                'type' => 'variable',
                'attributes' => [[
                    'name' => __('Size', 'stillgrey-product-studio'),
                    'values' => [
                        __('Small', 'stillgrey-product-studio'),
                        __('Medium', 'stillgrey-product-studio'),
                        __('Large', 'stillgrey-product-studio'),
                    ],
                ]],
            ],
            [
                'id' => 'pack-sizes',
                'name' => __('Pack options', 'stillgrey-product-studio'),
                'description' => __('Start with generic pack options, then enter the correct values.', 'stillgrey-product-studio'),
                'type' => 'variable',
                'attributes' => [[
                    'name' => __('Pack size', 'stillgrey-product-studio'),
                    'values' => [
                        __('Small', 'stillgrey-product-studio'),
                        __('Medium', 'stillgrey-product-studio'),
                        __('Large', 'stillgrey-product-studio'),
                    ],
                ]],
            ],
            [
                'id' => 'two-options',
                'name' => __('Two option groups', 'stillgrey-product-studio'),
                'description' => __('Combine any two attributes, for example style and size.', 'stillgrey-product-studio'),
                'type' => 'variable',
                'attributes' => [
                    [
                        'name' => __('Style', 'stillgrey-product-studio'),
                        'values' => [__('Option 1', 'stillgrey-product-studio'), __('Option 2', 'stillgrey-product-studio')],
                    ],
                    [
                        'name' => __('Size', 'stillgrey-product-studio'),
                        'values' => [__('Small', 'stillgrey-product-studio'), __('Large', 'stillgrey-product-studio')],
                    ],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function serialize_product_summary(WC_Product $product): array {
        $category_names = wp_get_post_terms($product->get_id(), 'product_cat', ['fields' => 'names']);
        $image_id = $product->get_image_id();

        return [
            'id'         => $product->get_id(),
            'name'       => $product->get_name(),
            'sku'        => $product->get_sku(),
            'type'       => $product->get_type(),
            'status'     => $product->get_status(),
            'featured'   => $product->is_featured(),
            'price_html' => wp_kses($product->get_price_html(), [
                'span'   => ['class' => true, 'aria-hidden' => true],
                'bdi'    => [],
                'del'    => [],
                'ins'    => [],
                'small'  => [],
                'strong' => [],
                'em'     => [],
            ]),
            'stock_status' => $product->get_stock_status(),
            'stock_quantity' => $product->get_stock_quantity(),
            'manage_stock' => $product->get_manage_stock(),
            'categories' => is_wp_error($category_names) ? [] : array_values(array_map([__CLASS__, 'decode_display_text'], $category_names)),
            'image'      => $image_id ? (wp_get_attachment_image_url($image_id, 'thumbnail') ?: '') : '',
            'modified'   => $product->get_date_modified() ? $product->get_date_modified()->date_i18n('j M Y, H:i') : '',
            'edit_url'   => get_edit_post_link($product->get_id(), 'raw'),
            'view_url'   => get_permalink($product->get_id()),
            'supported'  => self::is_supported_product($product),
            'can_delete' => current_user_can('delete_post', $product->get_id()),
        ];
    }

    private static function is_supported_product(WC_Product $product): bool {
        if (!in_array($product->get_type(), ['simple', 'variable'], true)) {
            return false;
        }

        if ($product instanceof WC_Product_Variable) {
            foreach ($product->get_attributes() as $attribute) {
                // Global attributes are supported as long as their taxonomy is still registered.
                if ($attribute instanceof WC_Product_Attribute && $attribute->is_taxonomy() && !taxonomy_exists($attribute->get_name())) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @return array<string, mixed> */
    private static function serialize_product(WC_Product $product): array {
        $data = self::serialize_product_summary($product);
        $data += SGPS_Water_Parameters::read($product);
        $data += [
            'product_options'   => (object) self::read_product_options($product),
            'description'       => $product->get_description(),
            'short_description' => $product->get_short_description(),
            'regular_price'     => $product->get_regular_price(),
            'sale_price'        => $product->get_sale_price(),
            'manage_stock'      => $product->get_manage_stock(),
            'weight'            => $product->get_weight(),
            'virtual'           => (bool) $product->get_virtual('edit'),
            'shipping_class_id' => $product->get_shipping_class_id('edit'),
            'length'            => $product->get_length(),
            'width'             => $product->get_width(),
            'height'            => $product->get_height(),
            'category_ids'      => $product->get_category_ids(),
            'tag_ids'           => $product->get_tag_ids('edit'),
            'image_id'          => $product->get_image_id(),
            'gallery_image_ids' => $product->get_gallery_image_ids(),
            'gallery'           => array_values(array_filter(array_map(static function (int $id): ?array {
                $url = wp_get_attachment_image_url($id, 'thumbnail');
                return $url ? ['id' => $id, 'url' => $url] : null;
            }, $product->get_gallery_image_ids()))),
            'attributes'        => self::serialize_attributes($product),
            'variations'        => [],
            'tier_prices'       => SGPS_Tiered_Pricing_Integration::get_tiers($product->get_id()),
            'tier_pricing_type' => SGPS_Tiered_Pricing_Integration::get_pricing_type($product->get_id()),
        ];

        if ($product->get_image_id()) {
            $data['image'] = wp_get_attachment_image_url($product->get_image_id(), 'large')
                ?: wp_get_attachment_image_url($product->get_image_id(), 'full')
                ?: $data['image'];
        }

        if ($product instanceof WC_Product_Variable) {
            foreach ($product->get_children() as $variation_id) {
                $variation = wc_get_product($variation_id);
                if (!$variation instanceof WC_Product_Variation) {
                    continue;
                }

                $attributes = [];
                foreach ($variation->get_attributes() as $key => $value) {
                    if (taxonomy_exists($key)) {
                        $term = $value !== '' ? get_term_by('slug', $value, $key) : false;
                        $attributes[wc_attribute_label($key)] = $term instanceof WP_Term ? self::decode_display_text($term->name) : (string) $value;
                        continue;
                    }
                    $attributes[$key] = $value;
                }

                $variation_image_id = $variation->get_image_id('edit');

                $data['variations'][] = [
                    'id'             => $variation->get_id(),
                    'attributes'     => $attributes,
                    'image_id'       => $variation_image_id,
                    'image'          => $variation_image_id ? (wp_get_attachment_image_url($variation_image_id, 'thumbnail') ?: '') : '',
                    'sku'            => $variation->get_sku(),
                    'regular_price'  => $variation->get_regular_price(),
                    'sale_price'     => $variation->get_sale_price(),
                    'manage_stock'   => $variation->get_manage_stock(),
                    'stock_quantity' => $variation->get_stock_quantity(),
                    'stock_status'   => $variation->get_stock_status(),
                    'tier_prices'    => SGPS_Tiered_Pricing_Integration::get_tiers($variation->get_id()),
                    'tier_pricing_type' => SGPS_Tiered_Pricing_Integration::get_pricing_type($variation->get_id()),
                ];
            }
        }

        return $data;
    }

    private static function decode_display_text(string $value): string {
        $charset = get_bloginfo('charset') ?: 'UTF-8';
        return html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, $charset);
    }

    /** @return array<int, array<string, mixed>> */
    private static function serialize_attributes(WC_Product $product): array {
        $serialized = [];

        foreach ($product->get_attributes() as $attribute) {
            if (!$attribute instanceof WC_Product_Attribute) {
                continue;
            }

            $options = $attribute->is_taxonomy()
                ? array_map([__CLASS__, 'decode_display_text'], wc_get_product_terms($product->get_id(), $attribute->get_name(), ['fields' => 'names']))
                : $attribute->get_options();

            $serialized[] = [
                'name'      => wc_attribute_label($attribute->get_name()),
                'slug'      => sanitize_title($attribute->get_name()),
                'taxonomy'  => $attribute->is_taxonomy() ? $attribute->get_name() : '',
                'values'    => array_values(array_map('strval', $options)),
                'visible'   => $attribute->get_visible(),
                'variation' => $attribute->get_variation(),
            ];
        }

        return $serialized;
    }

    /** @param array<string, mixed> $payload @param int[] $existing_tag_ids @return int[] */
    private static function resolve_tag_ids(array $payload, array $existing_tag_ids = []): array {
        $tag_ids = [];

        foreach ((array) ($payload['tag_ids'] ?? []) as $raw_tag_id) {
            $tag_id = absint($raw_tag_id);
            if ($tag_id && term_exists($tag_id, 'product_tag')) {
                $tag_ids[] = $tag_id;
            }
        }

        $new_tag_names = array_values(array_unique(array_filter(array_map(static function ($value): string {
            return sanitize_text_field((string) $value);
        }, (array) ($payload['new_tag_names'] ?? [])))));

        $tag_ids = array_values(array_unique($tag_ids));
        $existing_tag_ids = array_values(array_unique(array_filter(array_map('absint', $existing_tag_ids))));
        $requested_ids = $tag_ids;
        sort($requested_ids);
        $current_ids = $existing_tag_ids;
        sort($current_ids);
        if (!current_user_can('assign_product_terms')) {
            if ($new_tag_names || $requested_ids !== $current_ids) {
                $message = __('You do not have permission to assign product tags.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new RuntimeException($message);
            }
            return $existing_tag_ids;
        }

        foreach ($new_tag_names as $tag_name) {
            $existing = term_exists($tag_name, 'product_tag');
            if ($existing) {
                $tag_ids[] = is_array($existing) ? (int) $existing['term_id'] : (int) $existing;
                continue;
            }

            if (!current_user_can('manage_product_terms')) {
                $message = __('You do not have permission to create product tags.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new RuntimeException($message);
            }

            $created = wp_insert_term($tag_name, 'product_tag');
            if (is_wp_error($created)) {
                if ($created->get_error_code() === 'term_exists' && $created->get_error_data()) {
                    $tag_ids[] = (int) $created->get_error_data();
                    continue;
                }
                $message = $created->get_error_message();
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new RuntimeException($message);
            }
            $tag_ids[] = (int) $created['term_id'];
        }

        return array_values(array_unique(array_filter($tag_ids)));
    }

    /** @param array<string, mixed> $payload */
    private static function save_product(array $payload): WC_Product {
        $product_id = absint($payload['id'] ?? 0);
        $type = ($payload['type'] ?? 'simple') === 'variable' ? 'variable' : 'simple';
        $name = sanitize_text_field($payload['name'] ?? '');

        if ($name === '') {
            $message = __('Product name is required.', 'stillgrey-product-studio');
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
            throw new InvalidArgumentException($message);
        }

        if ($product_id && get_post_type($product_id) !== 'product') {
            $message = __('Invalid product ID.', 'stillgrey-product-studio');
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
            throw new InvalidArgumentException($message);
        }

        if ($product_id && !current_user_can('edit_post', $product_id)) {
            $message = __('You do not have permission to edit this product.', 'stillgrey-product-studio');
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
            throw new RuntimeException($message);
        }

        $existing_product = $product_id ? wc_get_product($product_id) : false;
        if ($product_id && (!$existing_product instanceof WC_Product || !self::is_supported_product($existing_product))) {
            $message = __('This product must be edited in the native WooCommerce editor.', 'stillgrey-product-studio');
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
            throw new RuntimeException($message);
        }

        $existing_type = $existing_product instanceof WC_Product ? $existing_product->get_type() : '';
        $water_parameters = SGPS_Water_Parameters::validate($payload, $existing_product ?: null);

        if ($type === 'variable') {
            self::validate_variable_product_payload($payload);
        }
        self::validate_product_skus($product_id, $payload);

        if (SGPS_Tiered_Pricing_Integration::is_available()) {
            SGPS_Tiered_Pricing_Integration::validate_for_product($product_id, (array) ($payload['tier_prices'] ?? []));
            foreach ((array) ($payload['variations'] ?? []) as $variation_row) {
                if (!is_array($variation_row)) {
                    $message = __('Invalid variation data.', 'stillgrey-product-studio');
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                    throw new InvalidArgumentException($message);
                }
                $variation_id = absint($variation_row['id'] ?? 0);
                $belongs_to_product = $variation_id && $product_id && (int) wp_get_post_parent_id($variation_id) === $product_id;
                SGPS_Tiered_Pricing_Integration::validate_for_product($belongs_to_product ? $variation_id : 0, (array) ($variation_row['tier_prices'] ?? []));
            }
        }

        $status = sanitize_key($payload['status'] ?? 'draft');
        if (!in_array($status, ['publish', 'draft', 'pending', 'private'], true)) {
            $status = 'draft';
        }

        $was_published = $existing_product instanceof WC_Product && $existing_product->get_status() === 'publish';
        if ($status === 'publish' && !$was_published && !current_user_can('publish_products')) {
            $message = __('You do not have permission to publish products.', 'stillgrey-product-studio');
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
            throw new RuntimeException($message);
        }

        $existing_tag_ids = $existing_product instanceof WC_Product ? $existing_product->get_tag_ids('edit') : [];
        $tag_ids = self::resolve_tag_ids($payload, $existing_tag_ids);

        if ($product_id) {
            wp_set_object_terms($product_id, $type, 'product_type');
        }

        $product = $type === 'variable'
            ? new WC_Product_Variable($product_id)
            : new WC_Product_Simple($product_id);

        $product->set_name($name);
        $product->set_status($status);
        $product->set_featured(!empty($payload['featured']));
        $product->set_description(wp_kses_post($payload['description'] ?? ''));
        $product->set_short_description(wp_kses_post($payload['short_description'] ?? ''));
        $product->set_sku(sanitize_text_field($payload['sku'] ?? ''));
        $product->set_category_ids(array_values(array_filter(array_map('absint', (array) ($payload['category_ids'] ?? [])))));
        $product->set_tag_ids($tag_ids);
        $product->set_image_id(absint($payload['image_id'] ?? 0));
        $product->set_gallery_image_ids(array_values(array_filter(array_map('absint', (array) ($payload['gallery_image_ids'] ?? [])))));
        $product->set_weight(wc_format_decimal($payload['weight'] ?? ''));
        $product->set_virtual($type === 'simple' && !empty($payload['virtual']));
        $shipping_class_id = absint($payload['shipping_class_id'] ?? 0);
        if ($shipping_class_id && !term_exists($shipping_class_id, 'product_shipping_class')) {
            $shipping_class_id = 0;
        }
        $product->set_shipping_class_id($shipping_class_id);
        $product->set_length(wc_format_decimal($payload['length'] ?? ''));
        $product->set_width(wc_format_decimal($payload['width'] ?? ''));
        $product->set_height(wc_format_decimal($payload['height'] ?? ''));
        SGPS_Water_Parameters::apply($product, $water_parameters);
        self::apply_product_options($product, $payload);

        if ($type === 'simple') {
            self::apply_price_and_stock($product, $payload);
            if (!$product_id || $existing_type !== 'simple') {
                $product->set_attributes([]);
            }
        } else {
            $product->set_manage_stock(false);
            $product->set_regular_price('');
            $product->set_sale_price('');
            $product->set_attributes(self::build_attributes((array) ($payload['attributes'] ?? [])));
        }

        $product->save();
        wp_set_object_terms($product->get_id(), $type, 'product_type');
        SGPS_Tiered_Pricing_Integration::save_tiers($product->get_id(), (array) ($payload['tier_prices'] ?? []));

        if ($type === 'variable') {
            self::save_variations($product, (array) ($payload['variations'] ?? []));
            WC_Product_Variable::sync($product->get_id());
            wc_delete_product_transients($product->get_id());
            $product = wc_get_product($product->get_id());
        } elseif ($product_id) {
            foreach (get_posts([
                'post_type' => 'product_variation',
                'post_parent' => $product_id,
                'post_status' => ['publish', 'private', 'draft'],
                'numberposts' => -1,
                'fields' => 'ids',
            ]) as $variation_id) {
                wp_trash_post($variation_id);
            }
        }

        if (!$product instanceof WC_Product) {
            $message = __('The saved product could not be reloaded.', 'stillgrey-product-studio');
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
            throw new RuntimeException($message);
        }

        return $product;
    }

    /** @param array<string, mixed> $payload */
    private static function validate_product_skus(int $product_id, array $payload): void {
        $entries = [];
        $product_sku = isset($payload['sku']) && is_string($payload['sku']) ? sanitize_text_field($payload['sku']) : '';
        if ($product_sku !== '') {
            $entries[] = [
                'sku'      => $product_sku,
                'owner_id' => $product_id,
                'label'    => __('the product', 'stillgrey-product-studio'),
            ];
        }

        foreach ((array) ($payload['variations'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $sku = isset($row['sku']) && is_string($row['sku']) ? sanitize_text_field($row['sku']) : '';
            if ($sku === '') {
                continue;
            }
            $variation_id = absint($row['id'] ?? 0);
            if ($variation_id && (!$product_id || (int) wp_get_post_parent_id($variation_id) !== $product_id)) {
                $variation_id = 0;
            }
            $entries[] = [
                'sku'      => $sku,
                'owner_id' => $variation_id,
                'label'    => __('a variation', 'stillgrey-product-studio'),
            ];
        }

        $seen = [];
        foreach ($entries as $entry) {
            $key = strtolower($entry['sku']);
            if (isset($seen[$key])) {
                $message = sprintf(
                    /* translators: 1: SKU value, 2: first SKU owner, 3: second SKU owner. */
                    __('SKU "%1$s" is used by both %2$s and %3$s. Every SKU must be unique.', 'stillgrey-product-studio'),
                    $entry['sku'],
                    $seen[$key],
                    $entry['label']
                );
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }
            $seen[$key] = $entry['label'];

            $existing_owner_id = wc_get_product_id_by_sku($entry['sku']);
            if ($existing_owner_id && $existing_owner_id !== $entry['owner_id']) {
                $message = sprintf(
                    /* translators: %s: SKU value. */
                    __('SKU "%s" is already used by another product or variation. Enter a different SKU.', 'stillgrey-product-studio'),
                    $entry['sku']
                );
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }
        }
    }

    /** @param array<string, mixed> $payload */
    private static function validate_variable_product_payload(array $payload): void {
        $attribute_names = [];
        foreach ((array) ($payload['attributes'] ?? []) as $attribute) {
            if (!is_array($attribute)) {
                continue;
            }
            $name = isset($attribute['name']) && is_string($attribute['name']) ? sanitize_text_field($attribute['name']) : '';
            if ($name === '') {
                continue;
            }
            $name_key = sanitize_title($name);
            if (isset($attribute_names[$name_key])) {
                $message = __('Attribute names must be unique. Add new values as options in the existing attribute.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }
            $attribute_names[$name_key] = true;

            $option_keys = [];
            foreach ((array) ($attribute['values'] ?? []) as $value) {
                if (!is_string($value)) {
                    continue;
                }
                $option_key = strtolower(sanitize_text_field($value));
                if ($option_key !== '' && isset($option_keys[$option_key])) {
                    $message = sprintf(
                        /* translators: %s: product attribute name. */
                        __('Options in %s must be unique.', 'stillgrey-product-studio'),
                        $name
                    );
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                    throw new InvalidArgumentException($message);
                }
                if ($option_key !== '') {
                    $option_keys[$option_key] = true;
                }
            }
        }

        $combination_keys = [];
        foreach ((array) ($payload['variations'] ?? []) as $variation) {
            if (!is_array($variation) || !isset($variation['attributes']) || !is_array($variation['attributes'])) {
                continue;
            }
            $combination = [];
            foreach ($variation['attributes'] as $name => $value) {
                if (!is_string($name) || !is_string($value)) {
                    continue;
                }
                $combination[sanitize_title($name)] = strtolower(sanitize_text_field($value));
            }
            ksort($combination);
            $combination_key = wp_json_encode($combination);
            if (isset($combination_keys[$combination_key])) {
                $message = __('Duplicate variation combinations are not allowed.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }
            $combination_keys[$combination_key] = true;
        }
    }

    /** @param WC_Product|WC_Product_Variation $product @param array<string, mixed> $payload */
    private static function apply_price_and_stock($product, array $payload): void {
        $product->set_regular_price(wc_format_decimal($payload['regular_price'] ?? ''));
        $product->set_sale_price(wc_format_decimal($payload['sale_price'] ?? ''));

        $manage_stock = !empty($payload['manage_stock']);
        $product->set_manage_stock($manage_stock);
        if ($manage_stock) {
            $quantity = max(0, (int) ($payload['stock_quantity'] ?? 0));
            $product->set_stock_quantity($quantity);
            $product->set_stock_status($quantity > 0 ? 'instock' : 'outofstock');
        } else {
            $status = ($payload['stock_status'] ?? 'instock') === 'outofstock' ? 'outofstock' : 'instock';
            $product->set_stock_status($status);
        }
    }

    /** @param array<int, array<string, mixed>> $rows @return array<int, WC_Product_Attribute> */
    private static function build_attributes(array $rows): array {
        $attributes = [];
        $position = 0;

        foreach ($rows as $row) {
            $name = sanitize_text_field($row['name'] ?? '');
            $values = array_values(array_unique(array_filter(array_map('sanitize_text_field', (array) ($row['values'] ?? [])))));
            if ($name === '' || !$values) {
                continue;
            }

            $taxonomy = sanitize_key($row['taxonomy'] ?? '');
            $attribute = new WC_Product_Attribute();
            if ($taxonomy !== '' && str_starts_with($taxonomy, 'pa_') && taxonomy_exists($taxonomy)) {
                $attribute->set_id((int) wc_attribute_taxonomy_id_by_name($taxonomy));
                $attribute->set_name($taxonomy);
                $attribute->set_options(self::resolve_term_ids($taxonomy, $values));
            } else {
                $attribute->set_id(0);
                $attribute->set_name($name);
                $attribute->set_options($values);
            }
            $attribute->set_position($position++);
            $attribute->set_visible(!array_key_exists('visible', $row) || !empty($row['visible']));
            $attribute->set_variation(!array_key_exists('variation', $row) || !empty($row['variation']));
            $attributes[] = $attribute;
        }

        return $attributes;
    }

    /** Finds a term of a global attribute by its display name or slug. */
    private static function find_attribute_term(string $taxonomy, string $value): ?WP_Term {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        foreach (['name', 'slug'] as $field) {
            $term = get_term_by($field, $field === 'slug' ? sanitize_title($value) : $value, $taxonomy);
            if ($term instanceof WP_Term) {
                return $term;
            }
        }

        $needle = strtolower(self::decode_display_text($value));
        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
        if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
                if (strtolower(self::decode_display_text($term->name)) === $needle) {
                    return $term;
                }
            }
        }

        return null;
    }

    /** @param string[] $values @return int[] Term IDs, creating terms for new option names. */
    private static function resolve_term_ids(string $taxonomy, array $values): array {
        $ids = [];

        foreach ($values as $value) {
            $term = self::find_attribute_term($taxonomy, (string) $value);
            if (!$term) {
                if (!current_user_can('manage_product_terms')) {
                    $message = sprintf(
                        /* translators: %s: attribute option name. */
                        __('You do not have permission to add the new option "%s".', 'stillgrey-product-studio'),
                        $value
                    );
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                    throw new RuntimeException($message);
                }
                $created = wp_insert_term((string) $value, $taxonomy);
                if (is_wp_error($created)) {
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                    throw new RuntimeException($created->get_error_message());
                }
                $ids[] = (int) $created['term_id'];
                continue;
            }
            $ids[] = (int) $term->term_id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Maps the attribute keys sent by the editor (attribute labels) to the keys WooCommerce stores on variations.
     *
     * @return array<string, string> Sanitized label or name => stored attribute key.
     */
    private static function variation_attribute_keys(WC_Product_Variable $parent): array {
        $keys = [];

        foreach ($parent->get_attributes() as $attribute) {
            if (!$attribute instanceof WC_Product_Attribute) {
                continue;
            }
            $name = $attribute->get_name();
            $stored = $attribute->is_taxonomy() ? $name : sanitize_title($name);
            $keys[sanitize_title($name)] = $stored;
            $keys[sanitize_title(wc_attribute_label($name))] = $stored;
        }

        return $keys;
    }

    /** @param array<int, array<string, mixed>> $rows */
    private static function save_variations(WC_Product_Variable $parent, array $rows): void {
        $kept_ids = [];
        $attribute_keys = self::variation_attribute_keys($parent);

        foreach ($rows as $row) {
            $variation_id = absint($row['id'] ?? 0);
            if ($variation_id && (int) wp_get_post_parent_id($variation_id) !== $parent->get_id()) {
                $variation_id = 0;
            }

            $variation = new WC_Product_Variation($variation_id);
            $variation->set_parent_id($parent->get_id());
            // Variations are enabled by default; WooCommerce already hides them while the parent is a draft.
            // Only a variation that was disabled before stays disabled until the product is published.
            $keep_disabled = $variation_id && $variation->get_status('edit') === 'private' && $parent->get_status() !== 'publish';
            $variation->set_status($keep_disabled ? 'private' : 'publish');
            $variation->set_sku(sanitize_text_field($row['sku'] ?? ''));
            $variation_image_id = absint($row['image_id'] ?? 0);
            if ($variation_image_id && !wp_attachment_is_image($variation_image_id)) {
                $variation_image_id = 0;
            }
            $variation->set_image_id($variation_image_id);

            $variation_attributes = [];
            foreach ((array) ($row['attributes'] ?? []) as $name => $value) {
                $key = $attribute_keys[sanitize_title($name)] ?? sanitize_title($name);
                $value = sanitize_text_field($value);
                if ($value !== '' && taxonomy_exists($key)) {
                    $term = self::find_attribute_term($key, $value);
                    $value = $term ? $term->slug : sanitize_title($value);
                }
                $variation_attributes[$key] = $value;
            }
            $variation->set_attributes($variation_attributes);
            self::apply_price_and_stock($variation, $row);
            // Saving every one of hundreds of variations is slow, so only write the ones that changed.
            if (!$variation_id || $variation->get_changes()) {
                $variation->save();
            }
            SGPS_Tiered_Pricing_Integration::save_tiers($variation->get_id(), (array) ($row['tier_prices'] ?? []));
            $kept_ids[] = $variation->get_id();
        }

        foreach ($parent->get_children() as $existing_id) {
            if (!in_array((int) $existing_id, $kept_ids, true)) {
                wp_trash_post($existing_id);
            }
        }
    }

}

SGPS_Product_Manager::boot();
