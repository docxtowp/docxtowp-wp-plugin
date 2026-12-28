<?php
/**
 * Plugin Name:       DocxToWP – Import Word, Google Docs & Markdown to WordPress Posts & Pages
 * Plugin URI:        https://docxtowp.com
 * Description:       Import Word (.docx), Google Docs and Markdown files into WordPress posts, pages and custom post types with preserved formatting. Upload, preview, and publish, no copy-paste needed.
 * Version:           1.5.12
 * Author:            Nagaraj
 * Author URI:        https://twitter.com/Nagaraj_Dev143
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       docxtowp
 * Domain Path:       /languages
 * Requires PHP:      8.0
 * Requires at least: 6.0
 * Tested up to:      7.2
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

// ── Conflict Check: Ensure only one version of DocxToPost is active ────────────
if (defined('DTPOST_VERSION')) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error is-dismissible"><p><strong>DocxToWP conflict:</strong> Another copy of DocxToWP (likely DocxToWP Pro) is already active. Please deactivate it before activating the free version to avoid conflicts.</p></div>';
		}
	);
	return;
}

define('DTPOST_VERSION', '1.5.12');
define('DTPOST_PLUGIN_FILE', __FILE__);
define('DTPOST_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DTPOST_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Get the plugin's temp directory path using wp_upload_dir().
 *
 * @return string Absolute path to the dtpost-temp directory.
 */
function dtpost_get_temp_dir(): string
{
	$upload_dir = wp_upload_dir();
	return trailingslashit($upload_dir['basedir']) . 'dtpost-temp/';
}

/**
 * Get the plugin's temp directory URL using wp_upload_dir().
 *
 * @return string URL to the dtpost-temp directory.
 */
function dtpost_get_temp_url(): string
{
	$upload_dir = wp_upload_dir();
	return trailingslashit($upload_dir['baseurl']) . 'dtpost-temp/';
}

// Autoload Composer dependencies.
if (file_exists(DTPOST_PLUGIN_DIR . 'vendor/autoload.php')) {
	require_once DTPOST_PLUGIN_DIR . 'vendor/autoload.php';
}

// Core includes.
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-permissions.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-image.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-media-source.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-google-docs.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-title.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-details.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-embeds.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-footnotes.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-parser.php';
require_once DTPOST_PLUGIN_DIR . 'includes/lib/Parsedown.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-markdown.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-blocks.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-sections.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-templates.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-publisher.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-block-preview.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-seo-check.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-releases.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-footnote-popups.php';
require_once DTPOST_PLUGIN_DIR . 'includes/class-dtpost-faq-schema.php';

// Footnote pop-ups on the front end (1.5.8).
DTPost_Footnote_Popups::init();

// FAQ schema in the page head of imported posts with an FAQ section (1.5.10).
DTPost_Faq_Schema::init();

// Activation / deactivation / uninstall.
register_activation_hook(DTPOST_PLUGIN_FILE, 'dtpost_activate');
register_deactivation_hook(DTPOST_PLUGIN_FILE, 'dtpost_deactivate');

/**
 * Plugin activation: create temp dir and default options.
 */
