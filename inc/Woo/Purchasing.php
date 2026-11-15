<?php
/** Native quantity constraints and accessible attribute choices. @package ErfanSanatPro */
declare(strict_types=1);
namespace ErfanSanat\Theme\Woo;
use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
defined('ABSPATH') || exit;
final class Purchasing implements Bootable {
	public function boot(): void {
		add_filter('woocommerce_quantity_input_args', array($this, 'quantity'), 20, 2);
		add_filter('woocommerce_available_variation', array($this, 'variation_quantity'), 20, 3);
		add_filter('woocommerce_add_to_cart_validation', array($this, 'add_validation'), 20, 5);
		add_filter('woocommerce_update_cart_validation', array($this, 'update_validation'), 20, 4);
		add_action('woocommerce_check_cart_items', array($this, 'check_cart'));
		add_filter('woocommerce_dropdown_variation_attribute_options_html', array($this, 'swatches'), 20, 2);
		add_action('wp_enqueue_scripts', array($this, 'assets'));
	}
	public function assets(): void {
		if (!function_exists('is_woocommerce') || !(is_product() || is_cart())) { return; }
		wp_enqueue_script('erfansanat-purchasing', get_theme_file_uri('/assets/js/purchasing.js'), array(), (string) filemtime(get_theme_file_path('/assets/js/purchasing.js')), array('in_footer' => true, 'strategy' => 'defer'));
	}
	/** Variation-specific rules fall back to the parent product. */
	public static function rules($product): array {
		$values = array();
		foreach (array('min' => Keys::QUANTITY_MIN, 'max' => Keys::QUANTITY_MAX, 'step' => Keys::QUANTITY_STEP) as $name => $key) {
			$value = MetaStore::get_string($product->get_id(), $key);
			if ('' === $value && $product->get_parent_id()) { $value = MetaStore::get_string($product->get_parent_id(), $key); }
			$values[$name] = max('max' === $name ? 0 : 1, absint($value));
		}
		if ($product->is_sold_individually()) { return array('min' => 1, 'max' => 1, 'step' => 1); }
		if ($values['max'] > 0 && $values['max'] < $values['min']) { $values['max'] = $values['min']; }
		return $values;
	}
	public function quantity(array $args, $product): array {
		if (!$product instanceof \WC_Product) { return $args; }
		$rules = self::rules($product);
		$args['min_value'] = max((float) $args['min_value'], $rules['min']);
		if ($rules['max'] > 0) { $args['max_value'] = (float) $args['max_value'] > 0 ? min((float) $args['max_value'], $rules['max']) : $rules['max']; }
		$args['step'] = $rules['step'];
		$args['input_value'] = max((float) $args['input_value'], (float) $args['min_value']);
		return $args;
	}
	/** Keep WooCommerce's variation JS from overwriting the native constraints. */
	public function variation_quantity(array $data, $parent, $variation): array {
		$rules = self::rules($variation);
		$data['min_qty'] = max((float) $data['min_qty'], $rules['min']);
		if ($rules['max'] > 0) { $data['max_qty'] = !empty($data['max_qty']) ? min((float) $data['max_qty'], $rules['max']) : $rules['max']; }
		return $data;
	}

	private function valid($product, float $quantity): bool {
		$rules = self::rules($product);
		$offset = ($quantity - $rules['min']) / $rules['step'];
		$valid = $quantity >= $rules['min'] && (!$rules['max'] || $quantity <= $rules['max']) && abs($offset - round($offset)) < 0.00001;
		if (!$valid) {
			/* translators: 1: product name, 2: minimum, 3: step, 4: maximum. */
			$message = sprintf(__('تعداد «%1$s» باید حداقل %2$s و با گام %3$s باشد. حداکثر: %4$s', 'erfansanat-pro'), $product->get_name(), $rules['min'], $rules['step'], $rules['max'] ?: __('بدون محدودیت اضافی', 'erfansanat-pro'));
			if (!wc_has_notice($message, 'error')) { wc_add_notice($message, 'error'); }
		}
		return $valid;
	}
	public function add_validation($passed, $product_id, $quantity, $variation_id = 0, $variations = array()): bool {
		$product = wc_get_product($variation_id ?: $product_id);
		if (!$product) { return false; }
		$total = (float) $quantity;
		if (WC()->cart) {
			foreach (WC()->cart->get_cart() as $item) {
				if ((int) ($item['variation_id'] ?: $item['product_id']) === $product->get_id()) { $total += (float) $item['quantity']; }
			}
		}
		return $this->valid($product, $total) && (bool) $passed;
	}
	public function update_validation($passed, $key, $values, $quantity): bool {
		if ((float) $quantity === 0.0) { return (bool) $passed; }
		if (!isset($values['data'])) { return false; }
		$total = (float) $quantity;
		if (WC()->cart) {
			foreach (WC()->cart->get_cart() as $other_key => $item) {
				if ($other_key !== $key && $item['data']->get_id() === $values['data']->get_id()) { $total += (float) $item['quantity']; }
			}
		}
		return $this->valid($values['data'], $total) && (bool) $passed;
	}
	public function check_cart(): void {
		if (!WC()->cart) { return; }
		$totals = array();
		foreach (WC()->cart->get_cart() as $item) {
			$id = $item['data']->get_id();
			$totals[$id] = ($totals[$id] ?? 0) + (float) $item['quantity'];
		}
		foreach ($totals as $id => $quantity) { $product = wc_get_product($id); if ($product) { $this->valid($product, $quantity); } }
	}
	/** Real attribute terms/options only; native select remains the source of truth. */
	public function swatches(string $html, array $args): string {
		$product = $args['product'] ?? null;
		if (!$product instanceof \WC_Product) { return $html; }
		$attribute = $args['attribute'] ?? '';
		$options = $args['options'] ?? array();
		if (!$options) { $attributes = $product->get_variation_attributes(); $options = $attributes[$attribute] ?? array(); }
		if (!$options || count($options) > 30) { return $html; }
		$choices = '<div class="es-swatches" data-es-swatches role="group" aria-label="' . esc_attr(wc_attribute_label($attribute, $product)) . '">';
		foreach ($options as $option) {
			$label = $option;
			if (taxonomy_exists($attribute)) { $term = get_term_by('slug', $option, $attribute); if ($term && !is_wp_error($term)) { $label = $term->name; } }
			$choices .= '<button type="button" class="es-swatch" data-es-option="' . esc_attr($option) . '" aria-pressed="false">' . esc_html($label) . '</button>';
		}
		return $html . $choices . '</div>';
	}
}
