<?php
/**
 * Images linked by web address, saved to the Media Library (1.5.12).
 *
 *     php tests/test-linked-images.php
 *
 * The real Word and Markdown parsers, with the web and the Media Library
 * stubbed. The downloader's own rules are in test-image-fetch.php.
 */

define( 'ABSPATH', __DIR__ . '/' );

// ── Stubs ───────────────────────────────────────────────────────────────────
$GLOBALS['can_manage']     = true;
$GLOBALS['terms']          = array(
	(object) array( 'term_id' => 3, 'name' => 'Travel', 'slug' => 'travel' ),
	(object) array( 'term_id' => 4, 'name' => 'Food &amp; Drink', 'slug' => 'food-drink' ),
);
$GLOBALS['inserted_terms'] = array();
$GLOBALS['inserted_post']  = null;
$GLOBALS['taxonomies']     = array( 'post' => array( 'category', 'post_tag' ), 'page' => array() );

function __( string $t, string $d = '' ): string { return $t; }
function _n( string $s, string $p, int $n, string $d = '' ): string { return 1 === $n ? $s : $p; }
function esc_url( string $u ): string { return $u; }
function esc_attr( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function wp_strip_all_tags( string $t ): string { return trim( strip_tags( $t ) ); }
function wp_specialchars_decode( string $t, int $q = ENT_NOQUOTES ): string { return htmlspecialchars_decode( $t, $q ); }
function wp_kses_post( string $html ): string { return $html; }
function wp_generate_password( int $n = 12 ): string { return str_repeat( 'x', $n ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( (string) $t ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $t ) ), '-' ); }
function absint( $v ) { return abs( (int) $v ); }
function get_current_user_id() { return 1; }
function get_post_types( $args = array(), $output = 'names' ) { return array( 'post' => 'post', 'page' => 'page' ); }
function is_object_in_taxonomy( $type, $tax ) { return in_array( $tax, $GLOBALS['taxonomies'][ $type ] ?? array(), true ); }
function wp_insert_post( array $arr, bool $wp_error = false ) { $GLOBALS['inserted_post'] = $arr; return 7; }
function wp_set_object_terms( ...$a ) {}
function set_post_thumbnail( ...$a ) {}
function get_terms( array $args ) { return $GLOBALS['terms']; }
function get_taxonomy( string $t ) { return (object) array( 'cap' => (object) array( 'manage_terms' => 'manage_categories' ) ); }
function current_user_can( string $cap ): bool { return $GLOBALS['can_manage']; }
function term_exists( $name, $tax ) {
	foreach ( $GLOBALS['terms'] as $term ) {
		if ( 0 === strcasecmp( html_entity_decode( $term->name ), (string) $name ) ) {
			return array( 'term_id' => (string) $term->term_id );
		}
	}
	return null;
}
function wp_insert_term( $name, $tax ) {
	$GLOBALS['inserted_terms'][] = $name;
	return array( 'term_id' => 100 + count( $GLOBALS['inserted_terms'] ) );
}
class WP_Error {
	public function __construct( private string $code = '', private string $message = '' ) {}
	public function get_error_code(): string { return $this->code; }
	public function get_error_message(): string { return $this->message; }
}
function is_wp_error( mixed $t ): bool { return $t instanceof WP_Error; }

// Image upload is not under test, and the documents here have no pictures.

$inc = dirname( __DIR__ ) . '/includes/';
require $inc . 'class-dtpost-title.php';
require $inc . 'class-dtpost-embeds.php';
require $inc . 'class-dtpost-footnotes.php';
require $inc . 'class-dtpost-details.php';
require $inc . 'class-dtpost-parser.php';
require $inc . 'lib/Parsedown.php';
require $inc . 'class-dtpost-markdown.php';
require $inc . 'class-dtpost-sections.php';
require $inc . 'class-dtpost-faq-schema.php';
require $inc . 'class-dtpost-templates.php';
require $inc . 'class-dtpost-publisher.php';

// ── Harness ─────────────────────────────────────────────────────────────────
$pass = 0;
$fail = 0;
function check( string $label, bool $ok, string $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-70s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	if ( $ok ) {
		$pass++;
		return;
	}
	$fail++;
	if ( '' !== $extra ) {
		echo '      ', str_replace( "\n", "\n      ", $extra ), "\n";
	}
}

