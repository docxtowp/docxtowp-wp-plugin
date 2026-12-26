<?php
/**
 * The SEO check reads the fields of whichever SEO plugin is active (1.5.13).
 *
 *     php tests/test-seo-plugins.php
 *
 * AIOSEO is a stand-in here. The key names are the ones DocxToWP Pro 1.6.14
 * was tested with on a real site.
 */

namespace AIOSEO\Plugin\Common\Models {
	#[\AllowDynamicProperties]
	class Post {
		public static array $row  = array();
		public static bool $throw = false;
		public static function getPost( $id ) {
			if ( self::$throw ) {
				throw new \RuntimeException( 'table missing' );
			}
			$row = new self();
			foreach ( self::$row as $k => $v ) {
				$row->$k = $v;
			}
			return $row;
		}
	}
}

namespace {

use AIOSEO\Plugin\Common\Models\Post as Row;

define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['meta'] = array();
class WP_Post {
	public $ID = 1;
	public $post_name    = 'compost-at-home';
	public $post_content = '<p>Text.</p>';
}
function __( string $t, string $d = '' ): string { return $t; }
function _n( string $s, string $p, int $n, string $d = '' ): string { return 1 === $n ? $s : $p; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['meta'][ $key ] ?? ''; }
function get_the_title( $post ) { return 'Post title'; }
function get_option( string $k, $d = false ) { return $d; }
function home_url( string $p = '' ): string { return 'https://www.example.com' . $p; }
function wp_strip_all_tags( string $t ): string { return trim( strip_tags( $t ) ); }
function wp_parse_url( string $u, int $c = -1 ) { return parse_url( $u, $c ); }
function wp_json_encode( $v ) { return json_encode( $v ); }

require dirname( __DIR__ ) . '/includes/class-dtpost-seo-plugins.php';
require dirname( __DIR__ ) . '/includes/class-dtpost-seo-check.php';

$pass = 0;
$fail = 0;
function check( string $label, bool $ok, mixed $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-70s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	$ok ? $pass++ : $fail++;
	if ( ! $ok ) {
		echo '      ', json_encode( $extra ), "\n";
	}
}
/** @return array<string, array{pass:bool,hint:string}> */
function scored(): array {
	return array_column( DTPost_SEO_Check::for_post( new WP_Post() )['checks'], null, 'id' );
}

$T = 'Compost at home: a simple guide for beginners';
$D = str_repeat( 'Compost at home needs little. ', 5 );
$K = 'compost at home';
$D = trim( $D );
function filled( array $c ): bool { return $c['seo_title']['pass'] && $c['meta']['pass'] && $c['kw_title']['pass'] && $c['kw_intro']['pass']; }

echo "None active\n";
$c = scored();
check( 'the hint names plugins that add a meta description', str_contains( $c['meta']['hint'], 'An SEO plugin such as' ), $c['meta'] );
$GLOBALS['meta'] = array( 'rank_math_title' => $T, 'rank_math_description' => $D, 'rank_math_focus_keyword' => $K );
check( 'what Rank Math left is still read, as before', filled( scored() ), scored() );
$GLOBALS['meta']['rank_math_robots'] = array( 'noindex', 'nofollow' );
check( "Rank Math's noindex is seen: it is stored as a list", ! scored()['indexable']['pass'] );

echo "\nSEOPress\n";
define( 'SEOPRESS_VERSION', '10.5.2' );
check( 'named', 'SEOPress' === DTPost_SEO_Plugins::label() );
$GLOBALS['meta'] = array( 'rank_math_title' => $T, 'rank_math_description' => $D );
check( 'an inactive plugin\'s values are not used', ! scored()['meta']['pass'] );
check( 'the hint names the active plugin', str_contains( scored()['meta']['hint'], 'Set it in SEOPress' ), scored()['meta'] );
$GLOBALS['meta'] = array( '_seopress_titles_title' => $T, '_seopress_titles_desc' => $D, '_seopress_analysis_target_kw' => $K );
check( 'its fields score', filled( scored() ), scored() );
check( 'indexable', scored()['indexable']['pass'] );
$GLOBALS['meta']['_seopress_robots_index'] = 'yes';
check( 'noindex', ! scored()['indexable']['pass'] );

echo "\nSiteSEO\n";
define( 'SITESEO_VERSION', '1.4.3' );
$GLOBALS['meta'] = array( '_siteseo_titles_title' => $T, '_siteseo_titles_desc' => $D, '_siteseo_analysis_target_kw' => $K );
check( 'its fields score', filled( scored() ), scored() );

echo "\nSureRank\n";
define( 'SURERANK_VERSION', '1.11.4' );
$GLOBALS['meta'] = array( 'surerank_settings_general' => array( 'page_title' => $T, 'page_description' => $D, 'focus_keyword' => $K ) );
check( 'its fields score', filled( scored() ), scored() );
$GLOBALS['meta']['surerank_settings_general'] = 'broken';
check( 'a broken entry reads as empty', '' === implode( '', DTPost_SEO_Plugins::values( 1 ) ) );

echo "\nAIOSEO\n";
if ( true ) { // In a condition, so it does not exist until here.
	function aioseo() { return null; }
}
$GLOBALS['meta'] = array();
Row::$row = array( 'title' => $T, 'description' => $D, 'keyphrases' => null, 'focus_keyword' => $K, 'robots_default' => true, 'robots_noindex' => true );
check( 'version 5: its fields score', filled( scored() ), scored() );
check( 'noindex ignored while the post uses the site default', scored()['indexable']['pass'] );
Row::$row['robots_default'] = false;
check( 'noindex', ! scored()['indexable']['pass'] );
Row::$row = array( 'title' => $T, 'description' => $D, 'keyphrases' => '{"focus":{"keyphrase":"' . $K . '"}}' );
check( 'version 4: the keyphrase from JSON', filled( scored() ), scored() );
Row::$row['keyphrases'] = json_decode( Row::$row['keyphrases'] );
check( 'version 4: the keyphrase already decoded', filled( scored() ), scored() );
Row::$row['title'] = '#post_title #separator_sa #site_title';
check( 'its variables count as the post title', str_contains( scored()['seo_title']['hint'], '10 ' ), scored()['seo_title'] );
Row::$throw = true;
check( 'AIOSEO failing does not stop the check', 10 === count( scored() ) );

printf( "\n%d passed, %d failed\n", $pass, $fail );
exit( $fail ? 1 : 0 );

}
