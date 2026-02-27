<?php

namespace AnchorFlow\Integrations;

use AnchorFlow\Admin\Settings;
use AnchorFlow\Core\TOC;
use AnchorFlow\Core\Renderer;
use AnchorFlow\Core\Content;

if (!defined('ABSPATH')) {
	exit;
}

final class AutoInsert {
	public static function init(): void {
		add_filter('the_content', [self::class, 'filter_content'], 20);
	}

	public static function filter_content(string $content): string {
		if (is_admin() || !is_singular() || is_feed() || is_preview()) {
			return $content;
		}

        if (\AnchorFlow\Core\Content::is_building()) {
            return $content;
        }

		$opts = Settings::get_options();

		// Post type gate
		$pt = get_post_type();
		if (!in_array($pt, (array)$opts['enabled_post_types'], true)) {
			return $content;
		}

		// Always inject IDs (so even without TOC, anchors exist) — optional behavior
		$result = TOC::build($content, $opts);
        $items = $result['items'];

        if (!empty($opts['inject_ids'])) {
            $content = $result['content'];
        }

		// If TOC disabled or not enough headings — stop (but keep injected ids)
		if (empty($opts['auto_insert']) || count($items) < (int)$opts['min_headings']) {
			return $content;
		}

		// If shortcode present, don't auto-insert
		if (strpos($content, '[anchorflow') !== false) {
			return $content;
		}

		$toc_html = Renderer::render($items, $opts);
		if ($toc_html === '') {
			return $content;
		}

		$pos = (string)$opts['auto_position'];

		if ($pos === 'top') {
			return $toc_html . $content;
		}

		if ($pos === 'after_first_paragraph') {
			// Insert after first closing </p>
			$needle = '</p>';
			$idx = stripos($content, $needle);
			if ($idx !== false) {
				$idx += strlen($needle);
				return substr($content, 0, $idx) . $toc_html . substr($content, $idx);
			}
			// fallback
			return $toc_html . $content;
		}

		if ($pos === 'after_first_heading') {
			// after first <h2 ...>...</h2>
			if (preg_match('/<h2\b[^>]*>.*?<\/h2>/is', $content, $m, PREG_OFFSET_CAPTURE)) {
				$match = $m[0][0];
				$start = $m[0][1];
				$end = $start + strlen($match);
				return substr($content, 0, $end) . $toc_html . substr($content, $end);
			}
			// fallback
			return $toc_html . $content;
		}

		return $toc_html . $content;
	}
}