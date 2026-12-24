<?php
/**
 * The image downloader's rules: which addresses it asks, and what it accepts (1.5.12).
 *
 *     php tests/test-image-fetch.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MB_IN_BYTES', 1048576 );
define( 'DWP_VERSION', '1.6.0-test' );

$GLOBALS['options'] = array( 'dtpost_max_upload_mb' => 1 );

function __( string $t, string $d = '' ): string { return $t; }
function get_option( string $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function wp_parse_url( string $url, int $component = -1 ) { return parse_url( $url, $component ); }
function size_format( $bytes ) { return round( $bytes / MB_IN_BYTES ) . ' MB'; }
function sanitize_file_name( string $n ): string { return preg_replace( '/[^A-Za-z0-9._-]+/', '-', $n ); }
function wp_delete_file( string $p ) { if ( is_file( $p ) ) { unlink( $p ); } }
function wp_remote_retrieve_response_code( $r ) { return $r['response']['code'] ?? 0; }
function wp_remote_retrieve_header( $r, string $h ) { return $r['headers'][ strtolower( $h ) ] ?? ''; }
function home_url( string $p = '' ) { return 'https://example.test' . $p; }

class WP_Error {
	public function __construct( private string $code = '', private string $message = '' ) {}
	public function get_error_code(): string { return $this->code; }
	public function get_error_message(): string { return $this->message; }
}
function is_wp_error( $t ): bool { return $t instanceof WP_Error; }

/** The real check is zip + word/document.xml; here a marker in the file stands in. */
class DWP_Google_Docs {
	public static function validate_file( string $path ) {
		return str_starts_with( (string) file_get_contents( $path ), 'DOCX' ) ? true : new WP_Error( 'x', 'not docx' );
	}
}

require dirname( __DIR__ ) . '/includes/class-dtpost-image-fetch.php';

class TestFetch extends DTPost_Image_Fetch {
	/** host => addresses */
	public array $dns = array();
	/** url => response, or a callable writing the body */
	public array $web = array();
	public array $requested = array();

	protected function resolve( string $host ): array {
		return $this->dns[ $host ] ?? array();
	}

	protected function request( string $url, string $host, string $ip, string $dest, int $max, string $accept = '*/*' ) {
		$this->requested[] = $url . ' @' . $ip;
		$page              = $this->web[ $url ] ?? array( 'code' => 404, 'body' => '' );
		file_put_contents( $dest, substr( $page['body'], 0, $max + 1 ) );
		return array( 'response' => array( 'code' => $page['code'] ), 'headers' => array_change_key_case( $page['headers'] ?? array() ) );
	}
}

$pass = 0;
$fail = 0;
function check( string $label, bool $ok, string $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-74s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	$ok ? $pass++ : $fail++;
	if ( ! $ok && '' !== $extra ) {
		echo '      ', $extra, "\n";
	}
}


// ── Pictures linked in a document: http too, by the same rules ──────────────
echo "\nhttp for linked pictures\n\n";
$h      = new TestFetch();
$h->dns = array( 'images.example.com' => array( '93.184.216.34' ), 'inside.example.com' => array( '10.0.0.5' ), 'mixed.example.com' => array( '93.184.216.34', '127.0.0.1' ) );
check( 'http on port 80 is accepted', is_array( $h->check_url( 'http://images.example.com/a.png' ) ) && is_array( $h->check_url( 'http://images.example.com:80/a.png' ) ) );
check( 'https still is', is_array( $h->check_url( 'https://images.example.com/a.png' ) ) );
foreach ( array( 'http://images.example.com:8080/a.png', 'http://images.example.com:443/a.png', 'https://images.example.com:80/a.png', 'ftp://images.example.com/a.png', 'http://user:pw@images.example.com/a.png', 'http://localhost/a.png', 'http://127.0.0.1/a.png', 'http://169.254.169.254/latest/', 'http://192.168.1.1/a.png', 'http://[::1]/a.png', 'http://inside.example.com/a.png', 'http://mixed.example.com/a.png' ) as $url ) {
	check( 'refused: ' . $url, is_wp_error( $h->check_url( $url ) ) );
}
$px     = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
$h->web = array(
	'http://images.example.com/a'     => array( 'code' => 302, 'body' => '', 'headers' => array( 'Location' => '/b.png' ) ),
	'http://images.example.com/b.png' => array( 'code' => 200, 'body' => $px ),
	'http://images.example.com/in'    => array( 'code' => 302, 'body' => '', 'headers' => array( 'Location' => 'http://127.0.0.1/admin.png' ) ),
	'http://images.example.com/s.svg' => array( 'code' => 200, 'body' => '<svg xmlns="http://www.w3.org/2000/svg"/>' ),
);
$dest = tempnam( sys_get_temp_dir(), 'h' );
$got  = $h->image( 'http://images.example.com/a', $dest );
check( 'a redirect on the same http host keeps http', is_array( $got ) && 'b.png' === $got['name'] && $px === file_get_contents( $dest ), json_encode( $h->requested ) );
$n = count( $h->requested );
check( 'a redirect to this server is refused before it is requested', is_wp_error( $h->image( 'http://images.example.com/in', $dest ) ) && count( $h->requested ) === $n + 1 );
check( 'SVG is refused and deleted', is_wp_error( $h->image( 'http://images.example.com/s.svg', $dest ) ) && ! is_file( $dest ) );

printf( "\n  %d passed, %d failed.\n", $pass, $fail );
exit( 0 === $fail ? 0 : 1 );
