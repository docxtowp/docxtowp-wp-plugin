<?php
/**
 * Picture and table captions (1.5.6).
 *
 *   php tests/test-captions.php
 *
 * The case this exists for: a historian's articles, full of figures captioned
 * with Word's References → Insert Caption. Every caption arrived as a loose
 * paragraph under its picture, and turning hundreds of those into an Image
 * block with a caption by hand is the work the import is meant to save.
 *
 * Also covered, because each one silently loses words or attaches a caption
 * to the wrong thing:
 *   - the figure number held in a simple field (w:fldSimple) is kept;
 *   - a caption in a translated style ("Beschriftung") is found by name;
 *   - ordinary text under a picture is never turned into its caption.
 *
 * @package DocxToPost
 */

define( 'ABSPATH', true );
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
	function esc_url( $s ) { return (string) $s; }
	function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
	function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
	function __( $s, $d = null ) { return $s; }
	function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
	function attachment_url_to_postid( $u ) { return 0; }
	function get_bloginfo( $k = '' ) { return '6.9'; }
	function serialize_block_attributes( $a ) { return json_encode( $a, JSON_UNESCAPED_SLASHES ); }
}

require_once __DIR__ . '/../includes/class-dtpost-parser.php';
require_once __DIR__ . '/../includes/class-dtpost-blocks.php';

$parser = new DTPost_Parser();
$ref    = new ReflectionClass( $parser );

$to_html = $ref->getMethod( 'xml_to_html' );
$to_html->setAccessible( true );

$rids = $ref->getProperty( 'image_rids' );
$rids->setAccessible( true );
$rids->setValue( $parser, [ 'rId5' => 'image1.png' ] );

$caption_map = $ref->getMethod( 'build_caption_style_map' );
$caption_map->setAccessible( true );
$caption_styles = $ref->getProperty( 'caption_styles' );
$caption_styles->setAccessible( true );

$pass = 0;
$fail = 0;

function check( string $label, bool $ok, string $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-58s %s%s\n", $label, $ok ? 'ok' : 'FAIL', $extra ? '  ' . $extra : '' );
	$ok ? $pass++ : $fail++;
}

function doc( string $body ): string {
	return '<?xml version="1.0"?>'
		. '<w:document '
		. 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
		. 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
		. 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
		. 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
		. '<w:body>' . $body . '</w:body></w:document>';
}

function para( string $text, string $style = '' ): string {
	$ppr = '' === $style ? '' : '<w:pPr><w:pStyle w:val="' . $style . '"/></w:pPr>';
	return '<w:p>' . $ppr . '<w:r><w:t xml:space="preserve">' . $text . '</w:t></w:r></w:p>';
}

function picture(): string {
	return '<w:p><w:r><w:drawing><wp:inline><wp:docPr id="1" name="Picture 1" descr="A map"/>'
		. '<a:graphic><a:graphicData><a:blip r:embed="rId5"/></a:graphicData></a:graphic>'
		. '</wp:inline></w:drawing></w:r></w:p>';
}

function table(): string {
	return '<w:tbl><w:tr><w:tc>' . para( 'Year' ) . '</w:tc><w:tc>' . para( 'Event' ) . '</w:tc></w:tr></w:tbl>';
}

/** Insert Caption as Word writes it: style, label, the number in a simple field, text. */
function word_caption( string $label, string $number, string $text, string $style = 'Caption' ): string {
	return '<w:p><w:pPr><w:pStyle w:val="' . $style . '"/></w:pPr>'
		. '<w:r><w:t xml:space="preserve">' . $label . ' </w:t></w:r>'
		. '<w:fldSimple w:instr=" SEQ ' . $label . ' \* ARABIC "><w:r><w:t>' . $number . '</w:t></w:r></w:fldSimple>'
		. '<w:r><w:t xml:space="preserve">: ' . $text . '</w:t></w:r></w:p>';
}

function html_of( string $body ): string {
	global $to_html, $parser;
	return (string) $to_html->invoke( $parser, doc( $body ), [] );
}

echo "\nParser\n";

$out = html_of( picture() . word_caption( 'Figure', '1', 'The parish in 1850' ) );
check( 'caption below a picture joins it', 1 === substr_count( $out, '<figure>' ) && str_contains( $out, '<figcaption>Figure 1: The parish in 1850</figcaption>' ), $out );
check( '  and is not also left as a paragraph', ! str_contains( $out, '<p>Figure' ) );

