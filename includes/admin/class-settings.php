<?php

namespace AnchorFlow\Admin;

if (!defined('ABSPATH')) {
	exit;
}

final class Settings {
	public const OPTION_KEY = 'anchorflow_options';

	public static function init(): void {
		add_action('admin_menu', [self::class, 'add_menu']);
		add_action('admin_init', [self::class, 'register_settings']);
	}

	public static function defaults(): array {
		$defaults = [
			// Where plugin is enabled
			'enabled_post_types' => ['post'],

			// Headings logic
			'levels' => [2, 3, 4],     // H2-H4 enabled
			'depth'  => 3,             // 1: H2, 2: H2-H3, 3: H2-H4
			'min_headings' => 3,

			// Label source: heading | data_toc | anchor_id
			'label_source' => 'heading',

			// Rendering
			'title' => __('Содержание', 'anchorflow'),
			'skin' => 'minimal',       // minimal|boxed|none
			'load_css' => 1,

			// Insertion
			'auto_insert' => 0,
			'auto_position' => 'top',  // top|after_first_paragraph|after_first_heading

            'inject_ids' => 1,
		];

		/**
		 * Filter defaults
		 */
		return apply_filters('anchorflow_settings_defaults', $defaults);
	}

	public static function get_options(): array {
		$opts = get_option(self::OPTION_KEY, []);
		$opts = is_array($opts) ? $opts : [];
		return array_replace_recursive(self::defaults(), $opts);
	}

	public static function add_menu(): void {
		add_options_page(
			'AnchorFlow',
			'AnchorFlow',
			'manage_options',
			'anchorflow',
			[self::class, 'render_page']
		);
	}

	public static function register_settings(): void {
		register_setting('anchorflow', self::OPTION_KEY, [
			'type' => 'array',
			'sanitize_callback' => [self::class, 'sanitize'],
			'default' => self::defaults(),
		]);

		add_settings_section(
			'anchorflow_main',
			__('Основные настройки', 'anchorflow'),
			function () {
				echo '<p>' . esc_html__('Настройте генерацию и вывод содержания.', 'anchorflow') . '</p>';
			},
			'anchorflow'
		);

		add_settings_field(
			'enabled_post_types',
			__('Типы записей', 'anchorflow'),
			[self::class, 'field_post_types'],
			'anchorflow',
			'anchorflow_main'
		);

		add_settings_field(
			'levels_depth',
			__('Уровни заголовков и глубина', 'anchorflow'),
			[self::class, 'field_levels_depth'],
			'anchorflow',
			'anchorflow_main'
		);

		add_settings_field(
			'label_source',
			__('Текст пунктов', 'anchorflow'),
			[self::class, 'field_label_source'],
			'anchorflow',
			'anchorflow_main'
		);

		add_settings_field(
			'auto_insert',
			__('Автовставка', 'anchorflow'),
			[self::class, 'field_auto_insert'],
			'anchorflow',
			'anchorflow_main'
		);

		add_settings_field(
			'appearance',
			__('Внешний вид', 'anchorflow'),
			[self::class, 'field_appearance'],
			'anchorflow',
			'anchorflow_main'
		);

		add_settings_field(
			'min_headings',
			__('Минимум заголовков', 'anchorflow'),
			[self::class, 'field_min_headings'],
			'anchorflow',
			'anchorflow_main'
		);

        add_settings_field(
            'inject_ids',
            __('Якоря (id) в заголовках', 'anchorflow'),
            [self::class, 'field_inject_ids'],
            'anchorflow',
            'anchorflow_main'
        );
            }

