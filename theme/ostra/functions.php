<?php
defined( 'ABSPATH' ) || exit;
require __DIR__ . '/inc/logo.php';
require __DIR__ . '/inc/sections.php';
require __DIR__ . '/inc/studio-art.php';
require __DIR__ . '/inc/scenes.php';
require __DIR__ . '/inc/home-art.php';
require __DIR__ . '/inc/policy-art.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		register_nav_menus(
			array(
				'primary' => __( 'Header', 'ostra' ),
				'help'    => __( 'Footer: help', 'ostra' ),
				'legal'   => __( 'Footer: policies', 'ostra' ),
			)
		);
	}
);

function ostra_asset( $path ) {
	return get_theme_file_uri( $path ) . '?v=' . filemtime( get_theme_file_path( $path ) );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'ostra', ostra_asset( 'assets/css/main.css' ), array(), null );
		wp_enqueue_style( 'ostra-parts', ostra_asset( 'assets/css/parts.css' ), array( 'ostra' ), null );
		if ( is_page( 'studio' ) ) {
			wp_enqueue_style( 'ostra-studio', ostra_asset( 'assets/css/studio.css' ), array( 'ostra-parts' ), null );
		}
		if ( is_front_page() ) {
			wp_enqueue_style( 'ostra-home', ostra_asset( 'assets/css/home.css' ), array( 'ostra-parts' ), null );
		}
		if ( is_page( 'contact' ) ) {
			wp_enqueue_style( 'ostra-contact', ostra_asset( 'assets/css/contact.css' ), array( 'ostra-parts' ), null );
		}
		if ( is_front_page() || is_home() || is_archive() && ! ostra_is_shop() || is_singular( 'post' ) ) {
			wp_enqueue_style( 'ostra-journal', ostra_asset( 'assets/css/journal.css' ), array( 'ostra-parts' ), null );
		}
		if ( function_exists( 'WC' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			wp_enqueue_style( 'ostra-shop', ostra_asset( 'assets/css/shop.css' ), array( 'ostra' ), null );
		}
		wp_enqueue_script_module( 'ostra', ostra_asset( 'assets/js/main.js' ), array(), null );
	}
);

