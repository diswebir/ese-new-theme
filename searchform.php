<?php
/**
 * Search form (get_search_form / widgets).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

echo ErfanSanatPro\Core\Front::instance()->searchFormHtml('widget'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
