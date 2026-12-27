<?php
/** Template Name: Policy and help */
get_header();
the_post();
$slug  = get_post()->post_name;
$looks = array( 'shipping-returns' => array( '#234a3a', '#f4a6a0' ), 'privacy-policy' => array( '#8c3a2c', '#3f7fd6' ), 'cookies' => array( '#32458f', '#f0b62e' ), 'terms' => array( '#5b2b47', '#e2492f' ), 'questions' => array( '#17505c', '#f0b62e' ) );
$look  = $looks[ $slug ] ?? $looks['questions'];
$page  = ostra_sections();
$intro = $page['intro'];
$list  = $page['list'];
$html  = $page['html'];
$minutes = max( 1, (int) round( str_word_count( wp_strip_all_tags( $html ) ) / 200 ) );
?>
<article class="policy">
	<header class="policy-hero" style="--wall:<?php echo esc_attr( $look[0] ); ?>;--art:<?php echo esc_attr( $look[1] ); ?>">
		<div class="policy-title">
			<h1><?php the_title(); ?></h1>
			<p class="policy-promise"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<p class="policy-meta"><?php echo esc_html( sprintf( _n( '%1$d minute to read. Updated %2$s.', '%1$d minutes to read. Updated %2$s.', $minutes, 'ostra' ), $minutes, get_the_modified_date() ) ); ?></p>
		</div>
		<?php echo ostra_policy_art( $slug ); // phpcs:ignore -- fixed SVG. ?>
	</header>
	<nav class="policy-tabs" aria-label="<?php esc_attr_e( 'Policies and help', 'ostra' ); ?>"><div>
		<?php foreach ( array_keys( $looks ) as $s ) { $p = get_page_by_path( $s ); if ( $p ) { printf( '<a href="%s" %s>%s</a>', esc_url( get_permalink( $p ) ), $s === $slug ? 'aria-current="page"' : '', esc_html( get_the_title( $p ) ) ); } } ?>
	</div></nav>
	<?php if ( trim( $intro ) ) : ?><div class="wrap policy-short"><?php echo $intro; // phpcs:ignore -- filtered post content. ?></div><?php endif; ?>
	<div class="wrap policy-body">
		<nav class="policy-guide" aria-label="<?php esc_attr_e( 'On this page', 'ostra' ); ?>"><ol>
			<?php foreach ( $list as $s ) { printf( '<li><a href="#%s">%s</a></li>', esc_attr( $s['id'] ), esc_html( $s['name'] ) ); } ?>
		</ol></nav>
		<div class="policy-text prose">
			<?php foreach ( $list as $s ) : ?>
				<section><h2 id="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['name'] ); ?></h2><?php echo $s['html']; // phpcs:ignore -- filtered post content. ?></section>
			<?php endforeach; ?>
		</div>
	</div>
</article>
<?php get_footer(); ?>