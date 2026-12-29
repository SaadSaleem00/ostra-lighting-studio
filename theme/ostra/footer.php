</main>
<footer class="site-footer">
	<div class="footer-row">
		<a class="footer-sign" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ostra_logo( true ); // phpcs:ignore -- fixed SVG. ?></a>
		<nav class="footer-lamps" aria-label="<?php esc_attr_e( 'Lamps', 'ostra' ); ?>"><h2><?php esc_html_e( 'Lamps', 'ostra' ); ?></h2>
			<ul><?php foreach ( ostra_lamps() as $lamp ) { printf( '<li><a href="%1$s" data-wall="%2$s" data-shade="%3$s"><i style="background:%3$s"></i>%4$s</a></li>', esc_url( $lamp['url'] ), esc_attr( $lamp['wall'] ), esc_attr( $lamp['shade'] ), esc_html( $lamp['name'] ) ); } ?></ul></nav>
		<nav aria-label="<?php esc_attr_e( 'Studio', 'ostra' ); ?>"><h2><?php esc_html_e( 'Studio', 'ostra' ); ?></h2><?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 1, 'fallback_cb' => false, 'menu_id' => 'footer-explore' ) ); ?></nav>
		<nav aria-label="<?php esc_attr_e( 'Help', 'ostra' ); ?>"><h2><?php esc_html_e( 'Help', 'ostra' ); ?></h2><?php wp_nav_menu( array( 'theme_location' => 'help', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); wp_nav_menu( array( 'theme_location' => 'legal', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?></nav>
		<div class="footer-find"><?php get_search_form(); ?><p><?php esc_html_e( 'Every part of every lamp can be bought on its own, so you can repair it instead of replacing it.', 'ostra' ); ?></p><?php do_action( 'ostra_footer_note' ); ?></div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>