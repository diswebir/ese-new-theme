<?php
/**
 * Site blueprint: the single source of truth for every legacy slug and key.
 *
 * Every constant in this class mirrors a value that already exists in the
 * production database of erfansanat.com (Elementor Pro / JetEngine era).
 * Nothing here may be renamed: these strings are the contract that guarantees
 * zero data loss when the legacy plugins are deactivated.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable database schema contract.
 */
final class Schema {

	/**
	 * Post type holding the portfolio / executed projects.
	 */
	public const POST_TYPE_PROJECT = 'projects';

	/**
	 * Hierarchical taxonomy classifying a project by its type.
	 */
	public const TAX_PROJECT_TYPE = 'project_type';

	/**
	 * Hierarchical taxonomy classifying a project by city.
	 */
	public const TAX_CITY = 'city';

	/**
	 * Post type used for WooCommerce products (never re-register it).
	 */
	public const POST_TYPE_PRODUCT = 'product';

	/**
	 * WooCommerce product category taxonomy (never re-register it).
	 */
	public const TAX_PRODUCT_CAT = 'product_cat';

	/* ---------------------------------------------------------------------
	 * Project meta keys
	 * ------------------------------------------------------------------ */

	/**
	 * Additional gallery images of a project, in order. Values are attachment IDs.
	 *
	 * `foure-image` is intentionally misspelled: that is the production key.
	 */
	public const PROJECT_IMAGE_KEYS = array(
		'second-image',
		'three-image',
		'foure-image',
		'five-image',
		'six-image',
	);

	/**
	 * Human readable completion / delivery time of a project.
	 */
	public const M_PROJECT_FINISH_TIME = 'finish-pro-time';

	/**
	 * Related WooCommerce product IDs of a project (array of IDs).
	 */
	public const M_PROJECT_RELATED_PRODUCTS = 'mortabet_mahsole_2';

	/* ---------------------------------------------------------------------
	 * Product meta keys
	 * ------------------------------------------------------------------ */

	/**
	 * GTIN / GS1 identifier.
	 */
	public const M_PRODUCT_GS1 = 'gs1_id';

	/**
	 * Iranian national product code (کد ملی کالا).
	 */
	public const M_PRODUCT_NATIONAL_CODE = 'national_code';

	/**
	 * Harmonized System (HS) tariff code.
	 */
	public const M_PRODUCT_HS = 'hs_id';

	/**
	 * ISIC industry classification code.
	 */
	public const M_PRODUCT_ISIC = 'isic_id';

	/**
	 * CPC classification code.
	 */
	public const M_PRODUCT_CPC = 'cpc_id';

	/**
	 * External / manufacturer product identifier.
	 */
	public const M_PRODUCT_PRODUCT_ID = 'product_id';

	/**
	 * Product subtitle shown under the title (زیرعنوان).
	 */
	public const M_PRODUCT_SUBTITLE = 'zireonvan';

	/**
	 * English title used for exports, catalogues and hreflang.
	 */
	public const M_PRODUCT_EN_TITLE = 'english_titl';

	/**
	 * Legacy price field: price before discount (stored as a plain number).
	 */
	public const M_PRODUCT_BEFORE_SALE = 'before-sale-c';

	/**
	 * Purchasability flag. Exactly `true` or `false` (string).
	 *
	 * `true`  → the product is purchasable: price, add-to-cart and checkout.
	 * `false` → catalog mode: no price anywhere, only an inquiry CTA.
	 */
	public const M_PRODUCT_TRUE_SALE = 'true_sale';

	/**
	 * URL of the downloadable product catalogue (PDF).
	 */
	public const M_PRODUCT_CATALOG_FILE = 'product-catalog-file';

	/**
	 * Gallery attachment IDs, stored as a comma separated string.
	 */
	public const M_PRODUCT_GALLERY = 'galerry_produ';

	/**
	 * Related `projects` IDs (array of IDs).
	 */
	public const M_PRODUCT_PROJECT_IDS = 'project-ids';

	/**
	 * Related `project_type` term IDs describing usage (array of IDs).
	 */
	public const M_PRODUCT_USAGE_COUNTRY = 'usage_countr';

	/**
	 * Values accepted by `true_sale`.
	 */
	public const TRUE_SALE_VALUES = array( 'true', 'false' );

	/* ---------------------------------------------------------------------
	 * Repeater meta keys (JetEngine compatible storage)
	 * ------------------------------------------------------------------ */

	/**
	 * Product highlight rows. Storage: `item-0 => [ add-new-feature => ... ]`.
	 */
	public const M_PRODUCT_FEATURE = 'product-feature';

