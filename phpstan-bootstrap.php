<?php
/**
 * PHPStan bootstrap wrapper forcing offline WordPress stubs.
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

define('ES_PHPSTAN_BOOTSTRAP', true);
require_once __DIR__ . '/tests/bootstrap.php';
