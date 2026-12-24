<?php
/**
 * Images linked by web address, saved to the Media Library (1.5.12).
 *
 * A picture that loads from another site disappears from the post the day that
 * site moves it, and tells that site about every reader. So on import, each
 * one is downloaded once and the post uses the site's own copy. Three shapes:
 *
 *   - An <img> with an http(s) address: Markdown's ![](https://…), raw HTML.
 *   - A picture Word links to instead of storing ("Link to File"). The parser
 *     turns it into an <img> with that address.
 *   - An image address on a line of its own, which becomes the picture. An
 *     address inside a sentence, or a link with other words, stays a link.
 *
 * ── Nothing here can fail an import ─────────────────────────────────────────
 *
 * An image that cannot be downloaded keeps its address, a line that is only an
 * address stays that line, and the person is told which. There is a limit on
 * images and on time as well, because the browser is waiting for the preview.
 *
 * The addresses come from a document, which may be someone else's, so every
 * request goes through DTPost_Image_Fetch: public addresses only, redirects
 * re-checked, and the file must really be an image.
 *
 * The same class is in the free plugin and in Pro.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

class DTPost_Linked_Images {

	const OPT = 'dtpost_download_images';

	/** Per document. The rest keep their address, and the person is told. */
	const MAX_IMAGES = 30;

	/** Seconds spent on one document before the rest are left as links. */
	const MAX_SECONDS = 30;

	/** Seconds to wait for one image. */
	const TIMEOUT = 10;

	/**
	 * Width times height. WordPress has to open a picture to make its smaller
	 * sizes, at about four bytes a pixel, and a small file can hold a huge one.
	 */
	const MAX_PIXELS = 50000000;

	private object $fetcher;

	private DTPost_Image $library;

	/** @var array<string, array{id:int,url:string}|null> Address => stored copy, or null when it failed. */
	private array $done = array();

	/** @var string[] Addresses left as they were because a limit was reached. */
	private array $left = array();

	private int $tried = 0;

	private float $started = 0.0;

	/** @param object|null $fetcher Anything with image( $url, $dest ), for tests. */
	public function __construct( ?object $fetcher = null ) {
		$this->fetcher = $fetcher ?? new DTPost_Image_Fetch( self::TIMEOUT );
		$this->library = new DTPost_Image();
	}

	public static function enabled(): bool {
		return (bool) get_option( self::OPT, 1 );
	}

	/**
	 * Downloads the linked images in some imported HTML and points it at them.
	 *
	 * @return array{content:string,ids:int[],warnings:string[]} `ids` in document order.
	 */
	public static function apply( string $html ): array {
		if ( ! self::enabled() || ! preg_match( '#(?:https?:)?//#i', $html ) ) {
			return array( 'content' => $html, 'ids' => array(), 'warnings' => array() );
		}
		return ( new self() )->run( $html );
	}

	/** @return array{content:string,ids:int[],warnings:string[]} */
	public function run( string $html ): array {
		$this->started = microtime( true );

		$html = (string) preg_replace_callback(
			'/<img\b[^>]*>|<p\b[^>]*>\s*(?:<a\b[^>]*>)?\s*(https?:\/\/[^\s<>"]+)\s*(?:<\/a>)?\s*<\/p>/i',
			function ( array $m ): string {
				return isset( $m[1] ) ? $this->address_line( $m[0], $m[1] ) : $this->image_tag( $m[0] );
			},
			$html
		);

		return array(
			'content'  => $html,
			'ids'      => array_values( array_unique( array_column( array_filter( $this->done ), 'id' ) ) ),
			'warnings' => $this->warnings(),
		);
	}

	/** An <img>, with its address swapped for the stored copy's. */
	private function image_tag( string $tag ): string {
		if ( ! preg_match( '/\ssrc\s*=\s*(["\'])(.*?)\1/is', $tag, $src ) ) {
			return $tag;
		}
		$url = html_entity_decode( trim( $src[2] ), ENT_QUOTES, 'UTF-8' );
		if ( str_starts_with( $url, '//' ) ) {
			$url = 'https:' . $url;
		}

		$alt  = preg_match( '/\salt\s*=\s*(["\'])(.*?)\1/is', $tag, $a ) ? html_entity_decode( $a[2], ENT_QUOTES, 'UTF-8' ) : '';
		$copy = $this->copy( $url, $alt );
		if ( null === $copy ) {
			return $tag;
		}

		// srcset lists more addresses on the other site. WordPress adds its own.
		$tag = (string) preg_replace( '/\s(?:srcset|sizes)\s*=\s*(["\']).*?\1/is', '', $tag );
		return str_replace( $src[0], ' src="' . esc_url( $copy['url'] ) . '"', $tag );
	}

	/** A paragraph that is only an image's address becomes the image. */
	private function address_line( string $line, string $address ): string {
		$url = html_entity_decode( $address, ENT_QUOTES, 'UTF-8' );
		if ( ! preg_match( '/\.(?:jpe?g|png|gif|webp)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return $line;
		}
		if ( self::is_own( $url ) ) {
			return '<p><img src="' . esc_url( $url ) . '" alt=""></p>';
		}
		$copy = $this->copy( $url, '' );
		return null === $copy ? $line : '<p><img src="' . esc_url( $copy['url'] ) . '" alt=""></p>';
	}

	/**
	 * The Media Library copy of an address, downloaded the first time it is met.
	 *
	 * @return array{id:int,url:string}|null Null to leave the address alone.
	 */
	private function copy( string $url, string $alt ): ?array {
		if ( ! preg_match( '#^https?://#i', $url ) || self::is_own( $url ) ) {
			return null;
		}
		if ( array_key_exists( $url, $this->done ) ) {
			return $this->done[ $url ];
		}
		if ( $this->tried >= self::MAX_IMAGES || microtime( true ) - $this->started > self::MAX_SECONDS ) {
			$this->left[ $url ] = $url;
			return null;
		}

		$this->tried++;
		$this->done[ $url ] = $this->download( $url, $alt );
		return $this->done[ $url ];
	}

	/** @return array{id:int,url:string}|null */
	private function download( string $url, string $alt ): ?array {
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$temp = wp_tempnam( 'dtpost-image' );
		if ( ! $temp ) {
			return null;
		}

		try {
			$got = $this->fetcher->image( $url, $temp );
			if ( is_wp_error( $got ) ) {
				return null;
			}

			$size = @getimagesize( $temp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a damaged file is an ordinary "no".
			if ( ! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS ) {
				return null;
			}

			$id     = $this->library->upload_blob_to_media( (string) file_get_contents( $temp ), $got['name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local temporary file.
			$stored = $id > 0 ? (string) wp_get_attachment_url( $id ) : '';
			if ( '' === $stored ) {
				return null;
			}

			if ( '' !== $alt && '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
			}

			return array( 'id' => $id, 'url' => $stored );
		} catch ( \Throwable $e ) {
			return null;
		} finally {
			if ( is_file( $temp ) ) {
				wp_delete_file( $temp );
			}
		}
	}

	/** An address on this site, or of a file already in its Media Library. */
	private static function is_own( string $url ): bool {
		$host = static fn( string $address ): string => (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $address, PHP_URL_HOST ) ) );
		$own  = array( $host( home_url( '/' ) ), $host( (string) ( wp_get_upload_dir()['baseurl'] ?? '' ) ) );

		return in_array( $host( $url ), array_filter( $own ), true ) || attachment_url_to_postid( $url ) > 0;
	}

	/** @return string[] */
	private function warnings(): array {
		$out    = array();
		$failed = array_keys( array_filter( $this->done, 'is_null' ) );

		if ( $failed ) {
			$out[] = sprintf(
				/* translators: 1: number of images, 2: comma-separated image addresses */
				_n(
					'%1$d linked image could not be saved to your Media Library, so the post still uses its web address: %2$s. It may be missing, private, too large, or not a JPEG, PNG, GIF or WebP.',
					'%1$d linked images could not be saved to your Media Library, so the post still uses their web addresses: %2$s. They may be missing, private, too large, or not a JPEG, PNG, GIF or WebP.',
					count( $failed ),
					'docxtowp'
				),
				count( $failed ),
				self::listed( $failed )
			);
		}
		if ( $this->left ) {
			$out[] = sprintf(
				/* translators: 1: number of images, 2: comma-separated image addresses */
				_n(
					'%1$d linked image was not downloaded, because this document has too many to fetch at once. It still uses its web address: %2$s.',
					'%1$d linked images were not downloaded, because this document has too many to fetch at once. They still use their web addresses: %2$s.',
					count( $this->left ),
					'docxtowp'
				),
				count( $this->left ),
				self::listed( array_values( $this->left ) )
			);
		}
		return $out;
	}

	/**
	 * The first five addresses, without the part after "?", which can be long
	 * and can hold a private token.
	 *
	 * @param string[] $urls
	 */
	private static function listed( array $urls ): string {
		$short = array_map( static fn( string $url ): string => (string) preg_replace( '/[?#].*$/s', '', $url ), array_slice( $urls, 0, 5 ) );
		$more  = count( $urls ) - count( $short );
		/* translators: %d: number of images not listed */
		return implode( ', ', $short ) . ( $more > 0 ? ' ' . sprintf( _n( 'and %d more', 'and %d more', $more, 'docxtowp' ), $more ) : '' );
	}
}