function dtpost_activate(): void
{
	$temp_dir = dtpost_get_temp_dir();

	if (!file_exists($temp_dir)) {
		wp_mkdir_p($temp_dir);
		// Protect the temp directory from direct access.
		file_put_contents($temp_dir . '.htaccess', 'deny from all'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents($temp_dir . 'index.php', '<?php // Silence is golden.'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	$defaults = array(
		'dtpost_default_post_type' => 'post',
		'dtpost_default_category' => 1,
		'dtpost_default_status' => 'draft',
		'dtpost_max_upload_mb' => 10,
		'dtpost_allowed_roles' => array('administrator', 'editor'),
		'dtpost_content_format' => 'auto',
		// Only used when a document has no heading to take a title from.
		'dtpost_filename_title_case' => DTPost_Title::SENTENCE,
		// On by default: a pasted video URL that stays a link is the
		// surprising outcome, not the embed.
		'dtpost_convert_embeds'      => 1,
		// Off by default (1.5.7): it changes how posts are built.
		'dtpost_section_groups'      => 0,
		// On by default (1.5.8): it only adds a preview, nothing is saved.
		'dtpost_footnote_popups'     => 1,
		// On by default (1.5.10): it adds data to the page, the post is unchanged.
		'dtpost_faq_schema'          => 1,
	);

	foreach ($defaults as $key => $value) {
		if (false === get_option($key)) {
			add_option($key, $value);
		}
	}

	// Schedule the temp-file cleanup here rather than on every page load.
	if (!wp_next_scheduled('dtpost_cleanup_cron')) {
		wp_schedule_event(time(), 'daily', 'dtpost_cleanup_cron');
	}
}

/**
 * Plugin deactivation: clean up temp files.
 */
function dtpost_deactivate(): void
{
	dtpost_clean_temp_dir();
	wp_clear_scheduled_hook('dtpost_cleanup_cron');
}

/**
 * Whether imported content should be written as block markup.
 *
 * 'auto' follows whatever editor the post type actually uses, which is the
 * right answer for both a stock site and one running Classic Editor. The two
 * explicit values exist because that detection cannot know about a site whose
 * authors have simply decided one way or the other.
 */
function dtpost_use_block_format(string $post_type): bool
{
	$format = (string) get_option('dtpost_content_format', 'auto');

	if ('blocks' === $format) {
		return true;
	}
	if ('classic' === $format) {
		return false;
	}

	if (!function_exists('use_block_editor_for_post_type')) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
	}

	return function_exists('use_block_editor_for_post_type')
		? use_block_editor_for_post_type($post_type)
		: true;
}

/**
 * The DocxToWP screen being shown, or '' on every other admin screen.
 */
function dtpost_current_page(): string
{
	$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return ('docxtowp' === $page || str_starts_with($page, 'dtpost-')) ? $page : '';
}

// One header and one footer on every DocxToWP screen (1.5.4). After the notice
// filter at 1000, so it is never mistaken for a notice and moved.
add_action('in_admin_header', 'dtpost_render_top_bar', 1001);
add_action('in_admin_footer', 'dtpost_render_footer');
add_filter('admin_footer_text', 'dtpost_footer_text', 20);
add_filter('update_footer', 'dtpost_footer_version', 20);
add_filter('admin_body_class', 'dtpost_admin_body_class');
add_action('admin_head', 'dtpost_menu_pill_style');

/**
 * Styles the "Pro" pill on the Bulk Import menu item. Printed on every admin
 * screen, because the menu is on every admin screen and admin.css loads only
 * on DocxToWP's own. A few lines, so inline rather than another file request.
 */
function dtpost_menu_pill_style(): void
{
	echo '<style id="dtpost-menu-pill">#adminmenu .dtpost-menu-pro{display:inline-block;margin-left:6px;padding:0 7px;border-radius:999px;background:#2271b1;color:#fff;font-size:10px;font-weight:600;line-height:17px;vertical-align:1px}</style>' . "\n";
}

/**
 * Marks DocxToWP screens on <body>, so their page background and footer space
 * can differ without touching any other admin screen.
 *
 * @param string $classes Space-separated classes WordPress already set.
 */
function dtpost_admin_body_class($classes): string
{
	return '' === dtpost_current_page() ? (string) $classes : $classes . ' dtpost-admin';
}

/**
 * The header: a brand banner with the version and Upgrade, then a row of tabs
 * with the Pro pill and Feature request. It scrolls away with the page (the
 * owner tried a sticky tab row and removed it, 8 Dec 2026).
 *
 * Replaces the per-screen Upgrade and review links of 1.4.x, which had to be
 * pasted into each page and drifted. The review link moved to the footer.
 */
function dtpost_render_top_bar(): void
{
	$page = dtpost_current_page();
	if ('' === $page) {
		return;
	}

	// The preview is a step of an import, so the Import tab stays lit there.
	$active = 'dtpost-preview' === $page ? 'docxtowp' : $page;
	$unseen = 'dtpost-whats-new' !== $page && DTPost_Releases::unseen(get_current_user_id());
	$user = wp_get_current_user();

	$tabs = array(
		'docxtowp' => array('label' => __('Import', 'docxtowp')),
		'dtpost-bulk' => array('label' => __('Bulk Import', 'docxtowp'), 'pro' => true),
	);
	if (current_user_can('manage_options')) {
		$tabs['dtpost-settings'] = array('label' => __('Settings', 'docxtowp'));
	}
	$tabs['dtpost-whats-new'] = array('label' => __('What’s New', 'docxtowp'), 'dot' => $unseen);
	$tabs['dtpost-more-tools'] = array('label' => __('More Tools', 'docxtowp'));
	$tabs['dtpost-upgrade'] = array('label' => __('Free vs Pro', 'docxtowp'), 'accent' => true);

	$pro_count = DTPost_Releases::pro_feature_count();
?>
	<div class="dtpost-hdr">
		<a class="dtpost-hdr__brand" href="<?php echo esc_url(admin_url('admin.php?page=docxtowp')); ?>">
			<?php dtpost_logo_mark(40); ?>
			<span class="dtpost-hdr__name">DocxToWP</span>
		</a>
		<div class="dtpost-hdr__meta">
			<span class="dtpost-hdr__version">
				<?php
				/* translators: %s: plugin version number */
				echo esc_html(sprintf(__('DocxToWP v%s', 'docxtowp'), DTPOST_VERSION));
				?>
				<a href="<?php echo esc_url(admin_url('admin.php?page=dtpost-upgrade')); ?>"><?php esc_html_e('Free version', 'docxtowp'); ?></a>
			</span>
			<a class="dtpost-hdr__upgrade" href="<?php echo esc_url(dtpost_pro_url('header')); ?>" target="_blank" rel="noopener">
				<?php esc_html_e('Upgrade to Pro', 'docxtowp'); ?>
			</a>
		</div>
	</div>

	<nav class="dtpost-tabs" aria-label="<?php esc_attr_e('DocxToWP screens', 'docxtowp'); ?>">
		<div class="dtpost-tabs__list">
			<?php foreach ($tabs as $slug => $tab) : ?>
				<a href="<?php echo esc_url(admin_url('admin.php?page=' . $slug)); ?>"
					class="dtpost-tabs__tab<?php echo $active === $slug ? ' is-active' : ''; ?><?php echo !empty($tab['accent']) ? ' is-accent' : ''; ?>"
					<?php echo $active === $slug ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html($tab['label']); ?>
					<?php if (!empty($tab['pro'])) : ?>
						<span class="dtpost-pro-label"><?php esc_html_e('Pro', 'docxtowp'); ?></span>
					<?php endif; ?>
					<?php if (!empty($tab['dot'])) : ?>
						<span class="dtpost-tabs__dot" title="<?php esc_attr_e('New release notes', 'docxtowp'); ?>"></span>
						<span class="screen-reader-text"><?php esc_html_e('(unread)', 'docxtowp'); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="dtpost-tabs__actions">
			<?php if ($pro_count > 0) : ?>
				<a class="dtpost-pro-pill" href="<?php echo esc_url(admin_url('admin.php?page=dtpost-whats-new#dtpost-new-in-pro')); ?>">
					<?php dtpost_sparkle_icon(); ?>
					<?php
					/* translators: %d: number of recent Pro features */
					echo esc_html(sprintf(_n('%d new Pro feature', '%d new Pro features', $pro_count, 'docxtowp'), $pro_count));
					?>
				</a>
			<?php endif; ?>
			<button type="button" class="dtpost-tabs__request" data-dtpost-open="dtpost-feature-request" aria-haspopup="dialog">
				<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
				<?php esc_html_e('Feature request', 'docxtowp'); ?>
			</button>
		</div>
	</nav>

	<dialog class="dtpost-modal" id="dtpost-feature-request" aria-labelledby="dtpost-fr-title">
		<form class="dtpost-fr" novalidate>
			<div class="dtpost-modal__head">
				<h2 id="dtpost-fr-title"><?php esc_html_e('Request a feature', 'docxtowp'); ?></h2>
				<button type="button" class="dtpost-modal__close" data-dtpost-close aria-label="<?php esc_attr_e('Close', 'docxtowp'); ?>">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				</button>
			</div>

			<div class="dtpost-modal__body">
				<p class="dtpost-modal__lead"><?php esc_html_e('What would make DocxToWP more useful to you? Every request is read by the developer, and you get a copy by email.', 'docxtowp'); ?></p>

				<div class="dtpost-field-row">
					<p class="dtpost-field">
						<label for="dtpost-fr-name"><?php esc_html_e('Name', 'docxtowp'); ?></label>
						<input type="text" id="dtpost-fr-name" name="name" maxlength="100" autocomplete="name" value="<?php echo esc_attr($user->display_name); ?>">
					</p>
					<p class="dtpost-field">
						<label for="dtpost-fr-email"><?php esc_html_e('Email', 'docxtowp'); ?></label>
						<input type="email" id="dtpost-fr-email" name="email" required autocomplete="email" value="<?php echo esc_attr($user->user_email); ?>">
					</p>
				</div>
				<p class="dtpost-field">
					<label for="dtpost-fr-request"><?php esc_html_e('Your idea', 'docxtowp'); ?></label>
					<textarea id="dtpost-fr-request" name="request" rows="5" maxlength="2000" required
						placeholder="<?php esc_attr_e('What should DocxToWP do, and what would it save you?', 'docxtowp'); ?>"></textarea>
				</p>
				<input type="text" name="website" class="dtpost-trap" tabindex="-1" autocomplete="off" aria-hidden="true">

				<p class="dtpost-modal__note">
					<?php
					printf(
						/* translators: %s: link to the docxtowp.com privacy policy */
						esc_html__('Sent to docxtowp.com only when you click Send. %s', 'docxtowp'),
						'<a href="https://docxtowp.com/privacy" target="_blank" rel="noopener">' . esc_html__('Privacy policy', 'docxtowp') . '</a>'
					);
					?>
				</p>
			</div>

			<div class="dtpost-modal__foot">
				<span class="dtpost-form-msg" role="status" aria-live="polite"></span>
				<button type="button" class="button" data-dtpost-close><?php esc_html_e('Cancel', 'docxtowp'); ?></button>
				<button type="submit" class="button button-primary"><?php esc_html_e('Send request', 'docxtowp'); ?></button>
			</div>
		</form>

		<div class="dtpost-modal__done" hidden>
			<span class="dtpost-modal__done-icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<h2><?php esc_html_e('Thanks, your request is in', 'docxtowp'); ?></h2>
			<p><?php esc_html_e('A copy is on its way to your inbox. Replying to it reaches the developer directly.', 'docxtowp'); ?></p>
			<button type="button" class="button button-primary" data-dtpost-close><?php esc_html_e('Close', 'docxtowp'); ?></button>
		</div>
	</dialog>
<?php
}

/**
 * The Knowledgebase card: help articles on docxtowp.com behind View details,
 * and a footer row that stays visible when the list is closed.
 *
 * @param string $id   Unique id for this card on the page.
 * @param bool   $open Whether the list starts open.
 */
function dtpost_render_knowledgebase(string $id = 'dtpost-kb', bool $open = false): void
{
	$list_id = $id . '-list';
?>
	<section class="dtpost-card dtpost-kb">
		<div class="dtpost-kb__head">
			<h2 class="dtpost-kb__title">
				<span class="dashicons dashicons-book" aria-hidden="true"></span>
				<?php esc_html_e('Knowledgebase', 'docxtowp'); ?>
			</h2>
			<button type="button" class="dtpost-toggle" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($list_id); ?>" data-dtpost-toggle>
				<span class="dtpost-toggle__more"><?php esc_html_e('View details', 'docxtowp'); ?></span>
				<span class="dtpost-toggle__less"><?php esc_html_e('Hide details', 'docxtowp'); ?></span>
				<span class="dtpost-toggle__chevron" aria-hidden="true"></span>
			</button>
		</div>

		<ul class="dtpost-kb__list" id="<?php echo esc_attr($list_id); ?>" <?php echo $open ? '' : 'hidden'; ?>>
			<?php
			// Tagged so visits from the plugin's help links show up separately
			// in analytics, with the screen they were clicked on.
			$utm = array(
				'utm_source' => 'wporg-plugin',
				'utm_medium' => 'knowledgebase',
				'utm_campaign' => 'free-plugin-help',
				'utm_content' => sanitize_key(str_replace('dtpost-kb-', '', $id)),
			);
			foreach (DTPost_Releases::knowledgebase() as $post) :
				?>
				<li><a href="<?php echo esc_url(add_query_arg($utm, $post['url'])); ?>" target="_blank" rel="noopener"><?php echo esc_html($post['title']); ?></a></li>
			<?php endforeach; ?>
		</ul>

		<div class="dtpost-kb__foot">
			<span>
				<?php esc_html_e('Still have questions?', 'docxtowp'); ?>
				<a href="https://wordpress.org/support/plugin/docxtowp/" target="_blank" rel="noopener"><?php esc_html_e('Ask in the support forum', 'docxtowp'); ?></a>
			</span>
			<span class="dtpost-kb__actions">
				<a class="dtpost-kb__docs" href="https://docxtowp.com/docs" target="_blank" rel="noopener"><?php esc_html_e('View documentation', 'docxtowp'); ?> &rarr;</a>
				<?php dtpost_social_links(); ?>
			</span>
		</div>
	</section>
<?php
}

/**
 * DocxToWP's email and social accounts as a row of icon links, the same
 * accounts as the docxtowp.com footer (siteConfig.links in lib/seo.ts).
 */
function dtpost_social_links(): void
{
	$links = array(
		array(
			'label' => __('Email support@docxtowp.com', 'docxtowp'),
			'url' => 'mailto:support@docxtowp.com',
			'svg' => '<rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="m3.5 7 8.5 6 8.5-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
		),
		array(
			'label' => __('DocxToWP on YouTube', 'docxtowp'),
			'url' => 'https://www.youtube.com/@docxtowp',
			'svg' => '<path fill="currentColor" d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/>',
		),
		array(
			'label' => __('DocxToWP on Instagram', 'docxtowp'),
			'url' => 'https://www.instagram.com/docxtowp/',
			'svg' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/>',
		),
	);

	$allowed = array(
		'svg' => array('viewbox' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true),
		'path' => array('d' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linejoin' => true),
		'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true),
		'circle' => array('cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true),
	);
?>
	<span class="dtpost-social">
		<?php foreach ($links as $link) : ?>
			<?php $mail = str_starts_with($link['url'], 'mailto:'); ?>
			<a class="dtpost-social__link" href="<?php echo esc_url($link['url']); ?>"
				<?php echo $mail ? '' : 'target="_blank" rel="noopener"'; ?>
				aria-label="<?php echo esc_attr($link['label']); ?>" title="<?php echo esc_attr($link['label']); ?>">
				<?php echo wp_kses('<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">' . $link['svg'] . '</svg>', $allowed); ?>
			</a>
		<?php endforeach; ?>
	</span>
<?php
}

/** A four-point sparkle, for the "new Pro features" pill. */
function dtpost_sparkle_icon(): void
{
	echo '<svg class="dtpost-sparkle" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M12 3c.6 4.6 3.4 7.4 8 8-4.6.6-7.4 3.4-8 8-.6-4.6-3.4-7.4-8-8 4.6-.6 7.4-3.4 8-8Z"/></svg>';
}

/**
 * The DocxToWP mark: a document-shaped D with a folded corner. Inline, so it
 * costs no request and takes the screen's size.
 *
 * @param int $size Width and height in pixels.
 */
function dtpost_logo_mark(int $size): void
{
	$id = 'dtpost-mark-' . wp_unique_id();
?>
	<svg class="dtpost-logo-mark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="<?php echo (int) $size; ?>" height="<?php echo (int) $size; ?>" aria-hidden="true" focusable="false"><defs><linearGradient id="<?php echo esc_attr($id); ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3a8fd3"/><stop offset="1" stop-color="#16507f"/></linearGradient></defs><rect width="64" height="64" rx="15" fill="url(#<?php echo esc_attr($id); ?>)"/><path fill-rule="evenodd" fill="#fff" d="M25 12H33C45.2 12 53 20.9 53 32S45.2 52 33 52H17V20ZM24.5 19.5H32.5C40 19.5 45.5 24.6 45.5 32S40 44.5 32.5 44.5H24.5Z"/><path d="M17 20L25 12V17.5A2.5 2.5 0 0 1 22.5 20Z" fill="#f0a32a"/><rect x="28.5" y="26.5" width="11" height="2.8" rx="1.4" fill="#fff"/><rect x="28.5" y="31.2" width="8.5" height="2.8" rx="1.4" fill="#fff" fill-opacity=".85"/><rect x="28.5" y="35.9" width="10" height="2.8" rx="1.4" fill="#fff" fill-opacity=".7"/></svg>
<?php
}

/**
 * The footer on DocxToWP screens: links, Compare Free vs Pro, and one line on
 * what Pro adds. Printed inside #wpfooter; WordPress's own two lines are
 * emptied on these screens by the filters below. Every other admin screen keeps
 * WordPress's footer exactly as it was.
 */
function dtpost_render_footer(): void
{
	if ('' === dtpost_current_page()) {
		return;
	}

	$links = array(
		array(__('Documentation', 'docxtowp'), 'https://docxtowp.com/docs', ''),
		array(__('Support', 'docxtowp'), 'https://wordpress.org/support/plugin/docxtowp/', ''),
		array(__('Changelog', 'docxtowp'), 'https://docxtowp.com/changelog', ''),
		array(__('Sponsor', 'docxtowp'), 'https://docxtowp.com/sponsor', 'sponsor'),
		array(__('Leave a review', 'docxtowp'), 'https://wordpress.org/support/plugin/docxtowp/reviews/#new-post', ''),
	);
?>
	<div class="dtpost-foot">
		<nav class="dtpost-foot__links" aria-label="<?php esc_attr_e('DocxToWP links', 'docxtowp'); ?>">
			<span class="dtpost-foot__brand">
				<?php dtpost_logo_mark(20); ?>
				<span>DocxTo<span class="dtpost-foot__wp">WP</span></span>
			</span>
			<?php foreach ($links as $link) : ?>
				<span class="dtpost-foot__sep" aria-hidden="true">·</span>
				<a href="<?php echo esc_url($link[1]); ?>" target="_blank" rel="noopener">
					<?php if ('sponsor' === $link[2]) : ?><span class="dtpost-foot__heart" aria-hidden="true">♥</span><?php endif; ?>
					<?php echo esc_html($link[0]); ?>
				</a>
			<?php endforeach; ?>
			<span class="dtpost-foot__sep" aria-hidden="true">·</span>
			<?php dtpost_social_links(); ?>
		</nav>

		<a class="dtpost-foot__compare" href="<?php echo esc_url(admin_url('admin.php?page=dtpost-upgrade')); ?>">
			<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 4v16" stroke="currentColor" stroke-width="2"/></svg>
			<?php esc_html_e('Compare Free vs Pro', 'docxtowp'); ?>
		</a>
		<p class="dtpost-foot__note">
			<?php esc_html_e('See what the free plugin does on its own, and when Pro adds bulk import, Yoast SEO and Rank Math fields, Elementor layouts and AI agents.', 'docxtowp'); ?>
		</p>
	</div>
<?php
}

/**
 * Empties "Thank you for creating with WordPress" on DocxToWP screens, where
 * dtpost_render_footer() takes its place.
 *
 * @param string $text WordPress's footer text.
 */
function dtpost_footer_text($text): string
{
	return '' === dtpost_current_page() ? (string) $text : '';
}

/**
 * Empties WordPress's version line on DocxToWP screens.
 *
 * @param string $text WordPress's version text.
 */
function dtpost_footer_version($text): string
{
	return '' === dtpost_current_page() ? (string) $text : '';
}

/**
 * Builds a link to the Pro site, tagged with where in the plugin it was clicked.
 *
 * Without the campaign parameters there is no way to tell a sale that came
 * from the plugin from one that came from search, and therefore no way to
 * know which of these placements is worth keeping.
 *
 * @param string $placement Short slug for the spot the link sits in.
 */
function dtpost_pro_url(string $placement = 'plugin'): string
{
	return add_query_arg(
		array(
			'utm_source' => 'wporg-plugin',
			'utm_medium' => sanitize_key($placement),
			'utm_campaign' => 'free-to-pro',
		),
		'https://docxtowp.com/'
	);
}

/**
 * Advertises layout-preserving import, which Pro has and this plugin does not.
 *
 * ── What this renders, and what it cannot do ──────────────────────────────
 *
 * A picture of a control, not a control. The checkbox has no `name`
 * attribute, so no browser will submit it under any circumstances, enabled
 * or not. Deleting the `disabled` attribute in an inspector therefore gets
 * somebody a checkbox that ticks and sends nothing.
 *
 * Even if it did send something, there is nothing on the other end: this
 * plugin has no layout importer, no layout classes and no code path that
 * reads such a field. dtpost_ajax_upload_docx() parses the document one way
 * and only one way. The guarantee is an absence of capability rather than a
 * check that could be bypassed, which is the only kind worth making.
 *
 * ── Why this is not trialware ─────────────────────────────────────────────
 *
 * Guideline 5 of the Plugin Directory prohibits shipping functionality that
 * is locked until payment. Nothing is locked here, because nothing is here:
 * the feature's code lives in the Pro plugin, which is a separate download.
 * What this renders is a description of what the paid version does, in the
 * place where the paid version does it, which is advertising.
 *
 * @param string $context   'upload' for the import-mode block, 'preview' for a banner.
 * @param string $placement Campaign slug for the CTA link.
 */
function dtpost_render_layout_promo(string $context = 'upload', string $placement = 'layout-upload'): void
{
	$url = dtpost_pro_url($placement);

	if ('preview' === $context) {
		?>
		<div class="dtpost-pro-banner dtpost-pro-banner--layout">
			<span class="dtpost-pro-card__badge"><?php esc_html_e('Pro', 'docxtowp'); ?></span>
			<p>
				<?php esc_html_e('This document was imported as plain formatted text, which is what the free plugin does with every file. If it is a newsletter, brochure or flyer built from text boxes, Pro can keep its columns, background panels and headings instead, as a responsive layout.', 'docxtowp'); ?>
				<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php esc_html_e('See what Pro adds', 'docxtowp'); ?></a>
			</p>
		</div>
		<?php
		return;
	}
	?>
	<p class="dtpost-section-title" style="margin-top:20px"><?php esc_html_e('Import Mode', 'docxtowp'); ?></p>

	<div class="dtpost-mode-option dtpost-mode-option--locked">
		<?php
		/*
		 * No name attribute. This is the whole of the client-side story: a
		 * form control without a name is not successful, in the HTML
		 * specification's sense, and is never included in the submission.
		 * Removing `disabled` in an inspector changes nothing about that.
		 */
		?>
		<input type="checkbox" disabled aria-disabled="true" tabindex="-1" aria-describedby="dtpost-layout-promo">
		<span>
			<span class="dtpost-mode-option__title">
				<?php esc_html_e('Preserve the page layout', 'docxtowp'); ?>
				<span class="dtpost-pro-card__badge"><?php esc_html_e('Pro', 'docxtowp'); ?></span>
			</span>
			<span class="dtpost-mode-option__desc" id="dtpost-layout-promo">
				<?php esc_html_e('For newsletters, brochures and flyers built from text boxes: keeps the columns, background panels and headings as a responsive layout instead of one column of text. The free plugin imports every document as plain formatted text, which it will keep doing whether or not you upgrade.', 'docxtowp'); ?>
				<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php esc_html_e('See what Pro adds', 'docxtowp'); ?></a>
			</span>
		</span>
	</div>
	<?php
}

/**
 * Whether Elementor is active here, so the Elementor mentions below apply.
 *
 * Read from the constant Elementor defines for itself. Nothing is sent
 * anywhere: this plugin makes no outbound request to find out.
 */
function dtpost_elementor_active(): bool
{
	return defined('ELEMENTOR_VERSION');
}

/**
 * The guide to Pro's Elementor import, tagged with the screen that linked to it.
 */
function dtpost_elementor_url(string $placement): string
{
	return add_query_arg(
		array(
			'utm_source' => 'wporg-plugin',
			'utm_medium' => sanitize_key($placement),
			'utm_campaign' => 'free-to-pro',
		),
		'https://docxtowp.com/blog/how-to-import-word-document-into-elementor'
	);
}

/**
 * Where the success screen's "Fix the failed checks with AI" card (1.5.3)
 * goes, for Pro 1.6.3's AI draft improvements, tagged like the other Pro
 * links. The card shows only when the Import SEO check has a failed check,
 * inside the check card on this plugin's own screen.
 */
function dtpost_ai_card_url(): string
{
	return add_query_arg(
		array(
			'utm_source' => 'wporg-plugin',
			'utm_medium' => 'seo-check-ai',
			'utm_campaign' => 'free-to-pro',
		),
		'https://docxtowp.com/wordpress-mcp'
	);
}

/**
 * Advertises Pro's Elementor import, on sites that run Elementor.
 *
 * Elementor draws a post from its own layout data, so anything this plugin
 * imports opens there as one Text Editor widget. Someone building with Elementor
 * hits that on their first import, which makes this the most useful thing to tell
 * them about Pro, and telling anyone else would be noise.
 *
 * The same rules as dtpost_render_layout_promo(). A picture of a control with no
 * `name`, so nothing can be submitted, and no Elementor code in this plugin for
 * it to reach, so nothing is locked: guideline 5 is about restricted
 * functionality, and this is a description of a feature in another download.
 *
 * @param string $context   'upload' for the import-mode block, 'preview' for a banner.
 * @param string $placement Campaign slug for the CTA link.
 */
function dtpost_render_elementor_promo(string $context, string $placement): void
{
	if (!dtpost_elementor_active()) {
		return;
	}

	$url = dtpost_elementor_url($placement);

	if ('preview' === $context) {
		?>
		<div class="dtpost-pro-banner dtpost-pro-banner--layout">
			<span class="dtpost-pro-card__badge"><?php esc_html_e('Pro', 'docxtowp'); ?></span>
			<p>
				<?php esc_html_e('Using Elementor? This import will open there as one Text Editor widget. Pro imports the same document as separate containers, headings, text, images and tables, ready to edit. It works with free Elementor.', 'docxtowp'); ?>
				<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php esc_html_e('See how Elementor import works', 'docxtowp'); ?></a>
			</p>
		</div>
		<?php
		return;
	}
	?>
	<div class="dtpost-mode-option dtpost-mode-option--locked">
		<input type="checkbox" disabled aria-disabled="true" tabindex="-1" aria-describedby="dtpost-elementor-promo">
		<span>
			<span class="dtpost-mode-option__title">
				<?php esc_html_e('Build an Elementor layout', 'docxtowp'); ?>
				<span class="dtpost-pro-card__badge"><?php esc_html_e('Pro', 'docxtowp'); ?></span>
			</span>
			<span class="dtpost-mode-option__desc" id="dtpost-elementor-promo">
				<?php esc_html_e('Your site runs Elementor. Pro imports a Word document straight into it: a new container at each Heading 2, with separate heading, text and image widgets that follow your global fonts and colours. It works with free Elementor. This plugin imports the document as a normal post, which opens in Elementor as one Text Editor widget.', 'docxtowp'); ?>
				<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php esc_html_e('See how Elementor import works', 'docxtowp'); ?></a>
			</span>
		</span>
	</div>
	<?php
}

/**
 * Renders the Pro feature card.
 *
 * This is an informational card on the plugin's own screens, it describes
 * what Pro does and links out. Like dtpost_render_layout_promo(), it ships
 * no Pro code and locks nothing: guideline 5 prohibits functionality that is
 * restricted until payment, and a description of a feature that lives in
 * another download is not that.
 *
 * The card carries no dismiss control because it is part of the page rather
 * than a notice interrupting it. The guideline 11 requirement to be
 * dismissible applies to admin notices and dashboard widgets, see
 * dtpost_admin_notices(), where it is honoured.
 *
 * @param string $placement Campaign slug for the CTA link.
 */
function dtpost_render_pro_card(string $placement = 'upload-sidebar'): void
{
	// Three, matching the three pillars on the Upgrade page. Rollback used to
	// be a fourth here; it is a reassurance rather than a reason to buy, and
	// it belongs on the page that has room to explain it.
	$features = array(
		array(
			'title' => __('Bulk import', 'docxtowp'),
			'desc' => __('Up to 100 documents in one pass, with one-click rollback of the whole job.', 'docxtowp'),
		),
		array(
			'title' => __('Drip publishing', 'docxtowp'),
			'desc' => __('Schedule a whole batch, one post per weekday from Monday 09:00.', 'docxtowp'),
		),
		array(
			'title' => __('SEO automation', 'docxtowp'),
			'desc' => __('Titles, descriptions and focus keyphrases for Yoast and Rank Math, from templates.', 'docxtowp'),
		),
	);

	// On a site running Elementor this is the reason to look at Pro, so it leads.
	if (dtpost_elementor_active()) {
		array_unshift(
			$features,
			array(
				'title' => __('Import straight into Elementor', 'docxtowp'),
				'desc' => __('Containers and separate widgets from your Word document, not one text box. Works with free Elementor.', 'docxtowp'),
			)
		);
	}
	?>
	<div class="dtpost-pro-card">
		<div class="dtpost-pro-card__head">
			<span class="dtpost-pro-card__badge"><?php esc_html_e('Pro', 'docxtowp'); ?></span>
			<h3><?php esc_html_e('Importing more than one document?', 'docxtowp'); ?></h3>
		</div>

		<ul class="dtpost-pro-card__list">
			<?php foreach ($features as $feature) : ?>
			<li>
				<strong><?php echo esc_html($feature['title']); ?></strong>
				<span><?php echo esc_html($feature['desc']); ?></span>
			</li>
			<?php endforeach; ?>
		</ul>

		<a class="dtpost-pro-card__cta" href="<?php echo esc_url(dtpost_pro_url($placement)); ?>" target="_blank" rel="noopener">
			<?php esc_html_e('See what Pro adds', 'docxtowp'); ?>
		</a>
	</div>
	<?php
}

/**
 * Records an exception in the PHP error log without showing it to the browser.
 *
 * The message, file path and line number are useful to whoever runs the site
 * and are an information disclosure to everyone else, so they go to the log
 * and the user gets a generic message.
 */
function dtpost_log_exception(\Throwable $e): void
{
	if (defined('WP_DEBUG') && WP_DEBUG) {
		error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			sprintf(
				'DocxToWP: %s in %s:%d',
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			)
		);
	}
}

/**
 * Remove all files older than 24 hours from temp dir.
 */
function dtpost_clean_temp_dir(): void
{
	$temp_dir = dtpost_get_temp_dir();
	if (!is_dir($temp_dir)) {
		return;
	}
	$files = glob($temp_dir . '*');
	if (!$files) {
		return;
	}
	$cutoff = time() - DAY_IN_SECONDS;
	foreach ($files as $file) {
		if (is_file($file) && filemtime($file) < $cutoff) {
			wp_delete_file($file);
		}
	}
}

// Bootstrap admin.
add_action('plugins_loaded', 'dtpost_load_textdomain');
// Draws Instagram, Threads, Facebook and LinkedIn embeds, which WordPress has no oEmbed for.
add_action('init', array('DTPost_Embeds', 'register_handlers'));
add_action('admin_menu', 'dtpost_register_admin_menu');
add_action('admin_enqueue_scripts', 'dtpost_enqueue_admin_assets');

/**
 * Load plugin text domain.
 */
function dtpost_load_textdomain(): void
{
	load_plugin_textdomain('docxtowp', false, dirname(plugin_basename(DTPOST_PLUGIN_FILE)) . '/languages');
}

// AJAX handlers.
add_action('wp_ajax_dtpost_upload_docx', 'dtpost_ajax_upload_docx');
add_action('wp_ajax_dtpost_publish_post', 'dtpost_ajax_publish_post');
add_action('wp_ajax_dtpost_tag_search', 'dtpost_ajax_tag_search');
add_action('wp_ajax_dtpost_clear_temp', 'dtpost_ajax_clear_temp');
add_action('wp_ajax_dtpost_dismiss_notice', 'dtpost_ajax_dismiss_notice');
add_action('wp_ajax_dtpost_trash_post', 'dtpost_ajax_trash_post');
add_action('wp_ajax_dtpost_seo_check', 'dtpost_ajax_seo_check');
add_action('wp_ajax_dtpost_block_preview', 'dtpost_ajax_block_preview');
add_action('wp_ajax_dtpost_notify_signup', 'dtpost_ajax_notify_signup');
add_action('wp_ajax_dtpost_feature_request', 'dtpost_ajax_feature_request');

/**
 * Sends one form to docxtowp.com and answers the browser for it (1.5.4).
 *
 * The only two times the plugin itself contacts docxtowp.com: Get release news
 * and Feature request, each only on its button. Neither sends the site address
 * or any usage data. Each send is described in the readme's External services
 * section, so keep the two in step. Ends the request (wp_send_json_*) on error.
 *
 * @param string $path Route on docxtowp.com, such as /api/notify/signup.
 * @param array  $body JSON body.
 */
function dtpost_send_to_site(string $path, array $body): void
{
	$body['source'] = 'free';
	$body['plugin_version'] = DTPOST_VERSION;

	$response = wp_remote_post(
		'https://docxtowp.com' . $path,
		array(
			'timeout' => 10,
			'headers' => array('Content-Type' => 'application/json'),
			'body' => wp_json_encode($body),
			'data_format' => 'body',
		)
	);

	if (is_wp_error($response)) {
		wp_send_json_error(array('message' => __('Could not reach docxtowp.com. Try again later.', 'docxtowp')));
	}

	$code = (int) wp_remote_retrieve_response_code($response);
	if (429 === $code) {
		wp_send_json_error(array('message' => __('Too many messages from this site for now. Try again in an hour.', 'docxtowp')));
	}
	if ($code < 200 || $code >= 300) {
		wp_send_json_error(array('message' => __('That did not go through. Try again later.', 'docxtowp')));
	}
}

/** Nonce and capability, shared by the two forms that reach docxtowp.com. */
function dtpost_check_site_form(): void
{
	check_ajax_referer('dtpost_nonce', 'nonce');

	if (!current_user_can('upload_files')) {
		wp_send_json_error(array('message' => __('You are not allowed to do this.', 'docxtowp')));
	}
}

/**
 * AJAX: Get release news, on the What's New screen.
 *
 * One sign-up for every release: an email when a new version is out, with what
 * changed and what is coming next. The address is kept in this user's meta so
 * the form can show it is done.
 */
function dtpost_ajax_notify_signup(): void
{
	dtpost_check_site_form();

	$email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
	$trap = isset($_POST['website']) ? sanitize_text_field(wp_unslash($_POST['website'])) : '';

	if (!is_email($email)) {
		wp_send_json_error(array('message' => __('Enter a valid email address.', 'docxtowp')));
	}

	/* translators: %s: email address */
	$done = sprintf(__('Done. Release news goes to %s.', 'docxtowp'), $email);
	$user_id = get_current_user_id();

	// A filled-in hidden field is a form-filling bot, not a person: it is told
	// it worked and nothing is sent. The same address twice is not sent again.
	if ('' !== $trap || strtolower(DTPost_Releases::subscribed($user_id)) === strtolower($email)) {
		wp_send_json_success(array('message' => $done));
	}

	dtpost_send_to_site('/api/notify/signup', array('email' => $email));
	update_user_meta($user_id, DTPost_Releases::NOTIFY_META, $email);

	wp_send_json_success(array('message' => $done));
}

/**
 * AJAX: Feature request, from the header on every DocxToWP screen.
 *
 * docxtowp.com emails the request to the developer, with the sender as the
 * reply-to address, and sends the sender a copy.
 */
function dtpost_ajax_feature_request(): void
{
	dtpost_check_site_form();

	$name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
	$email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
	$request = isset($_POST['request']) ? sanitize_textarea_field(wp_unslash($_POST['request'])) : '';
	$trap = isset($_POST['website']) ? sanitize_text_field(wp_unslash($_POST['website'])) : '';

	if (!is_email($email)) {
		wp_send_json_error(array('message' => __('Enter a valid email address.', 'docxtowp')));
	}
	if (mb_strlen(trim($request)) < 10) {
		wp_send_json_error(array('message' => __('Tell me a little more about the idea.', 'docxtowp')));
	}

	if ('' === $trap) {
		dtpost_send_to_site(
			'/api/notify/feature-request',
			array(
				'name' => mb_substr($name, 0, 100),
				'email' => $email,
				'request' => mb_substr($request, 0, 2000),
			)
		);
	}

	wp_send_json_success(array('message' => __('Thanks, your request is in.', 'docxtowp')));
}
/**
 * AJAX: move a just-imported post to the trash.
 *
 * The point is that a first import feels reversible. It trashes rather than
 * deletes, so the post is still recoverable from the Trash afterwards.
 */
function dtpost_ajax_trash_post(): void
{
	check_ajax_referer('dtpost_nonce', 'nonce');

	$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
	if (!$post_id) {
		wp_send_json_error(array('message' => __('No post specified.', 'docxtowp')));
	}

	// delete_post is the capability WordPress itself checks for trashing, and
	// it is per-post, so this covers "someone else's post" as well as "wrong
	// role" without a second check.
	if (!current_user_can('delete_post', $post_id)) {
		wp_send_json_error(array('message' => __('You are not allowed to remove this post.', 'docxtowp')));
	}

	if (!wp_trash_post($post_id)) {
		wp_send_json_error(array('message' => __('Could not move the post to the trash.', 'docxtowp')));
	}

	// The conversion no longer stands, so it should not count toward the
	// thresholds that decide when to show a notice.
	$user_id = get_current_user_id();
	$count = dtpost_conversion_count();
	if ($count > 0) {
		update_user_meta($user_id, 'dtpost_conversion_count', $count - 1);
	}

	wp_send_json_success(array('redirect' => admin_url('admin.php?page=docxtowp')));
}

// Contextual notices on the plugin's own screens.
add_action('admin_notices', 'dtpost_admin_notices');

// Other plugins' notices stay off DocxToWP's own screens (1.5.3), as in Pro.
add_action('in_admin_header', 'dtpost_hide_foreign_notices', 1000);

/**
 * Removes other plugins' admin notices while a DocxToWP screen is shown.
 *
 * A test site's success screen had two WP Mail SMTP licence and email
 * warnings sitting with the import result. Our own notices stay. Every other
 * screen in the admin is left exactly as it was, so the warnings are still
 * seen on the Dashboard and everywhere else.
 */
function dtpost_hide_foreign_notices(): void
{
	$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ('docxtowp' !== $page && !str_starts_with($page, 'dtpost-')) {
		return;
	}

	global $wp_filter;
	foreach (array('admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices') as $hook) {
		if (empty($wp_filter[$hook]) || !$wp_filter[$hook] instanceof WP_Hook) {
			continue;
		}
		foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
			foreach ($callbacks as $callback) {
				if (!dtpost_is_own_callback($callback['function'])) {
					remove_action($hook, $callback['function'], $priority);
				}
			}
		}
	}
}

/**
 * Whether a hooked callback belongs to this plugin.
 *
 * @param mixed $fn The hooked callback.
 */
function dtpost_is_own_callback($fn): bool
{
	if (is_string($fn)) {
		return str_starts_with($fn, 'dtpost_') || str_starts_with($fn, 'DTPost_');
	}
	if (is_array($fn) && isset($fn[0])) {
		$class = is_object($fn[0]) ? get_class($fn[0]) : (string) $fn[0];
		return str_starts_with($class, 'DTPost_');
	}
	if ($fn instanceof Closure) {
		try {
			return str_starts_with(wp_normalize_path((string) (new ReflectionFunction($fn))->getFileName()), wp_normalize_path(DTPOST_PLUGIN_DIR));
		} catch (ReflectionException $e) {
			return false;
		}
	}
	return false;
}

// Site Health test, so "why won't my document upload" is self-serve.
add_filter('site_status_tests', 'dtpost_register_site_health_test');

/**
 * Registers a Site Health test covering everything an import depends on.
 *
 * @param array<string,array<string,mixed>> $tests
 * @return array<string,array<string,mixed>>
 */
function dtpost_register_site_health_test(array $tests): array
{
	$tests['direct']['dtpost_requirements'] = array(
		'label' => __('DocxToWP can convert documents', 'docxtowp'),
		'test' => 'dtpost_site_health_check',
	);

	return $tests;
}

/**
 * Checks the three things an import actually needs, and reports what is wrong.
 *
 * @return array<string,mixed>
 */
function dtpost_site_health_check(): array
{
	$problems = array();

	if (!class_exists('ZipArchive')) {
		$problems[] = __('The ZipArchive PHP extension is not installed. A .docx file is a zip archive, so Word documents cannot be read without it, ask your host to enable it. Markdown files are not affected.', 'docxtowp');
	}

	if (!class_exists('DOMDocument')) {
		$problems[] = __('The DOM PHP extension is not installed. Ask your host to enable it.', 'docxtowp');
	}

	$temp_dir = dtpost_get_temp_dir();
	$parent = dirname(untrailingslashit($temp_dir));
	if ((is_dir($temp_dir) && !wp_is_writable($temp_dir)) || (!is_dir($temp_dir) && !wp_is_writable($parent))) {
		$problems[] = sprintf(
			/* translators: %s: filesystem path */
			__('The upload directory is not writable (%s). Uploads will fail until it is.', 'docxtowp'),
			$temp_dir
		);
	}

	$setting_mb = (int) get_option('dtpost_max_upload_mb', 10);
	$server_bytes = wp_max_upload_size();
	if ($server_bytes > 0 && $setting_mb * MB_IN_BYTES > $server_bytes) {
		$problems[] = sprintf(
			/* translators: 1: plugin setting in MB, 2: server limit, formatted */
			__('Your file size limit is set to %1$dMB, but this server will not accept an upload larger than %2$s. The lower number is the one that applies, raising the setting alone will not help.', 'docxtowp'),
			$setting_mb,
			size_format($server_bytes)
		);
	}

	if (empty($problems)) {
		return array(
			'label' => __('DocxToWP can convert documents', 'docxtowp'),
			'status' => 'good',
			'badge' => array('label' => __('Performance', 'docxtowp'), 'color' => 'blue'),
			'description' => '<p>' . esc_html__('The extensions DocxToWP needs are installed, the upload directory is writable, and your file size limit is within what this server accepts.', 'docxtowp') . '</p>',
			'test' => 'dtpost_requirements',
		);
	}

	$list = '';
	foreach ($problems as $problem) {
		$list .= '<li>' . esc_html($problem) . '</li>';
	}

	return array(
		'label' => __('DocxToWP cannot convert documents yet', 'docxtowp'),
		'status' => 'critical',
		'badge' => array('label' => __('Performance', 'docxtowp'), 'color' => 'blue'),
		'description' => '<ul>' . $list . '</ul>',
		'test' => 'dtpost_requirements',
	);
}

// "Go Pro" link on the plugin's row on the Plugins screen.
add_filter('plugin_action_links_' . plugin_basename(DTPOST_PLUGIN_FILE), 'dtpost_plugin_action_links');

/**
 * Adds a Go Pro link to the plugin's row on the Plugins screen.
 *
 * @param array<int|string,string> $links Existing action links.
 * @return array<int|string,string>
 */
function dtpost_plugin_action_links(array $links): array
{
	$links[] = sprintf(
		'<a href="%s">%s</a>',
		esc_url(admin_url('admin.php?page=dtpost-settings')),
		esc_html__('Settings', 'docxtowp')
	);

	// A permanent home for the review ask.
	//
	// The contextual notice at dtpost_notice_thresholds() is still the main
	// one. It is earned, and it appears when someone has just had a good run.
	// But it shows once and is dismissible, so anyone who wanted to come back
	// to it later had nowhere to come back to. This row is that place.
	$links[] = sprintf(
		'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
		esc_url('https://wordpress.org/support/plugin/docxtowp/reviews/#new-post'),
		esc_html__('Review', 'docxtowp')
	);

	$links[] = sprintf(
		'<a href="%s" target="_blank" rel="noopener" style="color:#2271b1;font-weight:600">%s</a>',
		esc_url(dtpost_pro_url('plugins-row')),
		esc_html__('Go Pro', 'docxtowp')
	);

	return $links;
}

/**
 * The notices this plugin can show, in the order they are considered.
 *
 * Each is shown once, to one user, after a threshold of real use, and only on
 * this plugin's own screens. At most one appears at a time.
 *
 * @return array<string,int> notice key => documents converted before it shows
 */
function dtpost_notice_thresholds(): array
{
	// Ordered by threshold, highest first: the most-earned message wins.
	// Sorting the other way round would let someone who ignores the review
	// nudge at 5 never reach the drip message at 10, since an undismissed
	// notice simply reappears on the next page load.
	return array(
		'rollback' => 25,
		'drip' => 10,
		'review' => 5,
		'bulk' => 3,
	);
}

/**
 * How many documents this user has converted.
 */
function dtpost_conversion_count(): int
{
	return (int) get_user_meta(get_current_user_id(), 'dtpost_conversion_count', true);
}

/**
 * Whether this user has dismissed a given notice.
 */
function dtpost_notice_dismissed(string $key): bool
{
	$dismissed = (array) get_user_meta(get_current_user_id(), 'dtpost_dismissed_notices', true);
	return in_array($key, $dismissed, true);
}

/**
 * AJAX: remember that this user has dismissed a notice.
 */
function dtpost_ajax_dismiss_notice(): void
{
	check_ajax_referer('dtpost_nonce', 'nonce');

	if (!is_user_logged_in()) {
		wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
	}

	$key = sanitize_key($_POST['key'] ?? '');
	if (!array_key_exists($key, dtpost_notice_thresholds()) && dtpost_bf_key() !== $key && dtpost_elementor_notice_key() !== $key) {
		wp_send_json_error(array('message' => __('Unknown notice.', 'docxtowp')));
	}

	$user_id = get_current_user_id();
	$dismissed = (array) get_user_meta($user_id, 'dtpost_dismissed_notices', true);
	$dismissed[] = $key;

	update_user_meta($user_id, 'dtpost_dismissed_notices', array_values(array_unique($dismissed)));
	wp_send_json_success();
}

/**
 * Shows at most one contextual notice, on this plugin's screens only.
 *
 * Two rules keep this inside guideline 11, which asks that upgrade prompts be
 * limited in scope and used sparingly: nothing renders anywhere except this
 * plugin's own pages, and every notice is dismissible and stays dismissed.
 * The thresholds mean a notice only ever appears to someone who has already
 * hit the problem it describes.
 */
function dtpost_admin_notices(): void
{
	$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ('docxtowp' !== $page && strpos($page, 'dtpost-') !== 0) {
		return;
	}

	$permissions = new DTPost_Permissions();
	if (!$permissions->current_user_can_use()) {
		return;
	}

	// The success screen has its own cards under the result: the review ask
	// and one Pro card. A notice at the top as well was a second Pro pitch
	// on the same screen (an Elementor site showed both, 7 Dec 2026).
	$on_success_screen = isset($_GET['dtpost_success']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ($on_success_screen) {
		return;
	}

	// Black Friday week takes the one notice slot while it runs. Same rules as
	// the others: these screens only, dismissible, and gone for good once
	// dismissed. It switches itself off when the week ends.
	if (dtpost_bf_active() && !dtpost_notice_dismissed(dtpost_bf_key())) {
		dtpost_render_bf_notice();
		return;
	}

	// Ahead of the usage notices, because it is about this site rather than how
	// much it has imported, and it is only ever true where Elementor is running.
	if (dtpost_elementor_active() && !dtpost_notice_dismissed(dtpost_elementor_notice_key())) {
		dtpost_render_elementor_notice();
		return;
	}

	$count = dtpost_conversion_count();

	foreach (dtpost_notice_thresholds() as $key => $threshold) {
		if ($count < $threshold || dtpost_notice_dismissed($key)) {
			continue;
		}

		dtpost_render_notice($key, $count);
		return; // One at a time.
	}
}

/**
 * Renders one contextual notice.
 */
function dtpost_render_notice(string $key, int $count): void
{
	$review_url = 'https://wordpress.org/support/plugin/docxtowp/reviews/#new-post';

	switch ($key) {
		case 'review':
			$body = sprintf(
				/* translators: %d: number of documents the user has converted */
				esc_html__('You have converted %d documents with DocxToWP. If it has saved you some copy-pasting, a short review helps other people find it.', 'docxtowp'),
				$count
			);
			$cta = sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="button button-primary">%s</a>',
				esc_url($review_url),
				esc_html__('Leave a review', 'docxtowp')
			);
			break;

		case 'rollback':
			$body = sprintf(
				/* translators: %d: number of documents the user has converted */
				esc_html__('%d documents imported. At this point most people want a record of what came in. Pro keeps an import history and can roll back a whole import in one click, so a batch that went wrong is one button rather than an afternoon in the Posts screen.', 'docxtowp'),
				$count
			);
			$cta = sprintf(
				'<a href="%s" class="button button-primary">%s</a>',
				esc_url(admin_url('admin.php?page=dtpost-upgrade#dtpost-compare')),
				esc_html__('Compare Free and Pro', 'docxtowp')
			);
			break;

		case 'drip':
			$body = sprintf(
				/* translators: %d: number of documents the user has converted */
				esc_html__('That is %d documents, one at a time. Pro imports up to 100 in a single pass and can drip-publish them on a schedule, one post per weekday, for example.', 'docxtowp'),
				$count
			);
			$cta = sprintf(
				'<a href="%s" target="_blank" rel="noopener" class="button button-primary">%s</a>',
				esc_url(dtpost_pro_url('notice-drip')),
				esc_html__('See how it works', 'docxtowp')
			);
			break;

		case 'bulk':
		default:
			$body = sprintf(
				/* translators: %d: number of documents the user has converted */
				esc_html__('%d documents so far, one upload at a time. Pro does up to 100 in one pass.', 'docxtowp'),
				$count
			);
			$cta = sprintf(
				'<a href="%s" target="_blank" rel="noopener" class="button">%s</a>',
				esc_url(dtpost_pro_url('notice-bulk')),
				esc_html__('See bulk import', 'docxtowp')
			);
			break;
	}
	?>
	<?php // Not .dtpost-notice, that class belongs to the inline error box on the preview screen. ?>
	<div class="notice notice-info is-dismissible dtpost-usage-notice" data-dtpost-notice="<?php echo esc_attr($key); ?>">
		<p><?php echo wp_kses_post($body); ?></p>
		<p><?php echo wp_kses_post($cta); ?></p>
	</div>
	<?php
}

function dtpost_elementor_notice_key(): string
{
	return 'elementor';
}

/**
 * The Elementor notice. Dismissed through the same AJAX handler and user meta as
 * the usage notices, by its .dtpost-usage-notice class.
 */
function dtpost_render_elementor_notice(): void
{
	?>
	<div class="notice notice-info is-dismissible dtpost-usage-notice" data-dtpost-notice="<?php echo esc_attr(dtpost_elementor_notice_key()); ?>">
		<p>
			<strong><?php esc_html_e('Using Elementor? Import Word documents straight into it with DocxToWP Pro.', 'docxtowp'); ?></strong>
			<?php esc_html_e('Instead of one Text Editor widget, you get a container for each section, with separate heading, text, image and table elements that follow your global fonts and colours. It works with free Elementor.', 'docxtowp'); ?>
		</p>
		<p>
			<a href="<?php echo esc_url(dtpost_elementor_url('notice-elementor')); ?>" target="_blank" rel="noopener" class="button button-primary"><?php esc_html_e('See how it works', 'docxtowp'); ?></a>
		</p>
	</div>
	<?php
}

/*
 * ── Black Friday 2026 (1.4.1) ─────────────────────────────────────────────
 *
 * 20% off DocxToWP Pro with code BFDX2026, Monday 2 November to Tuesday
 * 1 December, India time, the same window as the code in Dodo Payments.
 *
 * The dates are written in because this plugin never contacts our server to
 * ask whether a sale is on, and is not going to start. Outside the window
 * none of this renders; a later release removes it.
 */
function dtpost_bf_key(): string
{
	return 'bfdx2026';
}

/**
 * Whether Black Friday week is running.
 *
 * @param int|null $now Unix time, for tests. Defaults to now.
 */
function dtpost_bf_active(?int $now = null): bool
{
	$now   = $now ?? time();
	$start = (int) strtotime('2026-11-02T00:00:00+05:30');
	$end   = (int) strtotime('2026-12-01T23:59:59+05:30');

	return $now >= $start && $now <= $end;
}

/**
 * The Black Friday notice. Dismissed through the same AJAX handler and user
 * meta as the usage notices, by its .dtpost-usage-notice class.
 */
function dtpost_render_bf_notice(): void
{
	$url = add_query_arg(
		array(
			'utm_source'   => 'wporg-plugin',
			'utm_medium'   => 'bf-notice',
			'utm_campaign' => dtpost_bf_key(),
		),
		'https://docxtowp.com/pricing'
	);
	?>
	<div class="notice notice-info is-dismissible dtpost-usage-notice dtpost-bf-notice" data-dtpost-notice="<?php echo esc_attr(dtpost_bf_key()); ?>">
		<p>
			<strong><?php esc_html_e('Black Friday: 20% off DocxToWP Pro until 1 December.', 'docxtowp'); ?></strong>
			<?php
			printf(
				/* translators: %s: the discount code */
				esc_html__('Use code %s at checkout. Pro adds import straight into Elementor, bulk import of up to 100 documents, choosing Google Docs from your Drive, drip scheduling and SEO fields.', 'docxtowp'),
				'<code>BFDX2026</code>'
			);
			?>
		</p>
		<p>
			<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener" class="button button-primary"><?php esc_html_e('See the Black Friday deal', 'docxtowp'); ?></a>
		</p>
	</div>
	<?php
}

// Daily cron to clean temp dir. Scheduled in dtpost_activate(), not here,
// a wp_next_scheduled() call at file scope runs on every request, front end
// included, for something that needs to happen once.
add_action('dtpost_cleanup_cron', 'dtpost_clean_temp_dir');

/**
 * Schedules the clean-up on a site that was never activated on its own (1.5.6).
 *
 * Network Activate on Multisite runs dtpost_activate() for the main site only,
 * so every other site had no clean-up scheduled and its dtpost-temp folder
 * (each site has its own, under its own uploads) was never emptied. Admin
 * requests only, so the front end still pays nothing.
 */
function dtpost_ensure_cleanup_cron(): void
{
	if (!wp_next_scheduled('dtpost_cleanup_cron')) {
		wp_schedule_event(time(), 'daily', 'dtpost_cleanup_cron');
	}
}
add_action('admin_init', 'dtpost_ensure_cleanup_cron');

/**
 * The id in ?docxtowp_gdoc=, or '' when it is missing or not a Google Docs id.
 *
 * Checked with the importer's own rule, so an id accepted here is one the
 * import accepts too.
 */
function dtpost_google_doc_from_url(): string
{
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only fills in a field. Importing keeps its own nonce check.
	$id = isset($_GET['docxtowp_gdoc']) && is_string($_GET['docxtowp_gdoc'])
		? sanitize_text_field(wp_unslash($_GET['docxtowp_gdoc']))
		: '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return 1 === preg_match(DTPost_Google_Docs::ID_PATTERN, $id) ? $id : '';
}

/**
 * Whether DocxToWP Pro takes the doc instead.
 *
 * Only when Pro can import it: a version that knows the add-on's address, with
 * an active licence. Otherwise the free form takes it, so nobody is stopped at
 * a licence screen with a working importer on the same page.
 */
function dtpost_pro_takes_google_doc(): bool
{
	return function_exists('dwp_receive_google_doc') && class_exists('DWP_License') && DWP_License::can_use_pro();
}

/**
 * Receives a doc from the DocxToWP add-on for Google Docs (1.5.12).
 *
 * The add-on opens /wp-admin/?docxtowp_gdoc=ID. This opens the Upload Document
 * screen with that doc's link filled in, and does nothing else: no download
 * and no post until the user clicks Convert & Preview.
 */
function dtpost_receive_google_doc(): void
{
	global $pagenow;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only a redirect to the import screen.
	if (!isset($_GET['docxtowp_gdoc']) || isset($_GET['page'])) {
		return;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ('index.php' !== $pagenow || wp_doing_ajax() || wp_doing_cron() || is_network_admin() || dtpost_pro_takes_google_doc()) {
		return;
	}

	// Without permission there is no Upload Document screen to open, and
	// WordPress would answer with an error page.
	$permissions = new DTPost_Permissions();
	if (!$permissions->current_user_can_use()) {
		add_action('admin_notices', 'dtpost_google_doc_no_access_notice');
		return;
	}

	$id = dtpost_google_doc_from_url();
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'          => 'docxtowp',
				'docxtowp_gdoc' => '' !== $id ? $id : 'invalid',
			),
			admin_url('admin.php')
		)
	);
	exit;
}
add_action('admin_init', 'dtpost_receive_google_doc');

