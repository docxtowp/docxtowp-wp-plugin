<?php
/**
 * Post templates and the Block preview (1.5.11).
 *
 *     php tests/test-templates-preview.php
 *
 * Checks the template list and its validation, that publishing saves a chosen
 * template and ignores an unknown one, that the preview's markup is what
 * publishing saves, how footnotes are shown in it, and that both screens and
 * the AJAX handlers are wired up.
 */

define( 'ABSPATH', __DIR__ . '/' );

// ── Stubs ───────────────────────────────────────────────────────────────────
$GLOBALS['options']   = array( 'dtpost_content_format' => 'auto' );
$GLOBALS['blocks_on'] = array( 'post' => true, 'page' => true, 'book' => false );
$GLOBALS['inserted']  = null;
$GLOBALS['templates'] = array(
	'post' => array( 'templates/full.php' => 'Full width', 'wide' => '', 'default' => 'Default template' ),
	'page' => array( 'elementor_canvas' => 'Elementor Canvas' ),
);

class WP_Error {}
class WP_Post {}
class WP_Block_Editor_Context {}
class Fake_Theme {
	public function get_page_templates( $post, $type ) { return $GLOBALS['templates'][ $type ] ?? array(); }
}
function wp_get_theme() { return new Fake_Theme(); }
function get_block_editor_settings( $s, $c ) { echo 'stray output'; return $s + array( 'styles' => array() ); }
function get_block_editor_server_block_settings() { return array( 'core/paragraph' => array() ); }
function wp_theme_has_theme_json() { return true; }
function dtpost_use_block_format( string $t ): bool { return $GLOBALS['blocks_on'][ $t ] ?? false; }
function get_option( $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function get_post_types( ...$a ) { return array( 'post' => 'post', 'page' => 'page', 'book' => 'book' ); }
function post_type_supports( ...$a ) { return true; }
function wp_kses_post( $h ) { return $h; }
function wp_strip_all_tags( $h ) { return strip_tags( $h ); }
function wp_slash( $v ) { return is_string( $v ) ? addslashes( $v ) : $v; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
function serialize_block_attributes( $a ) { return json_encode( $a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); }
function registered_meta_key_exists( ...$a ) { return true; }
function wp_generate_uuid4() { static $n = 0; return 'note-' . ( ++$n ); }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( (string) $t ); }
function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', (string) $t ) ); }
function absint( $v ) { return abs( (int) $v ); }
function get_current_user_id() { return 1; }
function is_object_in_taxonomy( ...$a ) { return false; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function wp_insert_post( $arr, $err = false ) { $GLOBALS['inserted'] = $arr; return 12; }
function apply_filters( $t, $v, ...$a ) { return $v; }
function add_action( ...$a ) { return true; }
function add_filter( ...$a ) { return true; }
function has_blocks( $c ) { return str_contains( (string) $c, '<!-- wp:' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $t ) { return (string) $t; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function __( $t, $d = null ) { return $t; }
class WP_Block_Type_Registry {
	public static function get_instance() { return new self(); }
	public function is_registered( $n ) { return true; }
	public function get_registered( $n ) { return (object) array(); }
}

$plugin = dirname( __DIR__ );
foreach ( array( 'details', 'embeds', 'footnotes', 'blocks', 'sections', 'faq-schema', 'templates', 'publisher', 'block-preview' ) as $c ) {
	require_once $plugin . "/includes/class-dtpost-{$c}.php";
}
$T = 'DTPost_Templates';
$P = 'DTPost_Block_Preview';

// ── Harness ─────────────────────────────────────────────────────────────────
$pass = 0;
$fail = 0;
function check( string $name, bool $ok, $detail = '' ): void {
	global $pass, $fail;
	if ( $ok ) {
		$pass++;
		echo "  ok   {$name}\n";
	} else {
		$fail++;
		echo "  FAIL {$name}\n       " . var_export( $detail, true ) . "\n";
	}
}

echo "Template list\n";
check( 'the theme\'s templates, without Default', array( 'templates/full.php', 'wide' ) === array_keys( $T::for_type( 'post' ) ), $T::for_type( 'post' ) );
check( 'one without a name shows its file', 'wide' === $T::for_type( 'post' )['wide'] );
check( 'a type with none has an empty list', array() === $T::for_type( 'book' ) );
$map = $T::map( array( 'post', 'page', 'book' ) );
check( 'the map leaves out types with none', array( 'post', 'page' ) === array_keys( $map ), $map );
check( 'and keeps the order as pairs', array( 'templates/full.php', 'Full width' ) === $map['post'][0], $map );

echo "\nValidation\n";
check( 'a real template passes', 'templates/full.php' === $T::valid( 'templates/full.php', 'post' ) );
check( 'another type\'s template does not', '' === $T::valid( 'elementor_canvas', 'post' ) );
check( 'an unknown one does not', '' === $T::valid( '../../wp-config.php', 'post' ) );
check( 'default and empty mean no choice', '' === $T::valid( 'default', 'post' ) && '' === $T::valid( '', 'post' ) );
check( 'an array does not', '' === $T::valid( array( 'wide' ), 'post' ) );

echo "\nPublishing\n";
$html = '<h2>Start</h2><p>Some text<sup class="fn-ref"><a id="fnref-1" href="#fn-1">1</a></sup>.</p><ul><li>One</li></ul><ol class="footnotes"><li id="fn-1">The <em>note</em>. <a href="#fnref-1">back</a></li></ol>';
$make = static function ( string $type, string $template ) use ( $html ): array {
	( new DTPost_Publisher() )->publish( array( 'post_type' => $type, 'title' => 'T', 'content' => $html, 'template' => $template ) );
	return $GLOBALS['inserted'];
};
check( 'a chosen template is saved with the post', 'templates/full.php' === ( $make( 'post', 'templates/full.php' )['meta_input']['_wp_page_template'] ?? '' ), $GLOBALS['inserted'] );
check( 'an unknown one is left out', ! isset( $make( 'post', 'gone.php' )['meta_input']['_wp_page_template'] ) );
check( 'and never sent as page_template, which can fail the save', ! isset( $GLOBALS['inserted']['page_template'] ) );
check( 'Default adds nothing', ! isset( $make( 'post', '' )['meta_input']['_wp_page_template'] ) );

echo "\nBlock preview\n";
$saved   = $make( 'post', '' );
$preview = $P::markup( $html, 'post' );
check( 'footnotes are saved as core\'s block and meta', str_contains( $saved['post_content'], '<!-- wp:footnotes /-->' ) && isset( $saved['meta_input']['footnotes'] ), $saved );
check( 'and previewed as a numbered list', ! str_contains( $preview, 'wp:footnotes' ) && str_contains( $preview, 'The <em>note</em>.' ) && str_contains( $preview, '{"ordered":true}' ), $preview );
$plain = '<h2>Start</h2><p>Text.</p>';
( new DTPost_Publisher() )->publish( array( 'post_type' => 'post', 'title' => 'T', 'content' => $plain ) );
check( 'without footnotes it is exactly what is saved', $P::markup( $plain, 'post' ) === $GLOBALS['inserted']['post_content'], $P::markup( $plain, 'post' ) );
check( 'a classic type stays HTML', ! has_blocks( $make( 'book', '' )['post_content'] ) );
check( 'and gets no tab', array( 'post', 'page' ) === $P::types( array( 'post', 'page', 'book' ) ), $P::types( array( 'post', 'page', 'book' ) ) );

ob_start();
$first = $P::response( $plain, 'post', true );
$stray = ob_get_clean();
check( 'the first answer carries the editor settings', isset( $first['settings']['styles'], $first['definitions'] ), $first );
check( 'and stray output does not reach it', '' === $stray, $stray );
check( 'later answers carry only the content', array( 'content' ) === array_keys( $P::response( $plain, 'post', false ) ) );

echo "\nWiring\n";
$main   = file_get_contents( $plugin . '/docxtopost.php' );
$screen = file_get_contents( $plugin . '/admin/preview-page.php' );
$js     = file_get_contents( $plugin . '/assets/admin-v2.js' );
$tab    = file_get_contents( $plugin . '/assets/block-preview.js' );
check( 'the AJAX action is registered', str_contains( $main, "'wp_ajax_dtpost_block_preview'" ) );
$handler = substr( $main, (int) strpos( $main, 'function dtpost_ajax_block_preview' ), 700 );
check( 'and checks the nonce and the user', str_contains( $handler, 'check_ajax_referer' ) && str_contains( $handler, 'current_user_can_use' ) );
check( 'the picker is on the screen', str_contains( $screen, 'data-dtpost-templates' ) );
check( 'and its choice is sent', str_contains( $js, "fd.append('post_template'" ) && str_contains( $main, "'template' => sanitize_text_field" ) );
foreach ( array( 'data-docxtowp-preview', 'data-preview-tabs', 'data-preview-pane="edit"', 'data-preview-pane="blocks"', 'data-preview-message', 'data-preview-canvas' ) as $hook ) {
	check( "the screen has {$hook}", str_contains( $screen, $hook ) && str_contains( $tab, $hook ) );
}
check( 'publishing uses the Text tab when that is open', str_contains( $js, 'visual.isHidden()' ) );

echo "\n{$pass} passed, {$fail} failed\n";
exit( $fail ? 1 : 0 );
