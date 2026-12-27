<?php get_header(); ?>
<div class="wrap page-top lost">
	<h1><?php esc_html_e( 'Nobody left a light on here.', 'ostra' ); ?></h1>
	<p><?php esc_html_e( 'This page does not exist, or it has moved.', 'ostra' ); ?></p>
	<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'ostra' ); ?></a></p>
</div>
<?php get_footer(); ?>