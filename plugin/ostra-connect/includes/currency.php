<?php
/**
 * Country and currency. The visitor picks a country, and every price, the cart and the order use that currency.
 * Rates come from a free external API (open.er-api.com). They are saved for 12 hours, so pages stay fast.
 */
defined( 'ABSPATH' ) || exit;

function oc_countries() {
	return array(
		'EU' => array( 'name' => __( 'Europe', 'ostra-connect' ), 'currency' => 'EUR' ),
		'GB' => array( 'name' => __( 'United Kingdom', 'ostra-connect' ), 'currency' => 'GBP' ),
		'US' => array( 'name' => __( 'United States', 'ostra-connect' ), 'currency' => 'USD' ),
		'AU' => array( 'name' => __( 'Australia', 'ostra-connect' ), 'currency' => 'AUD' ),
		'SE' => array( 'name' => __( 'Sweden', 'ostra-connect' ), 'currency' => 'SEK' ),
		'PK' => array( 'name' => __( 'Pakistan', 'ostra-connect' ), 'currency' => 'PKR' ),
	);
}

/** Today's rates. If the API is down, the last good rates are used. */
function oc_rates() {
	static $rates = null;
	if ( null !== $rates ) {
		return $rates;
	}
	$saved = get_option( 'oc_rates', array() );
	$rates = $saved['rates'] ?? array();
	if ( get_transient( 'oc_rates_fresh' ) ) {
		return $rates;
	}
	$answer = wp_remote_get( 'https://open.er-api.com/v6/latest/EUR', array( 'timeout' => 4 ) );
	$data   = 200 === wp_remote_retrieve_response_code( $answer ) ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;
	if ( 'success' === ( $data['result'] ?? '' ) && ! empty( $data['rates'] ) ) {
		$new = array();
		foreach ( array_column( oc_countries(), 'currency' ) as $code ) {
			if ( ! empty( $data['rates'][ $code ] ) && (float) $data['rates'][ $code ] > 0 ) {
				$new[ $code ] = (float) $data['rates'][ $code ];
			}
		}
		$rates = $new;
		update_option( 'oc_rates', array( 'time' => time(), 'rates' => $rates ), true );
		set_transient( 'oc_rates_fresh', 1, 12 * HOUR_IN_SECONDS );
	} else {
		set_transient( 'oc_rates_fresh', 1, 10 * MINUTE_IN_SECONDS ); // Do not ask again on every page while it is down.
	}
	return $rates;
}

/** Prices change only for shoppers, never in the admin, where the real euro prices are edited. */
function oc_is_shop() {
	if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( is_admin() && ! wp_doing_ajax() ) ) {
		return false;
	}
	$url = $_SERVER['REQUEST_URI'] ?? '';
	return false === strpos( $url, '/wp-json/' ) || false !== strpos( $url, '/wc/store' );
}
function oc_country() {
	$code = isset( $_COOKIE['oc_country'] ) ? strtoupper( sanitize_key( $_COOKIE['oc_country'] ) ) : 'EU';
	return isset( oc_countries()[ $code ] ) ? $code : 'EU';
}
function oc_currency() {
	$code = oc_countries()[ oc_country() ]['currency'];
	return 'EUR' !== $code && oc_is_shop() && isset( oc_rates()[ $code ] ) ? $code : 'EUR';
}
function oc_rate() {
	$code = oc_currency();
	return 'EUR' === $code ? 1.0 : oc_rates()[ $code ];
}
function oc_convert( $price ) {
	return is_numeric( $price ) && 1.0 !== oc_rate() ? (string) round( (float) $price * oc_rate(), wc_get_price_decimals() ) : $price;
}

/* Filters: WooCommerce hands over a value, we hand it back changed. */
add_filter( 'woocommerce_currency', function ( $code ) { return 'EUR' === $code ? oc_currency() : $code; } );
foreach ( array( 'product', 'product_variation' ) as $oc_type ) {
	foreach ( array( 'price', 'regular_price', 'sale_price' ) as $oc_field ) {
		add_filter( "woocommerce_{$oc_type}_get_{$oc_field}", 'oc_convert', 20 );
	}
}
foreach ( array( 'price', 'regular_price', 'sale_price' ) as $oc_field ) {
	add_filter( "woocommerce_variation_prices_{$oc_field}", 'oc_convert', 20 );
}
add_filter( 'woocommerce_get_variation_prices_hash', function ( $hash ) { $hash[] = oc_currency() . oc_rate(); return $hash; } );
add_filter( 'woocommerce_coupon_get_amount', function ( $amount, $coupon ) { return $coupon->is_type( 'percent' ) ? $amount : oc_convert( $amount ); }, 20, 2 );
add_filter( 'woocommerce_coupon_get_minimum_amount', 'oc_convert', 20 );
add_filter( 'woocommerce_shipping_free_shipping_instance_option', function ( $value, $key ) { return 'min_amount' === $key ? oc_convert( $value ) : $value; }, 20, 2 );
add_filter(
	'woocommerce_package_rates',
	function ( $rates ) {
		foreach ( $rates as $rate ) {
			$rate->set_cost( oc_convert( $rate->get_cost() ) );
			$rate->set_taxes( array_map( 'oc_convert', $rate->get_taxes() ) );
		}
		return $rates;
	},
	20
);
add_filter(
	'woocommerce_cart_shipping_packages',
	function ( $packages ) {
		foreach ( $packages as $i => $package ) {
			$packages[ $i ]['oc_currency'] = oc_currency() . oc_rate(); // A new currency means delivery must be worked out again.
		}
		return $packages;
	}
);
add_action(
	'woocommerce_cart_loaded_from_session',
	function ( $cart ) {
		$now = oc_currency() . oc_rate();
		if ( WC()->session && WC()->session->get( 'oc_currency', 'EUR1' ) !== $now ) {
			WC()->session->set( 'oc_currency', $now );
			$cart->calculate_totals();
		}
	}
);

