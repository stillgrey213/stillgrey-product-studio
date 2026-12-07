<?php
/** Water parameter metadata shared with the existing water-parameters integration. */
if (!defined('ABSPATH')) {
    exit;
}

final class SGPS_Water_Parameters {
    public static function fields(): array {
        return [
            '_ab_ph_min' => ['label' => __('pH min', 'stillgrey-product-studio'), 'max' => 14],
            '_ab_ph_max' => ['label' => __('pH max', 'stillgrey-product-studio'), 'max' => 14],
            '_ab_temp_min' => ['label' => __('Temperature min (°C)', 'stillgrey-product-studio'), 'max' => 40],
            '_ab_temp_max' => ['label' => __('Temperature max (°C)', 'stillgrey-product-studio'), 'max' => 40],
            '_ab_size_max' => ['label' => __('Max adult size (cm)', 'stillgrey-product-studio'), 'max' => 200],
        ];
    }

    /** Detect each supported key independently, including empty stored values. */
    public static function new_product_defaults(): array {
        $defaults = [];
        foreach (self::fields() as $key => $field) {
            $ids = get_posts([
                'post_type' => 'product',
                'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
                'posts_per_page' => 1,
                'fields' => 'ids',
                'no_found_rows' => true,
                'meta_query' => [['key' => $key, 'compare' => 'EXISTS']], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Detect optional metadata once when opening the editor or creating a product.
            ]);
            if ($ids) {
                $defaults[$key] = '';
            }
        }
        return $defaults;
    }

    public static function read(WC_Product $product): array {
        $values = [];
        foreach (self::fields() as $key => $field) {
            if (!$product->meta_exists($key)) {
                continue;
            }
            $values[$key] = (string) $product->get_meta($key, true, 'edit');
        }
        return $values;
    }

    /** Validate before any product changes; omitted keys are left untouched. */
    public static function validate(array $payload, ?WC_Product $product): array {
        $updates = [];
        $values = $product ? self::read($product) : [];
        $available = $product ? $values : self::new_product_defaults();
        foreach (self::fields() as $key => $field) {
            if (!array_key_exists($key, $payload) || !array_key_exists($key, $available)) {
                continue;
            }
            $raw = is_scalar($payload[$key]) && !is_bool($payload[$key])
                ? str_replace(',', '.', trim((string) $payload[$key])) : null;
            if ($raw === null || ($raw !== '' && (!is_numeric($raw) || !is_finite((float) $raw) || (float) $raw < 0 || (float) $raw > $field['max']))) {
                throw new InvalidArgumentException(sprintf(
                    /* translators: 1: field name, 2: maximum allowed value. */
                    __('%1$s must be a number between 0 and %2$s, or empty.', 'stillgrey-product-studio'),
                    $field['label'], $field['max']
                ));
            }
            $updates[$key] = $raw === '' ? '' : wc_format_decimal($raw);
            if ($key === '_ab_size_max' && $raw !== '' && (float) $raw <= 0) {
                throw new InvalidArgumentException(__('Max adult size must be greater than 0 and no more than 200 cm, or empty.', 'stillgrey-product-studio'));
            }
            $values[$key] = $updates[$key];
        }
        foreach ([['_ab_ph_min', '_ab_ph_max'], ['_ab_temp_min', '_ab_temp_max']] as [$min, $max]) {
            if (!array_key_exists($min, $updates) && !array_key_exists($max, $updates)) {
                continue;
            }
            if (($values[$min] ?? '') !== '' && ($values[$max] ?? '') !== '' && (float) $values[$min] > (float) $values[$max]) {
                throw new InvalidArgumentException(__('Water parameters: the minimum must not exceed the maximum.', 'stillgrey-product-studio'));
            }
        }
        return $updates;
    }

    public static function apply(WC_Product $product, array $updates): void {
        foreach ($updates as $key => $value) {
            if ($value === '') {
                $product->delete_meta_data($key);
            } else {
                $product->update_meta_data($key, $value);
            }
        }
    }
}
