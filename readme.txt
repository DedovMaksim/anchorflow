=== AnchorFlow — Smart Table of Contents ===
Contributors: anchorflow
Tags: table of contents, toc, anchors, headings, navigation
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate a table of contents from H2–H4 headings with optional short labels via data-toc.

== Description ==
AnchorFlow generates a table of contents from your post headings (H2–H4). It can be inserted via shortcode or automatically at a configurable position. The plugin can optionally inject missing heading IDs (anchors) and supports short TOC labels using the `data-toc` attribute.

== Installation ==
1. Upload the `anchorflow` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Configure settings in Settings → AnchorFlow.
4. Add `[anchorflow]` to your content or enable auto-insert.

== Frequently Asked Questions ==
= How can I set a short label in the TOC? =
Add `data-toc` to your heading:
`<h2 data-toc="Системные ошибки">Почему даже подробные ТЗ проваливаются</h2>`

= Does it work with Gutenberg? =
Yes. On the frontend, Gutenberg content is rendered as HTML. You can add `data-toc` in the Code Editor if needed.

== Changelog ==
= 0.1.0 =
- Initial release: shortcode, auto-insert, data-toc labels, optional ID injection, basic settings.

== Upgrade Notice ==
= 0.1.0 =
Initial release.