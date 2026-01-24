<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Browpay_API {

    private $secret_key;
    private $base_url;

    public function __construct( $secret_key, $test_mode = false ) {
        $this->secret_key = $secret_key;
        $this->base_url   = $test_mode ? 'https://s-api.browpay.com/v1/' : 'https://api.browpay.com/v1/';
    }

    /**
     * Initialize a transaction.
     */
    public function initialize_transaction( $params ) {
        $endpoint = $this->base_url . 'payment/initialize';
        
        $response = wp_remote_post( $endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( $params ),
            'timeout' => 45,
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        return json_decode( wp_remote_retrieve_body( $response ) );
    }

    /**
     * Verify a transaction.
     */
    public function verify_transaction( $reference ) {
        $endpoint = $this->base_url . 'payment/' . $reference;

        $response = wp_remote_get( $endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key,
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 45,
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        return json_decode( wp_remote_retrieve_body( $response ) );
    }
}
