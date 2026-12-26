<?php
/**
 * The SEO plugins the Import SEO check can read (1.5.13).
 *
 * Yoast SEO, Rank Math, AIOSEO, SEOPress, SiteSEO and SureRank. The free
 * plugin only reads their fields, to score a saved post. It never writes them.
 *
 * Yoast, Rank Math, SEOPress and SiteSEO keep one post meta key per field,
 * SureRank keeps an array, and AIOSEO has its own table, read through its own
 * model. The same keys as DocxToWP Pro's DWP_SEO_Plugins: change one, change
 * both.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

final class DTPost_SEO_Plugins {

	public const FIELDS = array( 'seo_title', 'seo_description', 'keyphrase' );

	/** Post meta keys, in the order of FIELDS. */
	private const META_KEYS = array(
		'yoast'    => array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw' ),
		'rankmath' => array( 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword' ),
		'seopress' => array( '_seopress_titles_title', '_seopress_titles_desc', '_seopress_analysis_target_kw' ),
		'siteseo'  => array( '_siteseo_titles_title', '_siteseo_titles_desc', '_siteseo_analysis_target_kw' ),
	);

	/** The keys inside SureRank's array, in the order of FIELDS. */
	private const SURERANK_META = 'surerank_settings_general';
	private const SURERANK_KEYS = array( 'page_title', 'page_description', 'focus_keyword' );

	/** AIOSEO's model. A string, so nothing here needs AIOSEO to load. */
	private const AIOSEO_MODEL = 'AIOSEO\\Plugin\\Common\\Models\\Post';

	/** @return array<string, string> slug => name, of the active ones. Names are not translated. */
	public static function active(): array {
		$on = array(
			'yoast'    => defined( 'WPSEO_VERSION' ),
			'rankmath' => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
			'aioseo'   => function_exists( 'aioseo' ) && class_exists( self::AIOSEO_MODEL ),
			'seopress' => defined( 'SEOPRESS_VERSION' ),
			'siteseo'  => defined( 'SITESEO_VERSION' ),
			'surerank' => defined( 'SURERANK_VERSION' ),
		);
		$names = array(
			'yoast'    => 'Yoast SEO',
			'rankmath' => 'Rank Math',
			'aioseo'   => 'AIOSEO',
			'seopress' => 'SEOPress',
			'siteseo'  => 'SiteSEO',
			'surerank' => 'SureRank',
		);
		return array_intersect_key( $names, array_filter( $on ) );
	}

	/** The active plugin's name, all of them if there are several, or ''. */
	public static function label(): string {
		return implode( ', ', self::active() );
	}

	/**
	 * The fields a post has. Only the active plugins are asked: values left by
	 * one that was switched off are not what the site uses. With none active,
	 * what Yoast or Rank Math left is still read.
	 *
	 * @return array{seo_title:string,seo_description:string,keyphrase:string}
	 */
	public static function values( int $post_id ): array {
		$out   = array_fill_keys( self::FIELDS, '' );
		$slugs = array_keys( self::active() );
		foreach ( $slugs ? $slugs : array( 'yoast', 'rankmath' ) as $slug ) {
			$found = array_combine( self::FIELDS, self::values_of( $slug, $post_id ) );
			foreach ( $out as $field => $value ) {
				if ( '' === $value ) {
					$out[ $field ] = $found[ $field ];
				}
			}
		}
		return $out;
	}

	/** @return string[] In the order of FIELDS. */
	private static function values_of( string $slug, int $post_id ): array {
		if ( 'aioseo' === $slug ) {
			$row = self::aioseo_row( $post_id );
			if ( ! $row ) {
				return array( '', '', '' );
			}
			// The keyphrase has a column of its own from AIOSEO 5; before that
			// it is in `keyphrases`, as JSON or already decoded.
			$phrases = $row->keyphrases ?? null;
			$phrases = json_decode( is_string( $phrases ) ? $phrases : (string) wp_json_encode( $phrases ), true );
			$keyword = (string) ( $row->focus_keyword ?? '' );
			return array(
				(string) ( $row->title ?? '' ),
				(string) ( $row->description ?? '' ),
				'' !== $keyword ? $keyword : (string) ( $phrases['focus']['keyphrase'] ?? '' ),
			);
		}
		if ( 'surerank' === $slug ) {
			$general = get_post_meta( $post_id, self::SURERANK_META, true );
			return array_map(
				static function ( string $key ) use ( $general ): string {
					$value = is_array( $general ) ? ( $general[ $key ] ?? '' ) : '';
					return is_scalar( $value ) ? (string) $value : '';
				},
				self::SURERANK_KEYS
			);
		}
		return array_map(
			static fn( string $key ): string => (string) get_post_meta( $post_id, $key, true ),
			self::META_KEYS[ $slug ]
		);
	}

	/**
	 * Whether an SEO title holds a plugin's variables, such as %%sitename%%,
	 * %title% or AIOSEO's #post_title, so its final text is not known here.
	 */
	public static function is_template( string $title ): bool {
		return str_contains( $title, '%' )
			|| ( isset( self::active()['aioseo'] ) && 1 === preg_match( '/#[a-z]+(?:_[a-z]+)+/', $title ) );
	}

	/** Whether an SEO plugin tells search engines not to index this post. */
	public static function is_noindex( int $post_id ): bool {
		$robots = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $robots ) ? in_array( 'noindex', $robots, true ) : str_contains( (string) $robots, 'noindex' ) ) {
			return true;
		}
		if ( '1' === (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return true;
		}
		$active = self::active();
		foreach ( array(
			'seopress' => '_seopress_robots_index',
			'siteseo'  => '_siteseo_robots_index',
			'surerank' => 'surerank_settings_post_no_index',
		) as $slug => $key ) {
			if ( isset( $active[ $slug ] ) && 'yes' === get_post_meta( $post_id, $key, true ) ) {
				return true;
			}
		}
		$row = isset( $active['aioseo'] ) ? self::aioseo_row( $post_id ) : null;
		return $row && empty( $row->robots_default ) && ! empty( $row->robots_noindex );
	}

	/** AIOSEO's record of a post, or null if AIOSEO cannot give one. */
	private static function aioseo_row( int $post_id ): ?object {
		$model = self::AIOSEO_MODEL;
		try {
			$row = $model::getPost( $post_id );
			return is_object( $row ) ? $row : null;
		} catch ( \Throwable $e ) {
			return null;
		}
	}
}
