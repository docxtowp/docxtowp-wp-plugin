<?php
/**
 * Footnote pop-ups (1.5.8): hover over or tap a footnote number to read the
 * note in a small pop-up, without leaving your place in the article.
 *
 * It works on what is already on the page, and reads both kinds of footnotes
 * this plugin writes (see DTPost_Footnotes):
 *
 *   - Block editor: <sup data-fn="ID" class="fn"><a href="#ID" id="ID-link">,
 *     and core's Footnotes block, <li id="ID">note <a href="#ID-link">↩︎</a>.
 *   - Classic editor: <sup class="fn"><a href="#fn-1" id="fnref-1">, and our
 *     own list, <ol class="footnotes"><li id="fn-1">note <a href="#fnref-1">.
 *
 * So it also covers posts imported before 1.5.8 and footnotes added by hand in
 * the block editor. Nothing is stored and nothing in a post changes: switching
 * the setting off removes the pop-ups, and the notes list at the end stays
 * where it always was.
 *
 * The script loads only on a single post or page whose content has a footnote
 * reference: one small deferred file in the footer, no jQuery.
 *
 * The same class ships in DocxToWP Pro as DWP_Footnote_Popups, with the same
 * script. Each copy of the script stops if the other already ran, so a site
 * with both plugins shows one pop-up.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

final class DTPost_Footnote_Popups {

	/** The setting. On unless switched off. */
	public const OPT = 'dtpost_footnote_popups';

	/** Script and style handle. */
	public const HANDLE = 'dtpost-footnote-popups';

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * On by default, existing sites included: it only adds a preview on top of
	 * the footnotes a post already has, and changes nothing that is saved.
	 */
	public static function enabled(): bool {
		return (bool) get_option( self::OPT, 1 );
	}

	/**
	 * Whether this HTML has a footnote reference: a <sup class="fn"> holding a
	 * link to an anchor on the same page. Both formats above match.
	 */
	public static function has_footnotes( string $content ): bool {
		return 1 === preg_match( '~<sup\b[^>]*\bclass="(?:[^"]*\s)?fn(?:\s[^"]*)?"[^>]*>\s*<a\b[^>]*\bhref="#~i', $content );
	}

	/** Loads the pop-up script and style where a post has footnotes. */
	public static function enqueue(): void {
		if ( ! self::enabled() || ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post || ! self::has_footnotes( (string) $post->post_content ) ) {
			return;
		}

		/**
		 * Filters whether footnote pop-ups load on this post.
		 *
		 * @since 1.5.8
		 *
		 * @param bool    $load Whether to load them. Default true.
		 * @param WP_Post $post The post being shown.
		 */
		if ( ! apply_filters( 'dtpost_footnote_popups', true, $post ) ) {
			return;
		}

		wp_enqueue_style( self::HANDLE, DTPOST_PLUGIN_URL . 'assets/footnote-popups.css', array(), DTPOST_VERSION );
		wp_enqueue_script(
			self::HANDLE,
			DTPOST_PLUGIN_URL . 'assets/footnote-popups.js',
			array(),
			DTPOST_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			self::HANDLE,
			'window.docxtowpFootnoteLabels = ' . wp_json_encode( self::labels() ) . ';',
			'before'
		);
	}

	/**
	 * The words the script shows, translatable.
	 *
	 * @return array{note: string}
	 */
	public static function labels(): array {
		return array(
			/* translators: %d: the footnote number, shown at the top of the pop-up */
			'note' => __( 'Note %d', 'docxtowp' ),
		);
	}
}
