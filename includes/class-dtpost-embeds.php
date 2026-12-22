<?php
/**
 * Video, audio and social links become WordPress embeds.
 *
 * ── Why a block and not an iframe ─────────────────────────────────────────
 *
 * The obvious implementation is to keep the author's `<iframe>`. It cannot
 * work: `<iframe>` is not in WordPress's allowed post tags, and
 * DTPost_Publisher runs every import through wp_kses_post(), so the whole
 * element is stripped before it reaches the database. Tested, not assumed,
 * an iframe comes out of wp_kses_post() as an empty string.
 *
 * A `core/embed` block comment survives that pass untouched, renders in both
 * the block editor and the classic editor, and lets WordPress resolve the
 * provider at display time. So a recognised iframe is *converted* to its
 * canonical URL rather than preserved, which is also the safer direction:
 * nothing an author pasted reaches the page as raw HTML.
 *
 * ── Two kinds of provider (1.5.9) ─────────────────────────────────────────
 *
 * Most providers are in WordPress's own oEmbed list (wp-includes/
 * class-wp-oembed.php), so WordPress draws them. They are converted only when
 * this site's WordPress knows the provider, because the list grows with each
 * release (Bluesky and Canva are recent) and a link WordPress can't draw is
 * better left a link.
 *
 * X/Twitter is in that list as twitter.com only. A copied x.com link would
 * stay a bare URL, so it is rewritten to the twitter.com form.
 *
 * Instagram, Threads and Facebook left WordPress's list in 5.5.2, when Meta
 * started requiring an app token, and LinkedIn never had oEmbed. For those
 * four, register_handlers() adds a WordPress embed handler that draws each
 * site's public embed, with a plain link inside it in case the site's script
 * doesn't load. The handler draws at display time, so nothing but the URL is
 * stored in the post.
 *
 * ── Why a paragraph has to contain nothing else ───────────────────────────
 *
 * Only a paragraph whose entire content is one supported URL is converted. A
 * link inside a sentence stays a link, because turning "see this video" into
 * a player mid-paragraph destroys the author's text. That is also what
 * someone pasting a link on its own line in Word means by it.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

class DTPost_Embeds {

	/** Settings key. On by default; a video that stays a link is a worse default. */
	public const OPT = 'dtpost_convert_embeds';

	/**
	 * Providers, in order. Each one:
	 *   0 pattern    matched against the start of the URL
	 *   1 slug       providerNameSlug, as WordPress's embed variations name it
	 *   2 canonical  sprintf template, filled with the pattern's captures in order
	 *   3 type       the embed block's type: video or rich
	 *   4 how        'core' (WordPress's oEmbed list) or 'handler' (register_handlers())
	 *
	 * Deliberately a fixed list rather than "anything that looks like a video".
	 * An unrecognised host pasted into a document should stay a link rather
	 * than becoming a silent request to a third party from every visitor's
	 * browser.
	 */
	private const PROVIDERS = array(
		// ── YouTube ───────────────────────────────────────────────────────
		array( '~^https?://(?:www\.)?youtu\.be/([A-Za-z0-9_-]{6,})~i', 'youtube', 'https://www.youtube.com/watch?v=%s', 'video', 'core' ),
		array( '~^https?://(?:www\.|m\.)?youtube\.com/watch\?(?:[^&]*&)*v=([A-Za-z0-9_-]{6,})~i', 'youtube', 'https://www.youtube.com/watch?v=%s', 'video', 'core' ),
		array( '~^https?://(?:www\.|m\.)?youtube\.com/(?:shorts|live)/([A-Za-z0-9_-]{6,})~i', 'youtube', 'https://www.youtube.com/watch?v=%s', 'video', 'core' ),
		// The embed address is what an iframe copied out of YouTube's share dialog contains.
		array( '~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,})~i', 'youtube', 'https://www.youtube.com/watch?v=%s', 'video', 'core' ),
		array( '~^https?://(?:www\.|m\.)?youtube\.com/playlist\?(?:[^&]*&)*list=([A-Za-z0-9_-]{10,})~i', 'youtube', 'https://www.youtube.com/playlist?list=%s', 'video', 'core' ),

		// ── Vimeo ─────────────────────────────────────────────────────────
		array( '~^https?://(?:www\.)?vimeo\.com/(?:video/)?([0-9]{6,})~i', 'vimeo', 'https://vimeo.com/%s', 'video', 'core' ),
		array( '~^https?://player\.vimeo\.com/video/([0-9]{6,})~i', 'vimeo', 'https://vimeo.com/%s', 'video', 'core' ),

		// ── Dailymotion ───────────────────────────────────────────────────
		array( '~^https?://(?:www\.)?dailymotion\.com/(?:embed/)?video/([a-z0-9]{5,})~i', 'dailymotion', 'https://www.dailymotion.com/video/%s', 'video', 'core' ),
		array( '~^https?://dai\.ly/([a-z0-9]{5,})~i', 'dailymotion', 'https://www.dailymotion.com/video/%s', 'video', 'core' ),
		// Dailymotion's current player, in a copied iframe.
		array( '~^https?://geo\.dailymotion\.com/player(?:/[a-z0-9]+)?\.html\?(?:[^&]*&)*video=([a-z0-9]{5,})~i', 'dailymotion', 'https://www.dailymotion.com/video/%s', 'video', 'core' ),

		// ── TED ───────────────────────────────────────────────────────────
		array( '~^https?://(?:www\.|embed\.)?ted\.com/talks/([A-Za-z0-9_]+)~i', 'ted', 'https://www.ted.com/talks/%s', 'video', 'core' ),

		// ── TikTok ────────────────────────────────────────────────────────
		array( '~^https?://(?:www\.|m\.)?tiktok\.com/@([A-Za-z0-9_.]+)/video/([0-9]{8,})~i', 'tiktok', 'https://www.tiktok.com/@%s/video/%s', 'video', 'core' ),

		// ── Spotify ───────────────────────────────────────────────────────
		// Also the localised (/intl-de/) and embed (/embed/) forms.
		array( '~^https?://open\.spotify\.com/(?:intl-[a-z-]+/)?(?:embed/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]{10,})~i', 'spotify', 'https://open.spotify.com/%s/%s', 'rich', 'core' ),

		// ── SoundCloud ────────────────────────────────────────────────────
		array( '~^https?://(?:www\.|m\.)?soundcloud\.com/([A-Za-z0-9_-]+/(?:sets/)?[A-Za-z0-9_-]+)~i', 'soundcloud', 'https://soundcloud.com/%s', 'rich', 'core' ),

		// ── Mixcloud ──────────────────────────────────────────────────────
		array( '~^https?://(?:www\.)?mixcloud\.com/([A-Za-z0-9_-]+/[A-Za-z0-9_-]+)~i', 'mixcloud', 'https://www.mixcloud.com/%s/', 'rich', 'core' ),

		// ── X / Twitter ───────────────────────────────────────────────────
		// WordPress knows twitter.com only, so x.com becomes twitter.com.
		array( '~^https?://(?:www\.|mobile\.)?(?:twitter|x)\.com/([A-Za-z0-9_]{1,15})/status(?:es)?/([0-9]{1,25})~i', 'twitter', 'https://twitter.com/%s/status/%s', 'rich', 'core' ),

		// ── Bluesky ───────────────────────────────────────────────────────
		array( '~^https?://bsky\.app/profile/([A-Za-z0-9.:_-]+)/post/([A-Za-z0-9]+)~i', 'bluesky', 'https://bsky.app/profile/%s/post/%s', 'rich', 'core' ),

		// ── Reddit ────────────────────────────────────────────────────────
		array( '~^https?://(?:www\.|old\.)?reddit\.com/r/([A-Za-z0-9_]+)/comments/([A-Za-z0-9]+)~i', 'reddit', 'https://www.reddit.com/r/%s/comments/%s/', 'rich', 'core' ),

		// ── Pinterest ─────────────────────────────────────────────────────
		array( '~^https?://(?:[a-z]{2}\.|www\.)?pinterest\.[a-z.]+/pin/([0-9]{6,})~i', 'pinterest', 'https://www.pinterest.com/pin/%s/', 'rich', 'core' ),

		// ── Canva ─────────────────────────────────────────────────────────
		array( '~^https?://(?:www\.)?canva\.com/design/([A-Za-z0-9_-]+)/([A-Za-z0-9_-]+)/view~i', 'canva', 'https://www.canva.com/design/%s/%s/view', 'rich', 'core' ),

		// ── Instagram (handler) ───────────────────────────────────────────
		// Posts, reels and IGTV, with or without the account name in the path,
		// and the /embed address from Instagram's own embed code.
		array( '~^https?://(?:www\.)?instagram\.com/(?:[A-Za-z0-9_.]+/)?(p|reels?|tv)/([A-Za-z0-9_-]{5,})~i', 'instagram', 'https://www.instagram.com/%s/%s/', 'rich', 'handler' ),

		// ── Threads (handler) ─────────────────────────────────────────────
		array( '~^https?://(?:www\.)?threads\.(?:net|com)/@([A-Za-z0-9_.]+)/post/([A-Za-z0-9_-]{5,})~i', 'threads', 'https://www.threads.net/@%s/post/%s', 'rich', 'handler' ),

		// ── Facebook (handler) ────────────────────────────────────────────
		// Public posts and videos. Facebook's own embed iframe carries the
		// post's address in its href parameter; plugin_href() reads it first.
		array( '~^https?://(?:www\.|m\.|web\.)?facebook\.com/([A-Za-z0-9.]+)/(posts|videos)/([A-Za-z0-9]+)~i', 'facebook', 'https://www.facebook.com/%s/%s/%s/', 'rich', 'handler' ),
		array( '~^https?://(?:www\.|m\.|web\.)?facebook\.com/watch/?\?(?:[^&]*&)*v=([0-9]{5,})~i', 'facebook', 'https://www.facebook.com/watch/?v=%s', 'rich', 'handler' ),
		array( '~^https?://(?:www\.|m\.|web\.)?facebook\.com/reel/([0-9]{5,})~i', 'facebook', 'https://www.facebook.com/reel/%s', 'rich', 'handler' ),
		array( '~^https?://fb\.watch/([A-Za-z0-9_-]{5,})~i', 'facebook', 'https://fb.watch/%s/', 'rich', 'handler' ),

		// ── LinkedIn (handler) ────────────────────────────────────────────
		// A post's own address, and the /embed/ address in LinkedIn's
		// "Embed this post" iframe. Both carry the post's id.
		array( '~^https?://(?:[a-z]{2,3}\.|www\.)?linkedin\.com/(?:embed/)?feed/update/urn:li:(activity|share|ugcPost):([0-9]{10,})~i', 'linkedin', 'https://www.linkedin.com/feed/update/urn:li:%s:%s/', 'rich', 'handler' ),
		array( '~^https?://(?:[a-z]{2,3}\.|www\.)?linkedin\.com/posts/[^/?#\s]*?-(activity|share|ugcPost)-([0-9]{10,})~i', 'linkedin', 'https://www.linkedin.com/feed/update/urn:li:%s:%s/', 'rich', 'handler' ),
	);

	/** Video providers drawn 16:9. TikTok is a tall card, so it gets no aspect class. */
	private const WIDESCREEN = array( 'youtube', 'vimeo', 'dailymotion', 'ted' );

	public static function enabled(): bool {
		return (bool) get_option( self::OPT, 1 );
	}

	/**
	 * The canonical embeddable URL for a supported provider.
	 *
	 * @return array{0:string,1:string,2:string}|null [canonical url, provider slug, block type], or null.
	 */
	public static function match( string $url ): ?array {
		$url = trim( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $url ) {
			return null;
		}

		$url = self::expand_share_link( self::plugin_href( $url ) );

		foreach ( self::PROVIDERS as $spec ) {
			if ( ! preg_match( $spec[0], $url, $m ) ) {
				continue;
			}
			$canonical = vsprintf( $spec[2], array_slice( $m, 1 ) );
			// A provider WordPress draws only counts if this WordPress knows it.
			if ( 'core' === $spec[4] && ! self::wordpress_knows( $canonical ) ) {
				return null;
			}
			return array( $canonical, $spec[1], $spec[3] );
		}

		return null;
	}

	/**
	 * Facebook's embed iframe (facebook.com/plugins/post.php or video.php)
	 * points at the post through its href parameter. Returns that address, or
	 * the URL unchanged.
	 */
	private static function plugin_href( string $url ): string {
		if ( preg_match( '~^https?://(?:www\.)?facebook\.com/plugins/(?:post|video)\.php\?(?:[^&]*&)*href=([^&#]+)~i', $url, $m ) ) {
			return rawurldecode( $m[1] );
		}
		return $url;
	}

	/**
	 * Share links that hide the post's address: what the Facebook and Reddit
	 * apps' Share buttons copy (facebook.com/share/r/…, reddit.com/r/…/s/…).
	 */
	private const SHARE_LINKS = array(
		'~^https?://(?:www\.|m\.|web\.)?facebook\.com/share/(?:p|r|v)/[A-Za-z0-9_-]+/?(?:[?#]\S*)?$~i',
		'~^https?://(?:www\.)?reddit\.com/r/[A-Za-z0-9_]+/s/[A-Za-z0-9]+/?(?:[?#]\S*)?$~i',
	);

	/** @var array<string,string> Share link => where it points, for this request. */
	private static array $expanded = array();

	/**
	 * The post a share link points to, or the URL unchanged.
	 *
	 * One HEAD request at import time, redirects not followed: both sites
	 * answer a share link with a single redirect to the post's real address,
	 * which is then matched like any other link. Only the two patterns above
	 * are ever requested, so a document can't make the site fetch anything
	 * else. WordPress's own user agent is used on purpose: Facebook answers a
	 * browser's with an error instead of the redirect. If the request fails,
	 * or there is no HTTP API (the plugin's tests), the link stays a link.
	 */
	private static function expand_share_link( string $url ): string {
		$share = false;
		foreach ( self::SHARE_LINKS as $pattern ) {
			if ( preg_match( $pattern, $url ) ) {
				$share = true;
				break;
			}
		}
		if ( ! $share || ! function_exists( 'wp_safe_remote_head' ) ) {
			return $url;
		}
		if ( isset( self::$expanded[ $url ] ) ) {
			return self::$expanded[ $url ];
		}

		$to       = $url;
		$response = wp_safe_remote_head( $url, array( 'redirection' => 0, 'timeout' => 5 ) );
		if ( ! is_wp_error( $response ) ) {
			$location = wp_remote_retrieve_header( $response, 'location' );
			$location = is_array( $location ) ? (string) end( $location ) : (string) $location;
			// A visitor Facebook won't serve goes to its login page, with the post in next=.
			if ( preg_match( '~^https://(?:www\.)?facebook\.com/login\b[^#]*[?&]next=([^&#]+)~i', $location, $m ) ) {
				$location = rawurldecode( $m[1] );
			}
			if ( preg_match( '~^https://~i', $location ) ) {
				$to = $location;
			}
		}

		self::$expanded[ $url ] = $to;
		return $to;
	}

	/**
	 * Whether WordPress's own oEmbed list covers this URL. Outside WordPress
	 * (the plugin's tests) there is no list to ask, so the answer is yes.
	 */
	private static function wordpress_knows( string $url ): bool {
		if ( ! function_exists( '_wp_oembed_get_object' ) ) {
			return true;
		}
		return false !== _wp_oembed_get_object()->get_provider( $url, array( 'discover' => false ) );
	}

	/**
	 * Rewrites qualifying paragraphs and iframes as embed blocks.
	 *
	 * Runs on the assembled HTML, after the parser has finished, so it is the
	 * same whichever document type produced it.
	 */
	public static function apply( string $html ): string {
		if ( '' === trim( $html ) || ! self::enabled() ) {
			return $html;
		}

		// ── Iframes ──────────────────────────────────────────────────────
		//
		// A recognised provider becomes an embed. Anything else is dropped:
		// wp_kses_post() would delete the tag anyway, and leaving it here
		// only means the paragraph around it survives as a blank gap.
		$html = preg_replace_callback(
			'~<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\'][^>]*>.*?</iframe>~is',
			static function ( array $m ): string {
				$found = self::match( $m[1] );
				return $found ? self::block( ...$found ) : '';
			},
			$html
		);

		// ── Paragraphs that are nothing but a link ───────────────────────
		$html = preg_replace_callback(
			'~<p\b[^>]*>(.*?)</p>~is',
			static function ( array $m ): string {
				$inner = trim( $m[1] );

				// An <a> wrapping the URL is the usual case: Word turns a
				// pasted link into a hyperlink whose text is the URL.
				//
				// The optional tail is for Markdown: its converter ends a bare
				// URL's link at the last letter or digit, so the "-" of a
				// YouTube si= parameter or the "==" of an Instagram one is
				// left just after the </a>. Text, then, is the URL in two parts.
				if ( preg_match( '~^<a\b[^>]*\bhref\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)</a>([^\s<]*)$~is', $inner, $a ) ) {
					// Decoded, like the href below: a URL with & in it is
					// written &amp; in the link text, and would never match.
					$text = trim( html_entity_decode( wp_strip_all_tags( $a[2] ), ENT_QUOTES, 'UTF-8' ) );
					$href = html_entity_decode( $a[1], ENT_QUOTES, 'UTF-8' );
					$tail = html_entity_decode( $a[3], ENT_QUOTES, 'UTF-8' );

					// Only when the visible text is the link itself. "Watch
					// the demo" linking to YouTube is a sentence the author
					// wrote, not a bare URL they expected to become a player.
					// A tail only counts after a link that is its own URL.
					$same = '' === $tail
						? ( '' === $text || rtrim( $text, '/' ) === rtrim( $href, '/' ) )
						: ( $text === $href && preg_match( '@^[-=_.~/?&#%+][^\s<]*$@', $tail ) );

					$found = $same ? self::match( $href . $tail ) : null;
					return $found ? self::block( ...$found ) : $m[0];
				}

				$text  = trim( wp_strip_all_tags( $inner ) );
				$found = ( $text === $inner ) ? self::match( $text ) : null;

				return $found ? self::block( ...$found ) : $m[0];
			},
			$html
		);

		return $html;
	}

	/**
	 * One core/embed block.
	 *
	 * The URL sits on its own line inside the wrapper because that is where
	 * WordPress looks for it when drawing the embed on the front end.
	 *
	 * Public for DTPost_Blocks, which rebuilds each embed from its figure
	 * when the post is saved (see figure_block()).
	 */
	public static function block( string $url, string $provider, string $type = 'video' ): string {
		$esc  = esc_url( $url );
		$wide = in_array( $provider, self::WIDESCREEN, true );

		$attrs = array(
			'url'              => $url,
			'type'             => $type,
			'providerNameSlug' => $provider,
			'responsive'       => true,
		);
		if ( $wide ) {
			$attrs['className'] = 'wp-embed-aspect-16-9 wp-has-aspect-ratio';
		}

		return "\n<!-- wp:embed " . wp_json_encode( $attrs ) . " -->\n"
			. '<figure class="wp-block-embed is-type-' . esc_attr( $type ) . ' is-provider-' . esc_attr( $provider )
			. ' wp-block-embed-' . esc_attr( $provider )
			. ( $wide ? ' wp-embed-aspect-16-9 wp-has-aspect-ratio' : '' ) . '">'
			. '<div class="wp-block-embed__wrapper">' . "\n"
			. $esc . "\n"
			. '</div></figure>' . "\n"
			. "<!-- /wp:embed -->\n";
	}

	/**
	 * The embed block for a figure this class wrote, rebuilt from the figure
	 * alone: its URL (the wrapper's text) and the provider and type in its
	 * classes. Null when the figure doesn't carry them.
	 *
	 * The preview screen edits the post in the classic editor, which can
	 * drop the <!-- wp:embed --> comments or wrap them in a paragraph that
	 * is then removed. The figure survives, so the block is rebuilt from it,
	 * and the block editor shows an Embed block rather than a Classic one.
	 */
	public static function figure_block( string $url, string $class ): ?string {
		$url = trim( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );
		if ( ! preg_match( '~^https?://\S+$~i', $url ) || ! preg_match( '~\bis-provider-([a-z0-9-]+)~', $class, $p ) ) {
			return null;
		}
		$type = preg_match( '~\bis-type-(video|rich|photo|link)\b~', $class, $t ) ? $t[1] : 'rich';
		return self::block( $url, $p[1], $type );
	}

	// ── Display: the four providers WordPress doesn't draw ─────────────────

	/**
	 * Registers embed handlers for Instagram, Threads, Facebook and LinkedIn.
	 *
	 * Hooked on init. They match the canonical addresses match() writes, so
	 * they also draw a link of that shape pasted on its own line in any post;
	 * return false from the `dtpost_embed_handlers` filter to turn them off.
	 * The block editor's preview uses them too: when oEmbed has no answer,
	 * WordPress's embed proxy asks the registered handlers. When Meta's own
	 * oEmbed answers with nothing, fill_empty_result() steps in instead.
	 */
	public static function register_handlers(): void {
		/**
		 * Filters whether DocxToWP draws Instagram, Threads, Facebook and LinkedIn embeds.
		 *
		 * @since 1.5.9
		 *
		 * @param bool $draw Whether to register the handlers. Default true.
		 */
		if ( ! function_exists( 'wp_embed_register_handler' ) || ! apply_filters( 'dtpost_embed_handlers', true ) ) {
			return;
		}

		foreach ( self::HANDLERS as $id => [ $regex, $method ] ) {
			wp_embed_register_handler( $id, $regex, array( self::class, $method ) );
		}
		if ( function_exists( 'add_filter' ) ) {
			add_filter( 'oembed_result', array( self::class, 'fill_empty_result' ), 10, 2 );
		}
	}

	/** Handler id => [ pattern, method ]. The ids are shared with the other DocxToWP plugin. */
	private const HANDLERS = array(
		'docxtowp-instagram' => array( '~^https?://(?:www\.)?instagram\.com/(p|reels?|tv)/([A-Za-z0-9_-]{5,})/?$~i', 'instagram' ),
		'docxtowp-threads'   => array( '~^https?://(?:www\.)?threads\.(?:net|com)/@([A-Za-z0-9_.]+)/post/([A-Za-z0-9_-]{5,})/?$~i', 'threads' ),
		'docxtowp-facebook'  => array( '~^https?://(?:www\.)?(?:facebook\.com/(?:[A-Za-z0-9.]+/(?:posts|videos)/[A-Za-z0-9]+/?|watch/?\?v=[0-9]+|reel/[0-9]+)|fb\.watch/[A-Za-z0-9_-]+/?)$~i', 'facebook' ),
		'docxtowp-linkedin'  => array( '~^https?://(?:www\.)?linkedin\.com/feed/update/urn:li:(activity|share|ugcPost):([0-9]{10,})/?$~i', 'linkedin' ),
	);

	/**
	 * Draws one of the four providers when WordPress's oEmbed came back empty.
	 *
	 * The block editor's preview asks WordPress's oEmbed proxy, which looks
	 * the page up and finds the oEmbed address Threads and Facebook publish.
	 * Meta answers it without the embed (it needs an app token), and because
	 * an answer came, WordPress never falls back to the handlers above, so
	 * the Embed block showed as failed in the editor while the page was fine.
	 * Only an empty result for one of the four patterns is filled in.
	 *
	 * @param string|false $html The oEmbed HTML, or false.
	 * @param string       $url  The URL being embedded.
	 * @return string|false
	 */
	public static function fill_empty_result( $html, $url ) {
		if ( ! empty( $html ) ) {
			return $html;
		}
		foreach ( self::HANDLERS as [ $regex, $method ] ) {
			if ( preg_match( $regex, (string) $url, $m ) ) {
				return self::$method( $m, array(), (string) $url, array() );
			}
		}
		return $html;
	}

	/** A plain link: what the reader sees until, or unless, the site's script runs. */
	private static function fallback_link( string $url, string $text ): string {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';
	}

	/**
	 * Instagram's own embed markup: a blockquote that embed.js turns into the
	 * post, sized to its content.
	 *
	 * @param array<int,string> $m Pattern matches.
	 */
	public static function instagram( array $m, array $attr, string $url, array $rawattr ): string {
		$kind      = 'reels' === strtolower( $m[1] ) ? 'reel' : strtolower( $m[1] );
		$permalink = 'https://www.instagram.com/' . $kind . '/' . $m[2] . '/';
		return '<blockquote class="instagram-media" data-instgrm-permalink="' . esc_url( $permalink ) . '" data-instgrm-version="14"'
			. ' style="max-width:540px;min-width:326px;width:calc(100% - 2px);margin:0 auto;">'
			. self::fallback_link( $permalink, __( 'View this post on Instagram', 'docxtowp' ) )
			. '</blockquote>'
			. '<script async src="https://www.instagram.com/embed.js"></script>';
	}

	/**
	 * Threads' own embed markup, drawn by its embed.js.
	 *
	 * @param array<int,string> $m Pattern matches.
	 */
	public static function threads( array $m, array $attr, string $url, array $rawattr ): string {
		$permalink = 'https://www.threads.net/@' . $m[1] . '/post/' . $m[2];
		return '<blockquote class="text-post-media" data-text-post-permalink="' . esc_url( $permalink ) . '" data-text-post-version="0"'
			. ' style="max-width:540px;min-width:270px;width:calc(100% - 2px);margin:0 auto;">'
			. self::fallback_link( $permalink, __( 'View on Threads', 'docxtowp' ) )
			. '</blockquote>'
			. '<script async src="https://www.threads.net/embed.js"></script>';
	}

	/**
	 * Facebook's embedded post or video, drawn by its SDK. Public posts only:
	 * Facebook shows nothing for a post that isn't public, and the link stays.
	 *
	 * @param array<int,string> $m Pattern matches.
	 */
	public static function facebook( array $m, array $attr, string $url, array $rawattr ): string {
		$video = (bool) preg_match( '~/videos/|/watch|/reel/|fb\.watch~i', $url );
		$class = $video ? 'fb-video' : 'fb-post';
		return '<div class="' . $class . '" data-href="' . esc_url( $url ) . '" data-width="auto"' . ( $video ? ' data-show-text="false"' : ' data-show-text="true"' ) . '>'
			. '<blockquote cite="' . esc_url( $url ) . '" class="fb-xfbml-parse-ignore">'
			. self::fallback_link( $url, __( 'View on Facebook', 'docxtowp' ) )
			. '</blockquote></div>'
			. '<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js#xfbml=1&amp;version=v21.0"></script>';
	}

	/**
	 * LinkedIn's "Embed this post" iframe, built from the post's id.
	 *
	 * @param array<int,string> $m Pattern matches.
	 */
	public static function linkedin( array $m, array $attr, string $url, array $rawattr ): string {
		$src = 'https://www.linkedin.com/embed/feed/update/urn:li:' . $m[1] . ':' . $m[2];
		return '<iframe src="' . esc_url( $src ) . '" width="504" height="600" style="max-width:100%;border:0;" loading="lazy" allowfullscreen title="'
			. esc_attr__( 'Embedded LinkedIn post', 'docxtowp' ) . '"></iframe>';
	}
}
