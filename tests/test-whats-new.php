<?php
/**
 * The 1.5.4 screens: release notes, the unread dot and Get notified.
 *
 *   php tests/test-whats-new.php
 *
 * What must hold: the notes for the installed version exist, the dot clears
 * once the screen is opened and comes back on the next version, and the only
 * call the plugin makes to docxtowp.com happens on a Get notified click, is
 * checked, and carries no more than the readme says it does.
 *
 * @package DocxToPost
 */

define( 'ABSPATH', __DIR__ . '/' );

$main = (string) file_get_contents( __DIR__ . '/../docxtopost.php' );
preg_match( "/define\('DTPOST_VERSION', '([^']+)'\)/", $main, $m );
define( 'DTPOST_VERSION', $m[1] ?? '0' );

$GLOBALS['dtpost_test_meta'] = array();

function __( $text, $domain = '' ) {
	return $text;
}
function get_user_meta( $user_id, $key, $single = false ) {
	return $GLOBALS['dtpost_test_meta'][ $user_id ][ $key ] ?? '';
}
function update_user_meta( $user_id, $key, $value ) {
	$GLOBALS['dtpost_test_meta'][ $user_id ][ $key ] = $value;
	return true;
}

require __DIR__ . '/../includes/class-dtpost-releases.php';

$pass = 0;
$fail = 0;

function check( string $label, bool $ok, string $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-62s %s%s\n", $label, $ok ? 'ok' : 'FAIL', '' !== $extra ? '  ' . $extra : '' );
	$ok ? $pass++ : $fail++;
}

echo "\nRelease notes\n\n";

$free = DTPost_Releases::free();
check( 'the newest Free notes are for the installed version', ( $free[0]['version'] ?? '' ) === DTPOST_VERSION, DTPOST_VERSION );
check( 'readme Stable tag matches', (bool) preg_match( '/Stable tag:\s+' . preg_quote( DTPOST_VERSION, '/' ) . '\s/', (string) file_get_contents( __DIR__ . '/../readme.txt' ) ) );

$every = array_merge( $free, DTPost_Releases::pro() );
$shape = true;
foreach ( $every as $r ) {
	$shape = $shape && ! empty( $r['version'] ) && ! empty( $r['title'] ) && ! empty( $r['date'] ) && ! empty( $r['items'] );
}
check( 'every release has a version, title, date and changes', $shape );

$upcoming = DTPost_Releases::upcoming();
$months   = true;
foreach ( $upcoming as $u ) {
	// A month and a year, never a day: "December 2026", not "December 15, 2026".
	$months = $months && (bool) preg_match( '/^[A-Z][a-z]+ \d{4}$/', $u['month'] );
}
check( 'upcoming items give a month, never a day', $months && count( $upcoming ) > 0 );

$items = 0;
foreach ( DTPost_Releases::pro() as $r ) {
	$items += count( $r['items'] );
}
check( 'the Pro pill counts every listed Pro change', DTPost_Releases::pro_feature_count() === $items, (string) $items );

$kb = DTPost_Releases::knowledgebase();
$kb_ok = count( $kb ) > 0;
foreach ( $kb as $post ) {
	$slug   = substr( $post['url'], strlen( 'https://docxtowp.com/blog/' ) );
	$kb_ok  = $kb_ok && str_starts_with( $post['url'], 'https://docxtowp.com/blog/' ) && '' !== $post['title'];
	$landing = __DIR__ . '/../../docxtowp-landing/src/content/blog/' . $slug . '.mdx';
	// Only checked when the landing repo sits next to the plugin, as it does locally.
	if ( is_dir( dirname( $landing ) ) && ! is_file( $landing ) ) {
		$kb_ok = false;
		echo "    missing blog post: $slug\n";
	}
}
check( 'every Knowledgebase link is a published blog post', $kb_ok );

echo "\nThe unread dot\n\n";

check( 'a user who never opened the screen sees it', DTPost_Releases::unseen( 7 ) );
DTPost_Releases::mark_seen( 7 );
check( 'opening the screen clears it', ! DTPost_Releases::unseen( 7 ) );
$GLOBALS['dtpost_test_meta'][7][ DTPost_Releases::SEEN_META ] = '1.5.3';
check( 'it comes back after an update', DTPost_Releases::unseen( 7 ) );
check( 'never for a logged-out request (user 0)', ! DTPost_Releases::unseen( 0 ) );

$GLOBALS['dtpost_test_meta'][7][ DTPost_Releases::NOTIFY_META ] = array( '1.6.4' );
check( 'an old-format sign-up reads as not subscribed', '' === DTPost_Releases::subscribed( 7 ) );
$GLOBALS['dtpost_test_meta'][7][ DTPost_Releases::NOTIFY_META ] = 'a@example.com';
check( 'a stored address reads back', 'a@example.com' === DTPost_Releases::subscribed( 7 ) );
check( 'no sign-up reads as empty', '' === DTPost_Releases::subscribed( 8 ) );

echo "\nThe two forms that reach docxtowp.com\n\n";

