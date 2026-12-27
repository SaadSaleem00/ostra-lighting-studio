<?php
/** Lamp fields on WooCommerce products, and a colour value on every enamel term. */
defined( 'ABSPATH' ) || exit;

function ostra_lamp_fields() {
	return array(
		'ostra_shape'    => array( 'label' => __( '3D model', 'ostra-studio' ), 'type' => 'select', 'options' => array( 'fungo', 'piatto', 'perla', 'gancio', 'pila', 'campana' ) ),
		'ostra_wall'     => array( 'label' => __( 'Wall colour', 'ostra-studio' ), 'type' => 'color' ),
		'ostra_says'     => array( 'label' => __( 'What it says on the home page', 'ostra-studio' ), 'type' => 'text' ),
		'ostra_size'     => array( 'label' => __( 'Size', 'ostra-studio' ), 'type' => 'text' ),
		'ostra_material' => array( 'label' => __( 'Material', 'ostra-studio' ), 'type' => 'text' ),
		'ostra_bulb'     => array( 'label' => __( 'Bulb', 'ostra-studio' ), 'type' => 'text' ),
		'ostra_cable'    => array( 'label' => __( 'Cable', 'ostra-studio' ), 'type' => 'text' ),
	);
}

function ostra_sanitize_field( $key, $value ) {
	$field = ostra_lamp_fields()[ $key ];
	if ( 'color' === $field['type'] ) {
		return (string) sanitize_hex_color( $value );
	}
	if ( 'select' === $field['type'] ) {
		return in_array( $value, $field['options'], true ) ? $value : $field['options'][0];
	}
	return sanitize_text_field( $value );
}

/* A "Lamp" tab in the product editor. */
add_filter(
	'woocommerce_product_data_tabs',
	function ( $tabs ) {
		$tabs['ostra'] = array( 'label' => __( 'Lamp', 'ostra-studio' ), 'target' => 'ostra_lamp_data', 'class' => array(), 'priority' => 15 );
		return $tabs;
	}
);
add_action(
	'woocommerce_product_data_panels',
	function () {
		echo '<div id="ostra_lamp_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		foreach ( ostra_lamp_fields() as $key => $field ) {
			if ( 'select' === $field['type'] ) {
				woocommerce_wp_select( array( 'id' => $key, 'label' => $field['label'], 'options' => array_combine( $field['options'], array_map( 'ucfirst', $field['options'] ) ) ) );
			} else {
				woocommerce_wp_text_input( array( 'id' => $key, 'label' => $field['label'], 'type' => $field['type'] ) );
			}
		}
		echo '</div></div>';
	}
);
add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		// WooCommerce has already checked the nonce and the user's permission here.
		foreach ( array_keys( ostra_lamp_fields() ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$product->update_meta_data( $key, ostra_sanitize_field( $key, wp_unslash( $_POST[ $key ] ) ) ); // phpcs:ignore
			}
		}
	}
);

/* Products > Attributes > Enamel: a colour picker for every term. */
function ostra_enamel_field( $term = null ) {
	$value = $term instanceof WP_Term ? get_term_meta( $term->term_id, 'ostra_hex', true ) : '#e2492f';
	printf( '<tr class="form-field"><th><label for="ostra_hex">%s</label></th><td><input type="color" id="ostra_hex" name="ostra_hex" value="%s"></td></tr>', esc_html__( 'Colour', 'ostra-studio' ), esc_attr( $value ) );
}
add_action( 'pa_enamel_add_form_fields', function () { ostra_enamel_field(); } );
add_action( 'pa_enamel_edit_form_fields', 'ostra_enamel_field' );
function ostra_save_enamel( $term_id ) {
	if ( isset( $_POST['ostra_hex'] ) && current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore -- core checks the term nonce.
		update_term_meta( $term_id, 'ostra_hex', sanitize_hex_color( wp_unslash( $_POST['ostra_hex'] ) ) ); // phpcs:ignore
	}
}
add_action( 'created_pa_enamel', 'ostra_save_enamel' );
add_action( 'edited_pa_enamel', 'ostra_save_enamel' );

/* Colours that are not on the shelf are made to order. */
add_filter(
	'woocommerce_get_availability_text',
	function ( $text, $product ) {
		return $product->is_on_backorder() ? __( 'Made to order in 4 to 6 weeks', 'ostra-studio' ) : $text;
	},
	10,
	2
);

/** Delivery regions: used by the policy page and by the shop setup, so both always agree. */
function ostra_delivery_regions() {
	return array(
		'eu'    => array( 'name' => __( 'European Union', 'ostra-studio' ), 'days' => array( 2, 4 ), 'cost' => 12, 'free' => 400 ),
		'uk'    => array( 'name' => __( 'United Kingdom', 'ostra-studio' ), 'days' => array( 4, 6 ), 'cost' => 18, 'free' => 400 ),
		'world' => array( 'name' => __( 'Everywhere else', 'ostra-studio' ), 'days' => array( 7, 12 ), 'cost' => 35, 'free' => 0 ),
	);
}
/* When an order qualifies for free delivery, offer only that. Otherwise the paid option stays selected. */
add_filter(
	'woocommerce_package_rates',
	function ( $rates ) {
		$free = array_filter( $rates, function ( $rate ) { return 'free_shipping' === $rate->get_method_id(); } );
		return $free ? $free : $rates;
	}
);
add_filter( 'woocommerce_backordered_item_meta_name', function () { return __( 'Made to order', 'ostra-studio' ); } );