/** Shown on the dashboard to a user who may not import documents. */
function dtpost_google_doc_no_access_notice(): void
{
	echo '<div class="notice notice-warning"><p>'
		. esc_html__('Your account on this site cannot import documents. Ask a site administrator to allow your role in the DocxToWP settings, then open the doc from Google Docs again.', 'docxtowp')
		. '</p></div>';
}

/**
 * Register admin menu pages.
 */
function dtpost_register_admin_menu(): void
{
	$permissions = new DTPost_Permissions();
	if (!$permissions->current_user_can_use()) {
		return;
	}

	add_menu_page(
		__('DocxToWP', 'docxtowp'),
		__('DocxToWP', 'docxtowp'),
		'upload_files',
		'docxtowp',
		'dtpost_render_upload_page',
		'dashicons-media-document',
		30
	);

	add_submenu_page(
		'docxtowp',
		__('Upload Document', 'docxtowp'),
		__('Upload Document', 'docxtowp'),
		'upload_files',
		'docxtowp',
		'dtpost_render_upload_page'
	);

	add_submenu_page(
		'docxtowp',
		__('Preview', 'docxtowp'),
		__('Preview', 'docxtowp'),
		'upload_files',
		'dtpost-preview',
		'dtpost_render_preview_page'
	);

	// Named for the feature rather than filed under a generic "Upgrade",
	// because "Bulk Import" is what someone with a folder of documents is
	// actually looking for. The "Pro" pill (1.5.4; "(Pro)" text before that) is
	// what stops that being a promise the free plugin does not keep, see
	// admin/bulk-page.php and RELEASE.md. WordPress prints menu titles as HTML,
	// as core does for its own update counts.
	add_submenu_page(
		'docxtowp',
		__('Bulk Import', 'docxtowp'),
		esc_html__('Bulk Import', 'docxtowp') . ' <span class="dtpost-menu-pro">' . esc_html__('Pro', 'docxtowp') . '</span>',
		'upload_files',
		'dtpost-bulk',
		'dtpost_render_bulk_page'
	);

	add_submenu_page(
		'docxtowp',
		__('Settings', 'docxtowp'),
		__('Settings', 'docxtowp'),
		'manage_options',
		'dtpost-settings',
		'dtpost_render_settings_page'
	);

	add_submenu_page(
		'docxtowp',
		__('Upgrade to Pro', 'docxtowp'),
		__('Upgrade', 'docxtowp'),
		'upload_files',
		'dtpost-upgrade',
		'dtpost_render_upgrade_page'
	);

	add_submenu_page(
		'docxtowp',
		__('What’s New', 'docxtowp'),
		__('What’s New', 'docxtowp'),
		'upload_files',
		'dtpost-whats-new',
		'dtpost_render_whats_new_page'
	);

	add_submenu_page(
		'docxtowp',
		__('More Tools', 'docxtowp'),
		__('More Tools', 'docxtowp'),
		'upload_files',
		'dtpost-more-tools',
		'dtpost_render_more_tools_page'
	);
}

