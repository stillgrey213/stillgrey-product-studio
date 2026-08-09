<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SGPS_Tiered_Pricing_Integration {
    public static function is_available(): bool {
        return class_exists('TierPricingTable\\PriceManager');
    }

    public static function get_pricing_type(int $product_id): string {
        if (!$product_id || !self::is_available()) {
            return 'fixed';
        }

        return \TierPricingTable\PriceManager::getPricingType($product_id, 'fixed', 'edit');
    }

    /** @return array<int, array{min_quantity: int, unit_price: string}> */
    public static function get_tiers(int $product_id): array {
        if (!self::is_available() || self::get_pricing_type($product_id) === 'percentage') {
            return [];
        }

        $rules = \TierPricingTable\PriceManager::getFixedPriceRules($product_id, 'edit');
        $tiers = [];
        foreach ((array) $rules as $quantity => $price) {
            $minimum = (int) $quantity;
            $unit_price = wc_format_decimal($price);
            if ($minimum < 2 || $unit_price === '' || (float) $unit_price <= 0) {
                continue;
            }
            $tiers[] = ['min_quantity' => $minimum, 'unit_price' => $unit_price];
        }

        usort($tiers, static fn(array $a, array $b): int => $a['min_quantity'] <=> $b['min_quantity']);
        return $tiers;
    }

    /** @param array<int, mixed> $rows */
    public static function save_tiers(int $product_id, array $rows): void {
        if (!self::is_available()) {
            return;
        }

        if (self::get_pricing_type($product_id) === 'percentage') {
            return;
        }

        $rules = self::validate_tiers($rows);
        update_post_meta($product_id, '_fixed_price_rules', $rules);
        \TierPricingTable\PriceManager::updatePriceRulesType($product_id, 'fixed');
        clean_post_cache($product_id);
    }

    /** @param array<int, mixed> $rows @return array<int, float> */
    public static function validate_for_product(int $product_id, array $rows): array {
        if (!self::is_available()) {
            return [];
        }

        if ($product_id && self::get_pricing_type($product_id) === 'percentage') {
            return [];
        }

        return self::validate_tiers($rows);
    }

    /** @param array<int, mixed> $rows @return array<int, float> */
    private static function validate_tiers(array $rows): array {
        $rules = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                $message = __('Every quantity pricing row must contain a minimum quantity and unit price.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }

            $raw_minimum = trim((string) ($row['min_quantity'] ?? ''));
            $raw_price = str_replace(',', '.', trim((string) ($row['unit_price'] ?? '')));
            if (!preg_match('/^\d+$/', $raw_minimum) || (int) $raw_minimum < 2) {
                $message = __('Tier minimum quantities must be whole numbers of 2 or more.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }
            if (!preg_match('/^\d+(?:\.\d+)?$/', $raw_price) || (float) $raw_price <= 0) {
                $message = __('Every tier price must be a number greater than zero.', 'stillgrey-product-studio');
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }

            $minimum = (int) $raw_minimum;
            if (array_key_exists($minimum, $rules)) {
                /* translators: %d: repeated minimum quantity in a tier-pricing rule. */
                $message = sprintf(__('Quantity %d is repeated in tier pricing.', 'stillgrey-product-studio'), $minimum);
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The AJAX response is JSON encoded and the client escapes the message before rendering.
                throw new InvalidArgumentException($message);
            }

            $rules[$minimum] = (float) wc_format_decimal($raw_price);
        }

        ksort($rules, SORT_NUMERIC);
        return $rules;
    }
}
