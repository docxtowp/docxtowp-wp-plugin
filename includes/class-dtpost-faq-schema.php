<?php
/**
 * FAQ schema (1.5.10): a Frequently Asked Questions section in a document
 * becomes FAQPage structured data on the published post.
 *
 * What counts as the section: a heading such as "FAQ", "FAQs", "Frequently
 * asked questions", "Questions and answers" or "Q&A", optionally followed by
 * "about …" or "for …". Everything after it, up to the next heading of the
 * same or a higher level, is read as questions and answers:
 *
 *   - a smaller heading is a question, and what follows it is the answer;
 *   - a paragraph that is all bold and ends with "?" is a question;
 *   - a paragraph starting "Q:" is a question, and a leading "A:" is dropped
 *     from the answer;
 *   - a details block (Gutenberg's Details) is a question in its summary and
 *     an answer in the rest.
 *
 * Nothing in the post changes. At import the post is only marked (META holds
 * how many questions were found). On the page, the schema is read from the
 * post as it is now, so it always matches what readers see, even after the
 * post is edited. Posts written by hand are never marked, so they are left
 * alone.
 *
 * One FAQPage per page: nothing is printed for a post that already has a
 * Yoast SEO, Rank Math or AIOSEO FAQ block, Rank Math FAQ schema, or FAQPage
 * markup of its own, nor for a password-protected post. The same class ships
 * in DocxToWP Pro as DWP_Faq_Schema, and a site with both prints it once.
 *
 * Google stopped showing FAQ rich results for every site on 7 May 2026. Other
 * search engines and AI assistants can still read the data, which is all this
 * promises.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

final class DTPost_Faq_Schema {

	/** The setting. On unless switched off. */
	public const OPT = 'dtpost_faq_schema';

	/** Post meta set at import: how many questions the FAQ section had. */
	public const META = '_dtpost_faq';

	/** The same mark from DocxToWP Pro, so either plugin can print it. */
	public const OTHER_META = '_dwp_faq';

	/** Defined once the schema is printed, so a site with both plugins prints one. */
	public const PRINTED = 'DOCXTOWP_FAQ_SCHEMA_PRINTED';

	/** At most this many questions go into the schema. */
	private const MAX = 50;

	/** Elements read as one piece. Anything else is a container and is looked into. */
	private const LEAVES = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'ul', 'ol', 'dl', 'table', 'blockquote', 'pre', 'figure', 'details', 'hr' );

	/** Tags kept in an answer: the ones Google lists for FAQ answers. */
	private const ANSWER_TAGS = '<p><br><ul><ol><li><a><strong><b><em><i><h3><h4><h5><h6>';

	public static function init(): void {
		add_action( 'wp_head', array( self::class, 'print_schema' ), 20 );
	}

	/** On by default: it adds data to the page and changes nothing in the post. */
	public static function enabled(): bool {
		return (bool) get_option( self::OPT, 1 );
	}

	/**
	 * How many questions an imported post's FAQ section has, for META. 0 when
	 * the setting is off or there is no FAQ section.
	 */
	public static function count_for_import( string $html ): int {
		return self::enabled() ? count( self::extract( $html ) ) : 0;
	}

	/**
	 * Whether a heading's text names an FAQ section.
	 */
	public static function is_faq_heading( string $text ): bool {
		$t = strtolower( trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) ) );
		$t = rtrim( $t, " \t:.!?-" );
		return 1 === preg_match(
			'~^(?:faqs?|f\.a\.q\.?s?|frequently asked questions(?:\s*\(faqs?\))?|questions and answers|questions & answers|q\s*(?:&|and)\s*a|common questions)(?:\s+(?:about|for|on|regarding)\b.*)?$~u',
			$t
		);
	}

	/**
	 * The questions and answers in the first FAQ section of some HTML.
	 *
	 * @return array<int, array{question: string, answer: string}>
	 */
	public static function extract( string $html ): array {
		if ( '' === trim( $html ) || false === stripos( $html, '<h' ) ) {
			return array();
		}

		// Block comments carry no content.
		$html = (string) preg_replace( '/<!--.*?-->/s', '', $html );

		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$root = $doc->documentElement;
		if ( ! $root ) {
			return array();
		}

		// Footnote numbers are not part of a question or an answer.
		foreach ( iterator_to_array( $doc->getElementsByTagName( 'sup' ) ) as $sup ) {
			$sup->parentNode->removeChild( $sup );
		}

		$leaves = array();
		self::flatten( $root, $leaves );

		// The FAQ heading and its level.
		$start = -1;
		$level = 0;
		foreach ( $leaves as $i => $node ) {
			$lvl = self::heading_level( $node );
			if ( $lvl && self::is_faq_heading( $node->textContent ) ) {
				$start = $i;
				$level = $lvl;
				break;
			}
		}
		if ( $start < 0 ) {
			return array();
		}

		$pairs   = array();
		$current = null;
		$answer  = array();

		$close = static function () use ( &$pairs, &$current, &$answer ): void {
			if ( null !== $current ) {
				$text = self::clean_answer( implode( '', $answer ) );
				if ( '' !== $text ) {
					$pairs[] = array(
						'question' => $current,
						'answer'   => $text,
					);
				}
			}
			$current = null;
			$answer  = array();
		};

		$count = count( $leaves );
		for ( $i = $start + 1; $i < $count; $i++ ) {
			$node = $leaves[ $i ];
			$lvl  = self::heading_level( $node );

			// The section ends at the next heading of its own level or higher.
			if ( $lvl && $lvl <= $level ) {
				break;
			}

			if ( $lvl ) {
				$close();
				$current = self::text( $node );
				continue;
			}

			$tag = strtolower( $node->nodeName );

			if ( 'details' === $tag ) {
				$close();
				$summary = null;
				foreach ( $node->childNodes as $child ) {
					if ( XML_ELEMENT_NODE === $child->nodeType && 'summary' === strtolower( $child->nodeName ) ) {
						$summary = $child;
						break;
					}
				}
				if ( $summary ) {
					$current = self::text( $summary );
					$node->removeChild( $summary );
					$answer[] = self::inner_html( $node );
					$close();
				}
				continue;
			}

			if ( 'p' === $tag ) {
				$text = self::text( $node );

				if ( preg_match( '/^(?:q|question)\s*(?::\s*|[.)]\s+)(\S.*)$/iu', $text, $m ) ) {
					$close();
					$current = trim( $m[1] );
					continue;
				}

				if ( self::is_bold_question( $node, $text ) ) {
					$close();
					$current = $text;
					continue;
				}

				if ( null !== $current && ! $answer ) {
					// "A: …" at the start of an answer.
					self::strip_answer_prefix( $node );
				}
			}

			// Pictures and rules are not answer text.
			if ( in_array( $tag, array( 'figure', 'hr' ), true ) ) {
				continue;
			}

			if ( null !== $current ) {
				$answer[] = $doc->saveHTML( $node );
			}
		}
		$close();

		return array_slice( $pairs, 0, self::MAX );
	}

	/**
	 * The FAQPage structured data for some questions and answers.
	 *
	 * @param array<int, array{question: string, answer: string}> $pairs
	 * @return array<string, mixed>
	 */
	public static function schema( array $pairs ): array {
		$entities = array();
		foreach ( $pairs as $pair ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $pair['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $pair['answer'],
				),
			);
		}
		return array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);
	}

	/**
	 * Whether a post already has FAQ structured data from somewhere else.
	 */
	public static function has_other_faq( WP_Post $post ): bool {
		$content = (string) $post->post_content;
		if ( preg_match( '~<!--\s*wp:(?:yoast/faq-block|rank-math/faq-block|aioseo/faq)\b~', $content ) ) {
			return true;
		}
		if ( false !== stripos( $content, '"FAQPage"' ) ) {
			return true;
		}
		return '' !== (string) get_post_meta( $post->ID, 'rank_math_schema_FAQPage', true );
	}

	/** Prints the FAQPage script in the page head of a marked post. */
	public static function print_schema(): void {
		$json = self::schema_json();
		if ( '' === $json ) {
			return;
		}
		define( self::PRINTED, true );
		echo "<script type=\"application/ld+json\" class=\"docxtowp-faq-schema\">{$json}</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON from wp_json_encode() with JSON_HEX_TAG.
	}

	/**
	 * The JSON for this page, or '' when nothing should be printed.
	 */
	public static function schema_json(): string {
		if ( ! self::enabled() || defined( self::PRINTED ) || ! is_singular() ) {
			return '';
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
			return '';
		}

		$marked = (int) get_post_meta( $post->ID, self::META, true ) > 0 || (int) get_post_meta( $post->ID, self::OTHER_META, true ) > 0;
		if ( ! $marked || self::has_other_faq( $post ) ) {
			return '';
		}

		/**
		 * Filters whether FAQ schema is printed for this post.
		 *
		 * @since 1.5.10
		 *
		 * @param bool    $print Whether to print it. Default true.
		 * @param WP_Post $post  The post being shown.
		 */
		if ( ! apply_filters( 'dtpost_faq_schema', true, $post ) ) {
			return '';
		}

		$pairs = self::extract( (string) $post->post_content );
		if ( ! $pairs ) {
			return '';
		}

		return (string) wp_json_encode( self::schema( $pairs ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
	}

	// ── Helpers ──────────────────────────────────────────────────────────────

	/**
	 * Collects the block-level elements in document order, looking inside
	 * containers such as Group blocks and section tags.
	 *
	 * @param array<int, DOMElement> $out
	 */
	private static function flatten( DOMNode $node, array &$out ): void {
		foreach ( $node->childNodes as $child ) {
			if ( XML_ELEMENT_NODE !== $child->nodeType ) {
				continue;
			}
			if ( in_array( strtolower( $child->nodeName ), self::LEAVES, true ) ) {
				$out[] = $child;
			} else {
				self::flatten( $child, $out );
			}
		}
	}

	private static function heading_level( DOMNode $node ): int {
		return preg_match( '/^h([1-6])$/i', $node->nodeName, $m ) ? (int) $m[1] : 0;
	}

	/** Text with spaces tidied. */
	private static function text( DOMNode $node ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', $node->textContent ) );
	}

	/** A paragraph that is all bold and ends with "?". */
	private static function is_bold_question( DOMElement $p, string $text ): bool {
		if ( '' === $text || '?' !== mb_substr( $text, -1 ) || mb_strlen( $text ) > 300 ) {
			return false;
		}
		$bold = '';
		foreach ( $p->getElementsByTagName( '*' ) as $el ) {
			if ( in_array( strtolower( $el->nodeName ), array( 'strong', 'b' ), true ) ) {
				$bold .= ' ' . $el->textContent;
			}
		}
		return trim( (string) preg_replace( '/\s+/u', ' ', $bold ) ) === $text;
	}

	/**
	 * Removes a leading "A:" or "Answer:" from a paragraph, from its first
	 * piece of text, and drops a bold or italic tag left empty by that.
	 */
	private static function strip_answer_prefix( DOMElement $p ): void {
		$xpath = new DOMXPath( $p->ownerDocument );
		foreach ( $xpath->query( './/text()', $p ) as $text ) {
			if ( '' === trim( $text->nodeValue ) ) {
				continue;
			}
			$new = preg_replace( '/^\s*(?:a|answer)\s*(?::\s*|[.)]\s+(?=\S))/iu', '', $text->nodeValue, 1, $hits );
			if ( $hits ) {
				$text->nodeValue = (string) $new;
				$parent          = $text->parentNode;
				if ( '' === trim( $text->nodeValue ) && $parent !== $p && '' === trim( $parent->textContent ) ) {
					$parent->parentNode->removeChild( $parent );
				}
			}
			return;
		}
	}

	private static function inner_html( DOMNode $node ): string {
		$html = '';
		foreach ( $node->childNodes as $child ) {
			$html .= $node->ownerDocument->saveHTML( $child );
		}
		return $html;
	}

	/**
	 * An answer as Google accepts it: only the tags it lists, links keeping
	 * just their address, every other attribute removed.
	 */
	private static function clean_answer( string $html ): string {
		$html = strip_tags( $html, self::ANSWER_TAGS );
		$html = (string) preg_replace_callback(
			'~<a\b([^>]*)>~i',
			static function ( array $m ): string {
				return preg_match( '~\bhref\s*=\s*(["\'])(https?://[^"\']+|/[^"\']*)\1~i', $m[1], $h )
					? '<a href="' . $h[2] . '">'
					: '<a>';
			},
			$html
		);
		$html = (string) preg_replace( '~<(p|br|ul|ol|li|strong|b|em|i|h[3-6])\b[^>]*>~i', '<$1>', $html );
		$html = (string) preg_replace( '~<(p|li|strong|b|em|i)>\s*</\1>~i', '', $html );
		$html = trim( (string) preg_replace( '/\s+/u', ' ', $html ) );
		// No spaces around block tags: "<ul> <li>" becomes "<ul><li>".
		$html = (string) preg_replace( '~\s*(</?(?:p|ul|ol|li|h[3-6])>)\s*~i', '$1', $html );

		return '' === trim( strip_tags( $html ) ) ? '' : $html;
	}
}