const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

/**
 * @param array<int, string|array{0:string,1:string}> $paras A string is a body
 *     paragraph. An array is [style, text].
 * @param array{title?:string,keywords?:string}|null $core docProps/core.xml.
 */
function docx( array $paras, ?array $core = null ): string {
	$body = '';
	foreach ( $paras as $p ) {
		if ( is_array( $p ) ) {
			$body .= '<w:p><w:pPr><w:pStyle w:val="' . $p[0] . '"/></w:pPr><w:r><w:t>' . htmlspecialchars( $p[1], ENT_QUOTES ) . '</w:t></w:r></w:p>';
		} else {
			$body .= '<w:p><w:r><w:t xml:space="preserve">' . htmlspecialchars( $p, ENT_QUOTES ) . '</w:t></w:r></w:p>';
		}
	}

	$path = tempnam( sys_get_temp_dir(), 'dtp-d' ) . '.docx';
	$zip  = new ZipArchive();
	$zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	$zip->addFromString( '[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>' );
	$zip->addFromString( 'word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="' . W . '"><w:body>' . $body . '</w:body></w:document>' );
	if ( null !== $core ) {
		$zip->addFromString(
			'docProps/core.xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/">'
			. ( isset( $core['title'] ) ? '<dc:title>' . htmlspecialchars( $core['title'], ENT_QUOTES ) . '</dc:title>' : '' )
			. ( isset( $core['keywords'] ) ? '<cp:keywords>' . htmlspecialchars( $core['keywords'], ENT_QUOTES ) . '</cp:keywords>' : '' )
			. '</cp:coreProperties>'
		);
	}
	$zip->close();
	return $path;
}

$GLOBALS['opts'] = array();
function get_option( string $k, $d = false ) { return $GLOBALS['opts'][ $k ] ?? $d; }

