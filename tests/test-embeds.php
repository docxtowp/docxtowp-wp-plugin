<?php
/**
 * Video, audio and social links and iframes become WordPress embeds.
 *
 *     php tests/test-embeds.php
 *
 * The cases that matter are the ones where nothing should happen: a link
 * inside a sentence, an unrecognised provider, a URL that merely looks like
 * one. Converting those would silently rewrite an author's text, which is a
 * worse failure than not converting at all.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['options'] = array( 'dtpost_convert_embeds' => 1 );

function __( $t, $d = '' ) { return $t; }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_url( $u ) { return str_replace( array( '"', '<', '>' ), '', (string) $u ); }
function wp_strip_all_tags( $t ) { return trim( strip_tags( (string) $t ) ); }
function wp_json_encode( $d ) { return json_encode( $d ); }
function get_option( $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr__( $t, $d = '' ) { return esc_attr( $t ); }
function apply_filters( $hook, $value ) { return array_key_exists( $hook, $GLOBALS['filters'] ) ? $GLOBALS['filters'][ $hook ] : $value; }
function wp_embed_register_handler( $id, $regex, $callback ) { $GLOBALS['embed_handlers'][ $id ] = array( $regex, $callback ); }
// WordPress's oEmbed list, which knows every provider unless a test says otherwise.
function _wp_oembed_get_object() {
	return new class() {
		public function get_provider( $url, $args = array() ) {
			$host = (string) parse_url( $url, PHP_URL_HOST );
			return in_array( $host, $GLOBALS['unknown_providers'], true ) ? false : 'https://' . $host . '/oembed';
		}
	};
}
$GLOBALS['filters']           = array();
$GLOBALS['embed_handlers']    = array();
$GLOBALS['unknown_providers'] = array();

// WordPress's HTTP API, answering share links from $GLOBALS['redirects'].
$GLOBALS['redirects'] = array();
$GLOBALS['requests']  = array();
function wp_safe_remote_head( $url, $args = array() ) {
	$GLOBALS['requests'][] = array( $url, $args );
	return array( 'headers' => array( 'location' => $GLOBALS['redirects'][ $url ] ?? '' ) );
}
function wp_remote_retrieve_header( $response, $header ) { return $response['headers'][ $header ] ?? ''; }
function is_wp_error( $thing ) { return false; }

require dirname( __DIR__ ) . "/includes/class-dtpost-embeds.php";

$fail = 0; $pass = 0;
function check( string $label, bool $ok, string $detail = '' ): void {
	global $fail, $pass;
	printf( "  %-62s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	if ( $ok ) { $pass++; } else { $fail++; if ( '' !== $detail ) { echo "      $detail\n"; } }
}

/** Did this input become an embed, and for which canonical URL? */
function embedded( string $html ): string {
	$out = DTPost_Embeds::apply( $html );
	if ( ! str_contains( $out, 'wp:embed' ) ) { return ''; }
	return preg_match( '~"url":"([^"]+)"~', $out, $m ) ? stripslashes( $m[1] ) : 'embed-without-url';
}

echo "\nYouTube, in the shapes Word actually produces\n";

check( 'watch?v= link on its own line',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ">https://www.youtube.com/watch?v=dQw4w9WgXcQ</a></p>' ),
	embedded( '<p><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ">https://www.youtube.com/watch?v=dQw4w9WgXcQ</a></p>' ) );

