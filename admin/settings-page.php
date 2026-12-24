<?php
/**
 * Admin page: Plugin settings.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'docxtowp' ) );
}

$saved = false;
if ( isset( $_POST['dtpost_settings_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['dtpost_settings_nonce'] ), 'dtpost_save_settings' ) ) {
	// Save default post type.
	$public_types        = array_keys( get_post_types( array( 'public' => true ) ) );
	$new_post_type       = sanitize_key( $_POST['dtpost_default_post_type'] ?? 'post' );
	$new_post_type       = in_array( $new_post_type, $public_types, true ) ? $new_post_type : 'post';
	update_option( 'dtpost_default_post_type', $new_post_type );

	// Save content format.
	$allowed_formats = array( 'auto', 'blocks', 'classic' );
	$new_format      = sanitize_key( $_POST['dtpost_content_format'] ?? 'auto' );
	update_option( 'dtpost_content_format', in_array( $new_format, $allowed_formats, true ) ? $new_format : 'auto' );

	$new_title_case = sanitize_key( $_POST['dtpost_filename_title_case'] ?? DTPost_Title::SENTENCE );
	update_option(
		'dtpost_filename_title_case',
		in_array( $new_title_case, DTPost_Title::modes(), true ) ? $new_title_case : DTPost_Title::SENTENCE
	);
	update_option( 'dtpost_convert_embeds', isset( $_POST['dtpost_convert_embeds'] ) ? 1 : 0 );
	update_option( DTPost_Linked_Images::OPT, isset( $_POST[ DTPost_Linked_Images::OPT ] ) ? 1 : 0 );
	update_option( DTPost_Sections::OPT, isset( $_POST[ DTPost_Sections::OPT ] ) ? 1 : 0 );
	update_option( DTPost_Footnote_Popups::OPT, isset( $_POST[ DTPost_Footnote_Popups::OPT ] ) ? 1 : 0 );
	update_option( DTPost_Faq_Schema::OPT, isset( $_POST[ DTPost_Faq_Schema::OPT ] ) ? 1 : 0 );

	// Save default category.
	update_option( 'dtpost_default_category', absint( $_POST['dtpost_default_category'] ?? 1 ) );

	// Save default status.
	$allowed_statuses = array( 'publish', 'draft', 'private', 'pending' );
	$new_status       = sanitize_key( $_POST['dtpost_default_status'] ?? 'draft' );
	if ( ! in_array( $new_status, $allowed_statuses, true ) ) {
		$new_status = 'draft';
	}
	update_option( 'dtpost_default_status', $new_status );

	// Save max upload size.
	update_option( 'dtpost_max_upload_mb', absint( $_POST['dtpost_max_upload_mb'] ?? 10 ) );

	// Save allowed roles.
	update_option( 'dtpost_allowed_roles', array_map( 'sanitize_key', (array) ( $_POST['dtpost_allowed_roles'] ?? array() ) ) );
	$saved = true;
}

$permissions   = new DTPost_Permissions();
$all_roles     = $permissions->get_all_roles();
$allowed_roles = (array) get_option( 'dtpost_allowed_roles', array( 'administrator', 'editor' ) );
$categories    = get_categories( array( 'hide_empty' => false ) );

// Build public post types list.
$public_post_types   = get_post_types( array( 'public' => true ), 'objects' );
$resolved_post_type  = (string) get_option( 'dtpost_default_post_type', 'post' );
$resolved_format     = (string) get_option( 'dtpost_content_format', 'auto' );
$resolved_default_cat    = (int) get_option( 'dtpost_default_category', (int) get_option( 'default_category', 1 ) );
$resolved_default_status = (string) get_option( 'dtpost_default_status', 'draft' );
$resolved_max_mb         = (int) get_option( 'dtpost_max_upload_mb', 10 );

// Validate that the category actually exists.
$cat_exists = false;
foreach ( $categories as $cat ) {
	if ( (int) $cat->term_id === $resolved_default_cat ) {
		$cat_exists = true;
		break;
	}
}
if ( ! $cat_exists && ! empty( $categories ) ) {
	$resolved_default_cat = (int) $categories[0]->term_id;
}

$status_options = array(
	'publish' => __( 'Publish immediately', 'docxtowp' ),
	'draft'   => __( 'Save as draft', 'docxtowp' ),
	'pending' => __( 'Pending review', 'docxtowp' ),
	'private' => __( 'Private', 'docxtowp' ),
);
?>
<div class="wrap dtpost-screen dtpost-settings-wrap">

<div class="dtpost-page-title">
	<h1><?php esc_html_e( 'Settings', 'docxtowp' ); ?></h1>
</div>

<?php if ( $saved ) : ?>
<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'docxtowp' ); ?></p></div>
<?php endif; ?>

<form method="post" action="">
<?php wp_nonce_field( 'dtpost_save_settings', 'dtpost_settings_nonce' ); ?>

<section class="dtpost-card">
	<h2 class="dtpost-card__title"><?php esc_html_e( 'Post defaults', 'docxtowp' ); ?></h2>
	<p class="dtpost-card__lead"><?php esc_html_e( 'What every import starts with. Each can still be changed on the preview screen before you publish.', 'docxtowp' ); ?></p>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_default_post_type"><?php esc_html_e( 'Post type', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'Post, page or any public custom post type.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<select id="dtpost_default_post_type" name="dtpost_default_post_type">
				<?php foreach ( $public_post_types as $slug => $obj ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $slug, $resolved_post_type ); ?>>
					<?php echo esc_html( $obj->labels->singular_name ); ?>
				</option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_default_status"><?php esc_html_e( 'Status', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'Draft lets you look over the post in WordPress before anyone sees it.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<select id="dtpost_default_status" name="dtpost_default_status">
				<?php foreach ( $status_options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $resolved_default_status, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_default_category"><?php esc_html_e( 'Category', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'Used for posts. Pages and other post types ignore it.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<select id="dtpost_default_category" name="dtpost_default_category">
				<?php foreach ( $categories as $cat ) : ?>
				<option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( (int) $cat->term_id, (int) $resolved_default_cat ); ?>>
					<?php echo esc_html( $cat->name ); ?>
				</option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
</section>

<section class="dtpost-card">
	<h2 class="dtpost-card__title"><?php esc_html_e( 'Conversion', 'docxtowp' ); ?></h2>
	<p class="dtpost-card__lead"><?php esc_html_e( 'How a document is turned into WordPress content.', 'docxtowp' ); ?></p>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_content_format">
				<?php esc_html_e( 'Content format', 'docxtowp' ); ?>
				<?php if ( 'auto' === $resolved_format ) : ?>
					<span class="dtpost-badge dtpost-badge--green"><?php esc_html_e( 'Recommended', 'docxtowp' ); ?></span>
				<?php endif; ?>
			</label>
			<p><?php esc_html_e( 'Blocks give you a paragraph, heading, list, image or table block for each part of the document. Classic HTML puts the whole document in one block. "Match the editor" picks whichever the post type already uses.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<select id="dtpost_content_format" name="dtpost_content_format">
				<option value="auto" <?php selected( 'auto', $resolved_format ); ?>>
					<?php esc_html_e( 'Match the editor (recommended)', 'docxtowp' ); ?>
				</option>
				<option value="blocks" <?php selected( 'blocks', $resolved_format ); ?>>
					<?php esc_html_e( 'Always block editor', 'docxtowp' ); ?>
				</option>
				<option value="classic" <?php selected( 'classic', $resolved_format ); ?>>
					<?php esc_html_e( 'Always classic HTML', 'docxtowp' ); ?>
				</option>
			</select>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_convert_embeds">
				<?php esc_html_e( 'Embed videos, music and social posts', 'docxtowp' ); ?>
				<span class="dtpost-badge dtpost-badge--green"><?php esc_html_e( 'Recommended', 'docxtowp' ); ?></span>
			</label>
			<p><?php esc_html_e( 'A YouTube, Vimeo, Dailymotion, TED, TikTok, Spotify, SoundCloud, Mixcloud, X (Twitter), Bluesky, Reddit, Pinterest, Canva, Instagram, Threads, Facebook or LinkedIn link on a line of its own becomes the video, track or post itself. A link inside a sentence stays a link. Frames from any other site are removed, since a document should not be able to put third-party code on your site.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<label class="dtpost-switch">
				<input type="checkbox" id="dtpost_convert_embeds" name="dtpost_convert_embeds" value="1"
					<?php checked( 1, (int) get_option( 'dtpost_convert_embeds', 1 ) ); ?>>
				<span class="dtpost-switch__track" aria-hidden="true"></span>
			</label>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="<?php echo esc_attr( DTPost_Linked_Images::OPT ); ?>">
				<?php esc_html_e( 'Save linked images', 'docxtowp' ); ?>
				<span class="dtpost-badge dtpost-badge--green"><?php esc_html_e( 'Recommended', 'docxtowp' ); ?></span>
			</label>
			<p><?php esc_html_e( 'A picture that loads from another site, by its web address, is downloaded to your Media Library during the import, so the post keeps it if the other site moves or removes it. An image address on a line of its own becomes the picture too. JPEG, PNG, GIF and WebP. One that cannot be downloaded stays as it was, and the preview tells you. Only import pictures you have the right to use.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<label class="dtpost-switch">
				<input type="checkbox" id="<?php echo esc_attr( DTPost_Linked_Images::OPT ); ?>" name="<?php echo esc_attr( DTPost_Linked_Images::OPT ); ?>" value="1"
					<?php checked( DTPost_Linked_Images::enabled() ); ?>>
				<span class="dtpost-switch__track" aria-hidden="true"></span>
			</label>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="<?php echo esc_attr( DTPost_Sections::OPT ); ?>"><?php esc_html_e( 'Section groups', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'Each Heading 2 to 6 and everything under it goes into a Group block saved as a section, with smaller headings nested inside bigger ones. Screen readers and search engines get a proper outline, and you can move or style a whole section at once. Text before the first heading and the footnotes stay outside. In the classic editor the same parts go into plain section tags.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<label class="dtpost-switch">
				<input type="checkbox" id="<?php echo esc_attr( DTPost_Sections::OPT ); ?>" name="<?php echo esc_attr( DTPost_Sections::OPT ); ?>" value="1"
					<?php checked( DTPost_Sections::enabled() ); ?>>
				<span class="dtpost-switch__track" aria-hidden="true"></span>
			</label>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="<?php echo esc_attr( DTPost_Footnote_Popups::OPT ); ?>"><?php esc_html_e( 'Footnote pop-ups', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'On your site, hovering over or tapping a footnote number shows the note in a small pop-up, so readers keep their place. The notes still sit at the end of the post. Works on every post with footnotes, including ones imported before, and changes nothing that is saved.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<label class="dtpost-switch">
				<input type="checkbox" id="<?php echo esc_attr( DTPost_Footnote_Popups::OPT ); ?>" name="<?php echo esc_attr( DTPost_Footnote_Popups::OPT ); ?>" value="1"
					<?php checked( DTPost_Footnote_Popups::enabled() ); ?>>
				<span class="dtpost-switch__track" aria-hidden="true"></span>
			</label>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="<?php echo esc_attr( DTPost_Faq_Schema::OPT ); ?>"><?php esc_html_e( 'FAQ schema', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'When a document has a heading such as FAQs or Frequently asked questions, the imported post tells search engines and AI assistants about its questions and answers, with FAQPage structured data. The questions stay on the page as you wrote them. A post that already has a Yoast SEO, Rank Math or AIOSEO FAQ block is left alone.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<label class="dtpost-switch">
				<input type="checkbox" id="<?php echo esc_attr( DTPost_Faq_Schema::OPT ); ?>" name="<?php echo esc_attr( DTPost_Faq_Schema::OPT ); ?>" value="1"
					<?php checked( DTPost_Faq_Schema::enabled() ); ?>>
				<span class="dtpost-switch__track" aria-hidden="true"></span>
			</label>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_filename_title_case"><?php esc_html_e( 'Title from the file name', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'Only used when a document has no heading to take a title from. A Heading 1 or 2 is always kept exactly as written, and words typed in capitals, such as NHS, are never lowercased.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<?php $dtpost_title_case = DTPost_Title::mode(); ?>
			<select id="dtpost_filename_title_case" name="dtpost_filename_title_case">
				<option value="<?php echo esc_attr( DTPost_Title::SENTENCE ); ?>" <?php selected( $dtpost_title_case, DTPost_Title::SENTENCE ); ?>>
					<?php esc_html_e( 'Sentence case. Annual report for the board', 'docxtowp' ); ?>
				</option>
				<option value="<?php echo esc_attr( DTPost_Title::TITLE ); ?>" <?php selected( $dtpost_title_case, DTPost_Title::TITLE ); ?>>
					<?php esc_html_e( 'Title Case. Annual Report for the Board', 'docxtowp' ); ?>
				</option>
				<option value="<?php echo esc_attr( DTPost_Title::RAW ); ?>" <?php selected( $dtpost_title_case, DTPost_Title::RAW ); ?>>
					<?php esc_html_e( 'Leave as written, annual report for the board', 'docxtowp' ); ?>
				</option>
			</select>
		</div>
	</div>

	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<label for="dtpost_max_upload_mb"><?php esc_html_e( 'Largest file (MB)', 'docxtowp' ); ?></label>
			<p><?php esc_html_e( 'Bigger uploads are refused before they are converted. Your server’s own upload limit still applies.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<input type="number" id="dtpost_max_upload_mb" name="dtpost_max_upload_mb" value="<?php echo esc_attr( $resolved_max_mb ); ?>" min="1" max="100" class="small-text">
		</div>
	</div>
</section>

<section class="dtpost-card">
	<h2 class="dtpost-card__title"><?php esc_html_e( 'Who can import', 'docxtowp' ); ?></h2>
	<p class="dtpost-card__lead"><?php esc_html_e( 'Roles that see the DocxToWP menu. Administrators always can.', 'docxtowp' ); ?></p>

	<?php foreach ( $all_roles as $slug => $name ) : ?>
	<div class="dtpost-setting dtpost-setting--compact">
		<div class="dtpost-setting__text">
			<label for="dtpost-role-<?php echo esc_attr( $slug ); ?>">
				<?php echo esc_html( $name ); ?>
				<?php if ( 'administrator' === $slug ) : ?>
					<span class="dtpost-badge"><?php esc_html_e( 'Always allowed', 'docxtowp' ); ?></span>
				<?php endif; ?>
			</label>
		</div>
		<div class="dtpost-setting__control">
			<label class="dtpost-switch">
				<input type="checkbox" id="dtpost-role-<?php echo esc_attr( $slug ); ?>" name="dtpost_allowed_roles[]" value="<?php echo esc_attr( $slug ); ?>"
					<?php checked( 'administrator' === $slug || in_array( $slug, $allowed_roles, true ) ); ?>
					<?php disabled( 'administrator', $slug ); ?>>
				<span class="dtpost-switch__track" aria-hidden="true"></span>
			</label>
		</div>
	</div>
	<?php endforeach; ?>
</section>

<div class="dtpost-settings-save">
	<?php submit_button( __( 'Save Settings', 'docxtowp' ), 'primary', 'submit', false ); ?>
</div>
</form>

<?php
/*
 * Shown only when Yoast SEO or Rank Math is active: those are the two plugins
 * Pro's SEO templates write to, so on any other site the feature would do
 * nothing and is not mentioned. Informational, no disabled fields.
 */
