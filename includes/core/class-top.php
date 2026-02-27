<?php

namespace AnchorFlow\Core;

if (!defined('ABSPATH')) {
	exit;
}

final class TOC {
	/**
	 * Build TOC and optionally mutate content by injecting missing IDs.
	 *
	 * @return array{content:string, items:array<int,array<string,mixed>>}
	 */
	public static function build(string $content, array $opts): array {
		// Allowed levels based on depth + checkboxes
		$enabled_levels = array_map('intval', (array)($opts['levels'] ?? [2,3,4]));
		$depth = (int)($opts['depth'] ?? 3);

		$depth_map = [
			1 => [2],
			2 => [2,3],
			3 => [2,3,4],
		];
		$depth_levels = $depth_map[$depth] ?? [2,3,4];

		$levels = array_values(array_intersect($enabled_levels, $depth_levels));
		sort($levels);

		$levels = apply_filters('anchorflow_heading_levels', $levels, $opts, $content);

		if (empty($levels)) {
			return ['content' => $content, 'items' => []];
		}

		$inject_ids = !empty($opts['inject_ids']); // new option
		$used_ids = [];
		$items = [];

		$libxml_prev = libxml_use_internal_errors(true);

		$doc = new \DOMDocument('1.0', 'UTF-8');
		$wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $content . '</body></html>';
		$doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

		$xpath = new \DOMXPath($doc);
		$nodes = $xpath->query('//h2|//h3|//h4');

		foreach ($nodes as $node) {
			if (!($node instanceof \DOMElement)) continue;

			$tag = strtolower($node->tagName);
			$level = (int) substr($tag, 1);

			if (!in_array($level, $levels, true)) continue;

			$id = $node->getAttribute('id');
			$data_toc = $node->getAttribute('data-toc');
			$heading_text = trim(wp_strip_all_tags($node->textContent, true));

			// collect/ensure IDs
			if ($id !== '') {
				// Ensure uniqueness if duplicates exist in source
				if (in_array($id, $used_ids, true)) {
					$base = $id;
					$new = Slug::unique($base, $used_ids);
					if ($inject_ids) {
						$node->setAttribute('id', $new);
					}
					$id = $new;
				}
			} else {
				if ($inject_ids) {
					$base = Slug::from_text($heading_text);
					$id = Slug::unique($base, $used_ids);
					$node->setAttribute('id', $id);
				} else {
					// When not injecting IDs, we still need an ID for TOC links.
					// Generate a temporary, but do NOT write it back.
					$base = Slug::from_text($heading_text);
					$id = Slug::unique($base, $used_ids);
				}
			}

			$used_ids[] = $id;

			$items[] = [
				'id' => $id,
				'level' => $level,
				'text' => $heading_text,
				'data_toc' => trim($data_toc),
			];
		}

		// Extract body innerHTML
		$body = $doc->getElementsByTagName('body')->item(0);
		$new_content = '';
		if ($body) {
			foreach ($body->childNodes as $child) {
				$new_content .= $doc->saveHTML($child);
			}
		} else {
			$new_content = $content;
		}

		libxml_clear_errors();
		libxml_use_internal_errors($libxml_prev);

		return ['content' => $new_content, 'items' => $items];
	}

	public static function pick_label(array $item, array $opts): string {
		$source = (string)($opts['label_source'] ?? 'heading');

		$text = (string)($item['text'] ?? '');
		$data = (string)($item['data_toc'] ?? '');
		$id = (string)($item['id'] ?? '');

		if ($source === 'data_toc' && $data !== '') {
			return $data;
		}
		if ($source === 'anchor_id' && $id !== '') {
			return $id;
		}
		return $text;
	}
}