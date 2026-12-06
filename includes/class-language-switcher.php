<?php
/**
 * Bricks element "Language Switcher (MSLS)".
 *
 * Outputs the languages of the Multisite Language Switcher as a list inside a nav.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 * @since   1.1.0 Flag sets, flag size, shape, border and dark mode adjustment.
 */

namespace HejChris\HejBricks\Msls\Elements;

use HejChris\HejBricks\Msls\Flag_Sets;

defined( 'ABSPATH' ) || exit;

/**
 * Language switcher based on the MSLS API.
 *
 * @since 1.0.0
 */
class Language_Switcher extends \Bricks\Element {

	/**
	 * Category in the builder (display name via bricks/builder/i18n).
	 *
	 * @var string
	 */
	public $category = 'hejbricks';

	/**
	 * Element name.
	 *
	 * @var string
	 */
	public $name = 'hejchris-msls-language-switcher';

	/**
	 * Icon in the builder.
	 *
	 * @var string
	 */
	public $icon = 'ti-world';

	/**
	 * Root tag.
	 *
	 * @var string
	 */
	public $tag = 'nav';

	/**
	 * Allowed values for "text".
	 *
	 * @var array<int, string>
	 */
	private const TEXTS = array( 'description', 'code', 'none' );

	/**
	 * Allowed values for "flag".
	 *
	 * @var array<int, string>
	 */
	private const FLAGS = array( 'none', 'before', 'after' );

	/**
	 * Allowed values for "flag_shape".
	 *
	 * @var array<int, string>
	 */
	private const SHAPES = array( 'square', 'rounded', 'circle' );

	/**
	 * Value of the height attribute of SVG flags. The CSS sets the real size.
	 *
	 * @var int
	 */
	private const FLAG_HEIGHT = 16;

	/**
	 * Name of the element in the builder.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Language Switcher (MSLS)', 'msls-integration-for-bricks' );
	}

	/**
	 * Base CSS of the element. Single source for these rules.
	 *
	 * Sits in the earliest Bricks layer (bricks.reset) and has a specificity of 0
	 * thanks to :where(). Global classes therefore always override it.
	 * If the Bricks layer is disabled, the CSS is output without @layer.
	 *
	 * There is deliberately no rule for the root element (nav): Bricks puts nav{display:block}
	 * directly into @layer bricks, which beats bricks.reset. Flex therefore sits on __content.
	 *
	 * @since 1.0.0
	 *
	 * @return string CSS without style tag.
	 */
	public static function base_css(): string {
		$rules = ':where(.hejchris-msls-language-switcher__content){display:flex;align-items:center}'
			. ':where(.hejchris-msls-language-switcher__icon){display:inline-flex;flex-shrink:0}'
			. ':where(.hejchris-msls-language-switcher__icon svg){width:1em;height:1em}'
			. ':where(.hejchris-msls-language-switcher__list){display:flex;list-style:none;margin:0;padding:0}';

		$without_layer = class_exists( '\Bricks\Database' )
			&& method_exists( '\Bricks\Database', 'get_setting' )
			&& \Bricks\Database::get_setting( 'disableBricksCascadeLayer' );

		return $without_layer ? $rules : '@layer bricks.reset{' . $rules . '}';
	}

	/**
	 * Checks whether the settings of an element lead to SVG flags.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $settings Settings of the element.
	 * @return bool
	 */
	public static function uses_svg_flags( array $settings ): bool {
		return in_array( $settings['flag'] ?? 'none', array( 'before', 'after' ), true )
			&& Flag_Sets::has_files( hejchris_msls_resolve_flag_set( (string) ( $settings['flag_set'] ?? '' ) ) );
	}

