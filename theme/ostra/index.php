<?php
/** The journal, its categories, and search results. */
get_header();
if ( is_search() ) : ?>
<div class="wrap page-top"><h1><?php echo esc_html( sprintf( __( 'Results for “%s”', 'ostra' ), get_search_query( false ) ) ); ?></h1></div>
<div class="wrap journal-list">
	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); get_template_part( 'parts/post-row' ); endwhile; the_posts_pagination();
	else : ?>
		<p><?php esc_html_e( 'Nothing matches that. Try a lamp name such as Fungo, or a word such as bulb.', 'ostra' ); ?></p><?php get_search_form(); ?>
	<?php endif; ?>
</div>
<?php else :
	$journal = (int) get_option( 'page_for_posts' );
	$about   = is_home() ? get_post_field( 'post_excerpt', $journal ) : wp_strip_all_tags( get_the_archive_description() );
	?>
<div class="street">
	<header class="street-sign">
		<h1><?php echo esc_html( is_home() ? single_post_title( '', false ) : ( is_category() ? single_cat_title( '', false ) : wp_strip_all_tags( get_the_archive_title() ) ) ); ?></h1>
		<?php if ( $about ) { printf( '<p>%s</p>', esc_html( $about ) ); } ?>
	</header>
	<div class="house">
		<nav class="roof" aria-label="<?php esc_attr_e( 'Topics', 'ostra' ); ?>"><ul>
			<li><a href="<?php echo esc_url( get_permalink( $journal ) ); ?>" <?php echo is_home() ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Every room', 'ostra' ); ?></a></li>
			<?php foreach ( get_categories() as $cat ) { printf( '<li><a href="%s" %s>%s</a></li>', esc_url( get_category_link( $cat ) ), is_category( $cat->term_id ) ? 'aria-current="page"' : '', esc_html( $cat->name ) ); } ?>
		</ul></nav>
		<div class="floors"><?php while ( have_posts() ) { the_post(); get_template_part( 'parts/nook' ); } ?></div>
	</div>
	<div class="ground"><?php the_posts_pagination(); ?></div>
</div>
<?php endif;
get_footer(); ?>