/**
 * Enqueue admin CSS and JS only on DocxToPost pages.
 */
function dtpost_enqueue_admin_assets(string $hook): void
{
	$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// Only load on our plugin pages.
	if ('docxtowp' !== $page && strpos($page, 'dtpost-') !== 0) {
		return;
	}

	// More Tools opens WordPress's own plugin-install dialog.
	if ('dtpost-more-tools' === $page) {
		add_thickbox();
	}

	// The upload screen's Media Library tabs open WordPress's own picker.
	// Only there: it is a sizeable bundle and no other screen uses it.
	if ('docxtowp' === $page) {
		wp_enqueue_media();
	}

	wp_enqueue_style(
		'dtpost-admin',
		DTPOST_PLUGIN_URL . 'assets/admin.css',
		array(),
		DTPOST_VERSION
	);

	wp_enqueue_script(
		'dtpost-admin',
		DTPOST_PLUGIN_URL . 'assets/admin-v2.js',
		array(),
		DTPOST_VERSION,
		true
	);

	// Build a list of public post types for the publish UI.
	$post_types_raw = get_post_types(array('public' => true), 'objects');
	$post_types = array();
	foreach ($post_types_raw as $slug => $obj) {
		$post_types[$slug] = $obj->labels->singular_name;
	}

	wp_localize_script(
		'dtpost-admin',
		'DTPOST',
		array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('dtpost_nonce'),
			'max_mb' => (int) get_option('dtpost_max_upload_mb', 10),
			// What the document picker filters to; the server checks the same.
			'docx_mime' => DTPost_Media_Source::MIME,
			'post_types' => $post_types,
			'strings' => array(
				'uploading' => __('Uploading…', 'docxtowp'),
				'parsing' => __('Parsing document…', 'docxtowp'),
				'publishing' => __('Publishing…', 'docxtowp'),
				'confirm_publish' => __('Are you sure you want to publish this post?', 'docxtowp'),
				'confirm_trash' => __('Move this post to the trash? You can restore it from the Trash afterwards.', 'docxtowp'),
				'file_too_large' => __('File exceeds maximum allowed size.', 'docxtowp'),
				'invalid_type' => __('Choose a .docx or .md file to import.', 'docxtowp'),
				'need_media' => __('Choose a document from the Media Library.', 'docxtowp'),
				'need_link' => __('Paste the link to a Google Doc.', 'docxtowp'),
				'media_title' => __('Choose a document to import', 'docxtowp'),
				'media_button' => __('Use this document', 'docxtowp'),
				'img_media_title' => __('Choose a featured image', 'docxtowp'),
				'img_media_button' => __('Use this image', 'docxtowp'),
				'no_media' => __('The Media Library could not be opened. Reload the page and try again.', 'docxtowp'),
				'error' => __('An error occurred. Please try again.', 'docxtowp'),
				'btn_publish' => __('Publish', 'docxtowp'),
				'btn_draft' => __('Save as Draft', 'docxtowp'),
				/* translators: %d: number of files dropped at once */
				'multi_files' => __('You dropped %d files. The free plugin converts one document at a time, so only the first one was added. DocxToWP Pro imports up to 100 in one run.', 'docxtowp'),
				'multi_files_link' => __('See bulk import', 'docxtowp'),
				'notify_sending' => __('Sending…', 'docxtowp'),
				'notify_bad_email' => __('Enter a valid email address.', 'docxtowp'),
				'request_too_short' => __('Tell me a little more about the idea.', 'docxtowp'),
				'file_docx' => __('Word document', 'docxtowp'),
				'file_md' => __('Markdown', 'docxtowp'),
			),
			'bulk_url' => admin_url('admin.php?page=dtpost-bulk'),
		)
	);

	// The Block preview tab, only while there is a document to preview.
	if ('dtpost-preview' === $page && get_transient('dtpost_session_' . get_current_user_id())) {
		$block_types = DTPost_Block_Preview::types(array_keys($post_types));
		if ($block_types) {
			DTPost_Block_Preview::enqueue(
				DTPOST_PLUGIN_URL,
				DTPOST_VERSION,
				array(
					'action' => 'dtpost_block_preview',
					'nonce' => wp_create_nonce('dtpost_nonce'),
					'types' => $block_types,
					'editor' => 'dtpost_content_editor',
					'type_field' => '#dtpost-post-type',
					'title_field' => '#dtpost-post-title',
				)
			);
		}
	}
}

