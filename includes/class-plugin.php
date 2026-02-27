<?php

namespace AnchorFlow;

if (!defined('ABSPATH')) {
	exit;
}

final class Plugin {
	private static ?Plugin $instance = null;

	private function __construct() {}

	public static function instance(): Plugin {
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init(): void {
		// Core
		require_once ANCHORFLOW_PATH . 'includes/core/class-slug.php';
		require_once ANCHORFLOW_PATH . 'includes/core/class-toc.php';
		require_once ANCHORFLOW_PATH . 'includes/core/class-renderer.php';
        require_once ANCHORFLOW_PATH . 'includes/core/class-content.php';

		// Integrations
		require_once ANCHORFLOW_PATH . 'includes/integrations/class-shortcode.php';
		require_once ANCHORFLOW_PATH . 'includes/integrations/class-autoinsert.php';

		// Admin
		require_once ANCHORFLOW_PATH . 'includes/admin/class-settings.php';

		Admin\Settings::init();
		Integrations\Shortcode::init();
		Integrations\AutoInsert::init();

		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
	}

	public function enqueue_assets(): void {
		if (is_admin() || !is_singular() || is_feed() || is_preview()) {
			return;
		}

		$opts = Admin\Settings::get_options();
		if (!empty($opts['load_css'])) {
			wp_register_style(
				'anchorflow',
				ANCHORFLOW_URL . 'assets/anchorflow.css',
				[],
				ANCHORFLOW_VERSION
			);
			wp_enqueue_style('anchorflow');
		}
	}
}