/* Set the room light before the first paint, so a dark page never flashes white. */
add_action(
	'wp_head',
	function () {
		echo "<script>try{document.documentElement.dataset.light=localStorage.getItem('ostra-light')||'on'}catch(e){}</script>\n<noscript><style>.stage .stage-poster{visibility:visible!important}</style></noscript>\n";
		foreach ( array( 'league-spartan', 'albert-sans' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/$font-latin-wght-normal.woff2" ) ) );
		}
		printf( '<link rel="icon" type="image/svg+xml" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/img/icon.svg' ) ) );
		$about = is_singular() && ! is_front_page() ? wp_strip_all_tags( get_the_excerpt( get_queried_object_id() ) ) : get_bloginfo( 'description' );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_trim_words( $about, 28, '' ) ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( wp_get_document_title() ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( wp_trim_words( $about, 28, '' ) ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/img/fungo-on.webp' ) ) );
	},
	1
);

/* The headline and intro can be edited under Appearance > Customize > Home page. */
function ostra_home_defaults() {
	return array(
		'hero_title' => __( 'Pull the cord. Stay a while.', 'ostra' ),
		'hero_text'  => __( 'Six lamps in enamelled steel and opal glass. Pick one and see how it lights the room.', 'ostra' ),
	);
}
add_action(
	'customize_register',
	function ( $customizer ) {
		$customizer->add_section( 'ostra_home', array( 'title' => __( 'Home page', 'ostra' ), 'priority' => 30 ) );
		foreach ( array( 'hero_title' => __( 'Headline', 'ostra' ), 'hero_text' => __( 'Introduction', 'ostra' ) ) as $id => $label ) {
			$customizer->add_setting( $id, array( 'default' => ostra_home_defaults()[ $id ], 'sanitize_callback' => 'sanitize_text_field' ) );
			$customizer->add_control( $id, array( 'section' => 'ostra_home', 'label' => $label, 'type' => 'hero_text' === $id ? 'textarea' : 'text' ) );
		}
	}
);
function ostra_home_text( $id ) {
	return get_theme_mod( $id, ostra_home_defaults()[ $id ] );
}

/* Show every lamp on one page, in the order set in the admin. */
add_filter( 'loop_shop_per_page', function () { return 24; } );

/** Everything a template needs to know about one lamp. */
function ostra_lamp( $post = null ) {
	$post    = get_post( $post );
	$product = wc_get_product( $post );
	$types   = get_the_terms( $post, 'product_cat' );
	$shape   = $product->get_meta( 'ostra_shape' );
	$shape   = $shape ? $shape : 'fungo';
	$default = $product->get_default_attributes()['pa_enamel'] ?? '';
	$colours = array();
	$shade   = '#e2492f';
	foreach ( $product->get_children() as $child ) {
		$variation = wc_get_product( $child );
		$term      = $variation ? get_term_by( 'slug', $variation->get_attribute( 'pa_enamel' ) ? $variation->get_attributes()['pa_enamel'] : '', 'pa_enamel' ) : false;
		if ( ! $term || ! $variation->is_purchasable() || ! $variation->is_in_stock() ) {
			continue;
		}
		$hex       = get_term_meta( $term->term_id, 'ostra_hex', true );
		$colours[] = array(
			'id'   => $child,
			'name' => $term->name,
			'hex'  => $hex ? $hex : '#e2492f',
			'note' => $variation->is_on_backorder() ? __( 'Made to order in 4 to 6 weeks', 'ostra' ) : __( 'In stock', 'ostra' ),
		);
		if ( $term->slug === $default || 1 === count( $colours ) ) {
			$shade = $hex;
		}
	}
	return array(
		'id'       => $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ? $product->get_id() : 0,
		'name'     => get_the_title( $post ),
		'slug'     => $post->post_name,
		'url'      => get_permalink( $post ),
		'summary'  => wp_strip_all_tags( $post->post_excerpt ),
		'type'     => $types && ! is_wp_error( $types ) ? $types[0]->name : '',
		'shape'    => $shape,
		'shade'    => $shade,
		'colours'  => $colours,
		'wall'     => $product->get_meta( 'ostra_wall' ) ? $product->get_meta( 'ostra_wall' ) : '#17505c',
		'price'    => html_entity_decode( wp_strip_all_tags( wc_price( (float) $product->get_price() ) ) ),
		'size'     => $product->get_meta( 'ostra_size' ),
		'material' => $product->get_meta( 'ostra_material' ),
		'bulb'     => $product->get_meta( 'ostra_bulb' ),
		'cable'    => $product->get_meta( 'ostra_cable' ),
		'says'     => $product->get_meta( 'ostra_says' ),
		'on'       => get_theme_file_uri( "assets/img/$shape-on.webp" ),
		'off'      => get_theme_file_uri( "assets/img/$shape-off.webp" ),
	);
}
/** All lamps. Kept for the rest of the request, because the footer needs them too. */
function ostra_lamps() {
	static $lamps = null;
	if ( null === $lamps ) {
		$lamps = function_exists( 'WC' ) ? array_map( 'ostra_lamp', get_posts( array( 'post_type' => 'product', 'numberposts' => 12, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) ) : array();
	}
	return $lamps;
}
function ostra_stage_data( $lamp ) {
	return sprintf( 'data-shape="%s" data-shade="%s" data-wall="%s"', esc_attr( $lamp['shape'] ), esc_attr( $lamp['shade'] ), esc_attr( $lamp['wall'] ) );
}

/* WooCommerce: use our own styles, and give the cart script what it needs. */
add_action( 'after_setup_theme', function () { add_theme_support( 'woocommerce' ); } );
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_filter(
	'script_module_data_ostra',
	function ( $data ) {
		if ( function_exists( 'WC' ) ) {
			$data['api']   = esc_url_raw( rest_url( 'wc/store/v1' ) );
			$data['nonce'] = wp_create_nonce( 'wc_store_api' );
		}
		return $data;
	}
);
function ostra_is_shop() {
	return function_exists( 'WC' ) && ( is_shop() || is_product_category() );
}
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_front_page() || is_singular( 'product' ) || is_page( array( 'studio', 'contact' ) ) || ostra_is_shop() ) {
			$classes[] = 'has-stage';
		}
		if ( is_page_template( 'page-policy.php' ) ) {
			$classes[] = 'has-stage';
			$classes[] = 'has-band';
		}
		return $classes;
	}
);

/* A lighting studio's journal does not need comments. */
add_filter( 'comments_open', '__return_false' );
add_filter( 'excerpt_more', function () { return '…'; } );
/* Menu highlight: on lamp pages mark "Collection", not the journal. */
add_filter(
	'nav_menu_css_class',
	function ( $classes, $item ) {
		if ( is_singular( 'product' ) || ostra_is_shop() || is_search() || is_404() ) {
			$classes = array_diff( $classes, array( 'current_page_parent', 'current-menu-item' ) );
			if ( function_exists( 'WC' ) && (int) $item->object_id === wc_get_page_id( 'shop' ) && ! is_search() && ! is_404() ) {
				$classes[] = 'current-menu-item';
			}
		}
		return $classes;
	},
	10,
	2
);

/* The cookies page promises that nothing is saved for people who only look around, so WordPress's emoji script goes. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/* Tell search engines that an article is an article: who wrote it, when, and what it is about. */
add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		$post = get_queried_object();
		$data = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'BlogPosting',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'description'      => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => get_permalink( $post ),
			'publisher'        => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
			'author'           => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . "</script>\n"; // phpcs:ignore -- JSON with tags escaped.
	}
);