// Page render callbacks, delegate to admin include files.
/**
 * Render the upload page.
 */
function dtpost_render_upload_page(): void
{
	require DTPOST_PLUGIN_DIR . 'admin/upload-page.php';
}

/**
 * Render the preview page.
 */
function dtpost_render_preview_page(): void
{
	require DTPOST_PLUGIN_DIR . 'admin/preview-page.php';
}

/**
 * Render the settings page.
 */
function dtpost_render_settings_page(): void
{
	require DTPOST_PLUGIN_DIR . 'admin/settings-page.php';
}

/**
 * Render the upgrade page.
 */
function dtpost_render_upgrade_page(): void
{
	require DTPOST_PLUGIN_DIR . 'admin/upgrade-page.php';
}

/**
 * Render the More Tools page.
 */
function dtpost_render_more_tools_page(): void
{
	include DTPOST_PLUGIN_DIR . 'admin/more-tools-page.php';
}

/**
 * Render the What's New page (1.5.4). Opening it clears the dot in the header.
 */
function dtpost_render_whats_new_page(): void
{
	require DTPOST_PLUGIN_DIR . 'admin/whats-new-page.php';
}

/**
 * The SEO plugin active on this site that Pro can fill, or an empty string.
 *
 * Used only to decide whether the Settings screen mentions Pro's SEO templates:
 * on a site without Yoast or Rank Math that feature would do nothing, so it is
 * not advertised there.
 */
