<?php
/**
 * What's New (1.5.4): release notes for Free and Pro, what is coming next,
 * release news by email, and help articles.
 *
 * Everything shown here ships inside the plugin (includes/class-dtpost-releases.php).
 * The screen only reaches docxtowp.com when someone clicks Get release news.
 *
 * @package DocxToPost
 */

defined( 'ABSPATH' ) || exit;

$dtpost_user_id = get_current_user_id();
DTPost_Releases::mark_seen( $dtpost_user_id );

$dtpost_subscribed = DTPost_Releases::subscribed( $dtpost_user_id );
$dtpost_user       = wp_get_current_user();
$dtpost_pro_count  = DTPost_Releases::pro_feature_count();

/**
 * One release as a collapsed card: version, title and date always visible,
 * the list of changes behind "View details".
 *
 * @param array $release One entry from DTPost_Releases::free() or ::pro().
 * @param bool  $current Whether this is the installed version.
 */
$dtpost_release_card = static function ( array $release, bool $current = false ): void {
	?>
	<details class="dtpost-release">
		<summary class="dtpost-release__head">
			<span class="dtpost-release__version"><?php echo esc_html( $release['version'] ); ?></span>
			<span class="dtpost-release__name">
				<span class="dtpost-release__title"><?php echo esc_html( $release['title'] ); ?></span>
				<span class="dtpost-release__date"><?php echo esc_html( $release['date'] ); ?></span>
			</span>
			<?php if ( $current ) : ?>
				<span class="dtpost-badge dtpost-badge--green"><?php esc_html_e( 'Installed', 'docxtowp' ); ?></span>
			<?php endif; ?>
			<span class="dtpost-toggle" aria-hidden="true">
				<span class="dtpost-toggle__more"><?php esc_html_e( 'View details', 'docxtowp' ); ?></span>
				<span class="dtpost-toggle__less"><?php esc_html_e( 'Hide details', 'docxtowp' ); ?></span>
				<span class="dtpost-toggle__chevron"></span>
			</span>
		</summary>
		<div class="dtpost-release__body">
			<?php if ( ! empty( $release['summary'] ) ) : ?>
				<p><?php echo esc_html( $release['summary'] ); ?></p>
			<?php endif; ?>
			<ul>
				<?php foreach ( $release['items'] as $item ) : ?>
					<li><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</details>
	<?php
};
?>
<div class="wrap dtpost-screen dtpost-whats-new-wrap">

	<div class="dtpost-page-title">
		<h1><?php esc_html_e( 'What’s New', 'docxtowp' ); ?></h1>
	</div>
	<p class="dtpost-screen__lead">
		<?php esc_html_e( 'What changed in the free plugin and in Pro, and what is coming next.', 'docxtowp' ); ?>
	</p>

	<div class="dtpost-cards dtpost-cards--three">
		<section class="dtpost-card">
			<div class="dtpost-card__head">
				<h2 class="dtpost-card__title">
					<span class="dashicons dashicons-megaphone" aria-hidden="true"></span>
					<?php esc_html_e( 'What’s new in Free', 'docxtowp' ); ?>
				</h2>
			</div>
			<?php
			foreach ( DTPost_Releases::free() as $dtpost_release ) {
				$dtpost_release_card( $dtpost_release, DTPOST_VERSION === $dtpost_release['version'] );
			}
			?>
			<p class="dtpost-card__foot">
				<a href="https://docxtowp.com/changelog" target="_blank" rel="noopener"><?php esc_html_e( 'Full changelog', 'docxtowp' ); ?> &rarr;</a>
			</p>
		</section>

		<section class="dtpost-card" id="dtpost-new-in-pro">
			<div class="dtpost-card__head">
				<h2 class="dtpost-card__title">
					<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
					<?php esc_html_e( 'New in Pro', 'docxtowp' ); ?>
				</h2>
				<?php if ( $dtpost_pro_count > 0 ) : ?>
					<span class="dtpost-pro-pill">
						<?php dtpost_sparkle_icon(); ?>
						<?php
						/* translators: %d: number of recent Pro features */
						echo esc_html( sprintf( _n( '%d new Pro feature', '%d new Pro features', $dtpost_pro_count, 'docxtowp' ), $dtpost_pro_count ) );
						?>
					</span>
				<?php endif; ?>
			</div>
			<?php
			foreach ( DTPost_Releases::pro() as $dtpost_release ) {
				$dtpost_release_card( $dtpost_release );
			}
			?>
			<p class="dtpost-card__foot">
				<a href="<?php echo esc_url( dtpost_pro_url( 'whats-new' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See DocxToWP Pro', 'docxtowp' ); ?> &rarr;</a>
			</p>
		</section>

		<?php dtpost_render_knowledgebase( 'dtpost-kb-whats-new', true ); ?>
	</div>

	<section class="dtpost-card dtpost-next">
		<div class="dtpost-card__head">
			<h2 class="dtpost-card__title">
				<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Coming next', 'docxtowp' ); ?>
			</h2>
			<span class="dtpost-card__aside"><?php esc_html_e( 'Months, not dates: plans can move.', 'docxtowp' ); ?></span>
		</div>

		<ol class="dtpost-next__list">
			<?php foreach ( DTPost_Releases::upcoming() as $dtpost_next ) : ?>
				<li class="dtpost-next__item">
					<span class="dtpost-badge"><?php echo esc_html( $dtpost_next['month'] ); ?></span>
					<div class="dtpost-next__text">
						<div class="dtpost-next__name">
							<strong><?php echo esc_html( $dtpost_next['title'] ); ?></strong>
							<?php if ( 'pro' === $dtpost_next['product'] ) : ?>
								<span class="dtpost-pro-label"><?php esc_html_e( 'Pro', 'docxtowp' ); ?></span>
							<?php endif; ?>
						</div>
						<p><?php echo esc_html( $dtpost_next['summary'] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>

		<div class="dtpost-news">
			<span class="dtpost-news__icon dashicons dashicons-email-alt" aria-hidden="true"></span>
			<div class="dtpost-news__text">
				<strong><?php esc_html_e( 'Get release news', 'docxtowp' ); ?></strong>
				<p><?php esc_html_e( 'One email when a new version is out, with what changed and what is coming next. Reply to any of them to stop.', 'docxtowp' ); ?></p>
			</div>

			<?php if ( '' !== $dtpost_subscribed ) : ?>
				<p class="dtpost-news__done" role="status">
					<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<?php
					/* translators: %s: email address */
					echo esc_html( sprintf( __( 'Release news goes to %s.', 'docxtowp' ), $dtpost_subscribed ) );
					?>
				</p>
			<?php else : ?>
				<form class="dtpost-news__form" novalidate>
					<label class="screen-reader-text" for="dtpost-news-email"><?php esc_html_e( 'Your email', 'docxtowp' ); ?></label>
					<input type="email" id="dtpost-news-email" name="email" required autocomplete="email"
						value="<?php echo esc_attr( $dtpost_user->user_email ); ?>"
						placeholder="<?php esc_attr_e( 'you@example.com', 'docxtowp' ); ?>">
					<input type="text" name="website" class="dtpost-trap" tabindex="-1" autocomplete="off" aria-hidden="true">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Get release news', 'docxtowp' ); ?></button>
					<span class="dtpost-form-msg" role="status" aria-live="polite"></span>
				</form>
			<?php endif; ?>
		</div>

		<p class="dtpost-card__note">
			<?php
			printf(
				/* translators: %s: link to the docxtowp.com privacy policy */
				esc_html__( 'Your email is sent to docxtowp.com only when you click the button, and is used for release news and nothing else. %s', 'docxtowp' ),
				'<a href="https://docxtowp.com/privacy" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'docxtowp' ) . '</a>'
			);
			?>
		</p>
	</section>
</div>