$out = html_of( word_caption( 'Table', '2', 'Population by decade' ) . table() );
check( 'caption above a table joins it', (bool) preg_match( '#<figure><table>.*</table><figcaption>Table 2: Population by decade</figcaption></figure>#s', $out ), $out );

$out = html_of( table() . word_caption( 'Table', '3', 'Below the table' ) );
check( 'caption below a table joins it', str_contains( $out, '</table><figcaption>Table 3: Below the table</figcaption></figure>' ), $out );

$out = html_of( picture() . para( 'The next paragraph of the article.' ) );
check( 'plain text under a picture stays a paragraph', ! str_contains( $out, '<figcaption>' ) && str_contains( $out, '<p>The next paragraph of the article.</p>' ), $out );

$out = html_of( picture() . para( 'Something in between.' ) . word_caption( 'Figure', '4', 'Too far away' ) );
check( 'caption not next to the picture stays a paragraph', ! str_contains( $out, '<figure>' ) && str_contains( $out, 'Figure 4: Too far away' ), $out );

$out = html_of( picture() . '<w:p/>' . word_caption( 'Figure', '5', 'After an empty line' ) );
check( 'an empty paragraph between does not break it', str_contains( $out, '<figcaption>Figure 5: After an empty line</figcaption>' ), $out );

$no_style = '<w:p><w:r><w:t xml:space="preserve">Figure </w:t></w:r>'
	. '<w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> SEQ Figure \* ARABIC </w:instrText></w:r>'
	. '<w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>6</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r>'
	. '<w:r><w:t xml:space="preserve">: A complex field, no style</w:t></w:r></w:p>';
$out = html_of( picture() . $no_style );
check( 'SEQ field alone marks a caption (complex field)', str_contains( $out, '<figcaption>Figure 6: A complex field, no style</figcaption>' ), $out );

$styles = '<?xml version="1.0"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
	. '<w:style w:type="paragraph" w:styleId="Beschriftung"><w:name w:val="caption"/></w:style>'
	. '<w:style w:type="paragraph" w:styleId="Bildunterschrift"><w:name w:val="Bildunterschrift"/><w:basedOn w:val="Beschriftung"/></w:style>'
	. '</w:styles>';
$caption_styles->setValue( $parser, $caption_map->invoke( $parser, $styles ) );

$out = html_of( picture() . para( 'Abbildung: Karte', 'Beschriftung' ) );
check( 'translated Caption style found by its name', str_contains( $out, '<figcaption>Abbildung: Karte</figcaption>' ), $out );

$out = html_of( picture() . para( 'Eigene Unterschrift', 'Bildunterschrift' ) );
check( 'custom style based on Caption is a caption', str_contains( $out, '<figcaption>Eigene Unterschrift</figcaption>' ), $out );

echo "\nBlocks\n";

$blocks = DTPost_Blocks::serialize( '<figure><img src="https://example.test/a.png" alt="A map"><figcaption>Figure 1: <em>The</em> parish</figcaption></figure>' );
check( 'figure with picture is an Image block', str_contains( $blocks, '<!-- wp:image' ) && 1 === substr_count( $blocks, '<!-- wp:' ), $blocks );
check( '  with the caption, formatting kept', str_contains( $blocks, '<figcaption class="wp-element-caption">Figure 1: <em>The</em> parish</figcaption></figure>' ), $blocks );

$blocks = DTPost_Blocks::serialize( '<figure><table><tr><td>1850</td></tr></table><figcaption>Table 2: Population</figcaption></figure>' );
check( 'figure with table is a Table block with its caption', str_contains( $blocks, '<!-- wp:table' ) && str_contains( $blocks, '</table><figcaption class="wp-element-caption">Table 2: Population</figcaption></figure>' ), $blocks );

$blocks = DTPost_Blocks::serialize( '<figure><figcaption>Figure 9: picture failed to upload</figcaption></figure>' );
check( 'caption of a lost picture is kept as a paragraph', str_contains( $blocks, '<!-- wp:paragraph' ) && str_contains( $blocks, 'Figure 9: picture failed to upload' ), $blocks );

$blocks = DTPost_Blocks::serialize( '<p><img src="https://example.test/b.png" alt=""></p>' );
check( 'picture without a caption unchanged', ! str_contains( $blocks, 'figcaption' ) && str_contains( $blocks, '<!-- wp:image' ), $blocks );

printf( "\n%d passed, %d failed\n", $pass, $fail );
exit( $fail ? 1 : 0 );