/* Remember the rate on the order, so reports can add everything up in euros. */
$oc_remember = function ( $order ) { $order->update_meta_data( '_oc_rate', oc_rate() ); };
add_action( 'woocommerce_checkout_create_order', $oc_remember );
add_action( 'woocommerce_store_api_checkout_update_order_meta', function ( $order ) use ( $oc_remember ) { $oc_remember( $order ); $order->save(); } );
function oc_order_euros( $order ) {
	$rate = (float) $order->get_meta( '_oc_rate' );
	return round( (float) $order->get_total() / ( $rate > 0 ? $rate : 1 ), 2 );
}

/* The visitor picked a country. Only the six on our list are accepted. */
add_action(
	'wp_loaded',
	function () {
		if ( ! isset( $_GET['oc_country'] ) || is_admin() ) {
			return;
		}
		$code = strtoupper( sanitize_key( $_GET['oc_country'] ) );
		if ( isset( oc_countries()[ $code ] ) ) {
			setcookie( 'oc_country', $code, array( 'expires' => time() + MONTH_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
			$to = 'EU' === $code ? WC()->countries->get_base_country() : $code;
			if ( WC()->customer && WC()->session && isset( WC()->countries->get_shipping_countries()[ $to ] ) ) {
				WC()->session->set_customer_session_cookie( true ); // Without this, a new visitor's country is forgotten.
				foreach ( array( 'billing', 'shipping' ) as $type ) {
					WC()->customer->{"set_{$type}_location"}( $to );
				}
				WC()->customer->save();
			}
		}
		wp_safe_redirect( remove_query_arg( 'oc_country' ) );
		exit;
	}
);

/* The theme leaves a place in the header, and this puts the selector there. */
add_action(
	'ostra_header_tools',
	function () {
		$now = oc_country();
		?>
		<form class="oc-pick" method="get" action="">
			<label class="screen-reader-text" for="oc-country"><?php esc_html_e( 'Country and currency', 'ostra-connect' ); ?></label>
			<select id="oc-country" name="oc_country">
				<?php foreach ( oc_countries() as $code => $country ) { printf( '<option value="%s" %s data-short="%s">%s</option>', esc_attr( $code ), selected( $now, $code, false ), esc_attr( $country['currency'] ), esc_html( $country['name'] . ', ' . $country['currency'] ) ); } ?>
			</select>
			<span class="oc-now" aria-hidden="true"><?php echo esc_html( oc_countries()[ $now ]['currency'] ); ?></span>
			<noscript><button type="submit"><?php esc_html_e( 'Change', 'ostra-connect' ); ?></button></noscript>
		</form>
		<?php
	}
);
add_action( 'ostra_footer_note', function () { printf( '<p>%s <a href="https://www.exchangerate-api.com" rel="nofollow">Rates By Exchange Rate API</a></p>', esc_html__( 'Prices in other currencies are worked out from euros.', 'ostra-connect' ) ); } );
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'ostra-connect', false, array(), '1.0.0' );
		wp_enqueue_style( 'ostra-connect' );
		wp_add_inline_style( 'ostra-connect', '.oc-pick{position:relative;display:flex;align-items:center;min-height:2.75rem;font-weight:600}.oc-pick select{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:16px;color:#17202a;background:#fff}.oc-now::after{content:"";display:inline-block;width:.4em;height:.4em;margin:0 0 .2em .4em;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg)}.oc-now{white-space:nowrap}@media(max-width:640px){.oc-now::after{display:none}}.oc-pick:focus-within .oc-now{outline:2px solid currentColor;outline-offset:4px;border-radius:2px}' );
		wp_register_script( 'ostra-connect', '', array(), '1.0.0', true );
		wp_enqueue_script( 'ostra-connect' );
		wp_add_inline_script( 'ostra-connect', "document.querySelectorAll('.oc-pick select').forEach(function(s){s.addEventListener('change',function(){s.form.submit()})})" );
	}
);