$dtpost_seo = dtpost_active_seo_plugin();
if ( '' !== $dtpost_seo ) :
	?>
<section class="dtpost-card dtpost-seo-pro">
	<h2 class="dtpost-card__title">
		<?php
		printf(
			/* translators: %s: SEO plugin name, Yoast SEO or Rank Math */
			esc_html__( 'Fill %s fields while you import', 'docxtowp' ),
			esc_html( $dtpost_seo )
		);
		?>
		<span class="dtpost-pro-label"><?php esc_html_e( 'Pro', 'docxtowp' ); ?></span>
	</h2>
	<p>
		<?php
		printf(
			/* translators: %s: SEO plugin name, Yoast SEO or Rank Math */
			esc_html__( 'This site runs %s. DocxToWP Pro fills the SEO title, meta description and focus keyphrase for every imported document from templates such as {title} | {sitename}, with a per-document override where the template does not fit.', 'docxtowp' ),
			esc_html( $dtpost_seo )
		);
		?>
	</p>
	<p>
		<a class="button" href="<?php echo esc_url( dtpost_pro_url( 'settings-seo' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See SEO automation', 'docxtowp' ); ?></a>
	</p>
</section>
<?php endif; ?>

<section class="dtpost-card">
	<h2 class="dtpost-card__title"><?php esc_html_e( 'Maintenance', 'docxtowp' ); ?></h2>
	<div class="dtpost-setting">
		<div class="dtpost-setting__text">
			<span class="dtpost-setting__name"><?php esc_html_e( 'Temporary files', 'docxtowp' ); ?></span>
			<p><?php esc_html_e( 'Uploaded documents wait here between upload and publish, and are cleared daily. Clear them now if an import was left unfinished.', 'docxtowp' ); ?></p>
		</div>
		<div class="dtpost-setting__control">
			<button type="button" id="dtpost-clear-temp" class="button dtpost-btn-danger"><?php esc_html_e( 'Clear Temp Files', 'docxtowp' ); ?></button>
		</div>
	</div>
</section>
</div>
