<?php
/**
 * Section groups (1.5.7): each heading and its content in a Group block saved
 * as <section>.
 *
 *     php tests/test-sections.php
 *
 * Runs on WordPress's real block parser and serializer (parse_blocks,
 * serialize_block) from the local install the Pro tests use, so the markup is
 * read the way WordPress reads it. Skips, rather than fails, when that
 * install is not there.
 */

define( 'ABSPATH', 'D:/DEV/htdocs/CloudEva/' );
define( 'WPINC', 'wp-includes' );

$wp = ABSPATH . WPINC;
if ( ! is_file( $wp . '/blocks.php' ) || ! is_file( $wp . '/class-wp-block-parser.php' ) ) {
	echo "SKIP: no WordPress at {$wp}, needed for its block parser.\n";
	exit( 0 );
}

// ── Stubs ───────────────────────────────────────────────────────────────────
$GLOBALS['options'] = array();

function apply_filters( $tag, $value, ...$args ) { return $value; }
function add_filter( ...$a ) { return true; }
function add_action( ...$a ) { return true; }
function wp_json_encode( $d, $f = 0, $depth = 512 ) { return json_encode( $d, $f, $depth ); }
function get_option( string $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function _deprecated_function( ...$a ) {}
function _doing_it_wrong( ...$a ) {}
function esc_url( string $u ): string { return $u; }
function esc_attr( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function wp_strip_all_tags( string $t ): string { return trim( strip_tags( $t ) ); }
function attachment_url_to_postid( string $url ): int { return 0; }
function get_bloginfo( $show = '' ) { return '7.2'; }

foreach ( array( 'class-wp-block-parser-block.php', 'class-wp-block-parser-frame.php', 'class-wp-block-parser.php', 'blocks.php' ) as $file ) {
	if ( is_file( $wp . '/' . $file ) ) {
		require_once $wp . '/' . $file;
	}
}

$plugin = dirname( __DIR__ );
require_once $plugin . '/includes/class-dtpost-blocks.php';
require_once $plugin . '/includes/class-dtpost-sections.php';

$S = 'DTPost_Sections';
$B = 'DTPost_Blocks';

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

/** A block in the form DTPost_Blocks writes. */
function blk( string $name, string $inner, array $attrs = array() ): string {
	$json = $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
	return "<!-- wp:{$name}{$json} -->\n{$inner}\n<!-- /wp:{$name} -->\n\n";
}
function h( int $level, string $text ): string {
	return blk( 'heading', "<h{$level} class=\"wp-block-heading\">{$text}</h{$level}>", 2 === $level ? array() : array( 'level' => $level ) );
}
function p( string $text ): string {
	return blk( 'paragraph', "<p>{$text}</p>" );
}

/**
 * The outline of block markup: one string per top-level block, sections
 * written as section[ … ] with what they hold, for readable comparisons.
 */
function outline( string $content ): string {
	$walk = static function ( array $blocks ) use ( &$walk ): array {
		$out = array();
		foreach ( $blocks as $b ) {
			if ( null === $b['blockName'] ) {
				continue;
			}
			$name = str_replace( 'core/', '', $b['blockName'] );
			if ( 'group' === $name ) {
				$out[] = ( $b['attrs']['tagName'] ?? 'div' ) . '[' . implode( ' ', $walk( $b['innerBlocks'] ) ) . ']';
			} elseif ( 'heading' === $name ) {
				$out[] = 'h' . ( $b['attrs']['level'] ?? 2 ) . ':' . trim( strip_tags( $b['innerHTML'] ) );
			} elseif ( 'paragraph' === $name ) {
				$out[] = 'p:' . trim( strip_tags( $b['innerHTML'] ) );
			} else {
				$out[] = $name;
			}
		}
		return $out;
	};
	return implode( ' ', $walk( parse_blocks( $content ) ) );
}

// ── The setting ─────────────────────────────────────────────────────────────
echo "Setting\n";
check( 'off by default', false === $S::enabled() );
$GLOBALS['options'][ $S::OPT ] = 1;
check( 'on when the option is 1', true === $S::enabled() );
$GLOBALS['options'] = array();

// ── Nesting ─────────────────────────────────────────────────────────────────
echo "Nesting\n";
$doc = p( 'Intro' ) . h( 2, 'A' ) . p( 'a' ) . h( 3, 'A1' ) . p( 'a1' ) . h( 2, 'B' ) . p( 'b' );
$got = outline( $S::wrap( $doc ) );
check(
	'intro outside, H3 inside H2, next H2 closes both',
	'p:Intro section[h2:A p:a section[h3:A1 p:a1]] section[h2:B p:b]' === $got,
	$got
);

$doc = h( 2, 'A' ) . h( 4, 'A deep' ) . p( 'x' ) . h( 3, 'A1' ) . p( 'y' );
$got = outline( $S::wrap( $doc ) );
check( 'a skipped level: H3 closes the H4 section', 'section[h2:A section[h4:A deep p:x] section[h3:A1 p:y]]' === $got, $got );

$doc = h( 2, 'A' ) . p( 'a' ) . h( 1, 'Big' ) . p( 'after' );
$got = outline( $S::wrap( $doc ) );
check( 'a Heading 1 closes every section and opens none', 'section[h2:A p:a] h1:Big p:after' === $got, $got );

$doc = h( 6, 'Small' ) . p( 's' ) . h( 5, 'Bigger' ) . p( 'b' );
$got = outline( $S::wrap( $doc ) );
check( 'H5 after H6 closes it', 'section[h6:Small p:s] section[h5:Bigger p:b]' === $got, $got );

// ── Footnotes ───────────────────────────────────────────────────────────────
echo "Footnotes\n";
$doc = h( 2, 'A' ) . p( 'a' ) . h( 3, 'A1' ) . p( 'a1' ) . "<!-- wp:footnotes /-->\n\n";
$got = outline( $S::wrap( $doc ) );
check( 'the Footnotes block stays outside every section', 'section[h2:A p:a section[h3:A1 p:a1]] footnotes' === $got, $got );

$doc = h( 2, 'A' ) . "<!-- wp:footnotes /-->\n\n" . p( 'after notes' );
$got = outline( $S::wrap( $doc ) );
check( 'anything after the footnotes stays outside too', 'section[h2:A] footnotes p:after notes' === $got, $got );

// ── Left unchanged ──────────────────────────────────────────────────────────
echo "Left unchanged\n";
$doc = p( 'one' ) . p( 'two' );
check( 'no headings', $doc === $S::wrap( $doc ) );
check( 'problem() says headings', 'headings' === $S::problem( $doc ) );

$doc = h( 1, 'Only H1' ) . p( 'x' );
check( 'only a Heading 1', $doc === $S::wrap( $doc ) );

$html = '<h2>Classic</h2><p>Not blocks.</p>';
check( 'classic HTML, no blocks', $html === $S::wrap( $html ) );
check( 'problem() says classic', 'classic' === $S::problem( $html ) );

$mixed = h( 2, 'A' ) . "<p>Loose classic HTML</p>\n\n" . p( 'b' );
check( 'loose classic HTML between blocks', $mixed === $S::wrap( $mixed ) );
check( 'problem() says mixed', 'mixed' === $S::problem( $mixed ) );

$once  = $S::wrap( h( 2, 'A' ) . p( 'a' ) );
check( 'has_sections() sees its own output', true === $S::has_sections( $once ) );
check( 'running it twice changes nothing', $once === $S::wrap( $once ) );
check( 'problem() says sections', 'sections' === $S::problem( $once ) );
check( 'empty content', '' === $S::wrap( '' ) );

// ── Markup ──────────────────────────────────────────────────────────────────
echo "Markup\n";
$out    = $S::wrap( h( 2, 'A' ) . p( 'a' ) );
$blocks = array_values( array_filter( parse_blocks( $out ), static fn( $b ) => null !== $b['blockName'] ) );
check( 'one Group block at the top', 1 === count( $blocks ) && 'core/group' === $blocks[0]['blockName'] );
check( 'tagName section, constrained layout', array( 'tagName' => 'section', 'layout' => array( 'type' => 'constrained' ) ) === $blocks[0]['attrs'] );
check(
	'saved like the block editor saves a Group: just the section tag around the inner blocks',
	'<section class="wp-block-group"></section>' === trim( preg_replace( '/>\s+</', '><', $blocks[0]['innerHTML'] ) ),
	$blocks[0]['innerHTML']
);
check( 'inner blocks kept in order', 2 === count( $blocks[0]['innerBlocks'] ) && 'core/heading' === $blocks[0]['innerBlocks'][0]['blockName'] );

// Every block that went in comes out byte for byte, attributes and all.
$image = blk( 'image', '<figure class="wp-block-image size-large"><img src="https://example.test/a.webp" alt="A &amp; B" class="wp-image-12"/><figcaption class="wp-element-caption">Figure 1: <em>chart</em></figcaption></figure>', array( 'id' => 12, 'sizeSlug' => 'large', 'linkDestination' => 'none' ) );
$para  = blk( 'paragraph', '<p class="has-text-align-center">Centred “quotes” &amp; ünïcode</p>', array( 'align' => 'center' ) );
$html  = blk( 'html', '<div data-x="1">raw</div>' );
$embed = "<!-- wp:embed {\"url\":\"https://www.youtube.com/watch?v=abc\",\"type\":\"video\",\"providerNameSlug\":\"youtube\"} -->\n<figure class=\"wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube\"><div class=\"wp-block-embed__wrapper\">\nhttps://www.youtube.com/watch?v=abc\n</div></figure>\n<!-- /wp:embed -->\n\n";
$doc   = h( 2, 'Media' ) . $image . $para . $html . $embed;
$out   = $S::wrap( $doc );
foreach ( array( 'image' => $image, 'paragraph' => $para, 'html' => $html, 'embed' => $embed ) as $name => $block ) {
	check( "{$name} block unchanged inside the section", str_contains( $out, trim( $block ) ), trim( $block ) );
}

// ── Classic HTML ────────────────────────────────────────────────────────────
echo "Classic HTML\n";
$classic = static function ( string $html ): string {
	// The outline of classic HTML: <section> as section[ … ], headings and paragraphs by text.
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<meta http-equiv="Content-Type" content="text/html; charset=utf-8"><body>' . $html . '</body>', LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	$walk = static function ( DOMNode $parent ) use ( &$walk ): array {
		$out = array();
		foreach ( $parent->childNodes as $n ) {
			if ( XML_ELEMENT_NODE !== $n->nodeType ) {
				continue;
			}
			$tag = strtolower( $n->nodeName );
			if ( 'section' === $tag ) {
				$out[] = 'section[' . implode( ' ', $walk( $n ) ) . ']';
			} elseif ( preg_match( '/^h[1-6]$/', $tag ) || 'p' === $tag ) {
				$out[] = ( 'p' === $tag ? 'p' : $tag ) . ':' . trim( $n->textContent );
			} else {
				$out[] = $tag . ( $n->getAttribute( 'class' ) ? '.' . $n->getAttribute( 'class' ) : '' );
			}
		}
		return $out;
	};
	return implode( ' ', $walk( $dom->getElementsByTagName( 'body' )->item( 0 ) ) );
};

$html = '<p>Intro</p><h2>A</h2><p>a</p><h3>A1</h3><p>a1</p><h2>B</h2><p>b</p><table><tr><td>1</td></tr></table><h1>Big</h1><p>after</p><h2>C</h2><p>c</p><ol class="footnotes"><li id="fn-1">Note</li></ol>';
$got  = $classic( $S::wrap_html( $html ) );
check(
	'same outline with plain section tags, footnotes list outside',
	'p:Intro section[h2:A p:a section[h3:A1 p:a1]] section[h2:B p:b table] h1:Big p:after section[h2:C p:c] ol.footnotes' === $got,
	$got
);
$plain = '<p>One</p><p>Two</p>';
check( 'no headings: unchanged', $plain === $S::wrap_html( $plain ) );
$inside = '<table><tr><td><h2>In a cell</h2></td></tr></table><p>x</p>';
check( 'a heading only inside a table: unchanged', $inside === $S::wrap_html( $inside ) );
$done = $S::wrap_html( '<h2>A</h2><p>a</p>' );
check( 'running it twice changes nothing', $done === $S::wrap_html( $done ) );
check( 'text and attributes survive', str_contains( $S::wrap_html( '<h2 class="has-text-align-center">Café “A”</h2><p>ünïcode &amp; <a href="https://example.test/?a=1&amp;b=2">link</a></p>' ), 'ünïcode &amp; <a href="https://example.test/?a=1&amp;b=2">link</a>' ) );
check( 'block markup is not touched by wrap_html()', str_contains( $S::wrap_html( h( 2, 'A' ) . p( 'a' ) ), '<!-- wp:heading -->' ) );

// ── With the real serializer ───────────────────────────────────────────────
echo "From parsed HTML\n";
$parsed = '<p>Before</p><h2>Results</h2><p>Text</p><figure><table><tr><td>1</td></tr></table><figcaption>Table 1: Data</figcaption></figure><h3>Detail</h3><ul><li>x</li></ul><h2>End</h2><p>Bye</p>';
$got    = outline( $S::wrap( $B::serialize( $parsed ) ) );
check( 'serialize() then wrap()', 'p:Before section[h2:Results p:Text table section[h3:Detail list]] section[h2:End p:Bye]' === $got, $got );

// ── Wired into the import ───────────────────────────────────────────────────
echo "Publisher\n";
$src  = (string) file_get_contents( $plugin . '/includes/class-dtpost-publisher.php' );
$ser  = strpos( $src, 'DTPost_Blocks::serialize(' );
$wrap = strpos( $src, 'DTPost_Sections::wrap(' );
$foot = strpos( $src, 'DTPost_Footnotes::block_markup()' );
check( 'wrap() runs after serialize() and before the Footnotes block is added', false !== $ser && false !== $wrap && false !== $foot && $ser < $wrap && $wrap < $foot );
check( 'only when the setting is on', str_contains( $src, 'if ( DTPost_Sections::enabled() )' ) );
check( 'the classic editor gets wrap_html()', str_contains( $src, 'DTPost_Sections::wrap_html( $content )' ) );

echo "\n{$pass} passed, {$fail} failed\n";
exit( $fail ? 1 : 0 );