	/**
	 * Loads the CSS of the SVG flags.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	public static function enqueue_flag_css(): void {
		$url = hejchris_msls_url( 'assets/css/flags.css' );

		if ( '' !== $url ) {
			wp_enqueue_style( 'hejchris-msls-flags', $url, array( 'bricks-frontend' ), (string) filemtime( HEJCHRIS_MSLS_DIR . '/assets/css/flags.css' ) );
		}
	}

	/**
	 * Fallback: loads the base CSS if wp_enqueue_scripts did not load it.
	 *
	 * Also loads the CSS of the SVG flags: always in the builder canvas (the set
	 * can change there), otherwise only if the element uses them.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Loads the CSS of the SVG flags.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		if ( bricks_is_builder_iframe() || self::uses_svg_flags( (array) $this->settings ) ) {
			self::enqueue_flag_css();
		}

		if ( wp_style_is( 'hejchris-msls-language-switcher', 'enqueued' ) ) {
			return;
		}

		wp_register_style( 'hejchris-msls-language-switcher', false, array(), HEJCHRIS_MSLS_VERSION );
		wp_add_inline_style( 'hejchris-msls-language-switcher', self::base_css() );
		wp_enqueue_style( 'hejchris-msls-language-switcher' );
	}

	/**
	 * Control groups in the style tab.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Group for the flag.
	 *
	 * @return void
	 */
	public function set_control_groups() {
		$groups = array(
			'list'   => esc_html__( 'List (ul)', 'msls-integration-for-bricks' ),
			'item'   => esc_html__( 'Item (li)', 'msls-integration-for-bricks' ),
			'link'   => esc_html__( 'Link (a)', 'msls-integration-for-bricks' ),
			'active' => esc_html__( 'Active language', 'msls-integration-for-bricks' ),
			'flag'   => esc_html__( 'Flag', 'msls-integration-for-bricks' ),
			'icon'   => esc_html__( 'Icon', 'msls-integration-for-bricks' ),
		);

		foreach ( $groups as $key => $title ) {
			$this->control_groups[ $key ] = array(
				'title' => $title,
				'tab'   => 'style',
			);
		}
	}

