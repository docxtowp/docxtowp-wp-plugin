<?php
/**
 * What's new and what's coming, shown inside the plugin (1.5.4).
 *
 * The text ships with the plugin rather than being fetched from docxtowp.com:
 * the free plugin updates often enough to keep it fresh, and a screen that
 * phones home just to show release notes is a privacy question for nothing.
 *
 * Keep it in step with docxtowp-landing/src/data/changelog-free.ts (Free) and
 * changelog.ts (Pro) at each release. Upcoming items give a month, never a day:
 * a missed day looks worse than a vague month.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

final class DTPost_Releases {

	/** User meta: the last Free version whose notes this user has opened. */
	const SEEN_META = 'dtpost_seen_release';

	/** User meta: the address this user signed up for release news with. */
	const NOTIFY_META = 'dtpost_notify_signups';

	/**
	 * The free plugin's releases, newest first. The first is this version.
	 *
	 * @return array<int, array{version: string, date: string, title: string, summary: string, items: string[]}>
	 */
	public static function free(): array {
		return array(
			array(
				'version' => '1.5.13',
				'date'    => __( 'January 5, 2027', 'docxtowp' ),
				'title'   => __( 'SEO Check for More Plugins', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'The Import SEO check now reads the SEO title, meta description, focus keyphrase and noindex setting from AIOSEO, SEOPress, SiteSEO and SureRank too, as well as Yoast SEO and Rank Math.', 'docxtowp' ),
					__( 'Its hints name the SEO plugin your site uses, so you know where to set what is missing.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.12',
				'date'    => __( 'January 1, 2027', 'docxtowp' ),
				'title'   => __( 'Image Links', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'A picture linked by its web address, in Markdown or in Word, is downloaded once and the post uses your own copy. If the other site moves or removes it, your post keeps it.', 'docxtowp' ),
					__( 'An image address on a line of its own becomes the picture. One that cannot be downloaded stays as it was, and the preview tells you. Turn it off under Settings, Save linked images.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.11',
				'date'    => __( 'December 26, 2026', 'docxtowp' ),
				'title'   => __( 'Post Templates and Block Preview', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'Pick one of your theme’s templates for the post, such as a full-width layout, on the preview screen. Leave it on Default and nothing changes.', 'docxtowp' ),
					__( 'A Block preview tab shows the post as the blocks it will be saved as, with your theme’s editor styles and your latest edits, before anything is saved.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.10',
				'date'    => __( 'December 24, 2026', 'docxtowp' ),
				'title'   => __( 'FAQ Schema', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'A heading such as FAQs or Frequently asked questions, with questions and answers under it, becomes FAQPage structured data that search engines and AI assistants can read.', 'docxtowp' ),
					__( 'The questions stay on the page as you wrote them, and a post that already has a Yoast SEO, Rank Math or AIOSEO FAQ block is left alone.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.9',
				'date'    => __( 'December 22, 2026', 'docxtowp' ),
				'title'   => __( 'More Embeds', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'A link on a line of its own becomes the real thing for Dailymotion, TED, TikTok, Spotify, SoundCloud, Mixcloud, X/Twitter, Bluesky, Reddit, Pinterest and Canva, as well as YouTube and Vimeo.', 'docxtowp' ),
					__( 'Instagram, Threads, Facebook and LinkedIn posts too, which WordPress cannot embed on its own. A link inside a sentence stays a link.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.8',
				'date'    => __( 'December 20, 2026', 'docxtowp' ),
				'title'   => __( 'Footnote Pop-ups', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'Hover over or tap a footnote number to read the note in a small pop-up, the way Wikipedia does. The notes still sit at the end of the post.', 'docxtowp' ),
					__( 'Works on every post with footnotes, including ones imported before. A new setting, on by default, turns it off.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.7',
				'date'    => __( 'December 18, 2026', 'docxtowp' ),
				'title'   => __( 'Section Groups', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'A new setting, off by default: each Heading 2 to 6 and everything under it goes into a Group block saved as a section, with smaller headings nested inside bigger ones.', 'docxtowp' ),
					__( 'Screen readers and search engines get a proper outline, and you can move or style a whole section at once. Footnotes stay outside. In the classic editor the same parts go into plain section tags.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.6',
				'date'    => __( 'December 15, 2026', 'docxtowp' ),
				'title'   => __( 'Captions', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'A caption added with Word’s Insert Caption becomes the Image or Table block’s own caption, not a separate paragraph.', 'docxtowp' ),
					__( 'Works with captions above or below, and with translated or custom caption styles.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.5',
				'date'    => __( 'December 12, 2026', 'docxtowp' ),
				'title'   => __( 'WordPress 7.2', 'docxtowp' ),
				'summary' => '',
				'items'   => array(
					__( 'Tested with WordPress 7.2.', 'docxtowp' ),
					__( 'The latest Pro releases on this screen: AI improves published posts and the new screens.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.4',
				'date'    => __( 'December 11, 2026', 'docxtowp' ),
				'title'   => __( 'New Screens', 'docxtowp' ),
				'summary' => __( 'A cleaner look for every screen, with what is new and what is coming shown inside the plugin.', 'docxtowp' ),
				'items'   => array(
					__( 'One header on every DocxToWP screen, with the version, a menu to each screen and a Feature request form.', 'docxtowp' ),
					__( 'A tidier Import screen: the document you choose shows as a card, and you can remove a featured image with one click.', 'docxtowp' ),
					__( 'Settings grouped into cards, with switches for the on and off options.', 'docxtowp' ),
					__( 'This What’s New screen: release notes for the free plugin and Pro, what is coming next, and help articles.', 'docxtowp' ),
					__( 'Optional release news by email. Nothing is sent unless you ask for it.', 'docxtowp' ),
					__( 'Links to the documentation, support, the changelog and sponsoring at the foot of every screen.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.3',
				'date'    => __( 'December 8, 2026', 'docxtowp' ),
				'title'   => __( 'Import SEO Check', 'docxtowp' ),
				'summary' => __( 'A score out of 10 for SEO basics after every import, with what to fix.', 'docxtowp' ),
				'items'   => array(
					__( 'Ten checks: SEO title and meta description length, a short slug, the focus keyphrase, 300+ words, headings, image alt text, an internal link and whether search engines can index the post.', 'docxtowp' ),
					__( 'The score updates as you edit on the preview screen, and shows again after you publish.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.2',
				'date'    => __( 'December 2, 2026', 'docxtowp' ),
				'title'   => __( 'New Name, Everywhere', 'docxtowp' ),
				'summary' => __( 'The admin menu, page titles and Site Health check now say DocxToWP too.', 'docxtowp' ),
				'items'   => array(
					__( 'The new name shows inside the plugin as well: the admin menu, page titles, the Pro page and the Site Health check. Nothing else changes.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.1',
				'date'    => __( 'December 2, 2026', 'docxtowp' ),
				'title'   => __( 'New Name', 'docxtowp' ),
				'summary' => __( 'The free plugin is now called DocxToWP, the same name as the website and DocxToWP Pro.', 'docxtowp' ),
				'items'   => array(
					__( 'Renamed from DocxToPost to DocxToWP. Your settings and imported posts are untouched.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.0',
				'date'    => __( 'November 20, 2026', 'docxtowp' ),
				'title'   => __( 'Footnotes', 'docxtowp' ),
				'summary' => __( 'Footnotes and endnotes in a Word document come across with the post.', 'docxtowp' ),
				'items'   => array(
					__( 'In the block editor they use the WordPress Footnotes block. In the classic editor they become a numbered list of notes at the end of the post, linked both ways.', 'docxtowp' ),
					__( 'Footnotes and endnotes share one list, in the order they appear. Formatting and links in a note are kept.', 'docxtowp' ),
				),
			),
		);
	}

	/**
	 * Recent DocxToWP Pro releases, newest first. A short list: the full one is
	 * on the changelog.
	 *
	 * @return array<int, array{version: string, date: string, title: string, items: string[]}>
	 */
	public static function pro(): array {
		return array(
			array(
				'version' => '1.6.14',
				'date'    => __( 'January 5, 2027', 'docxtowp' ),
				'title'   => __( 'More SEO Plugins', 'docxtowp' ),
				'items'   => array(
					__( 'The SEO title, meta description and focus keyphrase in the document fill in AIOSEO, SEOPress, SiteSEO and SureRank too, as they do Yoast SEO and Rank Math.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.13',
				'date'    => __( 'January 1, 2027', 'docxtowp' ),
				'title'   => __( 'Image Links', 'docxtowp' ),
				'items'   => array(
					__( 'The same as the free plugin, for every document in a bulk import too, with WebP conversion and no second copy of a picture you already have.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.12',
				'date'    => __( 'December 28, 2026', 'docxtowp' ),
				'title'   => __( 'Custom Fields and ACF', 'docxtowp' ),
				'items'   => array(
					__( 'A line such as Price: 49 in the document fills the custom field you matched it to, in WordPress or in Advanced Custom Fields.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.11',
				'date'    => __( 'December 26, 2026', 'docxtowp' ),
				'title'   => __( 'Post Templates and Block Preview', 'docxtowp' ),
				'items'   => array(
					__( 'The same template menu and Block preview as the free plugin, and one template for a whole bulk import.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.10',
				'date'    => __( 'December 24, 2026', 'docxtowp' ),
				'title'   => __( 'FAQ Schema', 'docxtowp' ),
				'items'   => array(
					__( 'The same FAQ schema as the free plugin, for bulk imports, Elementor layouts and AI agent drafts too.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.9',
				'date'    => __( 'December 22, 2026', 'docxtowp' ),
				'title'   => __( 'More Embeds', 'docxtowp' ),
				'items'   => array(
					__( 'The same embeds as the free plugin, in Elementor layouts too: Dailymotion plays in a Video widget, and the rest are drawn in a Text Editor widget.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.8',
				'date'    => __( 'December 20, 2026', 'docxtowp' ),
				'title'   => __( 'Footnote Pop-ups', 'docxtowp' ),
				'items'   => array(
					__( 'Footnote pop-ups, the same as in the free plugin, for posts built with blocks, the classic editor or an Elementor layout.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.7',
				'date'    => __( 'December 18, 2026', 'docxtowp' ),
				'title'   => __( 'Section Groups', 'docxtowp' ),
				'items'   => array(
					__( 'The Section groups setting, the same as in the free plugin.', 'docxtowp' ),
					__( 'Add sections to existing posts: gives posts you already have sections in bulk, with a revision first and an undo for the whole run.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.6',
				'date'    => __( 'December 15, 2026', 'docxtowp' ),
				'title'   => __( 'Captions', 'docxtowp' ),
				'items'   => array(
					__( 'Word captions become Image and Table block captions, and the Elementor Image widget’s caption.', 'docxtowp' ),
					__( 'Word’s Quote style becomes a Quote block, and Header Rows become real table headers.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.5',
				'date'    => __( 'December 12, 2026', 'docxtowp' ),
				'title'   => __( 'New Screens', 'docxtowp' ),
				'items'   => array(
					__( 'One header on every Pro screen, with tabs, a Feature request form and a What’s New screen.', 'docxtowp' ),
					__( 'Settings in tabs and cards, with switches for the on and off options.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.4',
				'date'    => __( 'December 11, 2026', 'docxtowp' ),
				'title'   => __( 'AI Improves Published Posts', 'docxtowp' ),
				'items'   => array(
					__( 'Claude or Cursor improves a copy of a live post, with the SEO score before and after.', 'docxtowp' ),
					__( 'You review it next to the original, and the live post changes only when you approve.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.3',
				'date'    => __( 'December 8, 2026', 'docxtowp' ),
				'title'   => __( 'AI Improves Drafts', 'docxtowp' ),
				'items'   => array(
					__( 'Claude or Cursor fixes the failed SEO checks in an imported draft: SEO fields, headings, alt text and links to your own posts.', 'docxtowp' ),
					__( 'Every change is saved as a revision first. Drafts only: the AI never publishes.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.2',
				'date'    => __( 'December 7, 2026', 'docxtowp' ),
				'title'   => __( 'AI SEO Block', 'docxtowp' ),
				'items'   => array(
					__( 'The SEO suggestions ChatGPT, Claude or Gemini write at the end of an article go into Yoast SEO or Rank Math, not into the post.', 'docxtowp' ),
					__( 'A score out of 10 for SEO basics after every import.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.1',
				'date'    => __( 'December 6, 2026', 'docxtowp' ),
				'title'   => __( 'Repair Older Imports', 'docxtowp' ),
				'items'   => array(
					__( 'A button in Settings corrects posts imported by earlier versions. Nothing changes until you press it.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.6.0',
				'date'    => __( 'November 22, 2026', 'docxtowp' ),
				'title'   => __( 'AI Agents', 'docxtowp' ),
				'items'   => array(
					__( 'Connect Claude Code, Claude Desktop or Cursor to your site. Ask the AI to write a post, and it arrives as a formatted WordPress draft for you to review.', 'docxtowp' ),
					__( 'Headings, lists, tables, images, categories, tags, Yoast SEO or Rank Math fields and Elementor layouts, the same as an upload.', 'docxtowp' ),
				),
			),
			array(
				'version' => '1.5.5',
				'date'    => __( 'November 20, 2026', 'docxtowp' ),
				'title'   => __( 'Original Post Dates', 'docxtowp' ),
				'items'   => array(
					__( 'Posts can keep the document’s date instead of the day you imported them, which matters when moving an archive.', 'docxtowp' ),
					__( 'Bulk Import has the same choice for the whole batch, and a date in the future is never used.', 'docxtowp' ),
				),
			),
		);
	}

	/** How many Pro changes the What's New screen lists, for the header pill. */
	public static function pro_feature_count(): int {
		return array_sum( array_map( static fn( $r ) => count( $r['items'] ), self::pro() ) );
	}

	/**
	 * Help articles on docxtowp.com for the Knowledgebase card. Only posts that
	 * are published on the site: check the slug exists before adding one.
	 *
	 * @return array<int, array{title: string, url: string}>
	 */
	public static function knowledgebase(): array {
		$posts = array(
			'how-to-import-word-doc-to-wordpress'        => __( 'Import a Word document and keep its formatting', 'docxtowp' ),
			'import-word-documents-images-wordpress'     => __( 'Get the images from a Word document into WordPress', 'docxtowp' ),
			'convert-google-doc-to-wordpress-post'       => __( 'Convert a Google Doc to a WordPress post', 'docxtowp' ),
			'import-markdown-to-wordpress'               => __( 'Import Markdown (.md) files', 'docxtowp' ),
			'import-word-to-wordpress-as-blocks'         => __( 'Import as real blocks, not one Classic block', 'docxtowp' ),
			'word-headings-not-importing-wordpress'      => __( 'Headings import as normal text', 'docxtowp' ),
			'word-tables-to-wordpress'                   => __( 'Move Word tables without breaking them', 'docxtowp' ),
			'embed-youtube-video-wordpress-from-word'    => __( 'Embed a YouTube video from a Word document', 'docxtowp' ),
			'word-footnotes-to-wordpress'                => __( 'Keep Word footnotes', 'docxtowp' ),
			'why-word-documents-lose-layout-in-wordpress' => __( 'Why a document loses its layout', 'docxtowp' ),
			'ai-blog-post-seo-checklist'                 => __( 'SEO checklist for AI-written posts', 'docxtowp' ),
		);

		$out = array();
		foreach ( $posts as $slug => $title ) {
			$out[] = array(
				'title' => $title,
				'url'   => 'https://docxtowp.com/blog/' . $slug,
			);
		}
		return $out;
	}

	/**
	 * What's coming, by version. Shown only: release news is one sign-up for
	 * every release, not one per feature.
	 *
	 * @return array<int, array{version: string, product: string, month: string, title: string, summary: string}>
	 */
	public static function upcoming(): array {
		return array(
			array(
				'version' => '1.7.0',
				'product' => 'pro',
				'month'   => __( 'January 2027', 'docxtowp' ),
				'title'   => __( 'WP-CLI', 'docxtowp' ),
				'summary' => __( 'Import, bulk import and repair from the command line, for agencies and scripted migrations.', 'docxtowp' ),
			),
			array(
				'version' => '1.7.1',
				'product' => 'pro',
				'month'   => __( 'January 2027', 'docxtowp' ),
				'title'   => __( 'Linked documents', 'docxtowp' ),
				'summary' => __( 'Posts remember the Google Doc they came from. When the doc changes, the update waits for your approval on the Post Updates screen.', 'docxtowp' ),
			),
			array(
				'version' => '1.7.2',
				'product' => 'pro',
				'month'   => __( 'January 2027', 'docxtowp' ),
				'title'   => __( 'Divi layouts', 'docxtowp' ),
				'summary' => __( 'Import a Word document as Divi sections, rows and modules you can edit in the Divi Builder. Divi 5 first.', 'docxtowp' ),
			),
			array(
				'version' => '1.7.3',
				'product' => 'pro',
				'month'   => __( 'January 2027', 'docxtowp' ),
				'title'   => __( 'WPBakery layouts', 'docxtowp' ),
				'summary' => __( 'Import a Word document as WPBakery rows, columns and elements you can edit in the page builder.', 'docxtowp' ),
			),
			array(
				'version' => '1.7.4',
				'product' => 'pro',
				'month'   => __( 'February 2027', 'docxtowp' ),
				'title'   => __( 'GenerateBlocks layouts', 'docxtowp' ),
				'summary' => __( 'Turn each section of a document into GenerateBlocks containers, for GeneratePress landing pages.', 'docxtowp' ),
			),
		);
	}

	/** Whether this user has not yet opened this version's notes. */
	public static function unseen( int $user_id ): bool {
		return $user_id > 0 && version_compare( (string) get_user_meta( $user_id, self::SEEN_META, true ), DTPOST_VERSION, '<' );
	}

	public static function mark_seen( int $user_id ): void {
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, self::SEEN_META, DTPOST_VERSION );
		}
	}

	/** The address this user gets release news at, or '' if they never signed up. */
	public static function subscribed( int $user_id ): string {
		$email = get_user_meta( $user_id, self::NOTIFY_META, true );
		return is_string( $email ) ? $email : '';
	}
}