function dtpost_active_seo_plugin(): string
{
	if (defined('WPSEO_VERSION')) {
		return 'Yoast SEO';
	}
	if (defined('RANK_MATH_VERSION') || class_exists('RankMath')) {
		return 'Rank Math';
	}
	return '';
}

/**
 * Render the bulk import information page.
 */
function dtpost_render_bulk_page(): void
{
	require DTPOST_PLUGIN_DIR . 'admin/bulk-page.php';
}

// ---------------------------------------------------------------------------
// AJAX handlers
// ---------------------------------------------------------------------------

/**
 * AJAX: upload and parse a .docx or Markdown file.
 *
 * The action and field names still say "docx" because the JavaScript and any
 * cached copies of it do too. Renaming them buys nothing and breaks the page
 * for anyone whose browser has the old script.
 */
function dtpost_ajax_upload_docx(): void
{
	try {
		check_ajax_referer('dtpost_nonce', 'nonce');

		$permissions = new DTPost_Permissions();
		if (!$permissions->current_user_can_use()) {
			wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
		}

		/*
		 * Two places a document can come from: an upload, or a .docx already
		 * in the Media Library, chosen with the picker. A Media Library pick
		 * is copied into the temp directory and parsed from there; see
		 * DTPost_Media_Source for why it is copied rather than used in place.
		 */
		$media_id = isset($_POST['dtpost_media_id']) ? absint($_POST['dtpost_media_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		// A third place (1.4.0): a shared Google Doc, by its link. Downloaded
		// as .docx into the temp directory and imported like an upload. The
		// pasted string is only ever turned into an id; see DTPost_Google_Docs.
		$google_link = isset($_POST['dtpost_google_link']) ? trim(sanitize_text_field(wp_unslash($_POST['dtpost_google_link']))) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		// A featured image chosen from the library. Checked before any parsing,
		// so a bad pick fails in a second rather than after the slow part.
		$featured_media_id = isset($_POST['dtpost_featured_media_id']) ? absint($_POST['dtpost_featured_media_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ($featured_media_id > 0) {
			$checked = DTPost_Media_Source::featured_image($featured_media_id);
			if (is_wp_error($checked)) {
				wp_send_json_error(array('message' => $checked->get_error_message()));
			}
		}

		if ('' !== $google_link) {
			// ── Google Docs link ─────────────────────────────────────────────
			$file_id = DTPost_Google_Docs::file_id($google_link);
			if (is_wp_error($file_id)) {
				wp_send_json_error(array('message' => $file_id->get_error_message()));
			}

			$uid      = wp_generate_uuid4();
			$source   = 'docx';
			$temp_dir = dtpost_get_temp_dir();
			if (!file_exists($temp_dir)) {
				wp_mkdir_p($temp_dir);
			}
			$temp_file = $temp_dir . $uid . '.docx';

			$fetched = DTPost_Google_Docs::fetch($file_id, $temp_file);
			$valid   = is_wp_error($fetched) ? $fetched : DTPost_Google_Docs::validate_file($temp_file);
			if (is_wp_error($valid)) {
				if (file_exists($temp_file)) {
					wp_delete_file($temp_file);
				}
				wp_send_json_error(array('message' => $valid->get_error_message()));
			}

			$original_name = $fetched['name'];

			$parser = new DTPost_Parser();
			$result = $parser->parse($temp_file, $original_name);

			if (is_wp_error($result)) {
				wp_delete_file($temp_file);
				wp_send_json_error(array('message' => $result->get_error_message()));
			}
		} elseif ($media_id > 0) {
			// ── Media Library ────────────────────────────────────────────────
			$uid           = wp_generate_uuid4();
			$source        = 'docx';
			$temp_dir      = dtpost_get_temp_dir();
			if (!file_exists($temp_dir)) {
				wp_mkdir_p($temp_dir);
			}
			$temp_file = $temp_dir . $uid . '.docx';

			$copied = DTPost_Media_Source::copy_to_temp($media_id, $temp_file);
			if (is_wp_error($copied)) {
				wp_send_json_error(array('message' => $copied->get_error_message()));
			}

			$original_name = $copied['name'];

			$parser = new DTPost_Parser();
			$result = $parser->parse($temp_file, $original_name);

			if (is_wp_error($result)) {
				// The copy, never the attachment.
				wp_delete_file($temp_file);
				wp_send_json_error(array('message' => $result->get_error_message()));
			}
		} else {
			// Validate file was actually uploaded.
			if (empty($_FILES['docx_file']) || !isset($_FILES['docx_file']['tmp_name'])) {
				wp_send_json_error(array('message' => __('No file uploaded.', 'docxtowp')));
			}

			// Sanitize each $_FILES field individually before use.
			$file = array(
				'name'     => sanitize_file_name(wp_unslash($_FILES['docx_file']['name'])),
				'type'     => sanitize_mime_type(wp_unslash($_FILES['docx_file']['type'])),
				'tmp_name' => $_FILES['docx_file']['tmp_name'], // tmp_name is a server-generated path, not user input.
				'error'    => absint($_FILES['docx_file']['error']),
				'size'     => absint($_FILES['docx_file']['size']),
			);

			if (UPLOAD_ERR_OK !== $file['error']) {
				wp_send_json_error(array('message' => __('File upload error.', 'docxtowp')));
			}

			$max_size = (int) get_option('dtpost_max_upload_mb', 10) * 1024 * 1024;

			// Validate size.
			if ($file['size'] > $max_size) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							/* translators: %d: max file size in MB */
							__('File exceeds maximum allowed size (%dMB).', 'docxtowp'),
							$max_size / 1024 / 1024
						),
					)
				);
			}

			// Validate that this is a real uploaded file (prevents path traversal).
			if (!is_uploaded_file($file['tmp_name'])) {
				wp_send_json_error(array('message' => __('Invalid file upload.', 'docxtowp')));
			}

			// Detect MIME type server-side; never trust the browser-supplied type.
			$mime = '';
			if (function_exists('finfo_open') && defined('FILEINFO_MIME_TYPE')) {
				$finfo = finfo_open(FILEINFO_MIME_TYPE);
				if ($finfo) {
					$detected = finfo_file($finfo, $file['tmp_name']);
					$mime     = $detected ? sanitize_mime_type($detected) : '';
					finfo_close($finfo);
				}
			}
			if (empty($mime) && function_exists('mime_content_type')) {
				$detected = mime_content_type($file['tmp_name']);
				$mime     = $detected ? sanitize_mime_type($detected) : '';
			}
			if (empty($mime)) {
				$mime = $file['type'];
			}

			$ext           = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
			$original_name = sanitize_file_name($file['name']);
			$uid           = wp_generate_uuid4();
			$temp_file     = '';
			$source        = 'docx';

			if (in_array($ext, array('md', 'markdown'), true)) {
				// ── Markdown ─────────────────────────────────────────────────────
				// fileinfo has no signature for Markdown. It reports text/plain,
				// text/x-markdown on newer libmagic, or nothing when the client did
				// not send a type for an extension it does not know. MIME is a weak
				// check for a text format whichever way; the real gate is in
				// DTPost_Markdown, which refuses anything that is not UTF-8 text.
				$nonspecific = array('application/octet-stream', 'application/x-empty', 'inode/x-empty');
				if ('' !== $mime && !in_array($mime, $nonspecific, true) && !str_starts_with($mime, 'text/')) {
					wp_send_json_error(array('message' => __('Invalid file type. Only .docx, .md and .markdown files are allowed.', 'docxtowp')));
				}

				// Never written to disk. The file is parsed straight from PHP's
				// upload buffer into the session, so there is nothing to clean up
				// afterwards and nothing for the cron to miss.
				$raw = file_get_contents($file['tmp_name']); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				if (false === $raw) {
					wp_send_json_error(array('message' => __('Failed to read uploaded file.', 'docxtowp')));
				}

				$source = 'markdown';
				$result = (new DTPost_Markdown())->parse($raw, $original_name);

				if (is_wp_error($result)) {
					wp_send_json_error(array('message' => $result->get_error_message()));
				}
			} else {
				// ── Word ─────────────────────────────────────────────────────────
				$allowed_mimes = array(
					'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
					'application/zip', // Some systems report .docx as zip.
					'application/octet-stream', // Some servers misidentify docx as binary.
				);

				if ('docx' !== $ext || !in_array($mime, $allowed_mimes, true)) {
					wp_send_json_error(array('message' => __('Invalid file type. Only .docx, .md and .markdown files are allowed.', 'docxtowp')));
				}

				// Save to temp dir using wp_handle_upload pattern.
				$temp_dir = dtpost_get_temp_dir();
				if (!file_exists($temp_dir)) {
					wp_mkdir_p($temp_dir);
				}

				$temp_file = $temp_dir . $uid . '.docx';

				if (!function_exists('wp_handle_upload')) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}

				// Temporarily filter upload dir to point to our temp folder.
				$custom_upload_filter = function ($arr) {
					$arr['path'] = trailingslashit($arr['basedir']) . 'dtpost-temp';
					$arr['url'] = trailingslashit($arr['baseurl']) . 'dtpost-temp';
					$arr['subdir'] = '/dtpost-temp';
					return $arr;
				};
				add_filter('upload_dir', $custom_upload_filter);

				$upload_overrides = array(
					'test_form' => false,
					'mimes' => array('docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
					'unique_filename_callback' => function ($dir, $name, $ext) use ($uid) {
						return $uid . '.docx';
					},
				);

				$movefile = wp_handle_upload($file, $upload_overrides);

				remove_filter('upload_dir', $custom_upload_filter);

				if ($movefile && !isset($movefile['error'])) {
					$temp_file = $movefile['file'];
				} else {
					wp_send_json_error(array('message' => $movefile['error'] ?? __('Failed to handle uploaded file.', 'docxtowp')));
				}

				// Verify the file was written and is readable.
				if (!file_exists($temp_file) || !is_readable($temp_file)) {
					wp_send_json_error(array('message' => __('Failed to verify uploaded file.', 'docxtowp')));
				}

				// Parse document, pass original name so title fallback is clean.
				$parser = new DTPost_Parser();
				$result = $parser->parse($temp_file, $original_name);

				if (is_wp_error($result)) {
					wp_delete_file($temp_file);
					wp_send_json_error(array('message' => $result->get_error_message()));
				}
			}
		}

		// Handle featured image, sanitize each field before passing to the handler.
		$featured_image_id = 0;
		if (
			!empty($_FILES['featured_image'])
			&& isset($_FILES['featured_image']['error'])
			&& UPLOAD_ERR_OK === (int) $_FILES['featured_image']['error']
			&& is_uploaded_file($_FILES['featured_image']['tmp_name'])
		) {
			$featured_image_file = array(
				'name'     => sanitize_file_name(wp_unslash($_FILES['featured_image']['name'])),
				'type'     => sanitize_mime_type(wp_unslash($_FILES['featured_image']['type'])),
				'tmp_name' => $_FILES['featured_image']['tmp_name'],
				'error'    => absint($_FILES['featured_image']['error']),
				'size'     => absint($_FILES['featured_image']['size']),
			);
			$image_handler     = new DTPost_Image();
			$featured_image_id = $image_handler->upload_featured_image($featured_image_file);
		} elseif ($featured_media_id > 0) {
			// Chosen from the Media Library and checked above. Used as it is.
			$featured_image_id = $featured_media_id;
		}

		// Store session data.
		$session_key = 'dtpost_session_' . get_current_user_id();
		set_transient(
			$session_key,
			array(
				'uid' => $uid,
				'temp_file' => $temp_file,
				'original_name' => $original_name,
				'title' => $result['title'],
				'content' => $result['content'],
				'featured_image_id' => $featured_image_id,
				'source' => $source,
				// Things the parser had to leave out, shown on the preview screen.
				// Only the Markdown parser produces any today.
				'warnings' => array_values(array_filter(array_map('strval', (array) ($result['warnings'] ?? array())))),
				// What the document says about itself (1.4.3): front matter, or a
				// Word file's Keywords. Filled into the preview screen.
				'details' => (array) ($result['details'] ?? array()),
			),
			2 * HOUR_IN_SECONDS
		);

		wp_send_json_success(
			array(
				'redirect' => admin_url('admin.php?page=dtpost-preview'),
			)
		);
	} catch (\Throwable $e) {
		dtpost_log_exception($e);
		wp_send_json_error(array('message' => __('Something went wrong while processing the document. Please try again.', 'docxtowp')));
	}
}