	/**
	 * Controls in the builder.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function set_controls() {
		$this->set_content_controls();
		$this->set_style_controls();
	}

	/**
	 * Controls in the content tab.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function set_content_controls(): void {
		$this->controls['text'] = array(
			'label'       => esc_html__( 'Text', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => array(
				'description' => esc_html__( 'Description (MSLS)', 'msls-integration-for-bricks' ),
				'code'        => esc_html__( 'Language code (DE, EN)', 'msls-integration-for-bricks' ),
				'none'        => esc_html__( 'None', 'msls-integration-for-bricks' ),
			),
			'inline'      => true,
			'placeholder' => esc_html__( 'Description (MSLS)', 'msls-integration-for-bricks' ),
			'description' => esc_html__( 'When using codes, the MSLS description should start with the code (e.g. DE → Deutsch), so the visible text and the screen reader name match.', 'msls-integration-for-bricks' ),
		);

		$this->controls['flag'] = array(
			'label'       => esc_html__( 'Flag', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => array(
				'none'   => esc_html__( 'None', 'msls-integration-for-bricks' ),
				'before' => esc_html__( 'Before the text', 'msls-integration-for-bricks' ),
				'after'  => esc_html__( 'After the text', 'msls-integration-for-bricks' ),
			),
			'inline'      => true,
			'placeholder' => esc_html__( 'None', 'msls-integration-for-bricks' ),
		);

		$this->set_flag_controls();

		$this->controls['icon'] = array(
			'label' => esc_html__( 'Icon', 'msls-integration-for-bricks' ),
			'type'  => 'icon',
		);

		$this->controls['icon_position'] = array(
			'label'       => esc_html__( 'Icon position', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => array(
				'row'            => esc_html__( 'Left', 'msls-integration-for-bricks' ),
				'row-reverse'    => esc_html__( 'Right', 'msls-integration-for-bricks' ),
				'column'         => esc_html__( 'Top', 'msls-integration-for-bricks' ),
				'column-reverse' => esc_html__( 'Bottom', 'msls-integration-for-bricks' ),
			),
			'inline'      => true,
			'placeholder' => esc_html__( 'Left', 'msls-integration-for-bricks' ),
			'required'    => array( 'icon', '!=', '' ),
			'css'         => array(
				array(
					'property' => 'flex-direction',
					'selector' => '.hejchris-msls-language-switcher__content',
				),
			),
		);

		$this->controls['icon_align'] = array(
			'label'       => esc_html__( 'Icon alignment', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => array(
				'flex-start' => esc_html__( 'Start', 'msls-integration-for-bricks' ),
				'center'     => esc_html__( 'Center', 'msls-integration-for-bricks' ),
				'flex-end'   => esc_html__( 'End', 'msls-integration-for-bricks' ),
			),
			'inline'      => true,
			'placeholder' => esc_html__( 'Center', 'msls-integration-for-bricks' ),
			'required'    => array( 'icon', '!=', '' ),
			'css'         => array(
				array(
					'property' => 'align-items',
					'selector' => '.hejchris-msls-language-switcher__content',
				),
			),
		);

		$this->controls['icon_gap'] = array(
			'label'    => esc_html__( 'Icon gap', 'msls-integration-for-bricks' ),
			'type'     => 'number',
			'units'    => true,
			'default'  => '0.5em',
			'required' => array( 'icon', '!=', '' ),
			'css'      => array(
				array(
					'property' => 'gap',
					'selector' => '.hejchris-msls-language-switcher__content',
				),
			),
		);

		$this->controls['hide_current'] = array(
			'label'       => esc_html__( 'Hide current language', 'msls-integration-for-bricks' ),
			'type'        => 'checkbox',
			'description' => esc_html__( 'Hides the language of the current page, regardless of the MSLS setting "Show link to the current language".', 'msls-integration-for-bricks' ),
		);

		$this->controls['only_translated'] = array(
			'label'       => esc_html__( 'Only languages with a translation', 'msls-integration-for-bricks' ),
			'type'        => 'checkbox',
			'default'     => true,
			'description' => esc_html__( 'Shows a language only if a linked translation exists. You link categories and tags while editing the term. The builder always shows all languages.', 'msls-integration-for-bricks' ),
		);

		$this->controls['direction'] = array(
			'label'   => esc_html__( 'Direction', 'msls-integration-for-bricks' ),
			'type'    => 'select',
			'options' => array(
				'row'    => esc_html__( 'Horizontal', 'msls-integration-for-bricks' ),
				'column' => esc_html__( 'Vertical', 'msls-integration-for-bricks' ),
			),
			'inline'  => true,
			'default' => 'row',
			'css'     => array(
				array(
					'property' => 'flex-direction',
					'selector' => '.hejchris-msls-language-switcher__list',
				),
			),
		);

		$this->controls['gap'] = array(
			'label'   => esc_html__( 'Gap between languages', 'msls-integration-for-bricks' ),
			'type'    => 'number',
			'units'   => true,
			'default' => '0.5em',
			'css'     => array(
				array(
					'property' => 'gap',
					'selector' => '.hejchris-msls-language-switcher__list',
				),
			),
		);

		$this->controls['aria_label'] = array(
			'label'       => esc_html__( 'Label for screen readers', 'msls-integration-for-bricks' ),
			'type'        => 'text',
			'placeholder' => esc_html__( 'empty = default text', 'msls-integration-for-bricks' ),
		);
	}

	/**
	 * Controls for flag set, shape, border and dark mode in the content tab.
	 *
	 * Everything except the set is only visible if the set has SVG files. For the
	 * global default, this depends on the default when the builder loads.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	private function set_flag_controls(): void {
		$default = hejchris_msls_flag_default();
		$options = array( 'global' => esc_html__( 'Global default', 'msls-integration-for-bricks' ) );
		$svg     = Flag_Sets::has_files( $default['set'] ) ? array( '', 'global' ) : array();

		foreach ( Flag_Sets::all() as $key => $set ) {
			$options[ $key ] = esc_html( '' !== $set['description'] ? $set['description'] : $set['label'] );

			if ( Flag_Sets::has_files( $key ) ) {
				$svg[] = $key;
			}
		}

		$has_flag = array( 'flag', '=', array( 'before', 'after' ) );
		$has_svg  = array( $has_flag, array( 'flag_set', '=', $svg ) );

		$this->controls['flag_set'] = array(
			'label'       => esc_html__( 'Flag set', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => $options,
			'placeholder' => esc_html__( 'Global default', 'msls-integration-for-bricks' ),
			'description' => esc_html(
				sprintf(
					/* translators: %s: Current value. */
					__( 'Global default currently: %s', 'msls-integration-for-bricks' ),
					Flag_Sets::get( $default['set'] )['label'] ?? $default['set']
				)
			),
			'required'    => $has_flag,
		);

		$this->controls['flag_shape'] = array(
			'label'       => esc_html__( 'Shape', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => array(
				'square'  => esc_html__( 'Square', 'msls-integration-for-bricks' ),
				'rounded' => esc_html__( 'Rounded', 'msls-integration-for-bricks' ),
				'circle'  => esc_html__( 'Circle', 'msls-integration-for-bricks' ),
			),
			'inline'      => true,
			'placeholder' => esc_html__( 'Square', 'msls-integration-for-bricks' ),
			'description' => esc_html__( 'Circle needs a set with square flags (Flag Icons 1:1). With other sets, the flags are rounded instead.', 'msls-integration-for-bricks' ),
			'required'    => $has_svg,
		);

		$this->controls['flag_border'] = array(
			'label'    => esc_html__( 'Border', 'msls-integration-for-bricks' ),
			'type'     => 'checkbox',
			'required' => $has_svg,
		);

		$this->controls['flag_dark_mode'] = array(
			'label'       => esc_html__( 'Adjust in dark mode', 'msls-integration-for-bricks' ),
			'type'        => 'select',
			'options'     => array(
				'global' => esc_html__( 'Global default', 'msls-integration-for-bricks' ),
				'on'     => esc_html__( 'On', 'msls-integration-for-bricks' ),
				'off'    => esc_html__( 'Off', 'msls-integration-for-bricks' ),
			),
			'inline'      => true,
			'placeholder' => esc_html__( 'Global default', 'msls-integration-for-bricks' ),
			'description' => esc_html(
				sprintf(
					/* translators: %s: Current value. */
					__( 'Global default currently: %s', 'msls-integration-for-bricks' ),
					$default['dark_mode'] ? __( 'On', 'msls-integration-for-bricks' ) : __( 'Off', 'msls-integration-for-bricks' )
				)
			),
			'required'    => $has_svg,
		);

		$filters = array(
			'brightness' => array( esc_html__( 'Brightness', 'msls-integration-for-bricks' ), '0.92' ),
			'contrast'   => array( esc_html__( 'Contrast', 'msls-integration-for-bricks' ), '1.05' ),
		);

		foreach ( $filters as $filter => list( $label, $placeholder ) ) {
			$this->controls[ 'flag_dark_' . $filter ] = array(
				'label'       => $label,
				'type'        => 'number',
				'min'         => 0,
				'max'         => 2,
				'step'        => 0.01,
				'placeholder' => $placeholder,
				'required'    => array_merge( $has_svg, array( array( 'flag_dark_mode', '=', $default['dark_mode'] ? array( '', 'global', 'on' ) : array( 'on' ) ) ) ),
				'css'         => array(
					array(
						'property' => '--hejchris-msls-flag-dark-' . $filter,
						'selector' => '',
					),
				),
			);
		}
	}

	/**
	 * Controls in the style tab, each group applied to one sub-element.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 Height and width of the flag.
	 *
	 * @return void
	 */
	private function set_style_controls(): void {
		$list   = '.hejchris-msls-language-switcher__list';
		$item   = '.hejchris-msls-language-switcher__item';
		$link   = '.hejchris-msls-language-switcher__link';
		$active = '.hejchris-msls-language-switcher__item--active';
		$icon   = '.hejchris-msls-language-switcher__icon';

		$padding    = esc_html__( 'Padding', 'msls-integration-for-bricks' );
		$margin     = esc_html__( 'Margin', 'msls-integration-for-bricks' );
		$background = esc_html__( 'Background', 'msls-integration-for-bricks' );
		$border     = esc_html__( 'Border', 'msls-integration-for-bricks' );
		$shadow     = esc_html__( 'Box shadow', 'msls-integration-for-bricks' );
		$typography = esc_html__( 'Typography', 'msls-integration-for-bricks' );

		// List (ul element).
		$this->style_control( 'list_padding', 'list', $padding, 'spacing', 'padding', $list );
		$this->style_control( 'list_margin', 'list', $margin, 'spacing', 'margin', $list );
		$this->style_control( 'list_background', 'list', $background, 'background', 'background', $list );
		$this->style_control( 'list_border', 'list', $border, 'border', 'border', $list );
		$this->style_control( 'list_box_shadow', 'list', $shadow, 'box-shadow', 'box-shadow', $list );

		// Item (li).
		$this->style_control( 'item_padding', 'item', $padding, 'spacing', 'padding', $item );
		$this->style_control( 'item_margin', 'item', $margin, 'spacing', 'margin', $item );
		$this->style_control( 'item_background', 'item', $background, 'background', 'background', $item );
		$this->style_control( 'item_border', 'item', $border, 'border', 'border', $item );

		// Link (a).
		$this->style_control( 'link_padding', 'link', $padding, 'spacing', 'padding', $link );
		$this->style_control( 'link_typography', 'link', $typography, 'typography', 'font', $link );
		$this->style_control( 'link_background', 'link', $background, 'background', 'background', $link );
		$this->style_control( 'link_border', 'link', $border, 'border', 'border', $link );

		// Active language: background on li and a, so a link background does not cover it.
		$this->style_control( 'active_background', 'active', $background, 'background', 'background', $active, $active . ' ' . $link );
		$this->style_control( 'active_border', 'active', $border, 'border', 'border', $active );
		$this->style_control( 'active_typography', 'active', $typography, 'typography', 'font', $active . ' ' . $link );

		// Flag: variables for SVG flags (see flags.css), direct values for the PNG flags of MSLS.
		$sizes = array(
			'height' => array( esc_html__( 'Height', 'msls-integration-for-bricks' ), esc_html__( 'SVG flags: the width follows from the proportions of the flag.', 'msls-integration-for-bricks' ) ),
			'width'  => array( esc_html__( 'Width', 'msls-integration-for-bricks' ), esc_html__( 'SVG flags: only used if no height is set.', 'msls-integration-for-bricks' ) ),
		);

		foreach ( $sizes as $size => list( $label, $description ) ) {
			$this->controls[ 'flag_' . $size ] = array(
				'tab'         => 'style',
				'group'       => 'flag',
				'label'       => $label,
				'type'        => 'number',
				'units'       => true,
				'description' => $description,
				'required'    => array( 'flag', '=', array( 'before', 'after' ) ),
				'css'         => array(
					array(
						'property' => '--hejchris-msls-flag-' . $size,
						'selector' => '',
					),
					array(
						'property' => $size,
						'selector' => '.hejchris-msls-language-switcher__flag:not(.hejchris-msls-language-switcher__flag--svg)',
					),
				),
			);
		}

		// Icon.
		$this->controls['icon_size'] = array(
			'tab'      => 'style',
			'group'    => 'icon',
			'label'    => esc_html__( 'Icon size', 'msls-integration-for-bricks' ),
			'type'     => 'number',
			'units'    => true,
			'required' => array( 'icon', '!=', '' ),
			'css'      => array(
				array(
					'property' => 'font-size',
					'selector' => $icon,
				),
				array(
					'property' => 'width',
					'selector' => $icon . ' svg',
				),
				array(
					'property' => 'height',
					'selector' => $icon . ' svg',
				),
			),
		);

		$this->controls['icon_color'] = array(
			'tab'      => 'style',
			'group'    => 'icon',
			'label'    => esc_html__( 'Icon color', 'msls-integration-for-bricks' ),
			'type'     => 'color',
			'required' => array( 'icon', '!=', '' ),
			'css'      => array(
				array(
					'property' => 'color',
					'selector' => $icon,
				),
				array(
					'property' => 'fill',
					'selector' => $icon,
				),
			),
		);
	}

	/**
	 * Adds a standard Bricks control in the style tab.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key          Control key.
	 * @param string $group        Control group from set_control_groups().
	 * @param string $label        Label in the builder.
	 * @param string $type         Bricks control type (spacing, background, border, typography, box-shadow).
	 * @param string $property     CSS property as Bricks expects it for the type.
	 * @param string ...$selectors One or more selectors inside the element.
	 * @return void
	 */
	private function style_control( string $key, string $group, string $label, string $type, string $property, string ...$selectors ): void {
		$css = array();
		foreach ( $selectors as $selector ) {
			$css[] = array(
				'property' => $property,
				'selector' => $selector,
			);
		}

		$this->controls[ $key ] = array(
			'tab'   => 'style',
			'group' => $group,
			'label' => $label,
			'type'  => $type,
			'css'   => $css,
		);
	}

	/**
	 * Renders the element.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render() {
		if ( ! function_exists( 'msls_blog_collection' ) || ! function_exists( 'msls_get_permalink' ) ) {
			$this->render_element_placeholder( array( 'title' => esc_html__( 'Multisite Language Switcher is not active.', 'msls-integration-for-bricks' ) ) );
			return;
		}

		if ( empty( msls_blog_collection()->get_objects() ) ) {
			$this->render_element_placeholder( array( 'title' => esc_html__( 'No languages are set up in MSLS.', 'msls-integration-for-bricks' ) ) );
			return;
		}

		$settings = $this->settings;

		// Bricks sets is_frontend to false on every builder render (including REST/AJAX).
		$languages = $this->get_languages(
			! $this->is_frontend,
			! empty( $settings['hide_current'] ),
			! empty( $settings['only_translated'] )
		);

		// No empty nav in the frontend; the placeholder only appears in the builder.
		if ( empty( $languages ) ) {
			$this->render_element_placeholder( array( 'title' => esc_html__( 'No language to show (current language hidden).', 'msls-integration-for-bricks' ) ) );
			return;
		}

		$display = $this->resolve_display();

		$label = trim( (string) ( $settings['aria_label'] ?? '' ) );
		if ( '' === $label ) {
			$label = __( 'Choose language', 'msls-integration-for-bricks' );
		}

		// Raw values: render_attributes() escapes them itself (esc_attr).
		$this->set_attribute( '_root', 'class', 'hejchris-msls-language-switcher' );
		$this->set_attribute( '_root', 'aria-label', $label );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_attributes() escapes all values.
		echo '<nav ' . $this->render_attributes( '_root' ) . '><div class="hejchris-msls-language-switcher__content">';

		$icon = ! empty( $settings['icon'] ) ? (string) self::render_icon( $settings['icon'] ) : '';
		if ( '' !== $icon ) {
			// Safe: Bricks generates the markup. Icon fonts as <i> with escaped attributes,
			// SVGs from the media library, which Bricks sanitizes on upload.
			echo '<span class="hejchris-msls-language-switcher__icon" aria-hidden="true">' . $icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '<ul class="hejchris-msls-language-switcher__list">';

		$set     = hejchris_msls_resolve_flag_set( (string) ( $settings['flag_set'] ?? '' ) );
		$classes = $this->flag_classes( $set );

		foreach ( $languages as $language ) {
			$image = 'none' === $display['flag'] ? '' : $this->flag_image( $language, $set, $classes );

			$this->render_item( $language, $display['text'], $display['flag'], $image );
		}

		echo '</ul></div></nav>';
	}

	/**
	 * Determines text and flag position from the settings.
	 *
	 * Unknown values fall back to the defaults. If text and flag are both
	 * "none", the description is used.
	 *
	 * @since 1.0.0
	 *
	 * @return array{text: string, flag: string}
	 */
	private function resolve_display(): array {
		$text = (string) ( $this->settings['text'] ?? 'description' );
		$flag = (string) ( $this->settings['flag'] ?? 'none' );

		if ( ! in_array( $text, self::TEXTS, true ) ) {
			$text = 'description';
		}

		if ( ! in_array( $flag, self::FLAGS, true ) ) {
			$flag = 'none';
		}

		if ( 'none' === $text && 'none' === $flag ) {
			$text = 'description';
		}

		return array(
			'text' => $text,
			'flag' => $flag,
		);
	}

	/**
	 * Returns the classes of the SVG flags: shape, border and dark mode adjustment.
	 *
	 * @since 1.1.0
	 *
	 * @param string $set Key of the resolved flag set.
	 * @return string
	 */
	private function flag_classes( string $set ): string {
		$block = 'hejchris-msls-language-switcher__flag';
		$shape = (string) ( $this->settings['flag_shape'] ?? 'square' );
		$dark  = (string) ( $this->settings['flag_dark_mode'] ?? 'global' );

		if ( ! in_array( $shape, self::SHAPES, true ) ) {
			$shape = 'square';
		}

		// A circle would turn flags that are not square into an ellipse.
		if ( 'circle' === $shape && empty( Flag_Sets::get( $set )['supports_circle'] ) ) {
			$shape = 'rounded';
		}

		$classes = array( $block, $block . '--svg', $block . '--' . $shape );

		if ( ! empty( $this->settings['flag_border'] ) ) {
			$classes[] = $block . '--border';
		}

		if ( 'on' === $dark || ( 'off' !== $dark && hejchris_msls_flag_default()['dark_mode'] ) ) {
			$classes[] = $block . '--dark';
		}

		return implode( ' ', $classes );
	}

	/**
	 * Returns the image of a flag.
	 *
	 * Sets without files and flags missing in a set use the MSLS flag, with the
	 * same markup as without flag sets.
	 *
	 * @since 1.1.0
	 *
	 * @param array{locale: string, flag: string} $language Language from get_languages().
	 * @param string                              $set      Key of the resolved flag set.
	 * @param string                              $classes  Classes for SVG flags.
	 * @return string Escaped HTML.
	 */
	private function flag_image( array $language, string $set, string $classes ): string {
		$flag = hejchris_msls_resolve_flag( $language['locale'], $set, $language['flag'] );

		if ( null === $flag ) {
			return '<img class="hejchris-msls-language-switcher__flag" src="' . esc_url( $language['flag'] ) . '" alt="">';
		}

		return sprintf(
			'<img class="%1$s" src="%2$s" alt="" width="%3$d" height="%4$d" decoding="async" style="%5$s">',
			esc_attr( $classes ),
			esc_url( $flag['url'] ),
			max( 1, (int) round( self::FLAG_HEIGHT * $flag['ratio'] ) ),
			self::FLAG_HEIGHT,
			esc_attr( '--hejchris-msls-flag-ratio:' . round( $flag['ratio'], 4 ) )
		);
	}

	/**
	 * Collects the languages to show from the MSLS blog collection.
	 *
	 * Builder: all configured languages, linked to the home page of the site.
	 * Frontend: linked to the translation (msls_get_permalink()). If it is missing,
	 * the language is skipped with "only translated", otherwise it links to the home
	 * page of the target site. MSLS always returns the current language with a URL.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $builder         Rendering in the builder.
	 * @param bool $hide_current    Leave out the current language.
	 * @param bool $only_translated Only languages with a translation (frontend only).
	 * @return array<int, array{url: string, locale: string, alpha2: string, description: string, code: string, flag: string, active: bool}>
	 */
	private function get_languages( bool $builder, bool $hide_current, bool $only_translated ): array {
		$collection = msls_blog_collection();
		$languages  = array();

		foreach ( $collection->get_objects() as $blog ) {
			$active = $collection->is_current_blog( $blog );

			if ( $active && $hide_current ) {
				continue;
			}

			$blog_id = (int) $blog->userblog_id;
			$locale  = (string) $blog->get_language();

			if ( $builder ) {
				$url = get_home_url( $blog_id, '/' );
			} else {
				$url = msls_get_permalink( $locale );

				if ( '' === $url ) {
					if ( $only_translated && ! $active ) {
						continue;
					}

					$url = get_home_url( $blog_id, '/' );
				}
			}

			$alpha2 = (string) $blog->get_alpha2();

			$languages[] = array(
				'url'         => $url,
				'locale'      => $locale,
				'alpha2'      => $alpha2,
				'description' => (string) $blog->get_description(),
				'code'        => strtoupper( $alpha2 ),
				'flag'        => msls_get_flag_url( $locale ),
				'active'      => $active,
			);
		}

		return $languages;
	}

	/**
	 * Outputs a list item with a link.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 The flag image is passed in.
	 *
	 * @param array{url: string, locale: string, alpha2: string, description: string, code: string, flag: string, active: bool} $language Language from get_languages().
	 * @param string                                                                                                            $text     description, code or none.
	 * @param string                                                                                                            $flag     none, before or after.
	 * @param string                                                                                                            $image    Escaped HTML from flag_image(), empty without a flag.
	 * @return void
	 */
	private function render_item( array $language, string $text, string $flag, string $image ): void {
		$label = match ( $text ) {
			'code'  => $language['code'],
			'none'  => '',
			default => $language['description'],
		};

		$parts = array();
		if ( 'before' === $flag ) {
			$parts[] = $image;
		}
		if ( '' !== $label ) {
			$parts[] = '<span class="hejchris-msls-language-switcher__text">' . esc_html( $label ) . '</span>';
		}
		if ( 'after' === $flag ) {
			$parts[] = $image;
		}

		$attributes = ' class="hejchris-msls-language-switcher__link"'
			. ' href="' . esc_url( $language['url'] ) . '"'
			. ' hreflang="' . esc_attr( $language['alpha2'] ) . '"'
			. ' lang="' . esc_attr( $language['alpha2'] ) . '"';

		if ( $language['active'] ) {
			$attributes .= ' aria-current="page"';
		}

		// Code or flag only: full language name for screen readers.
		if ( 'description' !== $text ) {
			$attributes .= ' aria-label="' . esc_attr( $language['description'] ) . '"';
		}

		$class = 'hejchris-msls-language-switcher__item' . ( $language['active'] ? ' hejchris-msls-language-switcher__item--active' : '' );

		// Space between flag and text as MSLS did before (same look).
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all parts escaped above.
		echo '<li class="' . esc_attr( $class ) . '"><a' . $attributes . '>' . implode( ' ', $parts ) . '</a></li>';
	}
}
