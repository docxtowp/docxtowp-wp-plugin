<?php
/**
 * A picture on its own in a heading style is a picture, not an empty heading.
 *
 *     php tests/test-image-headings.php
 *
 * Each case is written twice, once in Heading 2 and once as body text, and the
 * two must come out identical as HTML and as blocks. A heading with words, a footnote
 * or a link has to stay the heading it was.
 *
 * @package DocxToPost
 */

define( 'ABSPATH', __DIR__ . '/' );

function __( string $t, string $d = '' ): string { return $t; }
function esc_url( string $u ): string { return $u; }
function esc_attr( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function wp_strip_all_tags( string $t ): string { return trim( strip_tags( $t ) ); }
function wp_json_encode( $d ) { return json_encode( $d ); }
function get_option( string $k, $d = false ) { return $d; }
function attachment_url_to_postid( string $url ): int { return 7; }
function get_bloginfo( $k = '' ) { return '6.9'; }
function serialize_block_attributes( array $attrs ): string { return json_encode( $attrs, JSON_UNESCAPED_SLASHES ); }

$inc = dirname( __DIR__ ) . '/includes/class-dtpost-';
foreach ( array( 'title', 'details', 'embeds', 'footnotes', 'parser', 'blocks' ) as $c ) {
	require $inc . $c . '.php';
}

$parser = new DTPost_Parser();
$ref    = new ReflectionClass( $parser );
foreach ( array( 'image_rids' => array( 'rId5' => 'a.png', 'rId6' => 'b.png' ), 'heading_styles' => array( 'Heading2' => 2 ) ) as $name => $value ) {
	$p = $ref->getProperty( $name );
	$p->setAccessible( true );
	$p->setValue( $parser, $value );
}
$caps = $ref->getProperty( 'caption_styles' );
$caps->setAccessible( true );
$caps->setValue( $parser, array( 'Caption' => true ) );
$to_html = $ref->getMethod( 'xml_to_html' );
$to_html->setAccessible( true );
$align = $ref->getMethod( 'finalise_alignment' );
$align->setAccessible( true );

$pass = 0;
$fail = 0;
function check( string $label, bool $ok, string $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-66s %s%s\n", $label, $ok ? 'ok' : 'FAIL', $extra && ! $ok ? "\n" . $extra : '' );
	$ok ? $pass++ : $fail++;
}

/** One paragraph between two others, as finished HTML. */
function html( string $inner, string $style, string $ppr = '', string $after = '' ): string {
	global $parser, $to_html, $align;
	$pr   = ( '' !== $style ? '<w:pStyle w:val="' . $style . '"/>' : '' ) . $ppr;
	$body = '<w:p><w:r><w:t>Before</w:t></w:r></w:p><w:p><w:pPr>' . $pr . '</w:pPr>' . $inner . '</w:p>' . $after . '<w:p><w:r><w:t>After</w:t></w:r></w:p>';
	$xml  = '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
		. 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" '
		. 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
		. 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><w:body>' . $body . '</w:body></w:document>';
	$html = $to_html->invoke( $parser, $xml, array( 'rId9' => 'https://example.com/' ) );
	$html = (string) preg_replace( '/data-docx-img="([^"]+)"/', 'src="https://site.test/$1"', $html );
	return $align->invoke( $parser, $html );
}

function blocks( string $html ): string {
	return DTPost_Blocks::serialize( $html );
}

$img  = '<w:r><w:drawing><wp:inline><wp:docPr id="1" name="Pic" descr="A red dot"/><a:blip r:embed="rId5"/></wp:inline></w:drawing></w:r>';
$img2 = str_replace( 'rId5', 'rId6', $img );
$text = static fn( string $t, string $rpr = '' ): string => '<w:r>' . ( $rpr ? '<w:rPr>' . $rpr . '</w:rPr>' : '' ) . '<w:t xml:space="preserve">' . $t . '</w:t></w:r>';
$cap  = '<w:p><w:pPr><w:pStyle w:val="Caption"/></w:pPr>' . $text( 'Figure 1: A dot' ) . '</w:p>';

echo "Same as a normal picture paragraph\n";
$same = array(
	'a picture alone'                  => array( $img ),
	'two pictures'                     => array( $img . $img2 ),
	'with spaces'                      => array( $text( '  ' ) . $img . $text( ' ' ) ),
	'with a no-break space'            => array( $text( "\u{00A0}" ) . $img ),
	'with a bold no-break space'       => array( $img . $text( "\u{00A0}", '<w:b/>' ) ),
	'with a zero-width space'          => array( $img . $text( "\u{200B}" ) ),
	'with a tab'                       => array( '<w:r><w:tab/></w:r>' . $img ),
	'centred'                          => array( $img, '<w:jc w:val="center"/>' ),
	'with a caption under it'          => array( $img, '', $cap ),
);
foreach ( $same as $label => $case ) {
	$h = html( $case[0], 'Heading2', $case[1] ?? '', $case[2] ?? '' );
	$p = html( $case[0], '', $case[1] ?? '', $case[2] ?? '' );
	check( "$label: HTML", $h === $p, "$h\n$p" );
	check( "$label: no heading left", 1 !== preg_match( '/<h[1-6]|wp-block-heading|"level"/', $h . blocks( $h ) ) );
	check( "$label: blocks", blocks( $h ) === blocks( $p ) && str_contains( blocks( $h ), '<!-- wp:image' ) );
}
// A numbered heading: still a picture, never a list item.
check( 'numbered heading: not a list item', ! str_contains( html( $img, 'Heading2', '<w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr>' ), '<li' ) );

echo "\nStill a heading, with nothing lost\n";
$note = '<w:r><w:footnoteReference w:id="2"/></w:r>';
$link = '<w:hyperlink r:id="rId9">' . $img . '</w:hyperlink>';
$math = '<m:oMath><m:r><m:t>x=1</m:t></m:r></m:oMath>';
$h    = html( $img . $text( 'Words' ), 'Heading2' );
check( 'words and a picture', str_contains( $h, '<h2' ) && str_contains( $h, 'Words' ) && str_contains( $h, 'a.png' ), $h );
$h = html( $img . $note, 'Heading2' );
check( 'a picture and a footnote', str_contains( $h, '<h2' ) && str_contains( $h, 'footnote-2' ) && str_contains( $h, 'a.png' ), $h );
$h = html( $link, 'Heading2' );
check( 'a linked picture', str_contains( $h, '<h2' ) && str_contains( $h, '<a href="https://example.com/"><img' ), $h );
check( 'a linked picture keeps its link as a block', str_contains( blocks( $h ), '<a href="https://example.com/">' ), blocks( $h ) );
$h = html( $text( 'Area ' ) . $math, 'Heading2' );
check( 'words and an equation: still a heading', str_contains( $h, '<h2' ) && str_contains( $h, 'Area' ), $h );
$h = html( $text( 'Plain' ), 'Heading2' );
check( 'words alone', str_contains( $h, '<h2' ) && str_contains( $h, 'Plain</h2>' ), $h );

printf( "\n  %d passed, %d failed.\n", $pass, $fail );
exit( $fail ? 1 : 0 );
