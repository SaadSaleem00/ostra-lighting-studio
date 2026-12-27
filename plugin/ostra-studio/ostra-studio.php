<?php
/**
 * Plugin Name: Ostra Studio
 * Description: Everything Ostra needs on top of WooCommerce: lamp fields and enamel colours for products, a demo payment method, policy page tools, a contact form and a local email outbox.
 * Version: 2.0.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: ostra-studio
 */

defined( 'ABSPATH' ) || exit;

define( 'OSTRA_FILE', __FILE__ );

/* Tell WooCommerce this plugin works with its order tables and block checkout. */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

require __DIR__ . '/includes/products.php';
require __DIR__ . '/includes/demo-payment.php';
require __DIR__ . '/includes/policy-tools.php';
require __DIR__ . '/includes/contact.php';
require __DIR__ . '/includes/journal.php';
require __DIR__ . '/includes/outbox.php';