	public static function sanitize($input): array {
		$defaults = self::defaults();
		$out = $defaults;
        $out['inject_ids'] = !empty($input['inject_ids']) ? 1 : 0;

		if (!is_array($input)) {
			return $out;
		}

		// Post types
		$out['enabled_post_types'] = [];
		if (!empty($input['enabled_post_types']) && is_array($input['enabled_post_types'])) {
			foreach ($input['enabled_post_types'] as $pt) {
				$pt = sanitize_key($pt);
				if ($pt) {
					$out['enabled_post_types'][] = $pt;
				}
			}
		}
		$out['enabled_post_types'] = array_values(array_unique($out['enabled_post_types']));

		// Levels
		$out['levels'] = [];
		if (!empty($input['levels']) && is_array($input['levels'])) {
			foreach ($input['levels'] as $lvl) {
				$lvl = (int) $lvl;
				if (in_array($lvl, [2, 3, 4], true)) {
					$out['levels'][] = $lvl;
				}
			}
		}
		$out['levels'] = array_values(array_unique($out['levels']));
		if (empty($out['levels'])) {
			$out['levels'] = [2, 3, 4];
		}

		// Depth
		$depth = isset($input['depth']) ? (int) $input['depth'] : $defaults['depth'];
		$out['depth'] = max(1, min(3, $depth));

		// Min headings
		$min = isset($input['min_headings']) ? (int) $input['min_headings'] : $defaults['min_headings'];
		$out['min_headings'] = max(1, min(50, $min));

		// Label source
		$ls = isset($input['label_source']) ? sanitize_key($input['label_source']) : $defaults['label_source'];
		$out['label_source'] = in_array($ls, ['heading', 'data_toc', 'anchor_id'], true) ? $ls : $defaults['label_source'];

		// Title
		$out['title'] = isset($input['title']) ? sanitize_text_field($input['title']) : $defaults['title'];

		// Auto insert
		$out['auto_insert'] = !empty($input['auto_insert']) ? 1 : 0;
		$pos = isset($input['auto_position']) ? sanitize_key($input['auto_position']) : $defaults['auto_position'];
		$out['auto_position'] = in_array($pos, ['top', 'after_first_paragraph', 'after_first_heading'], true) ? $pos : $defaults['auto_position'];

		// Skin
		$skin = isset($input['skin']) ? sanitize_key($input['skin']) : $defaults['skin'];
		$out['skin'] = in_array($skin, ['minimal', 'boxed', 'none'], true) ? $skin : $defaults['skin'];

		// CSS
		$out['load_css'] = !empty($input['load_css']) ? 1 : 0;

		return $out;
	}

	public static function render_page(): void {
		$opts = self::get_options();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__('AnchorFlow', 'anchorflow'); ?></h1>

			<form method="post" action="options.php">
				<?php
				settings_fields('anchorflow');
				do_settings_sections('anchorflow');
				submit_button();
				?>
			</form>

			<hr />
			<h2><?php echo esc_html__('Короткие пункты через data-toc', 'anchorflow'); ?></h2>
			<p><?php echo esc_html__('Добавьте атрибут data-toc к заголовку — этот текст будет показан в содержании:', 'anchorflow'); ?></p>
			<code>&lt;h2 data-toc="Системные ошибки"&gt;Почему даже подробные ТЗ проваливаются&lt;/h2&gt;</code>
		</div>
		<?php
	}

	// Fields
	public static function field_post_types(): void {
		$opts = self::get_options();
		$enabled = (array) $opts['enabled_post_types'];

		$post_types = get_post_types(['public' => true], 'objects');

		foreach ($post_types as $pt) {
			$checked = in_array($pt->name, $enabled, true) ? 'checked' : '';
			echo '<label style="display:block; margin: 4px 0;">';
			echo '<input type="checkbox" name="' . esc_attr(self::OPTION_KEY) . '[enabled_post_types][]" value="' . esc_attr($pt->name) . '" ' . $checked . ' />';
			echo ' ' . esc_html($pt->labels->singular_name) . ' <code>(' . esc_html($pt->name) . ')</code>';
			echo '</label>';
		}
	}

	public static function field_levels_depth(): void {
		$opts = self::get_options();
		$levels = (array) $opts['levels'];
		$depth = (int) $opts['depth'];

		echo '<div style="margin-bottom:8px;">';
		foreach ([2,3,4] as $lvl) {
			$checked = in_array($lvl, $levels, true) ? 'checked' : '';
			echo '<label style="margin-right:12px;">';
			echo '<input type="checkbox" name="' . esc_attr(self::OPTION_KEY) . '[levels][]" value="' . (int)$lvl . '" ' . $checked . ' /> ';
			echo 'H' . (int)$lvl;
			echo '</label>';
		}
		echo '</div>';

		echo '<label>';
		echo esc_html__('Глубина:', 'anchorflow') . ' ';
		echo '<select name="' . esc_attr(self::OPTION_KEY) . '[depth]">';
		for ($i=1; $i<=3; $i++) {
			$sel = selected($depth, $i, false);
			echo '<option value="' . $i . '" ' . $sel . '>' . $i . '</option>';
		}
		echo '</select>';
		echo '</label>';
		echo '<p class="description">' . esc_html__('1 = только H2, 2 = H2–H3, 3 = H2–H4 (с учётом чекбоксов уровней).', 'anchorflow') . '</p>';
	}

