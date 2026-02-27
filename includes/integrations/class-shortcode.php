<?php

namespace AnchorFlow\Integrations;

use AnchorFlow\Admin\Settings;
use AnchorFlow\Core\TOC;
use AnchorFlow\Core\Renderer;
use AnchorFlow\Core\Content;

if (!defined('ABSPATH')) {
	exit;
}

final class Shortcode {

	public static function init(): void {
		add_shortcode('anchorflow', [self::class, 'handle']);
	}

	public static function handle($atts = [], $content = null): string {
		if (is_admin() || !is_singular() || is_feed() || is_preview()) {
			return '';
		}

		$opts = Settings::get_options();

		$atts = shortcode_atts([
			// basics
			'title' => null,              // string
			'min' => null,                // int
			'skin' => null,               // minimal|boxed|none
			'label_source' => null,       // heading|data_toc|anchor_id

			// headings control
			'depth' => null,              // 1..3
			'levels' => null,             // "2,3,4" or "2" or "2,3"
		], $atts, 'anchorflow');

		// Title override
		if ($atts['title'] !== null) {
			$opts['title'] = sanitize_text_field((string)$atts['title']);
		}

		// Min override
		if ($atts['min'] !== null && $atts['min'] !== '') {
			$opts['min_headings'] = max(1, min(50, (int)$atts['min']));
		}

		// Skin override
		if ($atts['skin'] !== null && $atts['skin'] !== '') {
			$skin = sanitize_key((string)$atts['skin']);
			if (in_array($skin, ['minimal', 'boxed', 'none'], true)) {
				$opts['skin'] = $skin;
			}
		}

		// Label source override
		if ($atts['label_source'] !== null && $atts['label_source'] !== '') {
			$ls = sanitize_key((string)$atts['label_source']);
			if (in_array($ls, ['heading', 'data_toc', 'anchor_id'], true)) {
				$opts['label_source'] = $ls;
			}
		}

		// Depth override
		if ($atts['depth'] !== null && $atts['depth'] !== '') {
			$depth = (int)$atts['depth'];
			$opts['depth'] = max(1, min(3, $depth));
		}

		// Levels override
		if ($atts['levels'] !== null && $atts['levels'] !== '') {
			$parsed = self::parse_levels((string)$atts['levels']);
			if (!empty($parsed)) {
				$opts['levels'] = $parsed;
			}
		}

		$post_id = get_the_ID();
		if (!$post_id) {
			return '';
		}

		$source_html = Content::get_toc_source_html($post_id);
		if ($source_html === '') {
			return '';
		}

		$result = TOC::build($source_html, $opts);
		$items = $result['items'];

		if (count($items) < (int)$opts['min_headings']) {
			return '';
		}

		return Renderer::render($items, $opts);
	}

	/**
	 * Parse shortcode levels string.
	 * Examples:
	 *  - "2,3,4"
	 *  - "2 3"
	 *  - "2"
	 */
	private static function parse_levels(string $levels): array {
		$levels = str_replace([';', '|'], ',', $levels);
		$parts = preg_split('/[\s,]+/', trim($levels));
		if (!$parts) {
			return [];
		}

		$out = [];
		foreach ($parts as $p) {
			$lvl = (int)$p;
			if (in_array($lvl, [2, 3, 4], true)) {
				$out[] = $lvl;
			}
		}

		$out = array_values(array_unique($out));
		sort($out);

		return $out;
	}
}