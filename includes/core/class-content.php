<?php

namespace AnchorFlow\Core;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Provides a consistent HTML source for TOC parsing (shortcode & auto-insert).
 */
final class Content {

	/** @var bool Guard to prevent recursion (autoinsert filter must bail out). */
	private static bool $building = false;

	public static function is_building(): bool {
		return self::$building;
	}

	/**
	 * Render a post's content similarly to frontend output, but without AnchorFlow shortcode.
	 * This ensures shortcode and auto-insert parse the same HTML structure.
	 */
	public static function get_toc_source_html(int $post_id): string {
		$raw = (string) get_post_field('post_content', $post_id);
		if ($raw === '') {
			return '';
		}

		// Remove [anchorflow ...] shortcodes from source to avoid recursion / duplicate output.
		$raw = preg_replace('/\[anchorflow\b[^\]]*\]/i', '', $raw) ?? $raw;

		// Render like frontend.
		self::$building = true;
		$html = apply_filters('the_content', $raw);
		self::$building = false;

		return (string) $html;
	}
}