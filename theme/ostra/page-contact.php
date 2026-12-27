<?php
/** Contact: a letter, written in the light of the lamp you ask about. */
get_header();
the_post();
$page  = ostra_sections();
$lamps = ostra_lamps();
$start = function_exists( 'ostra_contact_start' ) ? ostra_contact_start() : array( 'lamp' => '' );
$sent  = isset( $_GET['sent'] ) && 'yes' === $_GET['sent']; // phpcs:ignore -- only chooses what to show.
$by    = array_column( $lamps, null, 'slug' );
$lamp  = $by[ $start['lamp'] ] ?? $by['gancio'] ?? $lamps[0] ?? null;
preg_match_all( '#<p[^>]*>(.*?)</p>#s', $page['intro'], $lead );
$lead = array_map( 'wp_strip_all_tags', $lead[1] );

// Answers come from the Questions page, so they are written in one place only.
$answers = array();
$faq     = get_page_by_path( 'questions' );
foreach ( $faq ? preg_split( '/(?=<h2[ >])/', do_blocks( $faq->post_content ) ) : array() as $part ) {
	if ( preg_match( '#<h2[^>]*>.*?</h2>#s', $part, $m ) ) {
		$answers[] = str_replace( $m[0], '', $part );
	}
}
$map   = array( 'choose' => 0, 'other' => 1, 'repair' => 2 );
$links = array(
	array( home_url( '/shipping-returns/' ), __( 'When will my lamp arrive?', 'ostra' ), __( 'Choose your country and see the dates.', 'ostra' ) ),
	array( home_url( '/account/' ), __( 'Where is my order?', 'ostra' ), __( 'Sign in to see its status.', 'ostra' ) ),
	array( home_url( '/shipping-returns/' ), __( 'Can I send it back?', 'ostra' ), __( 'Read how returns work.', 'ostra' ) ),
);
?>
<div class="write">
	<section class="write-room stage" style="--wall:<?php echo esc_attr( $lamp['wall'] ?? '#17505c' ); ?>">
		<?php if ( $lamp ) : ?>
		<img class="stage-poster" src="<?php echo esc_url( $lamp['on'] ); ?>" alt="" width="1000" height="1000">
		<canvas id="write-canvas" aria-hidden="true" data-slug="<?php echo esc_attr( $lamp['slug'] ); ?>" <?php echo ostra_stage_data( $lamp ); // phpcs:ignore -- escaped in the function. ?>></canvas>
		<?php endif; ?>
		<header class="write-head">
			<h1><?php echo esc_html( $sent ? __( 'Your letter is in the post.', 'ostra' ) : ( $lead[0] ?? get_the_title() ) ); ?></h1>
			<?php foreach ( $sent ? array( __( 'We read every one, usually over coffee.', 'ostra' ) ) : array_slice( $lead, 1 ) as $text ) { printf( '<p>%s</p>', esc_html( $text ) ); } ?>
		</header>
		<div class="write-desk" id="contact-form">
			<?php if ( $sent && $lamp ) : list( $h, $w ) = preg_match_all( '/(\d+)\s*cm/', $lamp['size'], $m ) > 1 ? array_map( 'intval', $m[1] ) : array( 40, 40 ); $k = 62 / max( $h, $w ); ?>
			<div class="post" aria-hidden="true"><div class="envelope">
				<div class="envelope-back"><div class="envelope-letter"><i></i><i></i><i></i></div><div class="envelope-pocket"></div><div class="envelope-flap"></div></div>
				<div class="envelope-front">
					<p>Ostra<br><?php esc_html_e( 'The studio', 'ostra' ); ?><br><?php esc_html_e( 'First room on the left', 'ostra' ); ?></p>
					<div class="stamp" style="--shade:<?php echo esc_attr( $lamp['shade'] ); ?>;--wall:<?php echo esc_attr( $lamp['wall'] ); ?>"><svg viewBox="0 0 100 100"><svg x="<?php echo esc_attr( 50 - $w * $k / 2 ); ?>" y="<?php echo esc_attr( 82 - $h * $k ); ?>" width="<?php echo esc_attr( $w * $k ); ?>" height="<?php echo esc_attr( $h * $k ); ?>" viewBox="0 0 100 100" preserveAspectRatio="none" overflow="visible"><?php echo ostra_outline( $lamp['shape'] ); // phpcs:ignore -- fixed SVG. ?></svg></svg></div>
					<svg class="postmark" viewBox="0 0 220 100"><circle cx="50" cy="50" r="44"/><circle cx="50" cy="50" r="30"/><path d="M96 28c20-12 30 12 50 0s30 12 50 0M98 44c20-12 30 12 50 0s30 12 50 0M98 60c20-12 30 12 50 0s30 12 50 0M96 76c20-12 30 12 50 0s30 12 50 0"/><text x="50" y="48"><?php echo esc_html( wp_date( 'j M' ) ); ?></text><text x="50" y="64"><?php echo esc_html( wp_date( 'Y' ) ); ?></text></svg>
				</div>
			</div></div>
			<?php endif; ?>
			<?php echo do_shortcode( '[ostra_contact]' ); ?>
		</div>
	</section>
	<?php foreach ( array_slice( $page['list'], 0, 1 ) as $part ) : ?>
	<section class="wrap answers">
		<div><h2><?php echo esc_html( $part['name'] ); ?></h2><div class="prose"><?php echo $part['html']; // phpcs:ignore -- filtered post content. ?></div></div>
		<div class="answers-list" aria-live="polite">
			<?php foreach ( $map as $topic => $i ) { if ( isset( $answers[ $i ] ) ) { printf( '<div class="for-%s">%s</div>', esc_attr( $topic ), $answers[ $i ] ); } } // phpcs:ignore -- post content. ?>
			<div class="for-order"><?php foreach ( $links as $l ) { printf( '<a href="%s"><strong>%s</strong><span>%s</span></a>', esc_url( $l[0] ), esc_html( $l[1] ), esc_html( $l[2] ) ); } ?></div>
		</div>
	</section>
	<?php endforeach; ?>
</div>
<script type="application/json" id="write-lamps"><?php echo wp_json_encode( array_map( function ( $l ) { return array( 'slug' => $l['slug'], 'shape' => $l['shape'], 'shade' => $l['shade'], 'wall' => $l['wall'], 'poster' => $l['on'] ); }, $lamps ), JSON_HEX_TAG ); // phpcs:ignore -- JSON with tags escaped. ?></script>
<?php get_footer(); ?>