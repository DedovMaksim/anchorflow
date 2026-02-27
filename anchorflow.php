<?php
/**
 * Plugin Name: AnchorFlow — Smart Table of Contents
 * Description: Generates a table of contents from H2–H4 headings, supports data-toc labels, shortcode and auto-insert.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Maksim Dedov
 * License: GPLv2 or later
 * Text Domain: https://maksimdedov.ru
 */

if (!defined('ABSPATH')) {
	exit;
}

define('ANCHORFLOW_VERSION', '0.1.0');
define('ANCHORFLOW_PATH', plugin_dir_path(__FILE__));
define('ANCHORFLOW_URL', plugin_dir_url(__FILE__));

require_once ANCHORFLOW_PATH . 'includes/class-plugin.php';

add_action('plugins_loaded', function () {
	\AnchorFlow\Plugin::instance()->init();
});