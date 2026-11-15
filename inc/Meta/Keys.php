<?php
/**
 * Central registry of every database key this theme reads or writes.
 *
 * The keys below are the FROZEN contract described in `rules.md` §2: they are
 * the exact `wp_postmeta`, `wp_termmeta` and slug values created by the legacy
 * plugin stack (JetEngine, JetSmartFilters, Elementor Pro, …). Never rename,
 * re-case or "fix" a key here — doing so silently orphans production data.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

defined('ABSPATH') || exit;

/**
 * Frozen meta / slug key registry.
 */
final class Keys {
	/** Optional native quantity rules; see rules.md change log. */
	public const QUANTITY_MIN = '_erfansanat_qty_min';
	public const QUANTITY_MAX = '_erfansanat_qty_max';
	public const QUANTITY_STEP = '_erfansanat_qty_step';

	/* ── Post types & taxonomies ─────────────────────────────────────────── */

	/** Projects custom post type slug. */
	public const POST_TYPE_PROJECTS = 'projects';

	/** Projects taxonomy: project type (hierarchical). */
	public const TAX_PROJECT_TYPE = 'project_type';

	/** Projects taxonomy: city / project location (hierarchical). */
	public const TAX_CITY = 'city';

	/* ── Projects meta ───────────────────────────────────────────────────── */

	/** Project gallery image #2 (attachment ID). */
	public const PROJECT_IMAGE_2 = 'second-image';

	/** Project gallery image #3 (attachment ID). */
	public const PROJECT_IMAGE_3 = 'three-image';

	/** Project gallery image #4 (attachment ID). Exact legacy spelling: "foure". */
	public const PROJECT_IMAGE_4 = 'foure-image';

	/** Project gallery image #5 (attachment ID). */
	public const PROJECT_IMAGE_5 = 'five-image';

	/** Project gallery image #6 (attachment ID). */
	public const PROJECT_IMAGE_6 = 'six-image';

	/** Project completion time / date label. */
	public const PROJECT_FINISH_TIME = 'finish-pro-time';

	/** Related WooCommerce product IDs (legacy JetEngine relation, array). */
	public const PROJECT_RELATED_PRODUCTS = 'mortabet_mahsole_2';

	/* ── Product meta ────────────────────────────────────────────────────── */

	/** GS1 identifier. */
	public const PRODUCT_GS1_ID = 'gs1_id';

	/** National product code. */
	public const PRODUCT_NATIONAL_CODE = 'national_code';

	/** HS tariff code. */
	public const PRODUCT_HS_ID = 'hs_id';

	/** ISIC code. */
	public const PRODUCT_ISIC_ID = 'isic_id';

	/** CPC code. */
	public const PRODUCT_CPC_ID = 'cpc_id';

	/** Manufacturer / internal product code. */
	public const PRODUCT_PRODUCT_ID = 'product_id';

	/** Product sub-title shown under the main title. */
	public const PRODUCT_SUBTITLE = 'zireonvan';

	/** English product title. Exact legacy spelling: "english_titl". */
	public const PRODUCT_ENGLISH_TITLE = 'english_titl';

	/** Pre-sale description block. */
	public const PRODUCT_BEFORE_SALE = 'before-sale-c';

	/** Sale flag stored as the STRING 'true' or 'false'. */
	public const PRODUCT_TRUE_SALE = 'true_sale';

	/** Product catalogue file URL. */
	public const PRODUCT_CATALOG_FILE = 'product-catalog-file';

	/** Product gallery: comma separated attachment IDs. Exact legacy spelling: "galerry". */
	public const PRODUCT_GALLERY = 'galerry_produ';

	/** Related `projects` post IDs (array). */
	public const PRODUCT_PROJECT_IDS = 'project-ids';

	/** Related `project_type` term IDs (array). Exact legacy spelling: "usage_countr". */
	public const PRODUCT_USAGE_TERMS = 'usage_countr';

