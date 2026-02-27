<?php

namespace AnchorFlow\Core;

if (!defined('ABSPATH')) {
	exit;
}

final class Slug {
	/**
	 * Generate a stable slug from heading text.
	 * Uses sanitize_title which will transliterate/sanitize reasonably across locales.
	 */
	public static function from_text(string $text): string {
		$text = wp_strip_all_tags($text, true);
		$text = trim($text);

		$slug = sanitize_title($text);

		if ($slug === '') {
			$slug = 'section';
		}

		return $slug;
	}

	/**
	 * Ensure uniqueness by suffixing -2, -3...
	 */
	public static function unique(string $base, array $used): string {
		$slug = $base;
		$i = 2;
		while (in_array($slug, $used, true)) {
			$slug = $base . '-' . $i;
			$i++;
		}
		return $slug;
	}
}