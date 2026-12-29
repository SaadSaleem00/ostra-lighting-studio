<!doctype html>
<html <?php language_attributes(); ?> data-light="on">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'ostra' ); ?></a>
<header class="site-header">
	<a class="wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ostra_logo(); // phpcs:ignore -- fixed SVG. ?></a>
	<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'Main', 'ostra' ); ?>">
		<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
	</nav>
	<?php if ( function_exists( 'WC' ) ) : $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
	<div class="header-tools">
		<?php do_action( 'ostra_header_tools' ); // A plugin can add something here. ?>
		<a class="account-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'Your account', 'ostra' ); ?>"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.500 3.500-7 8-7s8 2.500 8 7"/></svg></a>
		<a class="cart-open" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'ostra' ); ?> <span class="cart-count" <?php echo $count ? '' : 'hidden'; ?>><?php echo esc_html( $count ); ?></span></a>
	</div>
	<?php endif; ?>
	<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav"><span class="menu-toggle-text"><?php esc_html_e( 'Menu', 'ostra' ); ?></span></button>
	<button class="cord" type="button" aria-pressed="true" aria-label="<?php esc_attr_e( 'Room light', 'ostra' ); ?>" title="<?php esc_attr_e( 'Pull to switch the light', 'ostra' ); ?>">
		<svg viewBox="0 0 40 150" width="40" height="150" aria-hidden="true"><path class="cord-line" d="M20 0V70"/><g class="cord-knob" transform="translate(20 70)"><path d="M-4 0h8l4 15a8 8 0 0 1-16 0z"/></g></svg>
	</button>
</header>
<?php if ( function_exists( 'WC' ) ) : ?>
<dialog class="cart-drawer is-empty" aria-labelledby="cart-title">
	<div class="cart-inner">
		<div class="cart-head"><h2 id="cart-title"><?php esc_html_e( 'Your cart', 'ostra' ); ?></h2><button class="cart-close" type="button"><?php esc_html_e( 'Close', 'ostra' ); ?></button></div>
		<p class="cart-status" role="status"></p>
		<ul class="cart-lines"></ul>
		<div class="cart-none"><p><?php esc_html_e( 'Nothing in here yet.', 'ostra' ); ?></p><a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Walk through the collection', 'ostra' ); ?></a></div>
		<div class="cart-foot">
			<p><span><?php esc_html_e( 'Lamps', 'ostra' ); ?></span><strong class="cart-total"></strong></p>
			<p class="cart-hint"><?php esc_html_e( 'Delivery is added at checkout.', 'ostra' ); ?></p>
			<a class="button" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Go to checkout', 'ostra' ); ?></a>
			<a class="text-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Open the full cart', 'ostra' ); ?></a>
		</div>
	</div>
</dialog>
<?php endif; ?>
<main id="main">