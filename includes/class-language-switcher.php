<?php
/**
 * Bricks element "Language Switcher (MSLS)".
 *
 * Outputs the languages of the Multisite Language Switcher as a list inside a nav.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 */

namespace HejChris\HejBricks\Msls\Elements;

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
	 * Fallback: loads the base CSS if wp_enqueue_scripts did not load it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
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
	 *
	 * @return void
	 */
	public function set_control_groups() {
		$groups = array(
			'list'   => esc_html__( 'List (ul)', 'msls-integration-for-bricks' ),
			'item'   => esc_html__( 'Item (li)', 'msls-integration-for-bricks' ),
			'link'   => esc_html__( 'Link (a)', 'msls-integration-for-bricks' ),
			'active' => esc_html__( 'Active language', 'msls-integration-for-bricks' ),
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
	 * Controls in the style tab, each group applied to one sub-element.
	 *
	 * @since 1.0.0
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

		foreach ( $languages as $language ) {
			$this->render_item( $language, $display['text'], $display['flag'] );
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
	 * @return array<int, array{url: string, alpha2: string, description: string, code: string, flag: string, active: bool}>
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
	 *
	 * @param array{url: string, alpha2: string, description: string, code: string, flag: string, active: bool} $language Language from get_languages().
	 * @param string                                                                                            $text     description, code or none.
	 * @param string                                                                                            $flag     none, before or after.
	 * @return void
	 */
	private function render_item( array $language, string $text, string $flag ): void {
		$label = match ( $text ) {
			'code'  => $language['code'],
			'none'  => '',
			default => $language['description'],
		};

		$image = 'none' === $flag ? '' : '<img class="hejchris-msls-language-switcher__flag" src="' . esc_url( $language['flag'] ) . '" alt="">';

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
