<?php
/**
 * Downloads one image from an address in a document (1.5.12).
 *
 * The document may be someone else's, so the address is treated as hostile: a
 * careless request here could make the server read its own admin panel, a cloud
 * metadata service, or a machine on the private network (SSRF).
 *
 * ── The rules ─────────────────────────────────────────────────────────────
 *
 *   - http on port 80 or https on port 443, no user:password@ in the address.
 *   - The host is resolved here, and every address it resolves to must be
 *     public: no loopback, private, link-local, carrier-grade NAT, multicast,
 *     documentation or reserved ranges, and no IPv4 hidden inside IPv6.
 *   - The connection is pinned to the address that was checked (curl's
 *     CURLOPT_RESOLVE), so a DNS answer that changes between the check and
 *     the download cannot slip through. WordPress's own wp_safe_remote_get()
 *     checks are applied as well.
 *   - Redirects are not followed blindly. Each Location is checked by the
 *     same rules before it is requested, at most three hops.
 *   - A time limit, and the site's largest file size enforced while
 *     downloading, not after.
 *   - What arrives must be a real JPEG, PNG, GIF or WebP, judged from its
 *     bytes, or it is deleted.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

class DTPost_Image_Fetch {

	public const TIMEOUT       = 15;
	public const MAX_REDIRECTS = 3;

	/** @var array<string,int> Scheme => the one port allowed for it. */
	private array $schemes = array( 'https' => 443, 'http' => 80 );

	private int $timeout;

	public function __construct( int $timeout = self::TIMEOUT ) {
		$this->timeout = $timeout;
	}

	/**
	 * IPv4 ranges that are never fetched. FILTER_FLAG_NO_PRIV_RANGE and
	 * NO_RES_RANGE miss several of these, so the list is explicit.
	 */
	private const BLOCKED_V4 = array(
		'0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16',
		'172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16',
		'198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
		'255.255.255.255/32',
	);

	/** Image types that are accepted. */
	public const IMAGE_TYPES = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/gif'  => 'gif',
		'image/webp' => 'webp',
	);

	/**
	 * Downloads an image to $dest. What arrives must
	 * really be a JPEG, PNG, GIF or WebP (judged from the bytes, not from what
	 * the server claims), or it is deleted.
	 *
	 * @return array{name:string,host:string,bytes:int,mime:string}|WP_Error
	 */
	public function image( string $url, string $dest ): array|WP_Error {
		$got = $this->download(
			$url,
			$dest,
			'image/webp, image/png, image/jpeg, image/gif;q=0.9, */*;q=0.1',
			static fn( string $path ): bool => isset( self::IMAGE_TYPES[ self::sniff_image( $path ) ] ),
			__( 'The URL did not return an image (JPEG, PNG, GIF or WebP).', 'docxtowp' )
		);
		if ( is_wp_error( $got ) ) {
			return $got;
		}
		$mime        = self::sniff_image( $dest );
		$got['mime'] = $mime;
		$got['name'] = $this->with_extension( preg_replace( '/\.(jpe?g|png|gif|webp)$/i', '', $got['name'] ), self::IMAGE_TYPES[ $mime ] );
		return $got;
	}

	/** The real type of an image file from its first bytes, or ''. */
	public static function sniff_image( string $path ): string {
		$head = (string) @file_get_contents( $path, false, null, 0, 16 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( str_starts_with( $head, "\xFF\xD8\xFF" ) ) {
			return 'image/jpeg';
		}
		if ( str_starts_with( $head, "\x89PNG\r\n\x1a\n" ) ) {
			return 'image/png';
		}
		if ( str_starts_with( $head, 'GIF87a' ) || str_starts_with( $head, 'GIF89a' ) ) {
			return 'image/gif';
		}
		if ( str_starts_with( $head, 'RIFF' ) && 'WEBP' === substr( $head, 8, 4 ) ) {
			return 'image/webp';
		}
		return '';
	}

	/**
	 * The shared download loop: checks, pinned request, redirects re-checked,
	 * size, then the caller's own test of what arrived.
	 *
	 * @param callable(string):bool $valid
	 * @return array{name:string,host:string,bytes:int}|WP_Error
	 */
	private function download( string $url, string $dest, string $accept, callable $valid, string $not_type ): array|WP_Error {
		$max = max( 1, (int) get_option( 'dtpost_max_upload_mb', 10 ) ) * MB_IN_BYTES;

		for ( $hop = 0; $hop <= self::MAX_REDIRECTS; $hop++ ) {
			$target = $this->check_url( $url );
			if ( is_wp_error( $target ) ) {
				return $target;
			}

			$response = $this->request( $url, $target['host'], $target['ip'], $dest, $max, $accept );
			if ( is_wp_error( $response ) ) {
				$this->discard( $dest );
				return new WP_Error( 'dtpost_fetch_failed', __( 'The image could not be downloaded.', 'docxtowp' ) );
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code >= 300 && $code < 400 ) {
				$this->discard( $dest );
				$location = (string) wp_remote_retrieve_header( $response, 'location' );
				if ( '' === $location ) {
					return new WP_Error( 'dtpost_fetch_redirect', __( 'The URL redirects without saying where to.', 'docxtowp' ) );
				}
				$url = $this->absolute( $location, $url );
				continue;
			}

			if ( 200 !== $code ) {
				$this->discard( $dest );
				return new WP_Error( 'dtpost_fetch_status', sprintf(
					/* translators: %d: HTTP status code */
					__( 'The server answered %d instead of sending the image.', 'docxtowp' ),
					$code
				) );
			}

			$declared = (int) wp_remote_retrieve_header( $response, 'content-length' );
			$bytes    = is_file( $dest ) ? (int) filesize( $dest ) : 0;
			if ( $declared > $max || $bytes > $max ) {
				$this->discard( $dest );
				return new WP_Error( 'dtpost_fetch_too_large', sprintf(
					/* translators: %s: size such as "10 MB" */
					__( 'The image is larger than this site allows (%s).', 'docxtowp' ),
					size_format( $max )
				) );
			}

			if ( ! $valid( $dest ) ) {
				$this->discard( $dest );
				return new WP_Error( 'dtpost_wrong_type', $not_type );
			}

			return array(
				'name'  => $this->file_name( $response, $url ),
				'host'  => $target['host'],
				'bytes' => $bytes,
			);
		}

		return new WP_Error( 'dtpost_fetch_redirects', __( 'The URL redirects too many times.', 'docxtowp' ) );
	}

	/**
	 * Applies every rule that can be checked before connecting.
	 *
	 * @return array{host:string,ip:string}|WP_Error
	 */
	public function check_url( string $url ): array|WP_Error {
		$bad   = new WP_Error( 'dtpost_bad_url', __( 'Only public web addresses can be downloaded.', 'docxtowp' ) );
		$parts = wp_parse_url( trim( $url ) );

		$port = is_array( $parts ) ? ( $this->schemes[ strtolower( (string) ( $parts['scheme'] ?? '' ) ) ] ?? 0 ) : 0;
		if ( 0 === $port || empty( $parts['host'] ) ) {
			return $bad;
		}
		if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return $bad;
		}
		if ( isset( $parts['port'] ) && $port !== (int) $parts['port'] ) {
			return $bad;
		}

		$host = strtolower( rtrim( (string) $parts['host'], '.' ) );
		$host = trim( $host, '[]' );

		// A literal address is checked as it is; a name is resolved.
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$ips = array( $host );
		} else {
			if ( 'localhost' === $host || preg_match( '/\.(localhost|local|internal|lan|home|corp|intranet)$/', $host ) || ! str_contains( $host, '.' ) ) {
				return $bad;
			}
			$ips = $this->resolve( $host );
		}

		if ( empty( $ips ) ) {
			return new WP_Error( 'dtpost_no_dns', __( 'The URL\'s host name could not be found.', 'docxtowp' ) );
		}
		foreach ( $ips as $ip ) {
			if ( ! self::is_public_ip( $ip ) ) {
				return $bad;
			}
		}

		return array( 'host' => $host, 'ip' => $ips[0] );
	}

	/** Whether an address may be fetched from. */
	public static function is_public_ip( string $ip ): bool {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$long = ip2long( $ip );
			foreach ( self::BLOCKED_V4 as $cidr ) {
				list( $net, $bits ) = explode( '/', $cidr );
				$mask = -1 << ( 32 - (int) $bits );
				if ( ( $long & $mask ) === ( ip2long( $net ) & $mask ) ) {
					return false;
				}
			}
			return true;
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			return false;
		}

		$bin = inet_pton( $ip );
		if ( false === $bin ) {
			return false;
		}

		// IPv4 in disguise: mapped ::ffff:a.b.c.d, compatible ::a.b.c.d,
		// NAT64 64:ff9b::a.b.c.d. Judge the IPv4 address inside.
		$prefix12 = substr( $bin, 0, 12 );
		if ( str_repeat( "\0", 10 ) . "\xff\xff" === $prefix12 || str_repeat( "\0", 12 ) === $prefix12 || "\x00\x64\xff\x9b" . str_repeat( "\0", 8 ) === $prefix12 ) {
			$v4 = inet_ntop( substr( $bin, 12 ) );
			return false !== $v4 && '0.0.0.0' !== $v4 && '0.0.0.1' !== $v4 && self::is_public_ip( $v4 );
		}

		$first = ord( $bin[0] );
		$second = ord( $bin[1] );
		if ( 0xfc === ( $first & 0xfe ) ) {                    // fc00::/7 unique local
			return false;
		}
		if ( 0xfe === $first && 0x80 === ( $second & 0xc0 ) ) { // fe80::/10 link-local
			return false;
		}
		if ( 0xfe === $first && 0xc0 === ( $second & 0xc0 ) ) { // fec0::/10 site-local
			return false;
		}
		if ( 0xff === $first ) {                               // multicast
			return false;
		}
		if ( "\x20\x01\x0d\xb8" === substr( $bin, 0, 4 ) ) {     // 2001:db8::/32 documentation
			return false;
		}
		// Only global unicast (2000::/3) is public.
		return 0x20 === ( $first & 0xe0 );
	}

	/**
	 * A and AAAA records. Overridable for tests.
	 *
	 * @return string[]
	 */
	protected function resolve( string $host ): array {
		$ips = array();
		$v4  = gethostbynamel( $host );
		if ( is_array( $v4 ) ) {
			$ips = $v4;
		}
		if ( function_exists( 'dns_get_record' ) ) {
			$v6 = @dns_get_record( $host, DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a failed lookup is an empty answer.
			foreach ( is_array( $v6 ) ? $v6 : array() as $record ) {
				if ( ! empty( $record['ipv6'] ) ) {
					$ips[] = (string) $record['ipv6'];
				}
			}
		}
		return array_values( array_unique( $ips ) );
	}

	/**
	 * One request, no automatic redirects, streamed to disk with a size cap,
	 * and pinned to the checked address. Overridable for tests.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	protected function request( string $url, string $host, string $ip, string $dest, int $max, string $accept = '*/*' ) {
		$port = $this->schemes[ strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) ] ?? 443;
		$pin  = static function ( $handle, $args, $request_url ) use ( $host, $ip, $port ) {
			if ( strtolower( (string) wp_parse_url( (string) $request_url, PHP_URL_HOST ) ) === $host && defined( 'CURLOPT_RESOLVE' ) ) {
				$address = str_contains( $ip, ':' ) ? '[' . $ip . ']' : $ip;
				curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $address ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
			}
		};
		add_action( 'http_api_curl', $pin, 10, 3 );

		$response = wp_safe_remote_get( $url, array(
			'timeout'             => $this->timeout,
			'redirection'         => 0,
			'stream'              => true,
			'filename'            => $dest,
			'limit_response_size' => $max + 1,
			'user-agent'          => 'DocxToWP/' . ( defined( 'DTPOST_VERSION' ) ? DTPOST_VERSION : '' ),
			'headers'             => array( 'Accept' => $accept ),
		) );

		remove_action( 'http_api_curl', $pin, 10 );
		return $response;
	}

	/** Resolves a Location header against the URL it came from. */
	private function absolute( string $location, string $base ): string {
		if ( preg_match( '#^https?://#i', $location ) ) {
			return $location;
		}
		$parts  = wp_parse_url( $base );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? 'https' ) );
		$origin = $scheme . '://' . ( $parts['host'] ?? '' );
		if ( str_starts_with( $location, '//' ) ) {
			return $scheme . ':' . $location;
		}
		if ( str_starts_with( $location, '/' ) ) {
			return $origin . $location;
		}
		$dir = rtrim( dirname( (string) ( $parts['path'] ?? '/' ) ), '/' );
		return $origin . $dir . '/' . $location;
	}

	/** A safe file name from Content-Disposition or the URL path, extension added by the caller. */
	private function file_name( $response, string $url ): string {
		$disposition = (string) wp_remote_retrieve_header( $response, 'content-disposition' );
		$name        = '';
		if ( preg_match( '/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', $disposition, $m ) ) {
			$name = rawurldecode( $m[1] );
		}
		if ( '' === $name ) {
			$name = rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		}
		return sanitize_file_name( $name );
	}

	private function with_extension( string $name, string $extension ): string {
		$name = trim( $name, '.' );
		if ( '' === $name || strtolower( $name ) === $extension ) {
			$name = 'image';
		}
		return str_ends_with( strtolower( $name ), '.' . $extension ) ? $name : $name . '.' . $extension;
	}

	private function discard( string $path ): void {
		if ( is_file( $path ) ) {
			wp_delete_file( $path );
		}
	}
}