check( 'bare watch?v= with no link',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p>https://www.youtube.com/watch?v=dQw4w9WgXcQ</p>' ) );

check( 'youtu.be short link',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p>https://youtu.be/dQw4w9WgXcQ</p>' ) );

check( 'YouTube Shorts',
	'https://www.youtube.com/watch?v=abc123XYZ_-' === embedded( '<p>https://www.youtube.com/shorts/abc123XYZ_-</p>' ) );

check( 'mobile m.youtube.com',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p>https://m.youtube.com/watch?v=dQw4w9WgXcQ</p>' ) );

check( 'extra query params before v=',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p>https://www.youtube.com/watch?feature=share&v=dQw4w9WgXcQ</p>' ) );

echo "\nVimeo\n";

check( 'vimeo.com/ID',
	'https://vimeo.com/123456789' === embedded( '<p>https://vimeo.com/123456789</p>' ) );

check( 'player.vimeo.com/video/ID',
	'https://vimeo.com/123456789' === embedded( '<p>https://player.vimeo.com/video/123456789</p>' ) );

echo "\nIframes, converted, never kept\n";

$iframe = '<p><iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" width="560" height="315"></iframe></p>';
check( 'YouTube iframe becomes an embed',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( $iframe ) );

check( 'no <iframe> survives in the output',
	! str_contains( DTPost_Embeds::apply( $iframe ), '<iframe' ),
	DTPost_Embeds::apply( $iframe ) );

check( 'nocookie iframe is recognised',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe></p>' ) );

$evil = '<p><iframe src="https://evil.example.com/tracker"></iframe></p>';
check( 'unknown provider iframe is dropped entirely',
	! str_contains( DTPost_Embeds::apply( $evil ), 'evil.example.com' )
	&& ! str_contains( DTPost_Embeds::apply( $evil ), '<iframe' ),
	DTPost_Embeds::apply( $evil ) );

echo "\nWhat must NOT be converted\n";

$sentence = '<p>We explain it in <a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ">this short video</a>, which is worth watching.</p>';
check( 'a link inside a sentence stays a link',
	'' === embedded( $sentence ) && str_contains( DTPost_Embeds::apply( $sentence ), 'this short video' ) );

check( 'link whose text differs from the href is left alone',
	'' === embedded( '<p><a href="https://youtu.be/dQw4w9WgXcQ">Watch the demo</a></p>' ) );

check( 'an unsupported provider stays a link',
	'' === embedded( '<p>https://example.com/video.mp4</p>' ) );

check( 'a plain paragraph is untouched',
	'' === embedded( '<p>Just some ordinary text.</p>' ) );

check( 'a URL with other text in the paragraph is untouched',
	'' === embedded( '<p>Source: https://www.youtube.com/watch?v=dQw4w9WgXcQ</p>' ) );

check( 'a lookalike host is not matched',
	'' === embedded( '<p>https://notyoutube.com/watch?v=dQw4w9WgXcQ</p>' ) );

echo "\nThe setting, and the surrounding document\n";

$GLOBALS['options']['dtpost_convert_embeds'] = 0;
check( 'turned off, nothing is converted',
	'' === embedded( '<p>https://youtu.be/dQw4w9WgXcQ</p>' ) );
$GLOBALS['options']['dtpost_convert_embeds'] = 1;

$doc = '<h2>Heading</h2><p>Intro text.</p><p>https://youtu.be/dQw4w9WgXcQ</p><p>Closing text.</p>';
$out = DTPost_Embeds::apply( $doc );
check( 'the rest of the document is preserved',
	str_contains( $out, '<h2>Heading</h2>' )
	&& str_contains( $out, 'Intro text.' )
	&& str_contains( $out, 'Closing text.' )
	&& str_contains( $out, 'wp:embed' ), $out );

$two = '<p>https://youtu.be/aaaaaaaaaaa</p><p>https://vimeo.com/987654321</p>';
check( 'two videos in one document both convert',
	2 === substr_count( DTPost_Embeds::apply( $two ), 'wp:embed {' ) );

check( 'the block carries the provider slug',
	str_contains( DTPost_Embeds::apply( '<p>https://vimeo.com/123456789</p>' ), 'is-provider-vimeo' ) );

check( 'the URL sits on its own line inside the wrapper',
	(bool) preg_match( '~wp-block-embed__wrapper">\nhttps://vimeo\.com/123456789\n~', DTPost_Embeds::apply( '<p>https://vimeo.com/123456789</p>' ) ) );

echo "\nMore video providers (1.5.9)\n";

check( 'Dailymotion video',
	'https://www.dailymotion.com/video/x8abc12' === embedded( '<p>https://www.dailymotion.com/video/x8abc12</p>' ) );
check( 'dai.ly short link',
	'https://www.dailymotion.com/video/x8abc12' === embedded( '<p>https://dai.ly/x8abc12</p>' ) );
check( 'Dailymotion iframe',
	'https://www.dailymotion.com/video/x8abc12' === embedded( '<p><iframe src="https://www.dailymotion.com/embed/video/x8abc12"></iframe></p>' ) );
check( 'Dailymotion player iframe',
	'https://www.dailymotion.com/video/x8abc12' === embedded( '<p><iframe src="https://geo.dailymotion.com/player.html?video=x8abc12"></iframe></p>' ) );
check( 'Dailymotion is drawn 16:9',
	str_contains( DTPost_Embeds::apply( '<p>https://dai.ly/x8abc12</p>' ), 'wp-embed-aspect-16-9' ) );
check( 'TED talk',
	'https://www.ted.com/talks/some_speaker_the_talk' === embedded( '<p>https://www.ted.com/talks/some_speaker_the_talk</p>' ) );
check( 'TikTok video',
	'https://www.tiktok.com/@someone/video/7234567890123456789' === embedded( '<p>https://www.tiktok.com/@someone/video/7234567890123456789?lang=en</p>' ) );
check( 'TikTok is not forced to 16:9',
	! str_contains( DTPost_Embeds::apply( '<p>https://www.tiktok.com/@someone/video/7234567890123456789</p>' ), 'aspect-16-9' ) );
check( 'YouTube live',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p>https://www.youtube.com/live/dQw4w9WgXcQ</p>' ) );
check( 'YouTube playlist',
	'https://www.youtube.com/playlist?list=PL1234567890abcdef' === embedded( '<p>https://www.youtube.com/playlist?list=PL1234567890abcdef</p>' ) );

echo "\nAudio and podcasts\n";

check( 'Spotify track',
	'https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC' === embedded( '<p>https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC?si=abc</p>' ) );
check( 'Spotify localised album link',
	'https://open.spotify.com/album/1DFixLWuPkv3KT3TnV35m3' === embedded( '<p>https://open.spotify.com/intl-de/album/1DFixLWuPkv3KT3TnV35m3</p>' ) );
check( 'Spotify podcast episode',
	'https://open.spotify.com/episode/512ojhOuo1ktJprKbVcKyQ' === embedded( '<p>https://open.spotify.com/episode/512ojhOuo1ktJprKbVcKyQ</p>' ) );
check( 'Spotify embed iframe',
	'https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M' === embedded( '<p><iframe src="https://open.spotify.com/embed/playlist/37i9dQZF1DXcBWIGoYBM5M?utm_source=generator"></iframe></p>' ) );
check( 'Spotify is a rich embed',
	str_contains( DTPost_Embeds::apply( '<p>https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC</p>' ), 'is-type-rich is-provider-spotify' ) );
check( 'SoundCloud track',
	'https://soundcloud.com/artist-name/track-name' === embedded( '<p>https://soundcloud.com/artist-name/track-name</p>' ) );
check( 'SoundCloud set',
	'https://soundcloud.com/artist-name/sets/album-name' === embedded( '<p>https://soundcloud.com/artist-name/sets/album-name</p>' ) );
check( 'a SoundCloud profile alone stays a link',
	'' === embedded( '<p>https://soundcloud.com/artist-name</p>' ) );
check( 'Mixcloud show',
	'https://www.mixcloud.com/someone/a-mix/' === embedded( '<p>https://www.mixcloud.com/someone/a-mix/</p>' ) );

echo "\nSocial posts WordPress draws\n";

check( 'x.com post becomes the twitter.com form WordPress knows',
	'https://twitter.com/jack/status/20' === embedded( '<p>https://x.com/jack/status/20</p>' ) );
check( 'twitter.com post with tracking',
	'https://twitter.com/WordPress/status/1234567890123456789' === embedded( '<p><a href="https://twitter.com/WordPress/status/1234567890123456789?s=20">https://twitter.com/WordPress/status/1234567890123456789?s=20</a></p>' ) );
check( 'an X profile alone stays a link',
	'' === embedded( '<p>https://x.com/jack</p>' ) );
check( 'Bluesky post',
	'https://bsky.app/profile/someone.bsky.social/post/3kabc123xyz' === embedded( '<p>https://bsky.app/profile/someone.bsky.social/post/3kabc123xyz</p>' ) );
check( 'Reddit thread',
	'https://www.reddit.com/r/Wordpress/comments/abc123/' === embedded( '<p>https://www.reddit.com/r/Wordpress/comments/abc123/some_title/</p>' ) );
check( 'Pinterest pin, country domain',
	'https://www.pinterest.com/pin/123456789012/' === embedded( '<p>https://in.pinterest.com/pin/123456789012/</p>' ) );
check( 'Canva design',
	'https://www.canva.com/design/DAFabc123/xyz789/view' === embedded( '<p>https://www.canva.com/design/DAFabc123/xyz789/view?utm_content=x</p>' ) );

echo "\nSocial posts DocxToWP draws itself\n";

check( 'Instagram post',
	'https://www.instagram.com/p/C1abcDEF234/' === embedded( '<p>https://www.instagram.com/p/C1abcDEF234/?igsh=xyz</p>' ) );
check( 'Instagram reel with the account in the path',
	'https://www.instagram.com/reel/C1abcDEF234/' === embedded( '<p>https://www.instagram.com/someone/reel/C1abcDEF234/</p>' ) );
check( 'Instagram embed iframe',
	'https://www.instagram.com/p/C1abcDEF234/' === embedded( '<p><iframe src="https://www.instagram.com/p/C1abcDEF234/embed"></iframe></p>' ) );
check( 'an Instagram profile alone stays a link',
	'' === embedded( '<p>https://www.instagram.com/someone/</p>' ) );
check( 'Threads post on threads.com',
	'https://www.threads.net/@someone/post/C1abcDEF234' === embedded( '<p>https://www.threads.com/@someone/post/C1abcDEF234</p>' ) );
check( 'Facebook public post',
	'https://www.facebook.com/somepage/posts/pfbid0abc123/' === embedded( '<p>https://www.facebook.com/somepage/posts/pfbid0abc123</p>' ) );
check( 'Facebook video',
	'https://www.facebook.com/somepage/videos/1234567890/' === embedded( '<p>https://www.facebook.com/somepage/videos/1234567890/</p>' ) );
check( 'Facebook watch link',
	'https://www.facebook.com/watch/?v=1234567890' === embedded( '<p>https://www.facebook.com/watch/?v=1234567890</p>' ) );
check( 'Facebook embed iframe reads its href',
	'https://www.facebook.com/somepage/posts/pfbid0abc123/' === embedded( '<p><iframe src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2Fsomepage%2Fposts%2Fpfbid0abc123&amp;show_text=true"></iframe></p>' ) );
check( 'a Facebook page alone stays a link',
	'' === embedded( '<p>https://www.facebook.com/somepage</p>' ) );
check( 'LinkedIn post address',
	'https://www.linkedin.com/feed/update/urn:li:activity:7123456789012345678/' === embedded( '<p>https://www.linkedin.com/posts/someone_a-title-here-activity-7123456789012345678-AbCd</p>' ) );
check( 'LinkedIn feed address',
	'https://www.linkedin.com/feed/update/urn:li:share:7123456789012345678/' === embedded( '<p>https://www.linkedin.com/feed/update/urn:li:share:7123456789012345678/</p>' ) );
check( 'LinkedIn "Embed this post" iframe',
	'https://www.linkedin.com/feed/update/urn:li:ugcPost:7123456789012345678/' === embedded( '<p><iframe src="https://www.linkedin.com/embed/feed/update/urn:li:ugcPost:7123456789012345678" height="600"></iframe></p>' ) );
check( 'a LinkedIn profile alone stays a link',
	'' === embedded( '<p>https://www.linkedin.com/in/someone/</p>' ) );

echo "\nThe handlers that draw them\n";

DTPost_Embeds::register_handlers();
$handlers = $GLOBALS['embed_handlers'];
check( 'four handlers are registered',
	array( 'docxtowp-instagram', 'docxtowp-threads', 'docxtowp-facebook', 'docxtowp-linkedin' ) === array_keys( $handlers ),
	implode( ', ', array_keys( $handlers ) ) );

/** Draw a canonical URL through the handler WordPress would pick, or '' when none matches. */
function draw( string $url ): string {
	foreach ( $GLOBALS['embed_handlers'] as $h ) {
		if ( preg_match( $h[0], $url, $m ) ) {
			return call_user_func( $h[1], $m, array(), $url, array() );
		}
	}
	return '';
}

// Every canonical address match() writes must be one a handler picks up,
// or the post would show a bare link.
foreach ( array(
	'<p>https://www.instagram.com/p/C1abcDEF234/</p>',
	'<p>https://www.instagram.com/reels/C1abcDEF234/</p>',
	'<p>https://www.threads.net/@someone/post/C1abcDEF234</p>',
	'<p>https://www.facebook.com/somepage/posts/pfbid0abc123</p>',
	'<p>https://www.facebook.com/watch/?v=1234567890</p>',
	'<p>https://www.facebook.com/reel/1234567890</p>',
	'<p>https://fb.watch/abcDEF123/</p>',
	'<p>https://www.linkedin.com/posts/someone_a-title-activity-7123456789012345678-AbCd</p>',
) as $in ) {
	$canonical = embedded( $in );
	check( 'drawn: ' . substr( $canonical, 8, 48 ), '' !== $canonical && '' !== draw( $canonical ), $canonical );
}

$ig = draw( 'https://www.instagram.com/reel/C1abcDEF234/' );
check( 'Instagram: official blockquote, embed.js and a fallback link',
	str_contains( $ig, 'class="instagram-media"' ) && str_contains( $ig, 'instagram.com/embed.js' ) && str_contains( $ig, '<a href="https://www.instagram.com/reel/C1abcDEF234/"' ), $ig );
check( 'Threads: blockquote and embed.js',
	str_contains( draw( 'https://www.threads.net/@someone/post/C1abcDEF234' ), 'data-text-post-permalink="https://www.threads.net/@someone/post/C1abcDEF234"' ) );
check( 'Facebook post uses fb-post, video uses fb-video',
	str_contains( draw( 'https://www.facebook.com/somepage/posts/pfbid0abc123/' ), 'class="fb-post"' )
	&& str_contains( draw( 'https://www.facebook.com/somepage/videos/1234567890/' ), 'class="fb-video"' ) );
check( 'LinkedIn: the official embed iframe',
	str_contains( draw( 'https://www.linkedin.com/feed/update/urn:li:activity:7123456789012345678/' ), 'src="https://www.linkedin.com/embed/feed/update/urn:li:activity:7123456789012345678"' ) );
check( 'no handler for a YouTube link (WordPress draws it)',
	'' === draw( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ) );

$GLOBALS['embed_handlers'] = array();
$GLOBALS['filters']['dtpost_embed_handlers'] = false;
DTPost_Embeds::register_handlers();
check( 'the filter turns the handlers off', array() === $GLOBALS['embed_handlers'] );
unset( $GLOBALS['filters']['dtpost_embed_handlers'] );

echo "\nEditor preview when Meta's oEmbed answers empty\n";

check( 'an empty Threads result is filled with the Threads card',
	str_contains( (string) DTPost_Embeds::fill_empty_result( '', 'https://www.threads.net/@sharemyinvite/post/DgZZkgaAadI' ), 'text-post-media' ) );
check( 'an empty Facebook reel result is filled with the video card',
	str_contains( (string) DTPost_Embeds::fill_empty_result( false, 'https://www.facebook.com/reel/1552826163560118' ), 'fb-video' ) );
check( 'a real oEmbed result is left alone',
	'<iframe src="x"></iframe>' === DTPost_Embeds::fill_empty_result( '<iframe src="x"></iframe>', 'https://www.threads.net/@a/post/DgZZkgaAadI' ) );
check( 'an empty result for any other site stays empty',
	false === DTPost_Embeds::fill_empty_result( false, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ) );

echo "\nOnly providers this WordPress knows\n";

$GLOBALS['unknown_providers'] = array( 'bsky.app' );
check( 'a provider missing from an older WordPress stays a link',
	'' === embedded( '<p>https://bsky.app/profile/someone.bsky.social/post/3kabc123xyz</p>' ) );
check( 'handler providers do not depend on WordPress oEmbed',
	'' !== embedded( '<p>https://www.instagram.com/p/C1abcDEF234/</p>' ) );
$GLOBALS['unknown_providers'] = array();

echo "\nLinks with & in them\n";

check( 'a linked URL with &amp; in its text still embeds',
	'https://www.youtube.com/playlist?list=PLg9NMWkAV9zFZmDJ_q31BTBxaYDMrDxA4' === embedded( '<p><a href="https://youtube.com/playlist?list=PLg9NMWkAV9zFZmDJ_q31BTBxaYDMrDxA4&amp;si=JHGMebDoMY00Kxi-">https://youtube.com/playlist?list=PLg9NMWkAV9zFZmDJ_q31BTBxaYDMrDxA4&amp;si=JHGMebDoMY00Kxi-</a></p>' ) );
check( 'Mixcloud share link with four & parameters',
	'https://www.mixcloud.com/BigJacks/sunakku-japanese-jazz-soul-mix/' === embedded( '<p><a href="https://www.mixcloud.com/BigJacks/sunakku-japanese-jazz-soul-mix/?utm_medium=share&amp;utm_source=clipboard&amp;utm_content=show">https://www.mixcloud.com/BigJacks/sunakku-japanese-jazz-soul-mix/?utm_medium=share&amp;utm_source=clipboard&amp;utm_content=show</a></p>' ) );
check( 'Instagram reel with == and & in its tracking',
	'https://www.instagram.com/reel/DgcVcTkzqeA/' === embedded( '<p><a href="https://www.instagram.com/reel/DgcVcTkzqeA/?jplx=MzRlODBiNWFlZA==&amp;avpt=MzRlODBiNWFlZA==">https://www.instagram.com/reel/DgcVcTkzqeA/?jplx=MzRlODBiNWFlZA==&amp;avpt=MzRlODBiNWFlZA==</a></p>' ) );
check( 'a bare URL with &amp; and no link still embeds',
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === embedded( '<p>https://www.youtube.com/watch?feature=share&amp;v=dQw4w9WgXcQ</p>' ) );

echo "\nMarkdown links that stop short of the URL's end\n";

check( 'YouTube playlist whose si= ends in - outside the link',
	'https://www.youtube.com/playlist?list=PLg9NMWkAV9zFZmDJ_q31BTBxaYDMrDxA4' === embedded( '<p><a href="https://youtube.com/playlist?list=PLg9NMWkAV9zFZmDJ_q31BTBxaYDMrDxA4&amp;si=JHGMebDoMY00Kxi">https://youtube.com/playlist?list=PLg9NMWkAV9zFZmDJ_q31BTBxaYDMrDxA4&amp;si=JHGMebDoMY00Kxi</a>-</p>' ) );
check( 'Instagram reel whose == sits outside the link',
	'https://www.instagram.com/reel/DgcVcTkzqeA/' === embedded( '<p><a href="https://www.instagram.com/reel/DgcVcTkzqeA/?jplx=MzRlODBiNWFlZA">https://www.instagram.com/reel/DgcVcTkzqeA/?jplx=MzRlODBiNWFlZA</a>==</p>' ) );
check( 'a word after a link is not a tail',
	'' === embedded( '<p><a href="https://youtu.be/dQw4w9WgXcQ">https://youtu.be/dQw4w9WgXcQ</a>watch</p>' ) );
check( 'a tail after titled link text does not count',
	'' === embedded( '<p><a href="https://youtu.be/dQw4w9WgXcQ">Watch</a>-</p>' ) );

echo "\nShare links from the Facebook and Reddit apps\n";

$GLOBALS['redirects'] = array(
	'https://www.facebook.com/share/r/19Svq7ayPw/' => 'https://www.facebook.com/reel/1552826163560118/?rdid=ntFiAbYOcKAunAOy&share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2Fr%2F19Svq7ayPw%2F',
	'https://www.reddit.com/r/Wordpress/s/ZXRC3ZSLnr'  => 'https://www.reddit.com/r/Wordpress/comments/1y6445b/this_is_my_dashboard_not_your_billboard/?share_id=XX96&utm_source=share',
	'https://www.facebook.com/share/p/LoginWall1/'     => 'https://www.facebook.com/login/?next=https%3A%2F%2Fwww.facebook.com%2Fsomepage%2Fposts%2Fpfbid0abc123%2F',
);
$GLOBALS['requests'] = array();

check( 'Facebook /share/r/ link becomes the reel it points to',
	'https://www.facebook.com/reel/1552826163560118' === embedded( '<p>https://www.facebook.com/share/r/19Svq7ayPw/</p>' ),
	embedded( '<p>https://www.facebook.com/share/r/19Svq7ayPw/</p>' ) );
check( 'Reddit /s/ link becomes the thread it points to',
	'https://www.reddit.com/r/Wordpress/comments/1y6445b/' === embedded( '<p>https://www.reddit.com/r/Wordpress/s/ZXRC3ZSLnr</p>' ) );
check( 'a share link sent to Facebook login uses the post in next=',
	'https://www.facebook.com/somepage/posts/pfbid0abc123/' === embedded( '<p>https://www.facebook.com/share/p/LoginWall1/</p>' ) );
check( 'one HEAD request, redirects not followed',
	'https://www.facebook.com/share/r/19Svq7ayPw/' === $GLOBALS['requests'][0][0] && 0 === $GLOBALS['requests'][0][1]['redirection'] );
$before = count( $GLOBALS['requests'] );
embedded( '<p>https://www.facebook.com/share/r/19Svq7ayPw/</p>' );
check( 'the same share link is asked about once per import', $before === count( $GLOBALS['requests'] ) );
check( 'a share link that leads nowhere stays a link',
	'' === embedded( '<p>https://www.facebook.com/share/v/NoAnswer99/</p>' ) );
$before = count( $GLOBALS['requests'] );
embedded( '<p>https://www.youtube.com/watch?v=dQw4w9WgXcQ</p><p>https://example.com/share/r/abc/</p><p>https://www.facebook.com/somepage</p>' );
check( 'nothing else ever makes a request', $before === count( $GLOBALS['requests'] ) );
DTPost_Embeds::register_handlers();
check( 'the expanded reel is drawn by the Facebook handler',
	str_contains( draw( 'https://www.facebook.com/reel/1552826163560118' ), 'class="fb-video"' ) );

echo "\nAfter the preview screen's classic editor\n";

if ( ! function_exists( 'serialize_block_attributes' ) ) {
	function serialize_block_attributes( array $a ): string { return json_encode( $a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); }
}
require_once dirname( __DIR__ ) . '/includes/class-dtpost-blocks.php';

/** Serialized post: how many embed blocks open and close, and does any figure sit outside one? */
function embed_shape( string $html ): string {
	$out    = DTPost_Blocks::serialize( $html );
	$open   = preg_match_all( '~<!-- wp:embed \{~', $out );
	$close  = substr_count( $out, '<!-- /wp:embed -->' );
	$bare   = preg_replace( '~<!-- wp:embed \{.*?<!-- /wp:embed -->~s', '', $out );
	$loose  = str_contains( $bare, 'wp-block-embed' ) ? ' +loose figure' : '';
	$html_b = str_contains( $out, '<!-- wp:html' ) ? ' +html block' : '';
	return "{$open} open, {$close} close{$loose}{$html_b}";
}

$fresh  = DTPost_Embeds::apply( '<p>https://www.youtube.com/watch?v=dQw4w9WgXcQ</p>' );
$figure = preg_replace( '~^.*?(<figure.*?</figure>).*$~s', '$1', $fresh );

check( 'comments kept: one Embed block', '1 open, 1 close' === embed_shape( '<h3>T</h3>' . $fresh ), embed_shape( '<h3>T</h3>' . $fresh ) );
check( 'comments dropped: the block is rebuilt from the figure', '1 open, 1 close' === embed_shape( '<h3>T</h3>' . $figure ), embed_shape( '<h3>T</h3>' . $figure ) );
$wrapped = '<h3>T</h3><p><!-- wp:embed {"url":"https://www.youtube.com/watch?v=dQw4w9WgXcQ"} --></p>' . $figure . '<p><!-- /wp:embed --></p>';
check( 'comments wrapped in paragraphs: still one block', '1 open, 1 close' === embed_shape( $wrapped ), embed_shape( $wrapped ) );
$linked = '<figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper"><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ">https://www.youtube.com/watch?v=dQw4w9WgXcQ</a></div></figure>';
check( 'URL turned into a link by the editor: rebuilt clean', '1 open, 1 close' === embed_shape( $linked ) && ! str_contains( DTPost_Blocks::serialize( $linked ), '<a href' ), DTPost_Blocks::serialize( $linked ) );
check( 'the rebuilt block keeps provider, type and 16:9',
	str_contains( DTPost_Blocks::serialize( $figure ), '"providerNameSlug":"youtube"' ) && str_contains( DTPost_Blocks::serialize( $figure ), 'is-type-video' ) && str_contains( DTPost_Blocks::serialize( $figure ), 'wp-embed-aspect-16-9' ) );
$tweet = preg_replace( '~^.*?(<figure.*?</figure>).*$~s', '$1', DTPost_Embeds::apply( '<p>https://x.com/jack/status/20</p>' ) );
check( 'a rich embed stays rich, without the 16:9 class',
	str_contains( DTPost_Blocks::serialize( $tweet ), '"type":"rich"' ) && ! str_contains( DTPost_Blocks::serialize( $tweet ), 'aspect-16-9' ), DTPost_Blocks::serialize( $tweet ) );
$three = DTPost_Embeds::apply( '<p>https://youtu.be/dQw4w9WgXcQ</p><p>Text between.</p><p>https://open.spotify.com/track/11dFghVXANMlKmJXsNCbNl</p><p>https://www.instagram.com/p/C1abcDEF234/</p>' );
$three_bare = preg_replace( '~<!--.*?-->~s', '', $three );
check( 'three embeds with their comments dropped: three blocks', '3 open, 3 close' === embed_shape( $three_bare ), embed_shape( $three_bare ) );
check( 'a figure without a provider passes through unchanged',
	str_contains( DTPost_Blocks::serialize( '<figure class="wp-block-embed"><div class="wp-block-embed__wrapper">not a url</div></figure>' ), 'not a url' ) );

printf( "\n  %d passed, %d failed.\n", $pass, $fail );
exit( 0 === $fail ? 0 : 1 );
