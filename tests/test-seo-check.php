<?php
/**
 * The Import SEO check: ten SEO basics, one point each (1.5.3).
 *
 *     php tests/test-seo-check.php
 *
 * Ported from DocxToWP Pro's tests/test-seo-check.php: the same thresholds are
 * used by Pro and by the SEO checker on docxtowp.com, so a change here is a
 * change there too. The last section covers what only Free says.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['opts'] = array();
function __( string $t, string $d = '' ): string { return $t; }
function _n( string $s, string $p, int $n, string $d = '' ): string { return 1 === $n ? $s : $p; }
function esc_html( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_html_e( string $t, string $d = '' ): void { echo esc_html( $t ); }
function esc_url( string $u ): string { return $u; }
function wp_strip_all_tags( string $t ): string { return trim( strip_tags( $t ) ); }
function wp_parse_url( string $u, int $c = -1 ) { return parse_url( $u, $c ); }
function home_url( string $p = '' ): string { return 'https://www.example.com' . $p; }
function get_option( string $k, $d = false ) { return $GLOBALS['opts'][ $k ] ?? $d; }

require dirname( __DIR__ ) . '/includes/class-dtpost-seo-plugins.php';
require dirname( __DIR__ ) . '/includes/class-dtpost-seo-check.php';

$pass = 0;
$fail = 0;
function check( string $label, bool $ok, string $extra = '' ): void {
	global $pass, $fail;
	printf( "  %-70s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	$ok ? $pass++ : $fail++;
	if ( ! $ok && '' !== $extra ) {
		echo '      ', $extra, "\n";
	}
}

/** @return array<string, bool> id => pass */
function passes( array $in ): array {
	$out = array();
	foreach ( DTPost_SEO_Check::run( $in )['checks'] as $c ) {
		$out[ $c['id'] ] = $c['pass'];
	}
	return $out;
}

$body  = '<p>Garden lead prompts help you sort new enquiries quickly.</p>' . str_repeat( '<p>' . str_repeat( 'word ', 50 ) . '</p>', 6 );
$good  = array(
	'title'           => 'Garden Lead Prompts',
	'seo_title'       => 'Garden Lead Prompts: 20 Ways to Sort New Enquiries',
	'seo_description' => str_repeat( 'a', 140 ),
	'keyphrase'       => 'Garden lead prompts',
	'slug'            => 'garden-lead-prompts',
	'content'         => '<h2>Why</h2>' . $body . '<p><img src="x.jpg" alt="A trowel"></p><p><a href="/pricing/">Pricing</a></p>',
);

echo "\nA post that does everything\n\n";
$r = DTPost_SEO_Check::run( $good );
check( '10 out of 10', 10 === $r['score'] && 10 === $r['total'], json_encode( passes( $good ) ) );

echo "\nEach rule\n\n";
check( 'SEO title too short', ! passes( array( 'seo_title' => 'Short' ) + $good )['seo_title'] );
check( 'SEO title too long', ! passes( array( 'seo_title' => str_repeat( 'x', 61 ) ) + $good )['seo_title'] );
check( 'no SEO title: the post title is used', ! passes( array( 'seo_title' => '' ) + $good )['seo_title'] );
check( 'meta description 119 fails, 160 passes', ! passes( array( 'seo_description' => str_repeat( 'a', 119 ) ) + $good )['meta'] && passes( array( 'seo_description' => str_repeat( 'a', 160 ) ) + $good )['meta'] );
check( 'slug of 6 words fails', ! passes( array( 'slug' => 'one-two-three-four-five-six' ) + $good )['slug'] );
check( 'empty slug fails', ! passes( array( 'slug' => '' ) + $good )['slug'] );
check( 'keyphrase missing from the SEO title', ! passes( array( 'seo_title' => 'Twenty Ways to Sort the New Enquiries You Get' ) + $good )['kw_title'] );
check( 'no keyphrase: both keyphrase checks fail', ! passes( array( 'keyphrase' => '' ) + $good )['kw_title'] && ! passes( array( 'keyphrase' => '' ) + $good )['kw_intro'] );
check( 'keyphrase only in the meta description still counts as introduction', passes( array( 'content' => '<h2>A</h2><p>Nothing here.</p>' . $body, 'seo_description' => 'All about garden lead prompts, ' . str_repeat( 'a', 100 ) ) + $good )['kw_intro'] );
check( 'fewer than 300 words', ! passes( array( 'content' => '<h2>A</h2><p>Garden lead prompts are short.</p>' ) + $good )['length'] );
check( 'no H2', ! passes( array( 'content' => str_replace( '<h2>Why</h2>', '', $good['content'] ) ) + $good )['headings'] );
check( 'H2 then H4 is a skipped level', ! passes( array( 'content' => '<h4>Deep</h4>' . $good['content'] ) + $good )['headings'] );
check( 'an image without alt text', ! passes( array( 'content' => $good['content'] . '<img src="y.jpg" alt="">' ) + $good )['alt'] );
check( 'no images at all passes', passes( array( 'content' => str_replace( '<img src="x.jpg" alt="A trowel">', '', $good['content'] ) ) + $good )['alt'] );
check( 'a link to another site is not internal', ! passes( array( 'content' => str_replace( '/pricing/', 'https://other.org/', $good['content'] ) ) + $good )['internal_link'] );
check( 'a full link to this site, with or without www, is internal', passes( array( 'content' => str_replace( '/pricing/', 'https://example.com/pricing/', $good['content'] ) ) + $good )['internal_link'] );
check( 'a #fragment or mailto is not', ! passes( array( 'content' => str_replace( '/pricing/', '#top', $good['content'] ) . '<a href="mailto:a@b.c">m</a>' ) + $good )['internal_link'] );
check( 'noindex fails', ! passes( array( 'noindex' => true ) + $good )['indexable'] );
$GLOBALS['opts']['blog_public'] = '0';
check( '"Discourage search engines" fails', ! passes( $good )['indexable'] );
$GLOBALS['opts']['blog_public'] = '1';

