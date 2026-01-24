<?php
/**
 * Plugin Name: Browpay WooCommerce Payment Gateway
 * Plugin URI: https://developer.browpay.com
 * Description: Accept payments on your WooCommerce store using Browpay.
 * Version: 1.0.0
 * License: GPL-2.0+
 * Text Domain: browpay-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize the gateway.
 */
add_action( 'plugins_loaded', 'browpay_wc_init', 11 );

function browpay_wc_init() {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        return;
    }

    require_once plugin_dir_path( __FILE__ ) . 'includes/class-browpay-api.php';
    require_once plugin_dir_path( __FILE__ ) . 'includes/class-wc-gateway-browpay.php';

    add_filter( 'woocommerce_payment_gateways', 'browpay_wc_add_gateway' );
}

/**
 * Add the gateway to WooCommerce.
 */
function browpay_wc_add_gateway( $gateways ) {
    $gateways[] = 'WC_Gateway_Browpay';
    return $gateways;
}

/**
 * Add action links to the plugin page.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'browpay_wc_action_links' );

function browpay_wc_action_links( $links ) {
    $settings_link = array(
        '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=checkout&section=browpay' ) . '">' . __( 'Settings', 'browpay-woocommerce' ) . '</a>',
    );
    return array_merge( $settings_link, $links );
}
