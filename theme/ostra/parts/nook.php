<?php
/** One article as a room in the house. */
$scene = get_post_meta( get_the_ID(), 'ostra_scene', true );
$tag   = $args['tag'] ?? 'h2';
?>
<article class="nook nook-<?php echo esc_attr( $scene ? $scene : 'plain' ); ?>" style="--wall:<?php echo esc_attr( ostra_scene_wall( $scene ) ); ?>;view-transition-name:scene-<?php the_ID(); ?>">
	<div class="nook-art"><?php
	if ( ! $scene && has_post_thumbnail() ) { the_post_thumbnail( 'large' ); } else { echo ostra_scene( $scene ); } // phpcs:ignore -- fixed SVG. ?></div>
	<div class="nook-text">
		<<?php echo tag_escape( $tag ); ?>><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo tag_escape( $tag ); ?>>
		<p><?php echo esc_html( get_the_excerpt() ); ?></p>
		<p class="nook-date"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
	</div>
</article>