	/**
	 * Two column specification rows (label + value).
	 */
	public const M_PRODUCT_FEATURE_2 = 'product-feature2_copy';

	/**
	 * Usage rows of a product.
	 */
	public const M_PRODUCT_USAGE = 'usage_product';

	/**
	 * Frequently asked questions (shared by products and product categories).
	 */
	public const M_FAQ = 'faq';

	/**
	 * Subfield of `product-feature`.
	 */
	public const SF_FEATURE = 'add-new-feature';

	/**
	 * Subfields of `product-feature2_copy`.
	 */
	public const SF_FEATURE_VALUE = 'vaule_of_variable';

	/**
	 * Subfield of `usage_product`.
	 */
	public const SF_USAGE = 'add-new-usage';

	/**
	 * Subfields of `faq`.
	 */
	public const SF_QUESTION = 'name_question';

	/**
	 * Answer subfield of `faq`.
	 */
	public const SF_ANSWER = 'answer_question';

	/**
	 * Repeater definitions for post / product objects.
	 *
	 * Key   => repeater meta key.
	 * Value => ordered list of subfield names (exact legacy spelling).
	 *
	 * @var array<string, list<string>>
	 */
	public const REPEATERS = array(
		self::M_PRODUCT_FEATURE   => array( self::SF_FEATURE ),
		self::M_PRODUCT_FEATURE_2 => array( self::SF_FEATURE, self::SF_FEATURE_VALUE ),
		self::M_PRODUCT_USAGE     => array( self::SF_USAGE ),
		self::M_FAQ               => array( self::SF_QUESTION, self::SF_ANSWER ),
	);

	/**
	 * Repeater definitions for taxonomy terms (term meta).
	 *
	 * @var array<string, list<string>>
	 */
	public const TERM_REPEATERS = array(
		self::M_FAQ => array( self::SF_QUESTION, self::SF_ANSWER ),
	);

	/* ---------------------------------------------------------------------
	 * Shared meta keys
	 * ------------------------------------------------------------------ */

	/**
	 * Language code => hreflang meta key. Used on posts, pages, products,
	 * projects and taxonomy terms.
	 *
	 * @var array<string, string>
	 */
	public const HREFLANG_KEYS = array(
		'fa' => 'hrefmeta_fa',
		'en' => 'hrefmeta_en',
		'ar' => 'hrefmeta_ar',
	);

	/**
	 * Primary view counter meta key (total views).
	 */
	public const M_VIEWS = 'number-viewc';

	/**
	 * Secondary view counter meta key kept in sync for legacy widgets,
	 * archives ordered by this key and Elementor loops still pointing at it.
	 */
	public const M_VIEWS_2 = 'number2-viewc';

	/**
	 * Every meta key the theme manages, used by the sanitizer and by the
	 * migration / audit tooling.
	 *
	 * @return list<string>
	 */
	public static function all_meta_keys(): array {
		return array(
			// Projects.
			...self::PROJECT_IMAGE_KEYS,
			self::M_PROJECT_FINISH_TIME,
			self::M_PROJECT_RELATED_PRODUCTS,
			// Products.
			self::M_PRODUCT_GS1,
			self::M_PRODUCT_NATIONAL_CODE,
			self::M_PRODUCT_HS,
			self::M_PRODUCT_ISIC,
			self::M_PRODUCT_CPC,
			self::M_PRODUCT_PRODUCT_ID,
			self::M_PRODUCT_SUBTITLE,
			self::M_PRODUCT_EN_TITLE,
			self::M_PRODUCT_BEFORE_SALE,
			self::M_PRODUCT_TRUE_SALE,
			self::M_PRODUCT_CATALOG_FILE,
			self::M_PRODUCT_GALLERY,
			self::M_PRODUCT_PROJECT_IDS,
			self::M_PRODUCT_USAGE_COUNTRY,
			// Repeaters.
			...array_keys( self::REPEATERS ),
			// Shared.
			...array_values( self::HREFLANG_KEYS ),
			self::M_VIEWS,
			self::M_VIEWS_2,
		);
	}

	/**
	 * Repeater subfields for a given meta key, or an empty array when the key
	 * is not a repeater.
	 *
	 * @param string $meta_key Repeater meta key.
	 *
	 * @return list<string>
	 */
	public static function repeater_subfields( string $meta_key ): array {
		return self::REPEATERS[ $meta_key ] ?? array();
	}

	/**
	 * Whether a meta key is a repeater.
	 *
	 * @param string $meta_key Meta key.
	 */
	public static function is_repeater( string $meta_key ): bool {
		return isset( self::REPEATERS[ $meta_key ] );
	}
}
