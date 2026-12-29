<?php
/**
 * Plugin Name: Ostra Connect
 * Description: Shows prices in the visitor's currency with live rates, and connects the shop to n8n: new letters, new orders and a daily report.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: ostra-connect
 */
defined( 'ABSPATH' ) || exit;

/* The secret key is made once, when the plugin is switched on. n8n and WordPress both keep a copy. */
register_activation_hook(
	__FILE__,
	function () {
		if ( ! get_option( 'oc_secret' ) ) {
			add_option( 'oc_secret', wp_generate_password( 40, false ), '', false );
		}
	}
);
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require __DIR__ . '/includes/currency.php'; // 1. External API: exchange rates.
		require __DIR__ . '/includes/send.php';     // 2. Webhooks: WordPress tells n8n.
		require __DIR__ . '/includes/receive.php';  // 3. REST API: n8n answers WordPress.
		require __DIR__ . '/includes/settings.php'; // 4. The settings page in the admin.
	}
);