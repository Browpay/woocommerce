<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WC_Gateway_Browpay extends WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'browpay';
        $this->icon               = apply_filters( 'woocommerce_browpay_icon', plugins_url( '../assets/icon.png', __FILE__ ) );
        $this->has_fields         = false;
        $this->method_title       = __( 'Browpay', 'browpay-woocommerce' );
        $this->method_description = __( 'Accept payments via Browpay Payment Gateway.', 'browpay-woocommerce' );

        // Load the settings.
        $this->init_form_fields();
        $this->init_settings();

        // Define user set variables.
        $this->title        = $this->get_option( 'title' );
        $this->description  = $this->get_option( 'description' );
        $this->enabled      = $this->get_option( 'enabled' );
        $this->test_mode    = 'yes' === $this->get_option( 'test_mode' );
        $this->secret_key   = $this->test_mode ? $this->get_option( 'test_secret_key' ) : $this->get_option( 'live_secret_key' );

        // Actions.
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
        add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
        
        // Payment listener/API hook.
        add_action( 'woocommerce_api_wc_gateway_browpay', array( $this, 'check_browpay_response' ) );
    }

    /**
     * Initialize Gateway Settings Form Fields.
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => __( 'Enable/Disable', 'browpay-woocommerce' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable Browpay Payment', 'browpay-woocommerce' ),
                'default' => 'no',
            ),
            'title' => array(
                'title'       => __( 'Title', 'browpay-woocommerce' ),
                'type'        => 'text',
                'description' => __( 'This controls the title which the user sees during checkout.', 'browpay-woocommerce' ),
                'default'     => __( 'Browpay', 'browpay-woocommerce' ),
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => __( 'Description', 'browpay-woocommerce' ),
                'type'        => 'textarea',
                'description' => __( 'This controls the description which the user sees during checkout.', 'browpay-woocommerce' ),
                'default'     => __( 'Pay securely with your card or bank account via Browpay.', 'browpay-woocommerce' ),
            ),
            'test_mode' => array(
                'title'       => __( 'Test Mode', 'browpay-woocommerce' ),
                'type'        => 'checkbox',
                'label'       => __( 'Enable Sandbox Mode', 'browpay-woocommerce' ),
                'default'     => 'yes',
                'description' => __( 'Use sandbox keys for testing.', 'browpay-woocommerce' ),
            ),
            'test_secret_key' => array(
                'title'       => __( 'Test Secret Key', 'browpay-woocommerce' ),
                'type'        => 'password',
                'description' => __( 'Enter your Test Secret Key from Browpay dashboard.', 'browpay-woocommerce' ),
                'default'     => '',
            ),
            'live_secret_key' => array(
                'title'       => __( 'Live Secret Key', 'browpay-woocommerce' ),
                'type'        => 'password',
                'description' => __( 'Enter your Live Secret Key from Browpay dashboard.', 'browpay-woocommerce' ),
                'default'     => '',
            ),
        );
    }

    /**
     * Process the payment and return the result.
     */
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );
        $api   = new Browpay_API( $this->secret_key, $this->test_mode );

        // Prepare products array.
        $products = array();
        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            $products[] = array(
                'name'        => $product->get_name(),
                'description' => wp_strip_all_tags( $product->get_short_description() ) ?: $product->get_name(),
                'amount'      => (int) ( $order->get_item_total( $item, false, false ) * 100 ), // Amount in kobo.
            );
        }

        // If no products (e.g. custom order), add a generic one.
        if ( empty( $products ) ) {
            $products[] = array(
                'name'        => 'Order #' . $order->get_order_number(),
                'description' => 'Payment for Order #' . $order->get_order_number(),
                'amount'      => (int) ( $order->get_total() * 100 ),
            );
        }

        $params = array(
            'reference'    => $order->get_order_key(), // Use order key as reference.
            'callback_url' => WC()->api_request_url( 'WC_Gateway_Browpay' ),
            'expires_in'   => 1, // 1 day expiry.
            'currency'     => 'NGN',
            'products'     => $products,
            'customer'     => array(
                'name'  => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                'email' => $order->get_billing_email(),
                'phone' => $order->get_billing_phone(),
            ),
            'metadata'     => array(
                'order_id' => $order_id,
            ),
        );

        $response = $api->initialize_transaction( $params );

        if ( is_wp_error( $response ) ) {
            wc_add_notice( __( 'Connection error: ', 'browpay-woocommerce' ) . $response->get_error_message(), 'error' );
            return;
        }

        if ( isset( $response->success ) && $response->success && isset( $response->authorization_url ) ) {
            return array(
                'result'   => 'success',
                'redirect' => $response->authorization_url,
            );
        } else {
            wc_add_notice( __( 'Browpay Error: ', 'browpay-woocommerce' ) . ( $response->message ?? 'Unable to initialize transaction.' ), 'error' );
            return;
        }
    }

    /**
     * Check for Browpay Response.
     */
    public function check_browpay_response() {
        $reference = isset( $_GET['reference'] ) ? sanitize_text_field( $_GET['reference'] ) : '';

        if ( ! $reference ) {
            wp_die( 'No reference provided.', 'Browpay Error', array( 'response' => 400 ) );
        }

        // Find order by reference (order key).
        $order_id = wc_get_order_id_by_order_key( $reference );
        $order    = wc_get_order( $order_id );

        if ( ! $order ) {
            wp_die( 'Order not found.', 'Browpay Error', array( 'response' => 404 ) );
        }

        $api      = new Browpay_API( $this->secret_key, $this->test_mode );
        $response = $api->verify_transaction( $reference );

        if ( is_wp_error( $response ) ) {
            $order->add_order_note( __( 'Browpay verification failed: ', 'browpay-woocommerce' ) . $response->get_error_message() );
            wp_redirect( wc_get_checkout_url() );
            exit;
        }

        if ( isset( $response->status ) && $response->status && isset( $response->data->success ) && $response->data->success ) {
            // Payment successful.
            $order->payment_complete( $response->data->transaction_id );
            $order->add_order_note( sprintf( __( 'Browpay payment successful. Transaction ID: %s', 'browpay-woocommerce' ), $response->data->transaction_id ) );
            
            // Empty cart.
            WC()->cart->empty_cart();

            wp_redirect( $this->get_return_url( $order ) );
            exit;
        } else {
            // Payment failed.
            $order->update_status( 'failed', __( 'Browpay payment failed or was cancelled.', 'browpay-woocommerce' ) );
            wc_add_notice( __( 'Payment failed. Please try again.', 'browpay-woocommerce' ), 'error' );
            wp_redirect( wc_get_checkout_url() );
            exit;
        }
    }
}