	/* ── Product repeaters (JetEngine `item-N` array format) ─────────────── */

	/** Repeater: product feature list. */
	public const REPEATER_PRODUCT_FEATURE = 'product-feature';

	/** Repeater: product features with a variable value. */
	public const REPEATER_PRODUCT_FEATURE_VALUE = 'product-feature2_copy';

	/** Repeater: product usage list. */
	public const REPEATER_PRODUCT_USAGE = 'usage_product';

	/** Repeater: FAQ list (products, projects and product categories). */
	public const REPEATER_FAQ = 'faq';

	/* ── Repeater subfields ──────────────────────────────────────────────── */

	/** Subfield: feature / usage text. */
	public const SUB_FEATURE = 'add-new-feature';

	/** Subfield: variable value. Exact legacy spelling: "vaule_of_variable". */
	public const SUB_FEATURE_VALUE = 'vaule_of_variable';

	/** Subfield: usage text. */
	public const SUB_USAGE = 'add-new-usage';

	/** Subfield: FAQ question. */
	public const SUB_QUESTION = 'name_question';

	/** Subfield: FAQ answer. */
	public const SUB_ANSWER = 'answer_question';

	/* ── Term meta ───────────────────────────────────────────────────────── */

	/** `product_cat` thumbnail (media ID). */
	public const TERM_THUMBNAIL = 'thumbnail';

	/* ── Shared meta (posts, pages, products, projects & taxonomies) ─────── */

	/** English alternate URL. */
	public const HREFLANG_EN = 'hrefmeta_en';

	/** Arabic alternate URL. */
	public const HREFLANG_AR = 'hrefmeta_ar';

	/** Persian alternate URL. */
	public const HREFLANG_FA = 'hrefmeta_fa';

	/** Primary lifetime view counter. */
	public const VIEW_COUNT = 'number-viewc';

	/** Secondary view counter (tracked in parallel for legacy widgets). */
	public const VIEW_COUNT_2 = 'number2-viewc';

	/**
	 * Language code => meta key map used by the hreflang manager.
	 *
	 * @return array<string, string>
	 */
	public static function hreflang_map(): array {
		return array(
			'en' => self::HREFLANG_EN,
			'ar' => self::HREFLANG_AR,
			'fa' => self::HREFLANG_FA,
		);
	}

	/**
	 * The two shared view counter meta keys.
	 *
	 * @return array<int, string>
	 */
	public static function view_counters(): array {
		return array( self::VIEW_COUNT, self::VIEW_COUNT_2 );
	}

	/**
	 * The five optional project gallery image meta keys, in display order.
	 *
	 * @return array<int, string>
	 */
	public static function project_gallery_keys(): array {
		return array(
			self::PROJECT_IMAGE_2,
			self::PROJECT_IMAGE_3,
			self::PROJECT_IMAGE_4,
			self::PROJECT_IMAGE_5,
			self::PROJECT_IMAGE_6,
		);
	}

	/**
	 * All product repeater meta keys.
	 *
	 * @return array<int, string>
	 */
	public static function product_repeaters(): array {
		return array(
			self::REPEATER_PRODUCT_FEATURE,
			self::REPEATER_PRODUCT_FEATURE_VALUE,
			self::REPEATER_PRODUCT_USAGE,
			self::REPEATER_FAQ,
		);
	}

	/**
	 * Post types covered by the shared meta keys (hreflang + view counters).
	 *
	 * @return array<int, string>
	 */
	public static function shared_post_types(): array {
		return array( 'post', 'page', 'product', self::POST_TYPE_PROJECTS );
	}

	/**
	 * Taxonomies covered by the shared meta keys (hreflang + view counters).
	 *
	 * @return array<int, string>
	 */
	public static function shared_taxonomies(): array {
		return array(
			self::TAX_CITY,
			self::TAX_PROJECT_TYPE,
			'product_cat',
			'product_tag',
			'category',
			'post_tag',
		);
	}
}
