<?php
/**
 * The address the Google Docs add-on opens: /wp-admin/?docxtowp_gdoc=ID.
 *
 *     php tests/test-google-entry.php
 *
 * It may only open the Upload Document screen with the link filled in. These
 * run the real functions, taken out of docxtopost.php, with WordPress stubbed.
 *
 * @package DocxToPost
 */

define( 'ABSPATH', __DIR__ . '/' );

const ID = '1AbCdEfGhIjKlMnOpQrStUvWxYz_0123456789-abcde';

class Gone extends Exception {}
$can = true; $ajax = false; $cron = false; $network = false; $notices = array();
function __( $t, $d = '' ) { return $t; }
function esc_html__( $t, $d = '' ) { return $t; }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function wp_unslash( $t ) { return $t; }
function wp_parse_url( $u ) { return parse_url( $u ); }
function add_action( $h, $f ) { $GLOBALS['notices'][ $h ] = $f; }
function admin_url( $p = '' ) { return 'https://site.test/blog/wp-admin/' . $p; }
function add_query_arg( array $a, string $u ) { return $u . '?' . http_build_query( $a ); }
function wp_safe_redirect( $u ) { throw new Gone( $u ); }
function wp_doing_ajax() { return $GLOBALS['ajax']; }
function wp_doing_cron() { return $GLOBALS['cron']; }
function is_network_admin() { return $GLOBALS['network']; }
class DTPost_Permissions { public function current_user_can_use(): bool { return $GLOBALS['can']; } }

$plugin = dirname( __DIR__ );
require $plugin . '/includes/class-dtpost-google-docs.php';

$main = str_replace( "\r\n", "\n", (string) file_get_contents( $plugin . '/docxtopost.php' ) );
foreach ( array( 'dtpost_google_doc_from_url', 'dtpost_pro_takes_google_doc', 'dtpost_receive_google_doc', 'dtpost_google_doc_no_access_notice' ) as $name ) {
	if ( ! preg_match( '/^(\t*)function ' . $name . '\(.*?^\1\}$/ms', $main, $m ) ) {
		exit( "$name not found in docxtopost.php\n" );
	}
	eval( $m[0] );
}

$pass = 0;
$fail = 0;
function check( string $label, bool $ok ): void {
	global $pass, $fail;
	printf( "  %-70s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	$ok ? $pass++ : $fail++;
}

/** Opens the address; returns where it was sent, or null when nothing happened. */
function go( $id, array $more = array(), string $page = 'index.php' ): ?string {
	$GLOBALS['notices'] = array();
	$GLOBALS['pagenow'] = $page;
	$_GET               = ( null === $id ? array() : array( 'docxtowp_gdoc' => $id ) ) + $more;
	try {
		dtpost_receive_google_doc();
	} catch ( Gone $e ) {
		return $e->getMessage();
	}
	return null;
}

$want = 'https://site.test/blog/wp-admin/admin.php?page=docxtowp&docxtowp_gdoc=';
check( 'a doc id opens the Upload Document screen, subfolder kept', $want . ID === go( ID ) );
check( 'an ordinary dashboard visit is left alone', null === go( null ) );
check( 'the Upload Document screen itself does not redirect again', null === go( ID, array( 'page' => 'docxtowp' ), 'admin.php' ) );
check( 'admin-post.php and admin-ajax.php are left alone', null === go( ID, array(), 'admin-post.php' ) && null === go( ID, array(), 'admin-ajax.php' ) );

foreach ( array( 'ajax', 'cron', 'network' ) as $kind ) {
	$GLOBALS[ $kind ] = true;
	check( "skipped: $kind", null === go( ID ) );
	$GLOBALS[ $kind ] = false;
}

$bad = array(
	'empty'          => '',
	'too short'      => 'abc',
	'too long'       => str_repeat( 'a', 61 ),
	'a web address'  => 'https://docs.google.com/document/d/' . ID . '/edit',
	'markup'         => '"><script>alert(1)</script>' . ID,
	'path tricks'    => '../../' . ID,
	'a list'         => array( ID ),
);
foreach ( $bad as $label => $value ) {
	check( "bad id, $label: normal screen, id not passed on", $want . 'invalid' === go( $value ) );
}
check( "the importer accepts what this accepts", ID === DTPost_Google_Docs::file_id( 'https://docs.google.com/document/d/' . ID . '/edit' ) );

$can = false;
check( 'no permission: stays on the dashboard with a message', null === go( ID ) && isset( $notices['admin_notices'] ) );
ob_start();
dtpost_google_doc_no_access_notice();
check( 'the message says who can help', str_contains( (string) ob_get_clean(), 'site administrator' ) );
$can = true;

// Pro takes the doc only when it can import it.
class DWP_License { public static bool $ok = true; public static function can_use_pro(): bool { return self::$ok; } }
check( 'Pro active, older than the add-on: free takes it', str_contains( (string) go( ID ), 'docxtowp_gdoc=' . ID ) );
// Inside eval, so it does not exist before this line.
eval( 'function dwp_receive_google_doc() {}' );
DWP_License::$ok = false;
check( 'Pro active, no licence: free takes it', str_contains( (string) go( ID ), 'docxtowp_gdoc=' . ID ) );
DWP_License::$ok = true;
check( 'Pro active and licensed: free does nothing', null === go( ID ) );

$source = '';
preg_match( '/function dtpost_receive_google_doc\(.*?^\t?\}$/ms', $main, $m ) && $source = $m[0];
check( 'it never downloads, parses or creates a post', '' !== $source && 1 !== preg_match( '/fetch|parse|insert_post|remote_/i', $source ) );

$note = 'All tabs in the doc are imported into one post. Check the preview before you publish.';
check( 'the note about tabs is under the link field', str_contains( (string) file_get_contents( $plugin . '/admin/upload-page.php' ), $note ) );

printf( "\n  %d passed, %d failed.\n", $pass, $fail );
exit( $fail ? 1 : 0 );
