<?php
/** An article: title, a scene to play with, then the text beside the lamps it mentions. */
get_header();
the_post();
$scene = get_post_meta( get_the_ID(), 'ostra_scene', true );
$ids   = array_map( 'intval', (array) get_post_meta( get_the_ID(), 'ostra_lamps', true ) );
$lamps = array_filter( ostra_lamps(), function ( $l ) use ( $ids ) { return in_array( url_to_postid( $l['url'] ), $ids, true ); } );
$cats  = get_the_category();
$next  = get_previous_post();
if ( ! $next ) {
	$latest = get_posts( array( 'numberposts' => 1, 'exclude' => array( get_the_ID() ) ) );
	$next   = $latest[0] ?? null;
}
?>
<article class="story">
	<header class="story-head">
		<h1><?php the_title(); ?></h1>
		<div>
			<p class="story-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<p class="story-meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><span><?php echo esc_html( ostra_minutes() ); ?></span><?php if ( $cats ) { printf( '<a href="%s">%s</a>', esc_url( get_category_link( $cats[0] ) ), esc_html( $cats[0]->name ) ); } ?></p>
		</div>
	</header>
	<figure class="scene" data-scene="<?php echo esc_attr( $scene ); ?>" style="--wall:<?php echo esc_attr( ostra_scene_wall( $scene ) ); ?>;view-transition-name:scene-<?php the_ID(); ?>">
		<div class="scene-view"><?php
		if ( ! $scene && has_post_thumbnail() ) { the_post_thumbnail( 'full' ); } else { echo ostra_scene( $scene ); } // phpcs:ignore -- fixed SVG. ?></div>
		<?php echo ostra_scene_tool( $scene ); // phpcs:ignore -- escaped in the function. ?>
	</figure>
	<div class="wrap story-body">
		<div class="prose"><?php the_content(); ?></div>
		<?php if ( $lamps ) : ?>
		<aside class="story-lamps" aria-labelledby="story-lamps-title">
			<h2 id="story-lamps-title"><?php esc_html_e( 'Lamps in this article', 'ostra' ); ?></h2>
			<?php foreach ( $lamps as $l ) : ?>
			<a href="<?php echo esc_url( $l['url'] ); ?>" style="--wall:<?php echo esc_attr( $l['wall'] ); ?>"><span class="story-lamp-pic"><img src="<?php echo esc_url( $l['off'] ); ?>" alt="" width="1000" height="1000" loading="lazy"><img class="on" src="<?php echo esc_url( $l['on'] ); ?>" alt="" width="1000" height="1000" loading="lazy"></span><strong><?php echo esc_html( $l['name'] ); ?></strong><span><?php echo esc_html( $l['type'] . ', ' . $l['price'] ); ?></span></a>
			<?php endforeach; ?>
		</aside>
		<?php endif; ?>
	</div>
</article>
<?php if ( $next ) : $GLOBALS['post'] = $next; setup_postdata( $next ); // phpcs:ignore ?>
<section class="next-room" aria-labelledby="next-room-title">
	<h2 id="next-room-title" class="wrap"><?php esc_html_e( 'The next room', 'ostra' ); ?></h2>
	<?php get_template_part( 'parts/nook', null, array( 'tag' => 'h3' ) ); ?>
</section>
<?php wp_reset_postdata(); endif; get_footer(); ?>