echo "\nWhat only Free says\n\n";
/** @return array<string, string> id => hint */
function hints( array $in ): array {
	$out = array();
	foreach ( DTPost_SEO_Check::run( $in )['checks'] as $c ) {
		$out[ $c['id'] ] = $c['hint'];
	}
	return $out;
}
// Free has no SEO fields: a preview has the title, slug and content only.
$free = array( 'title' => $good['title'], 'slug' => $good['slug'], 'content' => $good['content'] );
$h    = hints( $free );
check( 'no SEO plugin: the meta hint says one adds it', str_contains( $h['meta'], 'An SEO plugin such as Yoast SEO, Rank Math or AIOSEO' ), $h['meta'] );
check( 'no SEO plugin: the keyphrase hint says the same', str_contains( $h['kw_title'], 'An SEO plugin' ) && $h['kw_title'] === $h['kw_intro'], $h['kw_title'] );
check( 'every check still runs: 10 results', 10 === DTPost_SEO_Check::run( $free )['total'] );

$render = static function ( array $in, string $url ): string {
	ob_start();
	DTPost_SEO_Check::render( DTPost_SEO_Check::run( $in ), false, $url );
	return (string) ob_get_clean();
};
check( 'a failed meta check shows the Pro line', str_contains( $render( $free, 'https://docxtowp.com/?x' ), 'DocxToWP Pro reads' ) );
check( 'no Pro line without a link', ! str_contains( $render( $free, '' ), 'DocxToWP Pro reads' ) );
check( 'no Pro line when those checks pass', ! str_contains( $render( $good, 'https://docxtowp.com/?x' ), 'DocxToWP Pro reads' ) );
check( 'the live refresh is not animated', ! str_contains( $render( $good, '' ), 'is-animated' ) );

ob_start();
DTPost_SEO_Check::render( DTPost_SEO_Check::run( $free ), false, '', static function (): void { echo '<p class="footer-x">AI</p>'; } );
$with_footer = (string) ob_get_clean();
check( 'a footer prints inside the card, after the checks', str_contains( $with_footer, 'footer-x' ) && strpos( $with_footer, 'footer-x' ) > strpos( $with_footer, '</ul>' ) && str_ends_with( rtrim( $with_footer ), '</div>' ) );
$preview_src = (string) file_get_contents( dirname( __DIR__ ) . '/admin/preview-page.php' );
check( 'success screen: the AI card sits in the check card', str_contains( $preview_src, 'class="dtpost-check__ai-wrap"' ) && str_contains( $preview_src, "dtpost_pro_url( 'seo-check-success' ), \$dtpost_ai_footer )" ) );
check( 'success screen: the AI card shows whenever a check failed', str_contains( $preview_src, "\$dtpost_ai_card = \$dtpost_check && \$dtpost_check['score'] < \$dtpost_check['total'];" ) );
check( 'success screen: no second Pro card beside it', str_contains( $preview_src, '<?php if ( ! $dtpost_ai_card ) :' ) );

define( 'WPSEO_VERSION', '26.0' );
$h = hints( $free );
check( 'with Yoast: the hint says to set it in the editor', str_contains( $h['meta'], 'Set it in Yoast SEO in the editor.' ), $h['meta'] );

printf( "\n  %d passed, %d failed.\n", $pass, $fail );
exit( 0 === $fail ? 0 : 1 );