/**
 * AJAX: publish the post.
 */
function dtpost_ajax_publish_post(): void
{
	try {
		check_ajax_referer('dtpost_nonce', 'nonce');

		$permissions = new DTPost_Permissions();
		if (!$permissions->current_user_can_use()) {
			wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
		}

		$session_key = 'dtpost_session_' . get_current_user_id();
		$session = get_transient($session_key);

		if (!$session) {
			wp_send_json_error(array('message' => __('Session expired. Please re-upload your document.', 'docxtowp')));
		}

		// Validate post type, allow any registered public post type.
		$requested_type = sanitize_key($_POST['post_type'] ?? 'post'); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$public_types = array_keys(get_post_types(array('public' => true)));
		$post_type = in_array($requested_type, $public_types, true) ? $requested_type : 'post';

		// Reaching the plugin is not the same as being allowed to create this
		// post type. wp_insert_post() enforces no capabilities of its own, so
		// the check has to happen here.
		if (!$permissions->can_create($post_type)) {
			wp_send_json_error(array('message' => __('You are not allowed to create content of this type.', 'docxtowp')));
		}

		// Validate status.
		$allowed_statuses = array('publish', 'draft', 'private', 'pending');
		$raw_status = sanitize_key($_POST['post_status'] ?? 'draft'); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$status = in_array($raw_status, $allowed_statuses, true) ? $raw_status : 'draft';

		// Publishing and publishing privately both need the publish capability.
		// Anyone without it gets a draft rather than an error, so the import
		// they just waited for is not thrown away.
		if (in_array($status, array('publish', 'private'), true) && !$permissions->can_publish($post_type)) {
			$status = 'pending';
		}

		// Attributing the post to another user needs edit_others_posts.
		$raw_author = isset($_POST['post_author']) ? absint($_POST['post_author']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ($raw_author > 0 && $raw_author !== get_current_user_id() && !$permissions->can_set_author($post_type)) {
			$raw_author = 0;
		}
		// Categories the document named that the site does not have yet, ticked
		// on the preview screen. Created at publish, if this user may create them.
		$new_categories = array_values(array_filter(array_map(
			static fn($name): string => sanitize_text_field(wp_unslash((string) $name)),
			(array) ($_POST['post_new_categories'] ?? array()) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		)));

		// With only new categories ticked, the default category must not be
		// added behind the user's back.
		$category = isset($_POST['post_category']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? array_map('absint', (array) $_POST['post_category']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: ($new_categories ? array() : array((int) get_option('default_category', 1)));

		$data = array(
			'post_type' => $post_type,
			'title' => sanitize_text_field(wp_unslash($_POST['post_title'] ?? '')), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'content' => wp_kses_post(wp_unslash($_POST['post_content'] ?? $session['content'])), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'excerpt' => sanitize_textarea_field(wp_unslash($_POST['post_excerpt'] ?? '')), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'category' => $category,
			'new_categories' => $new_categories,
			'tags' => sanitize_text_field(wp_unslash($_POST['post_tags'] ?? '')), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'author' => $raw_author > 0 ? $raw_author : get_current_user_id(),
			'status' => $status,
			'slug' => sanitize_title(wp_unslash($_POST['post_slug'] ?? '')), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'featured_image_id' => absint($session['featured_image_id']),
			// The publisher checks it against the templates the theme has.
			'template' => sanitize_text_field(wp_unslash($_POST['post_template'] ?? '')), // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);

		$publisher = new DTPost_Publisher();
		$post_id = $publisher->publish($data);

		if (is_wp_error($post_id)) {
			wp_send_json_error(array('message' => $post_id->get_error_message()));
		}

		// Clear session.
		delete_transient($session_key);

		// Count the conversion. This drives the contextual notices, and is the
		// only thing the plugin records about how you use it. It never leaves
		// the site.
		$user_id = get_current_user_id();
		update_user_meta($user_id, 'dtpost_conversion_count', dtpost_conversion_count() + 1);

		wp_send_json_success(
			array(
				'post_id' => $post_id,
				'permalink' => get_permalink($post_id),
				'title' => get_the_title($post_id),
				'redirect' => admin_url('admin.php?page=dtpost-preview&dtpost_success=1&post_id=' . $post_id),
			)
		);
	} catch (\Throwable $e) {
		dtpost_log_exception($e);
		wp_send_json_error(array('message' => __('Something went wrong while processing the document. Please try again.', 'docxtowp')));
	}
}

/**
 * AJAX: the Import SEO check for the preview screen, re-run as the person edits.
 *
 * Rendered here rather than in JavaScript so there is one set of rules and one
 * set of translated sentences. Reads nothing and saves nothing: the values come
 * from the form, the answer is a card of HTML.
 */
function dtpost_ajax_seo_check(): void
{
	check_ajax_referer('dtpost_nonce', 'nonce');

	$permissions = new DTPost_Permissions();
	if (!$permissions->current_user_can_use()) {
		wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
	}

	$result = DTPost_SEO_Check::run(
		array(
			'title' => sanitize_text_field(wp_unslash((string) ($_POST['title'] ?? ''))), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'slug' => sanitize_title(wp_unslash((string) ($_POST['slug'] ?? ''))), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'content' => wp_kses_post(wp_unslash((string) ($_POST['content'] ?? ''))), // phpcs:ignore WordPress.Security.NonceVerification.Missing
		)
	);

	ob_start();
	// Not animated: this replaces the card while someone types, and a ring
	// refilling from zero on every keystroke would be noise.
	DTPost_SEO_Check::render($result, false, dtpost_pro_url('seo-check-preview'));
	wp_send_json_success(array('html' => ob_get_clean(), 'score' => $result['score']));
}

/**
 * AJAX: the content as the blocks it would be saved as, for the Block preview
 * tab. Saves nothing.
 */
function dtpost_ajax_block_preview(): void
{
	try {
		check_ajax_referer('dtpost_nonce', 'nonce');

		$permissions = new DTPost_Permissions();
		if (!$permissions->current_user_can_use()) {
			wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
		}

		$post_type = sanitize_key($_POST['post_type'] ?? 'post'); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$public_types = array_keys(get_post_types(array('public' => true)));
		if (!in_array($post_type, DTPost_Block_Preview::types($public_types), true)) {
			wp_send_json_error(array('message' => __('This post type is saved as classic HTML, so there is no block preview.', 'docxtowp')));
		}

		wp_send_json_success(
			DTPost_Block_Preview::response(
				wp_kses_post(wp_unslash((string) ($_POST['content'] ?? ''))), // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$post_type,
				!empty($_POST['editor']) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			)
		);
	} catch (\Throwable $e) {
		dtpost_log_exception($e);
		wp_send_json_error();
	}
}

/**
 * AJAX: search existing tags.
 */
function dtpost_ajax_tag_search(): void
{
	check_ajax_referer('dtpost_nonce', 'nonce');

	$permissions = new DTPost_Permissions();
	if (!$permissions->current_user_can_use()) {
		wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
	}

	$search = sanitize_text_field(wp_unslash($_GET['q'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tags = get_tags(
		array(
			'search' => $search,
			'number' => 20,
			'hide_empty' => false,
		)
	);

	$results = array();
	foreach ((array) $tags as $tag) {
		$results[] = array(
			'id' => $tag->term_id,
			'name' => $tag->name,
		);
	}

	wp_send_json_success($results);
}

/**
 * AJAX: clear temp upload directory.
 */
function dtpost_ajax_clear_temp(): void
{
	check_ajax_referer('dtpost_nonce', 'nonce');

	if (!current_user_can('manage_options')) {
		wp_send_json_error(array('message' => __('Permission denied.', 'docxtowp')));
	}

	$temp_dir = dtpost_get_temp_dir();

	if (!is_dir($temp_dir)) {
		wp_send_json_success(array('cleared' => 0));
	}

	$files = glob($temp_dir . '*') ?: array();
	$cleared = 0;

	// Leave the last hour alone. Sessions hold a two-hour transient pointing
	// at these files, so deleting one out from under another editor breaks
	// their import with no warning.
	$cutoff = time() - HOUR_IN_SECONDS;

	foreach ($files as $file) {
		if (!is_file($file)) {
			continue;
		}
		$name = basename($file);
		if ('.htaccess' === $name || 'index.php' === $name) {
			continue;
		}
		if (filemtime($file) > $cutoff) {
			continue;
		}
		wp_delete_file($file);
		$cleared++;
	}

	wp_send_json_success(array('cleared' => $cleared));
}
