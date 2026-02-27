<?php

namespace AnchorFlow\Core;

if (!defined('ABSPATH')) {
	exit;
}

final class Renderer {

	public static function render(array $items, array $opts): string {
		$title = (string)($opts['title'] ?? '');
		$skin  = (string)($opts['skin'] ?? 'minimal');

		if (empty($items)) {
			return '';
		}

		$classes = ['anchorflow', 'anchorflow--' . $skin];
		$out = '<nav class="' . esc_attr(implode(' ', $classes)) . '" aria-label="' . esc_attr__('Содержание', 'anchorflow') . '">';

		if ($title !== '') {
			$out .= '<div class="anchorflow__title">' . esc_html($title) . '</div>';
		}

		$out .= self::render_nested_list($items, $opts);
		$out .= '</nav>';

		return apply_filters('anchorflow_toc_html', $out, $items, $opts);
	}

	/**
	 * Render headings as nested UL/LI based on level.
	 * Assumes levels are H2–H4.
	 */
	private static function render_nested_list(array $items, array $opts): string {
		// Normalize & sort by appearance order (already in order from parser)
		$minLevel = 2;
		$maxLevel = 4;

		// Start at H2 level
		$currentLevel = $minLevel;

		$html = '<ul class="anchorflow__list">';

		$first = true;

		foreach ($items as $it) {
			$level = (int)($it['level'] ?? 2);
			$level = max($minLevel, min($maxLevel, $level));

			$id    = (string)($it['id'] ?? '');
			$label = TOC::pick_label($it, $opts);

			// First item: bring currentLevel to its level via nesting
			if ($first) {
				$first = false;

				while ($currentLevel < $level) {
					$html .= '<ul class="anchorflow__sublist">';
					$currentLevel++;
				}
				while ($currentLevel > $level) {
					$html .= '</ul>';
					$currentLevel--;
				}

				$html .= self::render_item_open($level, $id, $label);
				continue;
			}

			// Same level: close previous <li>, open next <li>
			if ($level === $currentLevel) {
				$html .= '</li>';
				$html .= self::render_item_open($level, $id, $label);
				continue;
			}

			// Deeper level: open sublist(s) inside current <li>
			if ($level > $currentLevel) {
				while ($currentLevel < $level) {
					$html .= '<ul class="anchorflow__sublist">';
					$currentLevel++;
				}
				$html .= self::render_item_open($level, $id, $label);
				continue;
			}

			// Shallower level: close current <li>, close sublists up to target, open new <li>
			if ($level < $currentLevel) {
				$html .= '</li>';
				while ($currentLevel > $level) {
					$html .= '</ul>';
					$currentLevel--;
				}
				$html .= self::render_item_open($level, $id, $label);
				continue;
			}
		}

		// Close last <li>
		$html .= '</li>';

		// Close remaining sublists to base
		while ($currentLevel > $minLevel) {
			$html .= '</ul>';
			$currentLevel--;
		}

		// Close root list
		$html .= '</ul>';

		return $html;
	}

	private static function render_item_open(int $level, string $id, string $label): string {
		$liClass = 'anchorflow__item anchorflow__item--h' . (int)$level;
		$aClass  = 'anchorflow__link';

		return '<li class="' . esc_attr($liClass) . '">'
			. '<a class="' . esc_attr($aClass) . '" href="#' . esc_attr($id) . '">'
			. esc_html($label)
			. '</a>';
	}
}