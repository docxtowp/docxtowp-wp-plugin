<?php
/**
 * FAQ schema (1.5.10).
 *
 *     php tests/test-faq-schema.php
 *
 * Checks which headings start an FAQ section, each way a question can be
 * written, where the section ends, what an answer keeps, the JSON printed in
 * the page head, and every reason nothing is printed. Also that the setting is
 * saved, removed on uninstall and shown in Settings, and that the publisher
 * marks imported posts.
 */

define( 'ABSPATH', __DIR__ . '/' );

// ── Stubs ───────────────────────────────────────────────────────────────────
$GLOBALS['options']   = array();
$GLOBALS['singular']  = true;
$GLOBALS['queried']   = null;
$GLOBALS['meta']      = array();
$GLOBALS['filter']    = true;
$GLOBALS['protected'] = false;

class WP_Post {
	public $ID           = 7;
	public $post_content = '';
	public function __construct( string $content, int $id = 7 ) {
		$this->post_content = $content;
		$this->ID           = $id;
	}
}
function add_action( ...$a ) { return true; }
function get_option( string $k, $d = false ) { return array_key_exists( $k, $GLOBALS['options'] ) ? $GLOBALS['options'][ $k ] : $d; }
function is_singular() { return $GLOBALS['singular']; }
function get_queried_object() { return $GLOBALS['queried']; }
function post_password_required( $post = null ) { return $GLOBALS['protected']; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function apply_filters( $tag, $value, ...$args ) { return 'dtpost_faq_schema' === $tag ? $GLOBALS['filter'] : $value; }
function wp_json_encode( $d, $flags = 0 ) { return json_encode( $d, $flags ); }

$plugin = dirname( __DIR__ );
require_once $plugin . '/includes/class-dtpost-faq-schema.php';
$F = 'DTPost_Faq_Schema';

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
function questions( array $pairs ): array { return array_column( $pairs, 'question' ); }
function show( $v ): string { return var_export( $v, true ); }

// ── Which headings start the section ────────────────────────────────────────
echo "Headings\n";
foreach ( array( 'FAQ', 'FAQs', 'faqs:', 'F.A.Q.', 'Frequently Asked Questions', 'Frequently asked questions (FAQs)', 'Questions and answers', 'Q&amp;A', 'Q &amp; A', 'Common questions', 'FAQs about pricing', 'Frequently asked questions for agencies' ) as $h ) {
	check( "\"{$h}\" starts an FAQ section", $F::is_faq_heading( $h ) );
}
foreach ( array( 'FAQ schema explained', 'Why FAQs matter', 'Questions', 'Answers', 'Our frequently asked questions page', 'Q4 results' ) as $h ) {
	check( "\"{$h}\" does not", ! $F::is_faq_heading( $h ) );
}

// ── Questions as headings ───────────────────────────────────────────────────
echo "\nQuestions as smaller headings\n";
$doc = '<h2>Intro</h2><p>Some text.</p>
<h2>Frequently asked questions</h2>
<p>Quick answers to common questions.</p>
<h3>Is it free?</h3><p>Yes, the plugin is <strong>free</strong>.</p>
<h3>Does it work with Elementor?</h3><p>Yes.</p><ul><li>Containers</li><li>Widgets</li></ul>
<h2>Next steps</h2><p>Not part of the FAQ.</p>';
$pairs = $F::extract( $doc );
check( 'two questions found', 2 === count( $pairs ), show( $pairs ) );
check( 'questions are the heading text', array( 'Is it free?', 'Does it work with Elementor?' ) === questions( $pairs ), show( questions( $pairs ) ) );
check( 'intro text before the first question is not an answer', ! str_contains( show( $pairs ), 'Quick answers' ) );
check( 'answer keeps bold', '<p>Yes, the plugin is <strong>free</strong>.</p>' === ( $pairs[0]['answer'] ?? '' ), $pairs[0]['answer'] ?? '' );
check( 'answer runs over several blocks, list included', '<p>Yes.</p><ul><li>Containers</li><li>Widgets</li></ul>' === ( $pairs[1]['answer'] ?? '' ), $pairs[1]['answer'] ?? '' );
check( 'the next Heading 2 ends the section', ! str_contains( show( $pairs ), 'Not part of the FAQ' ) );

echo "\nH3 FAQ heading with H4 questions\n";
$pairs = $F::extract( '<h2>Pricing</h2><h3>FAQs</h3><h4>Can I cancel?</h4><p>Any time.</p><h3>Plans</h3><p>Three plans.</p>' );
check( 'one question', array( 'Can I cancel?' ) === questions( $pairs ), show( $pairs ) );
check( 'an H3 of the same level ends it', ! str_contains( show( $pairs ), 'Three plans' ) );

// ── Questions as bold paragraphs ────────────────────────────────────────────
echo "\nQuestions as bold paragraphs\n";
$pairs = $F::extract( '<h2>FAQ</h2><p><strong>How long does it take?</strong></p><p>About a minute.</p><p><b>Is my data safe?</b></p><p>It never leaves your server.</p><p><strong>Note:</strong> this is still the answer.</p>' );
check( 'two bold questions', array( 'How long does it take?', 'Is my data safe?' ) === questions( $pairs ), show( questions( $pairs ) ) );
check( 'a bold lead-in without "?" stays in the answer', str_contains( $pairs[1]['answer'] ?? '', 'this is still the answer' ), $pairs[1]['answer'] ?? '' );
check( 'a partly bold question is not a question', array() === questions( $F::extract( '<h2>FAQ</h2><p>Is it <strong>free</strong>?</p><p>Yes.</p>' ) ) );

// ── Q: and A: ───────────────────────────────────────────────────────────────
echo "\nQ: and A: lines\n";
$pairs = $F::extract( '<h2>Questions and answers</h2><p>Q: Can I import Markdown?</p><p>A: Yes, .md files work.</p><p>Question: Google Docs?</p><p><strong>A:</strong> Paste the link.</p>' );
check( 'Q: lines are questions, without the Q:', array( 'Can I import Markdown?', 'Google Docs?' ) === questions( $pairs ), show( questions( $pairs ) ) );
check( 'A: is dropped from the answer', '<p>Yes, .md files work.</p>' === ( $pairs[0]['answer'] ?? '' ), $pairs[0]['answer'] ?? '' );
check( 'a bold A: is dropped with its empty tag', '<p>Paste the link.</p>' === ( $pairs[1]['answer'] ?? '' ), $pairs[1]['answer'] ?? '' );

// ── Details blocks ──────────────────────────────────────────────────────────
echo "\nDetails blocks\n";
$pairs = $F::extract( '<!-- wp:heading --><h2 class="wp-block-heading">FAQs</h2><!-- /wp:heading --><!-- wp:details --><details class="wp-block-details"><summary>Does it keep images?</summary><!-- wp:paragraph --><p>Yes, in the Media Library.</p><!-- /wp:paragraph --></details><!-- /wp:details -->' );
check( 'summary is the question', array( 'Does it keep images?' ) === questions( $pairs ), show( $pairs ) );
check( 'the rest is the answer', '<p>Yes, in the Media Library.</p>' === ( $pairs[0]['answer'] ?? '' ), $pairs[0]['answer'] ?? '' );

// ── Block markup, sections, footnotes ───────────────────────────────────────
echo "\nBlock markup and section groups\n";
$blocks = '<!-- wp:group {"tagName":"section"} --><section class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">FAQ</h2><!-- /wp:heading -->'
	. '<!-- wp:group {"tagName":"section"} --><section class="wp-block-group"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Is there a free version?</h3><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>Yes<sup data-fn="a1" class="fn"><a href="#a1" id="a1-link">1</a></sup>, on WordPress.org.</p><!-- /wp:paragraph --></section><!-- /wp:group --></section><!-- /wp:group -->';
$pairs = $F::extract( $blocks );
check( 'found inside nested section groups', array( 'Is there a free version?' ) === questions( $pairs ), show( $pairs ) );
check( 'footnote numbers are left out', '<p>Yes, on WordPress.org.</p>' === ( $pairs[0]['answer'] ?? '' ), $pairs[0]['answer'] ?? '' );

// ── What an answer keeps ────────────────────────────────────────────────────
echo "\nAnswers\n";
$pairs = $F::extract( '<h2>FAQ</h2><h3>Where?</h3><p class="x" style="color:red">See <a href="https://example.com/docs" target="_blank" rel="noopener" onclick="x()">the docs</a> and <span>this</span>.</p><figure class="wp-block-image"><img src="a.jpg"></figure><table><tr><td>Cell</td></tr></table>' );
$a = $pairs[0]['answer'] ?? '';
check( 'link keeps only its address', str_contains( $a, '<a href="https://example.com/docs">the docs</a>' ), $a );
check( 'paragraph attributes are removed', str_contains( $a, '<p>See ' ), $a );
check( 'span tags go, their text stays', str_contains( $a, 'and this.' ) && ! str_contains( $a, '<span' ), $a );
check( 'pictures are left out', ! str_contains( $a, 'img' ), $a );
check( 'a table keeps its text', str_contains( $a, 'Cell' ) && ! str_contains( $a, '<td' ), $a );
check( 'a javascript: link loses its address', str_contains( $F::extract( '<h2>FAQ</h2><h3>Q?</h3><p><a href="javascript:alert(1)">x</a></p>' )[0]['answer'] ?? '', '<a>x</a>' ) );
check( 'a question with no answer is dropped', array( 'Two?' ) === questions( $F::extract( '<h2>FAQ</h2><h3>One?</h3><h3>Two?</h3><p>Answer.</p>' ) ) );

// ── No FAQ section ──────────────────────────────────────────────────────────
echo "\nNo FAQ section\n";
check( 'empty HTML', array() === $F::extract( '' ) );
check( 'no headings', array() === $F::extract( '<p>Just text?</p>' ) );
check( 'headings but no FAQ heading', array() === $F::extract( '<h2>About</h2><h3>Is it free?</h3><p>Yes.</p>' ) );
check( 'an FAQ heading with nothing under it', array() === $F::extract( '<h2>FAQ</h2><h2>Next</h2>' ) );
check( 'only the first FAQ section is read', array( 'A?' ) === questions( $F::extract( '<h2>FAQ</h2><h3>A?</h3><p>1</p><h2>More</h2><h2>FAQs</h2><h3>B?</h3><p>2</p>' ) ) );
check( 'no more than 50 questions', 50 === count( $F::extract( '<h2>FAQ</h2>' . str_repeat( '<h3>Q?</h3><p>A.</p>', 60 ) ) ) );
check( 'accented text survives', array( '¿Es gratis?' ) === questions( $F::extract( '<h2>FAQ</h2><h3>¿Es gratis?</h3><p>Sí.</p>' ) ) );

// ── Import mark ─────────────────────────────────────────────────────────────
echo "\nImport mark\n";
check( 'counts the questions', 2 === $F::count_for_import( $doc ) );
check( '0 without an FAQ section', 0 === $F::count_for_import( '<h2>About</h2><p>x</p>' ) );
$GLOBALS['options'][ $F::OPT ] = 0;
check( '0 when the setting is off', 0 === $F::count_for_import( $doc ) );
unset( $GLOBALS['options'][ $F::OPT ] );
check( 'on by default', $F::enabled() );

// ── Page output ─────────────────────────────────────────────────────────────
echo "\nPage output\n";
$GLOBALS['queried']      = new WP_Post( $doc );
$GLOBALS['meta'][7]      = array( $F::META => 2 );
$json                    = $F::schema_json();
$data                    = json_decode( $json, true );
check( 'prints JSON for a marked post', is_array( $data ), $json );
check( 'type FAQPage with schema.org context', 'FAQPage' === ( $data['@type'] ?? '' ) && 'https://schema.org' === ( $data['@context'] ?? '' ) );
check( 'one Question per pair', 2 === count( $data['mainEntity'] ?? array() ) && 'Question' === ( $data['mainEntity'][0]['@type'] ?? '' ) );
check( 'question name and answer text', 'Is it free?' === ( $data['mainEntity'][0]['name'] ?? '' ) && 'Answer' === ( $data['mainEntity'][0]['acceptedAnswer']['@type'] ?? '' ) && str_contains( $data['mainEntity'][0]['acceptedAnswer']['text'] ?? '', 'free' ) );
check( 'no raw < in the JSON, so it cannot close the script tag', ! str_contains( $json, '<' ), $json );
check( 'follows the post as it is now, not as imported', 1 === count( json_decode( ( function () use ( $F ) {
	$GLOBALS['queried'] = new WP_Post( '<h2>FAQ</h2><h3>Only one now?</h3><p>Yes.</p>' );
	return $F::schema_json();
} )(), true )['mainEntity'] ?? array() ) );
$GLOBALS['queried'] = new WP_Post( $doc );

$GLOBALS['meta'][7] = array( $F::OTHER_META => 3 );
check( 'a post marked by DocxToWP Pro prints too', '' !== $F::schema_json() );
$GLOBALS['meta'][7] = array( $F::META => 2 );

$none = array(
	'an unmarked post (written by hand)' => static function () { $GLOBALS['meta'][7] = array(); },
	'the setting off'                    => static function () { $GLOBALS['options']['dtpost_faq_schema'] = 0; },
	'an archive page'                    => static function () { $GLOBALS['singular'] = false; },
	'a password-protected post'          => static function () { $GLOBALS['protected'] = true; },
	'the filter returns false'           => static function () { $GLOBALS['filter'] = false; },
	'not a post'                         => static function () { $GLOBALS['queried'] = (object) array( 'term_id' => 3 ); },
	'a Yoast FAQ block in the post'      => static function () { $GLOBALS['queried'] = new WP_Post( $GLOBALS['doc'] . '<!-- wp:yoast/faq-block {"questions":[]} --><div></div><!-- /wp:yoast/faq-block -->' ); },
	'a Rank Math FAQ block'              => static function () { $GLOBALS['queried'] = new WP_Post( $GLOBALS['doc'] . '<!-- wp:rank-math/faq-block --><div></div><!-- /wp:rank-math/faq-block -->' ); },
	'an AIOSEO FAQ block'                => static function () { $GLOBALS['queried'] = new WP_Post( $GLOBALS['doc'] . '<!-- wp:aioseo/faq --><div></div><!-- /wp:aioseo/faq -->' ); },
	'FAQPage markup already in the post' => static function () { $GLOBALS['queried'] = new WP_Post( $GLOBALS['doc'] . '<script type="application/ld+json">{"@type":"FAQPage"}</script>' ); },
	'Rank Math FAQ schema in its meta'   => static function () { $GLOBALS['meta'][7]['rank_math_schema_FAQPage'] = 'a:1:{}'; },
	'the FAQ section was removed since'  => static function () { $GLOBALS['queried'] = new WP_Post( '<h2>About</h2><p>No FAQ now.</p>' ); },
);
$GLOBALS['doc'] = $doc;
foreach ( $none as $why => $setup ) {
	$GLOBALS['options']   = array();
	$GLOBALS['singular']  = true;
	$GLOBALS['protected'] = false;
	$GLOBALS['filter']    = true;
	$GLOBALS['queried']   = new WP_Post( $doc );
	$GLOBALS['meta'][7]   = array( $F::META => 2 );
	$setup();
	check( "nothing printed for {$why}", '' === $F::schema_json() );
}

$GLOBALS['options']   = array();
$GLOBALS['singular']  = true;
$GLOBALS['protected'] = false;
$GLOBALS['filter']    = true;
$GLOBALS['queried']   = new WP_Post( $doc );
$GLOBALS['meta'][7]   = array( $F::META => 2 );
ob_start();
$F::print_schema();
$out = ob_get_clean();
check( 'print_schema writes one ld+json script', 1 === substr_count( $out, '<script type="application/ld+json"' ), $out );
ob_start();
$F::print_schema();
check( 'and only once per page (a site with both plugins)', '' === ob_get_clean() );

// ── Wiring ──────────────────────────────────────────────────────────────────
echo "\nWiring\n";
$main      = file_get_contents( $plugin . '/docxtopost.php' );
$publisher = file_get_contents( $plugin . '/includes/class-dtpost-publisher.php' );
$settings  = file_get_contents( $plugin . '/admin/settings-page.php' );
$uninstall = file_get_contents( $plugin . '/uninstall.php' );
check( 'main file loads the class', str_contains( $main, "includes/class-dtpost-faq-schema.php'" ) );
check( 'main file hooks it', str_contains( $main, 'DTPost_Faq_Schema::init();' ) );
check( 'on by default for new installs', (bool) preg_match( "/'dtpost_faq_schema'\s*=>\s*1/", $main ) );
check( 'publisher marks imported posts', str_contains( $publisher, 'DTPost_Faq_Schema::count_for_import( $content )' ) && str_contains( $publisher, '$meta[ DTPost_Faq_Schema::META ]' ) );
check( 'the mark goes in with the save (meta_input)', str_contains( $publisher, "\$post_arr['meta_input'] = \$meta;" ) );
check( 'Settings saves the switch', str_contains( $settings, 'update_option( DTPost_Faq_Schema::OPT' ) );
check( 'Settings shows the switch', str_contains( $settings, "esc_html_e( 'FAQ schema', 'docxtowp' )" ) );
check( 'uninstall removes the setting', str_contains( $uninstall, "'dtpost_faq_schema'," ) );
check( 'uninstall removes the mark', str_contains( $uninstall, "'_dtpost_faq'" ) );

echo "\n{$pass} passed, {$fail} failed.\n";
exit( $fail ? 1 : 0 );
