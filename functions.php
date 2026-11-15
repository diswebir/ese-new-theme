<?php
/**
 * Erfan Sanat Theme Entry Point.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

// Register global helper functions
require_once __DIR__ . '/inc/Helpers.php';

// Register PSR-4 autoloader
require_once __DIR__ . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

// Initialize core theme orchestrator
\ErfanSanat\Theme\Core\Theme::init();