$fn = static function ( string $name ) use ( $main ): string {
	preg_match( '/function ' . $name . '\(.*?\r?\n}\r?\n/s', $main, $m );
	return $m[0] ?? '';
};
$send    = $fn( 'dtpost_send_to_site' );
$guard   = $fn( 'dtpost_check_site_form' );
$news    = $fn( 'dtpost_ajax_notify_signup' );
$request = $fn( 'dtpost_ajax_feature_request' );

check( 'both handlers are registered', str_contains( $main, "add_action('wp_ajax_dtpost_notify_signup', 'dtpost_ajax_notify_signup')" )
	&& str_contains( $main, "add_action('wp_ajax_dtpost_feature_request', 'dtpost_ajax_feature_request')" ) );
check( 'no nopriv routes: logged-in users only', ! preg_match( '/wp_ajax_nopriv_dtpost_(notify_signup|feature_request)/', $main ) );
check( 'the shared guard checks nonce and capability', str_contains( $guard, "check_ajax_referer('dtpost_nonce', 'nonce')" ) && str_contains( $guard, "current_user_can('upload_files')" ) );
check( 'both handlers run the guard first',
	str_starts_with( trim( substr( $news, strpos( $news, '{' ) + 1 ) ), 'dtpost_check_site_form();' )
	&& str_starts_with( trim( substr( $request, strpos( $request, '{' ) + 1 ) ), 'dtpost_check_site_form();' ) );
check( 'both validate the email', str_contains( $news, 'is_email($email)' ) && str_contains( $request, 'is_email($email)' ) );
check( 'the honeypot stops release news before sending', strpos( $news, "'' !== \$trap" ) < strpos( $news, 'dtpost_send_to_site(' ) );
check( 'the honeypot stops a request before sending', str_contains( $request, "if ('' === \$trap) {" ) );
check( 'it posts to docxtowp.com over https only', str_contains( $send, "'https://docxtowp.com' . \$path" ) );
check( 'release news sends only the email', (bool) preg_match( "/dtpost_send_to_site\('\/api\/notify\/signup', array\('email' => \\\$email\)\)/", $news ) );

preg_match( "/dtpost_send_to_site\(\s*'\/api\/notify\/feature-request',\s*array\((.*?)\)\s*\);/s", $request, $m );
preg_match_all( "/'([a-z_]+)' =>/", $m[1] ?? '', $keys );
check( 'a request sends exactly name, email, request', array( 'name', 'email', 'request' ) === ( $keys[1] ?? array() ), implode( ', ', $keys[1] ?? array() ) );
check( 'the sender adds only source and plugin version', substr_count( $send, "\$body['" ) === 2 && str_contains( $send, "\$body['source']" ) && str_contains( $send, "\$body['plugin_version']" ) );
check( 'no site address in any request', ! preg_match( '/home_url|site_url|get_bloginfo/', $send . $news . $request ) );

$readme = (string) file_get_contents( __DIR__ . '/../readme.txt' );
check( 'readme lists docxtowp.com under External services', (bool) preg_match( '/== External services ==.*\*\*DocxToWP \(docxtowp\.com\)\*\*/s', $readme ) );
check( 'readme names both routes', str_contains( $readme, '/api/notify/signup' ) && str_contains( $readme, '/api/notify/feature-request' ) );

$page = (string) file_get_contents( __DIR__ . '/../admin/whats-new-page.php' );
check( 'the screen marks the notes seen', str_contains( $page, 'DTPost_Releases::mark_seen(' ) );
check( 'the screen makes no request of its own', ! preg_match( '/wp_(safe_)?remote_/', $page ) );
check( 'one release news form, not one per feature', 1 === substr_count( $page, 'dtpost-news__form' ) );

$uninstall = (string) file_get_contents( __DIR__ . '/../uninstall.php' );
check( 'uninstall removes both user meta keys',
	str_contains( $uninstall, "'dtpost_seen_release'" ) && str_contains( $uninstall, "'dtpost_notify_signups'" ) );

echo "\nHeader and footer\n\n";

check( 'the old per-screen header links are gone', ! str_contains( $main, 'function dtpost_header_actions' )
	&& ! preg_match( '/dtpost_header_actions\(/', implode( '', array_map( 'file_get_contents', glob( __DIR__ . '/../admin/*.php' ) ) ) ) );
check( 'the top bar runs after the notice filter', str_contains( $main, "add_action('in_admin_header', 'dtpost_render_top_bar', 1001)" ) );

check( 'other admin screens keep WordPress\'s own footer',
	str_contains( $fn( 'dtpost_footer_text' ), "return '' === dtpost_current_page() ? (string) \$text : '';" )
	&& str_contains( $fn( 'dtpost_footer_version' ), "return '' === dtpost_current_page() ? (string) \$text : '';" ) );
check( 'the footer and body class only on DocxToWP screens',
	str_contains( $fn( 'dtpost_render_footer' ), "if ('' === dtpost_current_page()) {" )
	&& str_contains( $fn( 'dtpost_admin_body_class' ), "'' === dtpost_current_page() ? (string) \$classes" ) );

printf( "\n  %d passed, %d failed.\n\n", $pass, $fail );
exit( 0 === $fail ? 0 : 1 );
