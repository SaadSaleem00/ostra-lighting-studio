<?php
/** Webhooks: when something happens in the shop, WordPress sends it to n8n with the secret key. */
defined( 'ABSPATH' ) || exit;

/* Actions: WordPress says "this just happened", and we do something extra. */
add_action( 'wp_after_insert_post', function ( $id, $post, $update ) { if ( ! $update && 'enquiry' === $post->post_type ) { oc_send( 'lead', $id ); } }, 10, 3 );
/* A new order waits until it is paid, so it starts as "On hold", not "Processing". */
add_filter( 'woocommerce_cod_process_payment_order_status', function () { return 'on-hold'; } );
add_action( 'woocommerce_order_status_on-hold', function ( $id ) { oc_send( 'order', $id ); } );
add_action( 'oc_retry', 'oc_send', 10, 3 );

/** What we send. It is read again from the database each time, so a retry never sends old data. */
function oc_payload( $event, $id ) {
	if ( 'lead' === $event ) {
		$post = get_post( $id );
		if ( ! $post || 'enquiry' !== $post->post_type ) {
			return null;
		}
		$parts = explode( "\n\n", $post->post_content, 2 );
		return array(
			'lead_id' => $id,
			'name'    => preg_match( '/^From: (.+)$/m', $parts[0], $m ) ? trim( $m[1] ) : $post->post_title,
			'email'   => (string) get_post_meta( $id, 'ostra_email', true ),
			'topic'   => (string) get_post_meta( $id, 'ostra_topic', true ),
			'message' => $parts[1] ?? $post->post_content,
		);
	}
	$order = wc_get_order( $id );
	if ( ! $order ) {
		return null;
	}
	return array(
		'order_id'    => $order->get_id(),
		'total'       => (float) $order->get_total(),
		'currency'    => $order->get_currency(),
		'total_euros' => oc_order_euros( $order ),
		'country'     => $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country(),
		'items'       => implode( ', ', array_map( function ( $item ) { return $item->get_quantity() . ' x ' . $item->get_name(); }, array_values( $order->get_items() ) ) ),
	);
}

function oc_send( $event, $id, $try = 1 ) {
	$url = get_option( "oc_{$event}_url" );
	$data = oc_payload( $event, $id );
	if ( ! $url || ! $data ) {
		return 0;
	}
	$code = oc_post( $url, $data, (string) get_option( 'oc_secret' ), "$event $id", $try );
	// 400 and 403 are our own mistakes, and trying again changes nothing. No answer, 404, 429 or 5xx may work later.
	$later = 0 === $code || 404 === $code || 429 === $code || $code >= 500;
	if ( $later && $try < 4 && function_exists( 'as_schedule_single_action' ) ) {
		as_schedule_single_action( time() + $try * 2 * MINUTE_IN_SECONDS, 'oc_retry', array( $event, $id, $try + 1 ), 'ostra-connect' );
	}
	return $code;
}

/** Sends one request and writes the result in the log. Returns the status code, or 0 if nobody answered. */
function oc_post( $url, $data, $secret, $label, $try = 1 ) {
	$answer = wp_remote_post( $url, array( 'timeout' => 5, 'redirection' => 0, 'headers' => array( 'Content-Type' => 'application/json', 'X-Ostra-Secret' => $secret ), 'body' => wp_json_encode( $data ) ) );
	$code   = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
	$means  = array(
		0   => __( 'No answer. Is n8n running?', 'ostra-connect' ),
		200 => __( 'Received', 'ostra-connect' ),
		400 => __( 'Refused: something is missing', 'ostra-connect' ),
		401 => __( 'Refused: wrong secret key', 'ostra-connect' ),
		403 => __( 'Refused: wrong secret key', 'ostra-connect' ),
		404 => __( 'Not found: is the workflow published?', 'ostra-connect' ),
		429 => __( 'Too many requests', 'ostra-connect' ),
		500 => __( 'Error inside n8n', 'ostra-connect' ),
	);
	$log = get_option( 'oc_log', array() );
	array_unshift( $log, array( 'time' => time(), 'what' => $label, 'try' => $try, 'code' => $code, 'means' => $means[ $code ] ?? '' ) );
	update_option( 'oc_log', array_slice( $log, 0, 30 ), false );
	return $code;
}