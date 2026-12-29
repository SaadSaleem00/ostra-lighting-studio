<?php
/** Our own REST API: three addresses that n8n can call, and only with the secret key. */
defined( 'ABSPATH' ) || exit;

function oc_has_key( WP_REST_Request $request ) {
	$secret = (string) get_option( 'oc_secret' );
	return '' !== $secret && hash_equals( $secret, (string) $request->get_header( 'x_ostra_secret' ) );
}
function oc_labels() {
	return array( 'sales' => __( 'Sales', 'ostra-connect' ), 'support' => __( 'Support', 'ostra-connect' ), 'spam' => __( 'Spam', 'ostra-connect' ), 'unclear' => __( 'A person must check', 'ostra-connect' ) );
}
add_action(
	'rest_api_init',
	function () {
		$text = function ( $max ) { return array( 'type' => 'string', 'required' => true, 'maxLength' => $max, 'sanitize_callback' => 'sanitize_textarea_field', 'validate_callback' => 'rest_validate_request_arg' ); };
		// POST /leads/12  the label, the summary and a draft answer.
		register_rest_route(
			'ostra-connect/v1',
			'/leads/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'oc_has_key',
				'args'                => array( 'label' => array( 'type' => 'string', 'required' => true, 'enum' => array_keys( oc_labels() ) ), 'summary' => $text( 500 ), 'draft' => $text( 3000 ), 'by' => $text( 40 ) ),
				'callback'            => function ( $request ) {
					$id = (int) $request['id'];
					if ( 'enquiry' !== get_post_type( $id ) ) {
						return new WP_Error( 'no_lead', 'There is no lead with this number.', array( 'status' => 404 ) );
					}
					$first = ! get_post_meta( $id, 'oc_label', true );
					foreach ( array( 'label', 'summary', 'draft', 'by' ) as $key ) {
						update_post_meta( $id, "oc_$key", wp_slash( $request[ $key ] ) );
					}
					if ( $first && 'spam' !== $request['label'] ) {
						wp_mail( get_option( 'admin_email' ), sprintf( 'Lead %d: %s', $id, oc_labels()[ $request['label'] ] ), $request['summary'] . "\n\nA draft answer is waiting in Enquiries. Nothing was sent to the customer." );
					}
					return array( 'saved' => true, 'lead_id' => $id );
				},
			)
		);
		// POST /notify  an email to the shop owner, never to anyone else.
		register_rest_route(
			'ostra-connect/v1',
			'/notify',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'oc_has_key',
				'args'                => array( 'subject' => array_merge( $text( 150 ), array( 'sanitize_callback' => 'sanitize_text_field' ) ), 'message' => $text( 5000 ) ),
				'callback'            => function ( $request ) { return array( 'sent' => wp_mail( get_option( 'admin_email' ), $request['subject'], $request['message'] ) ); },
			)
		);
		// GET /report  the last 24 hours in numbers, without any customer details.
		register_rest_route(
			'ostra-connect/v1',
			'/report',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'oc_has_key',
				'callback'            => function () {
					$orders = wc_get_orders( array( 'limit' => -1, 'type' => 'shop_order', 'status' => array( 'processing', 'completed' ), 'date_created' => '>' . ( time() - DAY_IN_SECONDS ) ) );
					$leads  = array_fill_keys( array_keys( oc_labels() ), 0 );
					$ids    = get_posts( array( 'post_type' => 'enquiry', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'date_query' => array( array( 'after' => '24 hours ago' ) ) ) );
					foreach ( $ids as $id ) {
						$label = get_post_meta( $id, 'oc_label', true );
						if ( isset( $leads[ $label ] ) ) {
							++$leads[ $label ];
						}
					}
					return array( 'date' => wp_date( 'j F Y' ), 'orders' => count( $orders ), 'total_euros' => round( array_sum( array_map( 'oc_order_euros', $orders ) ), 2 ), 'letters' => count( $ids ), 'labels' => $leads );
				},
			)
		);
	}
);

/* Show the answer from n8n in the list of enquiries and inside each one. */
add_filter( 'manage_enquiry_posts_columns', function ( $columns ) { return $columns + array( 'oc_label' => __( 'Sorted as', 'ostra-connect' ), 'oc_summary' => __( 'Summary', 'ostra-connect' ) ); }, 20 );
add_action(
	'manage_enquiry_posts_custom_column',
	function ( $column, $id ) {
		if ( 'oc_label' === $column ) {
			echo esc_html( oc_labels()[ get_post_meta( $id, 'oc_label', true ) ] ?? __( 'Waiting for n8n', 'ostra-connect' ) );
		}
		if ( 'oc_summary' === $column ) {
			echo esc_html( get_post_meta( $id, 'oc_summary', true ) );
		}
	},
	10,
	2
);
add_action(
	'add_meta_boxes_enquiry',
	function () {
		add_meta_box(
			'oc-answer',
			__( 'Sorted by n8n', 'ostra-connect' ),
			function ( $post ) {
				$label = oc_labels()[ get_post_meta( $post->ID, 'oc_label', true ) ] ?? __( 'Waiting for n8n', 'ostra-connect' );
				printf( '<p><strong>%s</strong> (%s)</p><p>%s</p>', esc_html( $label ), esc_html( get_post_meta( $post->ID, 'oc_by', true ) ), esc_html( get_post_meta( $post->ID, 'oc_summary', true ) ) );
				$draft = get_post_meta( $post->ID, 'oc_draft', true );
				if ( $draft ) {
					printf( '<p><strong>%s</strong></p><p style="white-space:pre-line">%s</p>', esc_html__( 'Draft answer. Read it before you send it.', 'ostra-connect' ), esc_html( $draft ) );
				}
			},
			'enquiry'
		);
	}
);