// ── Linked images: more stubs ───────────────────────────────────────────────
function wp_get_attachment_url( int $id ) { return $id > 0 ? "https://mysite.test/wp-content/uploads/{$GLOBALS['library'][ $id ]['name']}" : ''; }
function home_url( string $p = '' ): string { return 'https://www.mysite.test' . $p; }
function wp_get_upload_dir(): array { return array( 'baseurl' => 'https://mysite.test/wp-content/uploads' ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function attachment_url_to_postid( $u ) { return 'https://cdn.mysite-files.test/a.png' === $u ? 9 : 0; }
function wp_tempnam( $n = '' ) { $f = tempnam( sys_get_temp_dir(), 'li' ); $GLOBALS['temps'][] = $f; return $f; }
function wp_delete_file( $f ) { @unlink( $f ); }
function wp_handle_upload() {}
function wp_generate_attachment_metadata() {}
function media_handle_upload() {}
function get_post_meta( $id, $k = '', $s = false ) { return $GLOBALS['alts'][ $id ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['alts'][ $id ] = $v; }

$GLOBALS['library'] = $GLOBALS['alts'] = $GLOBALS['temps'] = array();
class No_Optimizer { public function has_activity() { return false; } public function stats() { return array(); } }
class DTPost_Image {
	public function optimizer() { return new No_Optimizer(); }
	public function upload_blob_to_media( string $blob, string $name ): int {
		$id = count( $GLOBALS['library'] ) + 1;
		$GLOBALS['library'][ $id ] = array( 'name' => $id . '-' . $name, 'bytes' => strlen( $blob ) );
		return $id;
	}
}
require $inc . 'class-dtpost-linked-images.php';

$png = static function ( int $w = 2, int $h = 2 ): string {
	$chunk = static fn( string $t, string $d ): string => pack( 'N', strlen( $d ) ) . $t . $d . pack( 'N', crc32( $t . $d ) );
	return "\x89PNG\r\n\x1a\n" . $chunk( 'IHDR', pack( 'NNCCCCC', $w, $h, 8, 2, 0, 0, 0 ) ) . $chunk( 'IDAT', gzcompress( str_repeat( "\0" . str_repeat( "\xff\0\0", $w ), min( $h, 4 ) ) ) ) . $chunk( 'IEND', '' );
};
class Web {
	public array $asked = array();
	public function __construct( private array $pages, private bool $any = false ) {}
	public function image( string $url, string $dest ) {
		$this->asked[] = $url;
		if ( str_contains( $url, 'boom' ) ) { throw new RuntimeException( 'boom' ); }
		$body = $this->pages[ $url ] ?? ( $this->any ? reset( $this->pages ) : null );
		if ( null === $body ) { return new WP_Error( 'x', 'no' ); }
		file_put_contents( $dest, $body );
		return array( 'name' => basename( (string) parse_url( $url, PHP_URL_PATH ) ), 'host' => 'h', 'bytes' => strlen( $body ), 'mime' => 'image/png' );
	}
}
$A   = 'https://example.org/a.png';
$run = static function ( string $html, ?Web &$web = null ) use ( $png, $A ): array {
	$GLOBALS['library'] = $GLOBALS['alts'] = array();
	$web = $web ?? new Web( array( $A => $png(), 'http://example.org/b.jpg?w=1&h=2' => $png(), 'https://example.org/huge.png' => $png( 20000, 20000 ), 'https://example.org/broken.png' => "\x89PNG\r\n\x1a\nxx" ) );
	return ( new DTPost_Linked_Images( $web ) )->run( $html );
};

echo "\nPictures by address\n\n";
$web = null; $r = $run( '<p>Hi <img src="' . $A . '" alt="A &amp; B" srcset="x 1x, y 2x" sizes="9px" width="5"> there</p>', $web );
check( 'saved, the post uses the copy, everything else on the tag kept', '<p>Hi <img src="https://mysite.test/wp-content/uploads/1-a.png" alt="A &amp; B" width="5"> there</p>' === $r['content'], $r['content'] );
check( 'the Media Library item gets the alt text', 'A & B' === $GLOBALS['alts'][1] && array( 1 ) === $r['ids'] && array() === $r['warnings'] );
$web = null; $r = $run( "<img src='$A'><img src=\"$A\"><img src=\"//example.org/a.png\">", $web );
check( 'the same address three ways is downloaded once', 1 === count( $web->asked ) && 3 === substr_count( $r['content'], '1-a.png' ), $r['content'] );
$web = null; $r = $run( '<img src="http://example.org/b.jpg?w=1&amp;h=2">', $web );
check( 'http, and an address with & in it', array( 'http://example.org/b.jpg?w=1&h=2' ) === $web->asked && 1 === count( $r['ids'] ) );
$web = null; $r = $run( $own = '<img src="https://mysite.test/wp-content/uploads/x.png"><img src="https://cdn.mysite-files.test/a.png"><img src="/x.png"><img alt="">', $web );
check( 'pictures already on this site, or its CDN, are left alone', array() === $web->asked && $own === $r['content'] );

echo "\nAn address on its own line\n\n";
$web = null; $r = $run( "<p>$A</p>", $web );
check( 'plain text', '<p><img src="https://mysite.test/wp-content/uploads/1-a.png" alt=""></p>' === $r['content'], $r['content'] );
$web = null; $r = $run( "<p class=\"x\"><a href=\"$A\">$A</a></p>", $web );
check( 'linked by the editor', str_contains( $r['content'], '<img' ) && ! str_contains( $r['content'], '<a ' ), $r['content'] );
$web = null; $r = $run( $keep = "<p>See $A for more</p><p><a href=\"$A\">the chart</a></p><li>$A</li><p>https://example.org/page</p>", $web );
check( 'in a sentence, behind other words, or not an image: stays a link', $keep === $r['content'] && array() === $web->asked, $r['content'] );
$web = null; $r = $run( '<p>https://example.org/gone.png</p>', $web );
check( 'one that is not there stays the line it was, with a notice', '<p>https://example.org/gone.png</p>' === $r['content'] && 1 === count( $r['warnings'] ), $r['content'] );
$web = null; $r = $run( '<p>https://www.mysite.test/x.png</p>', $web );
check( 'one of this site\'s own becomes the picture without a download', str_contains( $r['content'], '<img src="https://www.mysite.test/x.png"' ) && array() === $web->asked );

echo "\nWhen it cannot be saved\n\n";
$web = null; $r = $run( $bad = '<img src="https://example.org/gone.png?token=secret"><img src="https://example.org/broken.png"><img src="https://example.org/huge.png"><img src="https://example.org/boom.png">', $web );
check( 'missing, damaged, 400 megapixels, an exception: all keep their address', $bad === $r['content'] && array() === $GLOBALS['library'], $r['content'] );
check( 'one notice, naming them without what follows "?"', 1 === count( $r['warnings'] ) && str_contains( $r['warnings'][0], '4 linked images' ) && str_contains( $r['warnings'][0], 'gone.png' ) && ! str_contains( $r['warnings'][0], 'secret' ), implode( "\n", $r['warnings'] ) );
$many = implode( '', array_map( static fn( int $i ): string => "<img src=\"https://example.org/$i.png\">", range( 1, 33 ) ) );
$web  = new Web( array( 'x' => $png() ), true ); $r = $run( $many, $web );
check( 'thirty per document, the rest named as left', 30 === count( $web->asked ) && 30 === count( $r['ids'] ) && str_contains( $r['warnings'][0], '3 linked images were not downloaded' ), implode( '', $r['warnings'] ) );
check( 'no temporary file is left behind', array() === array_filter( $GLOBALS['temps'], 'is_file' ) );
$GLOBALS['opts']['dtpost_download_images'] = 0;
check( 'switched off: nothing changes', $many === DTPost_Linked_Images::apply( $many )['content'] );
unset( $GLOBALS['opts']['dtpost_download_images'] );
check( 'nothing to look for: no work', array() === DTPost_Linked_Images::apply( '<p>Text</p>' )['ids'] );

echo "\nThrough the real parsers\n\n";
$md  = ( new DTPost_Markdown() )->parse( "# T\n\n![Alt]($A)\n\n$A\n\nText with $A inside.\n", 'x.md' );
$web = null; $r = $run( $md['content'], $web );
check( 'Markdown: a picture, and an address on its own line', 2 === substr_count( $r['content'], '<img' ) && 1 === count( $web->asked ) && str_contains( $r['content'], 'inside.' ), $r['content'] );

/** A Word file whose pictures are links: rel id => address. */
function linked_docx( string $body, array $rels ): string {
	$file = docx( array( 'x' ) );
	$xml  = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
	foreach ( $rels as $id => $target ) {
		$xml .= '<Relationship Id="' . $id . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . htmlspecialchars( $target ) . '" TargetMode="External"/>';
	}
	$zip = new ZipArchive(); $zip->open( $file ); $zip->addFromString( 'word/_rels/document.xml.rels', $xml . '</Relationships>' ); $zip->addFromString( 'word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="' . W . '"><w:body>' . $body . '</w:body></w:document>' ); $zip->close();
	return $file;
}
$ns  = 'xmlns:w="' . W . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:v="urn:schemas-microsoft-com:vml"';
$pic = static fn( string $id ): string => '<w:p ' . $ns . '><w:r><w:drawing><wp:inline><wp:docPr id="1" name="p" descr="A chart"/><a:graphic><a:graphicData><a:blip r:link="' . $id . '"/></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
$vml = '<w:p ' . $ns . '><w:r><w:pict><v:shape><v:imagedata r:id="rId3"/></v:shape></w:pict></w:r></w:p>';
$f   = linked_docx( $pic( 'rId1' ) . $pic( 'rId2' ) . $vml . '<w:p><w:r><w:t>Text.</w:t></w:r></w:p>', array( 'rId1' => $A, 'rId2' => 'file:///C:/Users/me/x.png', 'rId3' => 'http://example.org/b.jpg?w=1&h=2' ) );
$GLOBALS['opts']['dwp_extract_images'] = 1;
$doc = ( new DTPost_Parser() )->parse( $f, 'x.docx' ); unlink( $f );
$web = null; $r = $run( $doc['content'], $web );
check( 'Word: linked pictures, new and old kind, are read and saved', array( $A, 'http://example.org/b.jpg?w=1&h=2' ) === $web->asked && 2 === substr_count( $r['content'], '<img' ), $r['content'] );
check( 'Word: with their description', str_contains( $r['content'], 'alt="A chart"' ) );
check( 'Word: a file on the author\'s computer is left out', ! str_contains( $r['content'], 'file:' ) && str_contains( $r['content'], 'Text.' ) );

printf( "\n  %d passed, %d failed.\n", $pass, $fail );
exit( 0 === $fail ? 0 : 1 );
