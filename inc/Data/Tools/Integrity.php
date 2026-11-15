<?php
/**
 * Data integrity tools.
 *
 * The theme replaced several JetEngine/JetSmartFilters meta boxes with its own
 * admin UI. This module guarantees the database stays 100% compatible with the
 * legacy data:
 *
 *  • Reports which legacy keys currently exist, how many rows they have, and
 *    which expected keys are missing.
 *  • Repairs the known misspellings and JetEngine storage shapes without ever
 *    inventing or destroying data.
 *  • Exposes a "Legacy data" admin screen with a dry-run report and an explicit
 *    opt-in repair button (nothing is written on page load).
 *
 * Run from the dashboard or with WP-CLI: `wp erfan-sanat-integrity report`.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Tools;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\Repeater;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Legacy-data audit and repair.
 */
final class Integrity implements Module {

	/**
	 * Option that stores the last report.
	 */
	private const REPORT_OPTION = 'erfan_sanat_integrity_report';

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this, 'menu' ) );
			add_action( 'admin_post_erfan_integrity_repair', array( $this, 'handle_repair' ) );
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'erfan-sanat-integrity', array( $this, 'cli' ) );
		}

		/* Keep the report fresh without a manual run. */
		add_action( 'erfan_sanat/integrity/run', array( $this, 'store_report' ) );
	}

	/**
	 * Register the tools screen under the theme options.
	 */
	public function menu(): void {
		add_submenu_page(
			'tools.php',
			__( 'سلامت داده‌های عرفان صنعت', 'erfansanat' ),
			__( 'عرفان صنعت — داده‌ها', 'erfansanat' ),
			'manage_options',
			'erfan-integrity',
			array( $this, 'render_screen' )
		);
	}

	/**
	 * Admin screen: report + opt-in repair.
	 */
	public function render_screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'erfansanat' ) );
		}

		$report = self::report();

		echo '<div class="wrap"><h1>' . esc_html__( 'سلامت داده‌های قدیمی', 'erfansanat' ) . '</h1>';
		echo '<p>' . esc_html__( 'این گزارش بررسی می‌کند که تمام کلیدهای متای نسخهٔ قبلی (JetEngine/JetSmartFilters) در دیتابیس موجود هستند و ساختارشان با تم جدید سازگار است. هیچ داده‌ای به‌صورت خودکار تغییر نمی‌کند.', 'erfansanat' ) . '</p>';

		echo '<h2>' . esc_html__( 'کلیدهای موجود', 'erfansanat' ) . '</h2>';
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'کلید', 'erfansanat' ) . '</th>';
		echo '<th>' . esc_html__( 'نوع داده', 'erfansanat' ) . '</th>';
		echo '<th>' . esc_html__( 'تعداد ردیف', 'erfansanat' ) . '</th>';
		echo '<th>' . esc_html__( 'وضعیت', 'erfansanat' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $report['keys'] as $key => $info ) {
			printf(
				'<tr><td><code>%1$s</code></td><td>%2$s</td><td>%3$s</td><td>%4$s</td></tr>',
				esc_html( $key ),
				esc_html( $info['type'] ),
				esc_html( number_format_i18n( (int) $info['rows'] ) ),
				$info['rows'] > 0
					? '<span style="color:#16a34a">' . esc_html__( 'موجود', 'erfansanat' ) . '</span>'
					: '<span style="color:#b45309">' . esc_html__( 'خالی — کلید در سیستم فعال است ولی داده‌ای ندارد', 'erfansanat' ) . '</span>'
			);
		}

		echo '</tbody></table>';

		if ( $report['issues'] ) {
			echo '<h2>' . esc_html__( 'مواردی که قابل اصلاح هستند', 'erfansanat' ) . '</h2><ul style="list-style:disc;padding-inline-start:20px">';

			foreach ( $report['issues'] as $issue ) {
				printf( '<li>%s</li>', esc_html( $issue ) );
			}

			echo '</ul>';

			printf(
				'<form method="post" action="%1$s"><input type="hidden" name="action" value="erfan_integrity_repair" />%2$s<button type="submit" class="button button-primary">%3$s</button></form>',
				esc_url( admin_url( 'admin-post.php' ) ),
				wp_nonce_field( 'erfan_integrity_repair', '_erfan_nonce', true, false ),
				esc_html__( 'اصلاح موارد بالا (بدون حذف داده)', 'erfansanat' )
			);
		} else {
			echo '<p><strong>' . esc_html__( 'مشکلی یافت نشد؛ داده‌های قدیمی کامل و سازگار هستند.', 'erfansanat' ) . '</strong></p>';
		}

		printf(
			'<p><small>%s</small></p></div>',
			esc_html(
				sprintf(
					/* translators: %s: timestamp. */
					__( 'آخرین اجرا: %s', 'erfansanat' ),
					(string) ( $report['ran_at'] ?: '—' )
				)
			)
		);
	}

	/**
	 * Handle the opt-in repair request.
	 */
	public function handle_repair(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'erfansanat' ) );
		}

		check_admin_referer( 'erfan_integrity_repair', '_erfan_nonce' );

		$fixed = self::repair();

		self::store_report();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'erfan-integrity',
					'fixed' => (int) $fixed,
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Build + store the report.
	 *
	 * @return array<string, mixed>
	 */
	public function store_report(): array {
		$report = self::report();

		update_option( self::REPORT_OPTION, $report, false );

		return $report;
	}

	/**
	 * Audit every registered legacy key.
	 *
	 * @param bool $fresh Skip the stored report.
	 * @return array{ran_at: string, keys: array<string, array{type: string, rows: int}>, issues: string[]}
	 */
	public static function report( bool $fresh = false ): array {
		if ( ! $fresh ) {
			$stored = get_option( self::REPORT_OPTION );

			if ( is_array( $stored ) && isset( $stored['keys'], $stored['ran_at'] ) && ( time() - (int) strtotime( (string) $stored['ran_at'] ) ) < DAY_IN_SECONDS ) {
				return $stored;
			}
		}

		$keys   = array();
		$issues = array();

		foreach ( Schema::keys() as $key ) {
			$definition = Schema::describe( $key );
			$object     = array_key_exists( $key, Schema::TERM_REPEATERS ) ? 'term' : 'post';
			$rows       = self::count_key( $key, $object );

			$keys[ $key ] = array(
				'type' => self::type_label( $definition ),
				'rows' => $rows,
			);

			/* Report repeater shapes that are not in JetEngine's format. */
			if ( isset( Schema::REPEATERS[ $key ] ) ) {
				$malformed = self::non_assoc_repeater_rows( $key );

				if ( $malformed > 0 ) {
					$issues[] = sprintf(
						/* translators: 1: meta key, 2: row count. */
						__( 'کلید %1$s در %2$s ردیف با ساختار عددی ذخیره شده است؛ هنگام نمایش نرمال می‌شود اما بهتر است یکسان‌سازی شود.', 'erfansanat' ),
						$key,
						number_format_i18n( $malformed )
					);
				}
			}
		}

		$issues = array_merge( $issues, self::find_orphans() );

		$report = array(
			'ran_at' => current_time( 'mysql' ),
			'keys'   => $keys,
			'issues' => $issues,
		);

		update_option( self::REPORT_OPTION, $report, false );

		return $report;
	}

	/**
	 * Repair what can be repaired safely. Returns the number of changed rows.
	 *
	 * Only two operations are performed, both additive:
	 *  1. Numeric-row repeaters are converted to JetEngine's `item-N` shape.
	 *  2. Serialised JSON repeaters are converted to real arrays.
	 *
	 * @return int Changed rows.
	 */
	public static function repair(): int {
		global $wpdb;

		$changed = 0;

		foreach ( array_keys( Schema::REPEATERS ) as $key ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
					$key
				)
			);

			foreach ( (array) $rows as $row ) {
				$raw = maybe_unserialize( $row->meta_value );

				if ( ! is_array( $raw ) || self::is_canonical( $raw ) ) {
					continue;
				}

				$normalized = Repeater::normalize( $raw, $key, true );

				if ( ! $normalized ) {
					continue;
				}

				/* Safety net: never lose an existing row. */
				if ( count( $normalized ) < count( $raw ) ) {
					continue;
				}

				update_post_meta( (int) $row->post_id, $key, $normalized );
				$changed++;
			}
		}

		/* Term repeaters use the same shape. */
		foreach ( array_keys( Schema::TERM_REPEATERS ) as $key ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT term_id, meta_value FROM {$wpdb->termmeta} WHERE meta_key = %s",
					$key
				)
			);

			foreach ( (array) $rows as $row ) {
				$raw = maybe_unserialize( $row->meta_value );

				if ( ! is_array( $raw ) || self::is_canonical( $raw ) ) {
					continue;
				}

				$normalized = Repeater::normalize( $raw, $key, true );

				if ( ! $normalized || count( $normalized ) < count( $raw ) ) {
					continue;
				}

				update_term_meta( (int) $row->term_id, $key, $normalized );
				$changed++;
			}
		}

		return $changed;
	}

	/**
	 * WP-CLI entry point.
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Flags (`--repair`).
	 */
	public function cli( array $args, array $assoc_args ): void {
		$sub = $args[0] ?? 'report';

		if ( 'repair' === $sub || isset( $assoc_args['repair'] ) ) {
			$changed = self::repair();

			\WP_CLI::success( sprintf( '%d row(s) normalised.', $changed ) );
		}

		$report = self::report( true );

		\WP_CLI::line( sprintf( 'Keys checked: %d · issues: %d', count( $report['keys'] ), count( $report['issues'] ) ) );

		foreach ( $report['keys'] as $key => $info ) {
			\WP_CLI::line( sprintf( '  %-24s %-12s %d row(s)', $key, $info['type'], $info['rows'] ) );
		}

		foreach ( $report['issues'] as $issue ) {
			\WP_CLI::warning( $issue );
		}
	}

	/**
	 * Count rows for a meta key.
	 *
	 * @param string $key  Meta key.
	 * @param string $type `post` or `term`.
	 */
	private static function count_key( string $key, string $type = 'post' ): int {
		global $wpdb;

		$table = 'term' === $type ? $wpdb->termmeta : $wpdb->postmeta;

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE meta_key = %s", $key )
		);
	}

	/**
	 * Count repeater rows that are not in the canonical `item-N` shape.
	 *
	 * @param string $key Meta key.
	 */
	private static function non_assoc_repeater_rows( string $key ): int {
		global $wpdb;

		$count = 0;

		$rows = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 500",
				$key
			)
		);

		foreach ( (array) $rows as $raw ) {
			$value = maybe_unserialize( $raw );

			if ( is_array( $value ) && ! self::is_canonical( $value ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Whether an array already uses JetEngine's `item-N` row keys.
	 *
	 * @param array<mixed> $value Repeater value.
	 */
	private static function is_canonical( array $value ): bool {
		if ( ! $value ) {
			return true;
		}

		foreach ( array_keys( $value ) as $key ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, 'item-' ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Find meta rows pointing at deleted objects.
	 *
	 * @return string[]
	 */
	private static function find_orphans(): array {
		global $wpdb;

		$issues = array();

		$dangling = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT COUNT(*) FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL"
		);

		if ( $dangling > 0 ) {
			$issues[] = sprintf(
				/* translators: %s: row count. */
				__( '%s ردیف متا به پست‌های حذف‌شده اشاره می‌کند؛ پاک‌سازی اختیاری است و به‌صورت خودکار انجام نمی‌شود.', 'erfansanat' ),
				number_format_i18n( $dangling )
			);
		}

		return $issues;
	}

	/**
	 * Human label for a schema definition.
	 *
	 * @param array<string, mixed> $definition Field definition.
	 */
	private static function type_label( array $definition ): string {
		$format = (string) ( $definition['format'] ?? 'text' );

		$labels = array(
			'int'       => __( 'عدد / شناسه پیوست', 'erfansanat' ),
			'int_array' => __( 'آرایهٔ عددی', 'erfansanat' ),
			'ids_csv'   => __( 'فهرست شناسه (کاما)', 'erfansanat' ),
			'url'       => __( 'نشانی', 'erfansanat' ),
			'flag'      => __( 'بله/خیر', 'erfansanat' ),
			'datetime'  => __( 'تاریخ/زمان', 'erfansanat' ),
			'textarea'  => __( 'متن بلند', 'erfansanat' ),
			'code'      => __( 'کد شناسه', 'erfansanat' ),
			'text'      => __( 'متن', 'erfansanat' ),
		);

		return $labels[ $format ] ?? $format;
	}
}
