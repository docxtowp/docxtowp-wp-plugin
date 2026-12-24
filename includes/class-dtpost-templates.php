<?php
/**
 * The post template a document is imported with (1.5.11).
 *
 * The list comes from WordPress itself, so it is the same one the editor
 * offers: template files in a classic theme, custom templates in a block theme,
 * and any a plugin adds through the theme_templates filters.
 *
 * @package DocxToWP
 */

defined( 'ABSPATH' ) || exit;

class DTPost_Templates {

	/** Where WordPress keeps the choice, for every post type. */
	public const META = '_wp_page_template';

	/**
	 * The templates offered for one post type, without Default.
	 *
	 * @return array<string, string> value => label
	 */
	public static function for_type( string $post_type ): array {
		if ( '' === $post_type || ! function_exists( 'wp_get_theme' ) ) {
			return array();
		}

		$out = array();
		foreach ( (array) wp_get_theme()->get_page_templates( null, $post_type ) as $value => $label ) {
			$value = (string) $value;
			if ( '' === $value || 'default' === $value ) {
				continue;
			}
			$label         = is_scalar( $label ) ? trim( (string) $label ) : '';
			$out[ $value ] = '' !== $label ? $label : $value;
		}

		return $out;
	}

	/**
	 * The chosen template if this post type really has it, otherwise ''.
	 *
	 * Checked before anything is saved: WordPress refuses an unknown template
	 * only after it has created the post, which would leave a stray one behind.
	 *
	 * @param mixed $value
	 */
	public static function valid( $value, string $post_type ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		return '' !== $value && isset( self::for_type( $post_type )[ $value ] ) ? $value : '';
	}

	/**
	 * Every post type that has templates, for the picker to switch between.
	 *
	 * Pairs in a list, not an object, so the theme's own order survives JSON.
	 *
	 * @param string[] $post_types
	 * @return array<string, array<int, array{0:string,1:string}>>
	 */
	public static function map( array $post_types ): array {
		$out = array();
		foreach ( $post_types as $post_type ) {
			$list = array();
			foreach ( self::for_type( (string) $post_type ) as $value => $label ) {
				$list[] = array( (string) $value, $label );
			}
			if ( $list ) {
				$out[ (string) $post_type ] = $list;
			}
		}

		return $out;
	}
}
