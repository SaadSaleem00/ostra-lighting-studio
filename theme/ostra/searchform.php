<form class="search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr" for="s-<?php echo esc_attr( $u = wp_unique_id() ); ?>"><?php esc_html_e( 'Search the site', 'ostra' ); ?></label>
	<input id="s-<?php echo esc_attr( $u ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" required>
	<button type="submit"><?php esc_html_e( 'Search', 'ostra' ); ?></button>
</form>