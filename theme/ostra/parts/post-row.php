<article class="post-row">
	<?php if ( 'post' === get_post_type() ) : ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><?php else : ?><span><?php echo 'product' === get_post_type() ? esc_html( ostra_lamp()['type'] ) : esc_html__( 'Page', 'ostra' ); ?></span><?php endif; ?>
	<div>
		<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p><?php echo esc_html( get_the_excerpt() ); ?></p>
	</div>
</article>