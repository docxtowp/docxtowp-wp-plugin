<?php
/**
 * The Block preview tab on the preview screen (1.5.11).
 *
 * The content goes through the same steps as publishing, without saving, and
 * WordPress's own block editor components draw the result with the theme's
 * editor styles. Everything it needs is sent when the tab is first opened, so
 * the preview screen itself loads no slower for people who never open it
 * beyond the editor scripts, which the browser keeps.
 *
 * @package DocxToWP
 */

defined( 'ABSPATH' ) || exit;

class DTPost_Block_Preview {

	/** Whether this WordPress has what the tab needs (5.8 and later). */
	public static function available(): bool {
		return function_exists( 'get_block_editor_settings' ) && class_exists( 'WP_Block_Editor_Context' );
	}

	/** Whether an import into this post type is saved as blocks. */
	public static function applies( string $post_type ): bool {
		return dtpost_use_block_format( $post_type );
	}

	/**
	 * The post types the tab is shown for.
	 *
	 * @param string[] $post_types
	 * @return string[]
	 */
	public static function types( array $post_types ): array {
		return self::available() ? array_values( array_filter( $post_types, array( __CLASS__, 'applies' ) ) ) : array();
	}

	/** Loads the tab's script and the block editor packages it draws with. */
	public static function enqueue( string $url, string $version, array $config ): void {
		if ( ! self::available() ) {
			return;
		}

		wp_enqueue_style( 'wp-block-editor' );
		wp_enqueue_script(
			'docxtowp-block-preview',
			$url . 'assets/block-preview.js',
			array( 'wp-api-fetch', 'wp-block-editor', 'wp-block-library', 'wp-blocks', 'wp-compose', 'wp-element' ),
			$version,
			true
		);

		wp_localize_script(
			'docxtowp-block-preview',
			'DOCXTOWP_PREVIEW',
			$config + array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'strings'  => array(
					'loading'     => __( 'Building the preview…', 'docxtowp' ),
					'failed'      => __( 'The preview could not be shown here. Your content is not affected, and you can still publish.', 'docxtowp' ),
					'empty'       => __( 'There is no content to preview yet.', 'docxtowp' ),
					'unavailable' => __( 'The block editor could not be loaded on this screen, so there is no preview. Your content is not affected, and you can still publish.', 'docxtowp' ),
					/* translators: %d: number of blocks */
					'invalid'     => __( 'Blocks the editor would ask you to repair: %d.', 'docxtowp' ),
					'title'       => __( 'Block preview', 'docxtowp' ),
				),
			)
		);
	}

	/**
	 * The content as it would be saved, ready to draw.
	 */
	public static function markup( string $html, string $post_type ): string {
		$prepared = DTPost_Publisher::prepare_content( $html, $post_type );
		$content  = $prepared['content'];

		// The Footnotes block reads its notes from a saved post, and there is
		// none yet. The same notes as a numbered list look the same.
		if ( ! empty( $prepared['notes'] ) ) {
			$content = str_replace(
				DTPost_Footnotes::block_markup(),
				"\n\n" . self::notes_list( $prepared['notes']['notes'] ),
				$content
			);
		}

		return $content;
	}

	/** @param array<int, array{content:string,id:string}> $notes */
	private static function notes_list( array $notes ): string {
		$items = '';
		foreach ( $notes as $note ) {
			$items .= "<!-- wp:list-item -->\n<li>" . $note['content'] . "</li>\n<!-- /wp:list-item -->";
		}

		return "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">" . $items . "</ol>\n<!-- /wp:list -->";
	}

	/**
	 * The editor's settings, theme styles included, and its block definitions.
	 *
	 * The context has no post, as in core's own editor settings endpoint.
	 *
	 * @return array{settings:array<string,mixed>,definitions:array<string,mixed>}
	 */
	public static function editor(): array {
		if ( ! function_exists( 'get_block_editor_server_block_settings' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}

		return array(
			'settings'    => get_block_editor_settings(
				array( 'supportsLayout' => function_exists( 'wp_theme_has_theme_json' ) ? wp_theme_has_theme_json() : false ),
				new WP_Block_Editor_Context()
			),
			'definitions' => get_block_editor_server_block_settings(),
		);
	}

	/**
	 * The AJAX answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function response( string $html, string $post_type, bool $with_editor ): array {
		$out = array( 'content' => self::markup( $html, $post_type ) );

		if ( $with_editor ) {
			// A plugin that prints something while its editor styles load
			// would otherwise break the JSON.
			ob_start();
			try {
				$out += self::editor();
			} finally {
				ob_end_clean();
			}
		}

		return $out;
	}
}