	public static function field_label_source(): void {
		$opts = self::get_options();
		$val = (string) $opts['label_source'];

		$options = [
			'heading'  => __('Текст заголовка', 'anchorflow'),
			'data_toc' => __('data-toc (если есть), иначе текст', 'anchorflow'),
			'anchor_id'=> __('ID якоря (если есть), иначе текст', 'anchorflow'),
		];

		echo '<select name="' . esc_attr(self::OPTION_KEY) . '[label_source]">';
		foreach ($options as $k => $label) {
			echo '<option value="' . esc_attr($k) . '" ' . selected($val, $k, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select>';
	}

	public static function field_auto_insert(): void {
		$opts = self::get_options();
		$ai = !empty($opts['auto_insert']) ? 1 : 0;
		$pos = (string) $opts['auto_position'];

		echo '<label style="display:block; margin-bottom:8px;">';
		echo '<input type="checkbox" name="' . esc_attr(self::OPTION_KEY) . '[auto_insert]" value="1" ' . checked(1, $ai, false) . ' /> ';
		echo esc_html__('Включить автовставку', 'anchorflow');
		echo '</label>';

		echo '<label>';
		echo esc_html__('Позиция:', 'anchorflow') . ' ';
		echo '<select name="' . esc_attr(self::OPTION_KEY) . '[auto_position]">';
		foreach (['top' => 'В начале', 'after_first_paragraph' => 'После первого абзаца', 'after_first_heading' => 'После первого H2'] as $k => $label) {
			echo '<option value="' . esc_attr($k) . '" ' . selected($pos, $k, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select>';
		echo '</label>';

		echo '<p class="description">' . esc_html__('Если в тексте уже есть [anchorflow], автовставка не применяется.', 'anchorflow') . '</p>';
	}

	public static function field_appearance(): void {
		$opts = self::get_options();
		$skin = (string) $opts['skin'];
		$load_css = !empty($opts['load_css']) ? 1 : 0;
		$title = (string) $opts['title'];

		echo '<label style="display:block; margin-bottom:8px;">';
		echo esc_html__('Заголовок блока:', 'anchorflow') . ' ';
		echo '<input type="text" name="' . esc_attr(self::OPTION_KEY) . '[title]" value="' . esc_attr($title) . '" />';
		echo '</label>';

		echo '<label style="display:block; margin-bottom:8px;">';
		echo esc_html__('Оформление (skin):', 'anchorflow') . ' ';
		echo '<select name="' . esc_attr(self::OPTION_KEY) . '[skin]">';
		foreach (['minimal' => 'minimal', 'boxed' => 'boxed', 'none' => 'none'] as $k => $label) {
			echo '<option value="' . esc_attr($k) . '" ' . selected($skin, $k, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select>';
		echo '</label>';

		echo '<label style="display:block;">';
		echo '<input type="checkbox" name="' . esc_attr(self::OPTION_KEY) . '[load_css]" value="1" ' . checked(1, $load_css, false) . ' /> ';
		echo esc_html__('Подключать CSS плагина', 'anchorflow');
		echo '</label>';
	}

	public static function field_min_headings(): void {
		$opts = self::get_options();
		$min = (int) $opts['min_headings'];

		echo '<input type="number" min="1" max="50" name="' . esc_attr(self::OPTION_KEY) . '[min_headings]" value="' . esc_attr((string)$min) . '" />';
		echo '<p class="description">' . esc_html__('Если заголовков меньше — содержание не показывается.', 'anchorflow') . '</p>';
	}

    public static function field_inject_ids(): void {
        $opts = self::get_options();
        $val = !empty($opts['inject_ids']) ? 1 : 0;

        echo '<label style="display:block; margin-bottom:6px;">';
        echo '<input type="checkbox" name="' . esc_attr(self::OPTION_KEY) . '[inject_ids]" value="1" ' . checked(1, $val, false) . ' /> ';
        echo esc_html__('Автоматически добавлять id к H2–H4, если его нет', 'anchorflow');
        echo '</label>';

        echo '<p class="description">' . esc_html__(
            'Если отключить, AnchorFlow не будет изменять HTML заголовков, но ссылки в содержании всё равно будут строиться на основе сгенерированных идентификаторов.',
            'anchorflow'
        ) . '</p>';
    }
}