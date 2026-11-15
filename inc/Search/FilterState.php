<?php
/** One normalized state for GET forms and asynchronous catalogue requests. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Search;
defined('ABSPATH') || exit;
final class FilterState {
	public static function normalize(array $input): array {
		$state = array('search' => '', 'filter_project_type' => 0, 'filter_city' => 0, 'filter_product_cat' => 0, 'price_from' => '', 'price_to' => '', 'order' => 'date');
		foreach ($state as $key => $default) {
			if (!isset($input[$key]) || !is_scalar($input[$key])) { continue; }
			$value = sanitize_text_field(wp_unslash((string) $input[$key]));
			if (str_starts_with($key, 'filter_')) { $state[$key] = absint($value); }
			elseif ('search' === $key) { $state[$key] = wp_html_excerpt($value, 100, ''); }
			elseif ('order' === $key) { $state[$key] = in_array($value, array('date', 'price', 'price-desc'), true) ? $value : 'date'; }
			elseif ('' !== $value && is_numeric($value) && is_finite((float) $value)) { $state[$key] = (string) max(0, min(1000000000000, (float) $value)); }
		}
		return $state;
	}
	public static function current(): array {
		$nonce = isset($_GET['es_filter_nonce']) && is_string($_GET['es_filter_nonce']) ? sanitize_text_field(wp_unslash($_GET['es_filter_nonce'])) : '';
		return self::normalize($nonce && wp_verify_nonce($nonce, 'erfansanat_filters') ? $_GET : array());
	}
}
