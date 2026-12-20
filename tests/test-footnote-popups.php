<?php
/**
 * Footnote pop-ups (1.5.8).
 *
 *     php tests/test-footnote-popups.php
 *
 * Checks which posts load the script, the setting and its default, that the
 * setting is saved, removed on uninstall and shown in Settings, and that the
 * script parses (with Node, when it is on PATH) and reads both footnote
 * formats the plugin writes.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'DTPOST_VERSION', '1.5.8' );
define( 'DTPOST_PLUGIN_URL', 'https://example.test/wp-content/plugins/docxtowp/' );

// ── Stubs ───────────────────────────────────────────────────────────────────
$GLOBALS['options']  = array();
$GLOBALS['singular'] = true;
$GLOBALS['post']     = null;
$GLOBALS['filter']   = true;
$GLOBALS['enqueued'] = array();
$GLOBALS['inline']   = array();

class WP_Post {
	public $post_content = '';
	public function __construct( string $content ) { $this->post_content = $content; }
}
function add_action( ...$a ) { return true; }
function apply_filters( $tag, $value, ...$args ) { return 'dtpost_footnote_popups' === $tag ? $GLOBALS['filter'] : $value; }
function get_option( string $k, $d = false ) { return array_key_exists( $k, $GLOBALS['options'] ) ? $GLOBALS['options'][ $k ] : $d; }
function is_singular() { return $GLOBALS['singular']; }
function get_post() { return $GLOBALS['post']; }
function wp_enqueue_style( $handle, $src, $deps = array(), $ver = false ) { $GLOBALS['enqueued'][] = array( 'style', $handle, $src, $ver ); }
function wp_enqueue_script( $handle, $src, $deps = array(), $ver = false, $args = array() ) { $GLOBALS['enqueued'][] = array( 'script', $handle, $src, $ver, $args, $deps ); }
function wp_add_inline_script( $handle, $data, $position = 'after' ) { $GLOBALS['inline'][] = array( $handle, $data, $position ); }
function wp_json_encode( $d ) { return json_encode( $d ); }
function __( $t, $d = null ) { return $t; }

$plugin = dirname( __DIR__ );
require_once $plugin . '/includes/class-dtpost-footnote-popups.php';
$P = 'DTPost_Footnote_Popups';

// ── Harness ─────────────────────────────────────────────────────────────────
$pass = 0;
$fail = 0;
function check( string $name, bool $ok, string $detail = '' ): void {
	global $pass, $fail;
	if ( $ok ) {
		$pass++;
		echo "  ok   {$name}\n";
	} else {
		$fail++;
		echo "  FAIL {$name}" . ( '' !== $detail ? "\n       {$detail}" : '' ) . "\n";
	}
}
function run_enqueue(): array {
	$GLOBALS['enqueued'] = array();
	$GLOBALS['inline']   = array();
	DTPost_Footnote_Popups::enqueue();
	return $GLOBALS['enqueued'];
}

// The two formats DTPost_Footnotes writes, and core's own.
$block   = '<p>Text<sup data-fn="0b6d2c1e-1111-4222-8333-444455556666" class="fn"><a href="#0b6d2c1e-1111-4222-8333-444455556666" id="0b6d2c1e-1111-4222-8333-444455556666-link">1</a></sup>.</p>' . "\n\n<!-- wp:footnotes /-->";
$classic = '<p>Text<sup class="fn"><a href="#fn-1" id="fnref-1">1</a></sup>.</p><ol class="footnotes"><li id="fn-1">The note. <a href="#fnref-1" aria-label="Back to reference 1">&#8617;&#65038;</a></li></ol>';

echo "Which content has footnotes\n";
check( 'block editor footnote', $P::has_footnotes( $block ) );
check( 'classic footnote', $P::has_footnotes( $classic ) );
check( 'class among others', $P::has_footnotes( '<sup class="note fn big"><a href="#n1">1</a></sup>' ) );
check( 'no footnotes', ! $P::has_footnotes( '<p>Plain text, with <sup>2</sup> squared.</p>' ) );
check( 'a sup with another class', ! $P::has_footnotes( '<sup class="fnx"><a href="#x">1</a></sup>' ) );
check( 'a sup linking off the page', ! $P::has_footnotes( '<sup class="fn"><a href="https://example.com/">1</a></sup>' ) );
check( 'the notes list alone is not enough', ! $P::has_footnotes( '<!-- wp:footnotes /-->' ) );

echo "\nThe setting\n";
check( 'on when never saved', $P::enabled() );
$GLOBALS['options'][ $P::OPT ] = 0;
check( 'off when switched off', ! $P::enabled() );
$GLOBALS['options'][ $P::OPT ] = 1;
check( 'on when switched on', $P::enabled() );

echo "\nWhere the script loads\n";
$GLOBALS['post'] = new WP_Post( $block );
$got = run_enqueue();
check( 'a post with footnotes loads script and style', 2 === count( $got ) );
$script = $got[1] ?? array();
check( 'script from assets/footnote-popups.js', isset( $script[2] ) && str_ends_with( $script[2], 'assets/footnote-popups.js' ) );
check( 'versioned with the plugin', ( $script[3] ?? '' ) === '1.5.8' );
check( 'no dependencies (no jQuery)', array() === ( $script[5] ?? null ) );
check( 'in the footer, deferred', ( $script[4]['in_footer'] ?? false ) === true && ( $script[4]['strategy'] ?? '' ) === 'defer' );
check( 'labels passed before the script', 1 === count( $GLOBALS['inline'] ) && 'before' === $GLOBALS['inline'][0][2] && str_contains( $GLOBALS['inline'][0][1], '"note":"Note %d"' ) );

$GLOBALS['post'] = new WP_Post( $classic );
check( 'a classic post with footnotes loads it', 2 === count( run_enqueue() ) );

$GLOBALS['post'] = new WP_Post( '<p>No notes here.</p>' );
check( 'a post without footnotes loads nothing', array() === run_enqueue() );

$GLOBALS['post']     = new WP_Post( $block );
$GLOBALS['singular'] = false;
check( 'archives and the home page load nothing', array() === run_enqueue() );
$GLOBALS['singular'] = true;

$GLOBALS['options'][ $P::OPT ] = 0;
check( 'switched off loads nothing', array() === run_enqueue() );
$GLOBALS['options'][ $P::OPT ] = 1;

$GLOBALS['filter'] = false;
check( 'the filter can turn it off for a post', array() === run_enqueue() );
$GLOBALS['filter'] = true;

$GLOBALS['post'] = null;
check( 'no post, nothing loaded', array() === run_enqueue() );

echo "\nSaved, shown and cleaned up\n";
$main      = (string) file_get_contents( $plugin . '/docxtopost.php' );
$settings  = (string) file_get_contents( $plugin . '/admin/settings-page.php' );
$uninstall = (string) file_get_contents( $plugin . '/uninstall.php' );
check( 'the class is loaded and started', str_contains( $main, "includes/class-dtpost-footnote-popups.php'" ) && str_contains( $main, 'DTPost_Footnote_Popups::init();' ) );
check( 'on by default on activation', (bool) preg_match( "~'dtpost_footnote_popups'\s*=>\s*1~", $main ) );
check( 'saved from Settings', str_contains( $settings, 'update_option( DTPost_Footnote_Popups::OPT, isset( $_POST[ DTPost_Footnote_Popups::OPT ] ) ? 1 : 0 );' ) );
check( 'a switch in Settings', str_contains( $settings, 'checked( DTPost_Footnote_Popups::enabled() )' ) );
check( 'removed on uninstall', str_contains( $uninstall, "'dtpost_footnote_popups'" ) );

echo "\nThe script and style\n";
$js  = (string) file_get_contents( $plugin . '/assets/footnote-popups.js' );
$css = (string) file_get_contents( $plugin . '/assets/footnote-popups.css' );
check( 'script exists', '' !== $js );
check( 'style exists', '' !== $css );
check( 'finds references in both formats', str_contains( $js, "'sup.fn > a[href^=\"#\"]'" ) );
check( 'drops the classic back link', str_contains( $js, '/^#fnref-\d+$/' ) );
check( 'drops core\'s back link', str_contains( $js, '/-link$/' ) );
check( 'one pop-up when Free and Pro are both active', str_contains( $js, 'window.docxtowpFootnotePopupsReady' ) );
check( 'closes on Escape', str_contains( $js, "e.key === 'Escape'" ) );
check( 'touch: first tap opens, second jumps', str_contains( $js, 'e.preventDefault();' ) && str_contains( $js, 'current !== link' ) );
check( 'no jQuery in the script', ! str_contains( $js, 'jQuery' ) );
check( 'style hides the closed pop-up', str_contains( $css, '.docxtowp-fn-popup[hidden]' ) );
check( 'no motion for reduced-motion users', str_contains( $css, 'prefers-reduced-motion: no-preference' ) );

$node = trim( (string) shell_exec( PHP_OS_FAMILY === 'Windows' ? 'where node 2>NUL' : 'command -v node 2>/dev/null' ) );
if ( '' === $node ) {
	echo "  skip script syntax: node is not on PATH\n";
} else {
	exec( 'node --check ' . escapeshellarg( $plugin . '/assets/footnote-popups.js' ) . ' 2>&1', $out, $code );
	check( 'script parses (node --check)', 0 === $code, implode( "\n", $out ) );
}

echo "\n{$pass} passed, {$fail} failed\n";
exit( $fail ? 1 : 0 );
