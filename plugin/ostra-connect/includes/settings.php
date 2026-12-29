<?php
/** WooCommerce > Ostra Connect: the n8n addresses, the secret key, test buttons and the log. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () { add_submenu_page( 'woocommerce', 'Ostra Connect', 'Ostra Connect', 'manage_options', 'ostra-connect', 'oc_settings_page' ); }, 60 );
/* A Settings link under the plugin's name on the Plugins page. */
add_filter(
	'plugin_action_links_ostra-connect/ostra-connect.php',
	function ( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=ostra-connect' ) ), esc_html__( 'Settings', 'ostra-connect' ) ) );
		return $links;
	}
);
add_action(
	'admin_init',
	function () {
		foreach ( array( 'oc_lead_url', 'oc_order_url' ) as $name ) {
			register_setting( 'ostra_connect', $name, array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		}
	}
);
function oc_tests() {
	return array(
		'good'    => array( __( 'Good lead', 'ostra-connect' ), array( 'Test Buyer', 'buyer@example.com', 'Hello, I would like to buy two Pila lamps for my restaurant. What would the price be with delivery to London?' ) ),
		'support' => array( __( 'Support letter', 'ostra-connect' ), array( 'Test Owner', 'owner@example.com', 'My Fungo lamp arrived broken yesterday. The shade is cracked. Can you repair it or send a new one?' ) ),
		'spam'    => array( __( 'Spam', 'ostra-connect' ), array( 'Rank Fast', 'seo@example.com', 'Dear sir, we offer cheap SEO backlinks and casino traffic. First page of Google guaranteed! Click here now.' ) ),
		'missing' => array( __( 'Missing email', 'ostra-connect' ), array() ),
		'wrong'   => array( __( 'Wrong secret key', 'ostra-connect' ), array() ),
	);
}
add_action(
	'admin_post_oc_test',
	function () {
		check_admin_referer( 'oc_test' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ostra-connect' ), 403 );
		}
		$test = isset( $_POST['test'] ) ? sanitize_key( $_POST['test'] ) : '';
		$url  = get_option( 'oc_lead_url' );
		$lead = oc_tests()[ $test ][1] ?? array();
		if ( $lead ) {
			wp_insert_post( wp_slash( array( 'post_type' => 'enquiry', 'post_status' => 'private', 'post_title' => $lead[0] . ' (test)', 'post_content' => "From: $lead[0]\nEmail: $lead[1]\n\n$lead[2]", 'meta_input' => array( 'ostra_topic' => 'other', 'ostra_email' => $lead[1] ) ) ) );
		} elseif ( 'missing' === $test && $url ) {
			oc_post( $url, array( 'lead_id' => 0, 'name' => 'Test Person', 'email' => '', 'topic' => 'other', 'message' => 'I forgot my email.' ), (string) get_option( 'oc_secret' ), 'test: missing email' );
		} elseif ( 'wrong' === $test && $url ) {
			oc_post( $url, array( 'lead_id' => 0 ), 'this-is-not-the-key', 'test: wrong key' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ostra-connect' ) );
		exit;
	}
);
function oc_settings_page() {
	$rates = get_option( 'oc_rates', array() );
	?>
	<div class="wrap"><h1>Ostra Connect</h1>
		<form method="post" action="options.php"><?php settings_fields( 'ostra_connect' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( array( 'oc_lead_url' => __( 'n8n address for letters', 'ostra-connect' ), 'oc_order_url' => __( 'n8n address for orders', 'ostra-connect' ) ) as $name => $label ) : ?>
				<tr><th><label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input class="regular-text code" type="url" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( get_option( $name ) ); ?>"></td></tr>
				<?php endforeach; ?>
				<tr><th><?php esc_html_e( 'Secret key', 'ostra-connect' ); ?></th><td><details><summary><?php esc_html_e( 'Show the key', 'ostra-connect' ); ?></summary><p><code><?php echo esc_html( get_option( 'oc_secret' ) ); ?></code></p></details><p class="description"><?php esc_html_e( 'Paste the same key in n8n. The header name is X-Ostra-Secret.', 'ostra-connect' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Exchange rates', 'ostra-connect' ); ?></th><td><?php foreach ( $rates['rates'] ?? array() as $code => $rate ) { echo esc_html( "1 EUR = $rate $code" ) . '<br>'; } ?><p class="description"><?php echo esc_html( empty( $rates['time'] ) ? __( 'Not loaded yet.', 'ostra-connect' ) : sprintf( __( 'Updated %s ago.', 'ostra-connect' ), human_time_diff( $rates['time'] ) ) ); ?></p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Send a test', 'ostra-connect' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="oc_test"><?php wp_nonce_field( 'oc_test' ); ?>
			<p><?php foreach ( oc_tests() as $id => $test ) { printf( '<button class="button" name="test" value="%s">%s</button> ', esc_attr( $id ), esc_html( $test[0] ) ); } ?></p></form>
		<h2><?php esc_html_e( 'Log', 'ostra-connect' ); ?></h2>
		<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'When', 'ostra-connect' ); ?></th><th><?php esc_html_e( 'What', 'ostra-connect' ); ?></th><th><?php esc_html_e( 'Try', 'ostra-connect' ); ?></th><th><?php esc_html_e( 'Status code', 'ostra-connect' ); ?></th><th><?php esc_html_e( 'Meaning', 'ostra-connect' ); ?></th></tr></thead><tbody>
			<?php
			$log = get_option( 'oc_log', array() );
			foreach ( $log as $row ) {
				printf( '<tr><td>%s</td><td>%s</td><td>%d</td><td>%s</td><td>%s</td></tr>', esc_html( wp_date( 'j M, H:i:s', $row['time'] ) ), esc_html( $row['what'] ), (int) $row['try'], esc_html( $row['code'] ? $row['code'] : '-' ), esc_html( $row['means'] ) );
			}
			if ( ! $log ) {
				echo '<tr><td colspan="5">' . esc_html__( 'Nothing sent yet.', 'ostra-connect' ) . '</td></tr>';
			}
			?>
		</tbody></table>
	</div>
	<?php
}