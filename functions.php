<?php
/**
 * Erfan Sanat Pro — theme entry point.
 *
 * This file is a bootstrap only: it loads the class autoloader and boots the
 * module stack. All theme logic lives in `inc/` as namespaced OOP classes.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/inc/Bootstrap.php';

\ErfanSanat\Theme\Bootstrap::instance()->boot();
