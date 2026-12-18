<?php
/**
 * Section groups (1.5.7): each heading and everything under it in a Group
 * block saved as <section>.
 *
 * A post made of headings and paragraphs is flat: nothing in the markup says
 * which paragraphs belong to which heading. Wrapping each Heading 2 to 6 and
 * its content in <section>, with smaller headings nested inside bigger ones,
 * gives screen readers and search engines a real outline, and lets an editor
 * move, style or hide a whole section as one block.
 *
 * It works on finished block markup, after DTPost_Blocks::serialize(), so it
 * only ever moves whole blocks and never touches what is inside them.
 *
 * What stays outside a section:
 * - anything before the first heading (an introduction);
 * - the Footnotes block, and anything after it;
 * - everything, when a Heading 1 appears in the body: it closes every open
 *   section and starts none, because the post title is the only level above
 *   a Heading 2.
 *
 * Posts saved as classic HTML get the same outline with plain <section> tags
 * instead (wrap_html()).
 *
 * Content is returned unchanged when there is nothing to do or anything is
 * uncertain: no block markup, no top-level Heading 2 to 6, sections already
 * there, or loose classic HTML between blocks (a Group block cannot hold it).
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

class DTPost_Sections {

	/** Settings key. Off by default: it changes how posts are built, so it is the site owner's choice. */
	public const OPT = 'dtpost_section_groups';

	public static function enabled(): bool {
		return 1 === (int) get_option( self::OPT, 0 );
	}

	/**
	 * Whether the content already has a Group block saved as <section>.
	 */
	public static function has_sections( string $content ): bool {
		return 1 === preg_match( '/<!--\s+wp:group\s+\{[^>]*?"tagName":"section"/', $content );
	}

	/**
	 * Why the content cannot be given sections, or '' when it can.
	 *
	 * @return string '' | 'classic' | 'sections' | 'headings' | 'mixed'
	 */
	public static function problem( string $content ): string {
		if ( ! function_exists( 'parse_blocks' ) || ! str_contains( $content, '<!-- wp:' ) ) {
			return 'classic';
		}
		if ( self::has_sections( $content ) ) {
			return 'sections';
		}

		$has_heading = false;
		foreach ( parse_blocks( $content ) as $block ) {
			if ( null === $block['blockName'] ) {
				if ( '' !== trim( (string) $block['innerHTML'] ) ) {
					return 'mixed';
				}
				continue;
			}
			if ( 'core/heading' === $block['blockName'] && self::level( $block ) >= 2 ) {
				$has_heading = true;
			}
		}

		return $has_heading ? '' : 'headings';
	}

	/**
	 * Wraps each top-level Heading 2 to 6 and the blocks under it in a section.
	 *
	 * @param string $content Block markup.
	 * @return string The content with sections, or unchanged (see the class note).
	 */
	public static function wrap( string $content ): string {
		if ( '' !== self::problem( $content ) ) {
			return $content;
		}

		$out         = array();
		$stack       = array(); // Open sections: [ 'level' => int, 'parts' => string[] ].
		$after_notes = false;

		foreach ( parse_blocks( $content ) as $block ) {
			$name = $block['blockName'];
			if ( null === $name ) {
				continue; // Whitespace between blocks; problem() refused anything else.
			}

			$html = trim( serialize_block( $block ) );

			if ( $after_notes || 'core/footnotes' === $name ) {
				self::close( $stack, $out, 0 );
				$out[]       = $html;
				$after_notes = true;
				continue;
			}

			if ( 'core/heading' === $name ) {
				$level = self::level( $block );
				// A heading ends every open section at its own level or deeper.
				self::close( $stack, $out, $level );
				if ( $level >= 2 ) {
					$stack[] = array(
						'level' => $level,
						'parts' => array( $html ),
					);
					continue;
				}
			}

			if ( $stack ) {
				$stack[ count( $stack ) - 1 ]['parts'][] = $html;
			} else {
				$out[] = $html;
			}
		}

		self::close( $stack, $out, 0 );

		return implode( "\n\n", $out );
	}

	/**
	 * The same for classic HTML: each top-level Heading 2 to 6 and what
	 * follows it in a plain <section>, nested the same way (owner, 18 Dec
	 * 2026: on a Classic Editor site the setting otherwise did nothing).
	 *
	 * The parser's footnotes list (<ol class="footnotes">) and anything after
	 * it stay outside, like the Footnotes block. Unchanged when there is no
	 * top-level Heading 2 to 6, when it already has a <section>, or when the
	 * HTML cannot be read.
	 *
	 * @param string $html Classic HTML from the parser.
	 */
	public static function wrap_html( string $html ): string {
		if ( '' === trim( $html ) || false !== stripos( $html, '<section' ) || ! preg_match( '/<h[2-6][\s>]/i', $html ) ) {
			return $html;
		}

		libxml_use_internal_errors( true );
		$dom = new DOMDocument();
		$ok  = $dom->loadHTML(
			'<meta http-equiv="Content-Type" content="text/html; charset=utf-8"><body>' . $html . '</body>',
			LIBXML_HTML_NODEFDTD | LIBXML_NONET
		);
		libxml_clear_errors();
		$body = $ok ? $dom->getElementsByTagName( 'body' )->item( 0 ) : null;
		if ( ! $body ) {
			return $html;
		}

		$out         = array();
		$stack       = array();
		$after_notes = false;
		$opened      = false;

		foreach ( iterator_to_array( $body->childNodes ) as $node ) {
			if ( XML_TEXT_NODE === $node->nodeType && '' === trim( $node->textContent ) ) {
				continue;
			}
			$part = trim( (string) $dom->saveHTML( $node ) );
			$tag  = XML_ELEMENT_NODE === $node->nodeType ? strtolower( $node->nodeName ) : '';

			$is_notes = 'ol' === $tag && preg_match( '/(^|\s)footnotes(\s|$)/', (string) $node->getAttribute( 'class' ) );
			if ( $after_notes || $is_notes ) {
				self::close_html( $stack, $out, 0 );
				$out[]       = $part;
				$after_notes = true;
				continue;
			}

			if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
				$level = (int) $m[1];
				self::close_html( $stack, $out, $level );
				if ( $level >= 2 ) {
					$stack[] = array(
						'level' => $level,
						'parts' => array( $part ),
					);
					$opened  = true;
					continue;
				}
			}

			if ( $stack ) {
				$stack[ count( $stack ) - 1 ]['parts'][] = $part;
			} else {
				$out[] = $part;
			}
		}

		self::close_html( $stack, $out, 0 );

		// A Heading 2 to 6 found only inside something else (a table, a box)
		// opens nothing: keep the HTML exactly as it came.
		return $opened ? implode( "\n", $out ) : $html;
	}

	/**
	 * close() for classic HTML.
	 *
	 * @param array<int, array{level:int, parts:string[]}> $stack
	 * @param string[]                                      $out
	 */
	private static function close_html( array &$stack, array &$out, int $level ): void {
		while ( $stack && $stack[ count( $stack ) - 1 ]['level'] >= $level ) {
			$section = array_pop( $stack );
			$html    = "<section>\n" . implode( "\n", $section['parts'] ) . "\n</section>";
			if ( $stack ) {
				$stack[ count( $stack ) - 1 ]['parts'][] = $html;
			} else {
				$out[] = $html;
			}
		}
	}

	/**
	 * Closes open sections from the innermost out, while their level is at
	 * least $level (0 closes them all). Each closed section goes into the one
	 * around it, or into the post.
	 *
	 * @param array<int, array{level:int, parts:string[]}> $stack
	 * @param string[]                                      $out
	 */
	private static function close( array &$stack, array &$out, int $level ): void {
		while ( $stack && $stack[ count( $stack ) - 1 ]['level'] >= $level ) {
			$section = array_pop( $stack );
			$html    = self::group( $section['parts'] );
			if ( $stack ) {
				$stack[ count( $stack ) - 1 ]['parts'][] = $html;
			} else {
				$out[] = $html;
			}
		}
	}

	/**
	 * A Group block saved as <section>, in the form the block editor saves it:
	 * no layout classes in the markup (WordPress adds those when the page is
	 * shown), inner blocks straight after the opening tag.
	 *
	 * @param string[] $parts Serialized inner blocks.
	 */
	private static function group( array $parts ): string {
		return '<!-- wp:group {"tagName":"section","layout":{"type":"constrained"}} -->' . "\n"
			. '<section class="wp-block-group">' . implode( "\n\n", $parts ) . '</section>' . "\n"
			. '<!-- /wp:group -->';
	}

	/**
	 * A heading block's level. The block editor leaves out level 2, its default.
	 *
	 * @param array<string, mixed> $block A parsed block.
	 */
	private static function level( array $block ): int {
		$level = (int) ( $block['attrs']['level'] ?? 2 );
		return ( $level >= 1 && $level <= 6 ) ? $level : 2;
	}
}
