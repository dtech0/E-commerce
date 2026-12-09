<?php
/**
 * Zorafe Auto SMS Notifications (Bangladesh Bulk SMS APIs: BulkSMSBD, GreenWeb, SSL Wireless)
 * Sends automatic SMS when:
 * 1) A new order is placed by a customer
 * 2) Admin assigns a Courier + Tracking ID in Store Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Send SMS via configured Bangladesh SMS Gateway
 */
function zorafe_send_sms( $phone, $message ) {
    $enabled  = get_option( 'zorafe_sms_enabled', '0' );
    $provider = get_option( 'zorafe_sms_provider', 'bulksmsbd' );
    $api_key  = trim( (string) get_option( 'zorafe_sms_api_key', '' ) );
    $sender   = trim( (string) get_option( 'zorafe_sms_sender_id', 'ZORAFE' ) );

    if ( '1' !== $enabled || empty( $api_key ) || empty( $phone ) || empty( $message ) ) {
        return false;
    }

    $digits = preg_replace( '/\D+/', '', (string) $phone );
    if ( 0 === strpos( $digits, '01' ) ) {
        $digits = '88' . $digits;
    }

    if ( 'bulksmsbd' === $provider ) {
        $url = add_query_arg( array(
            'api_key'  => $api_key,
            'type'     => 'text',
            'number'   => $digits,
            'senderid' => $sender,
            'message'  => $message,
        ), 'http://bulksmsbd.net/api/smsapi' );
        $res = wp_remote_get( $url, array( 'timeout' => 10 ) );
        return ! is_wp_error( $res );
    }

    if ( 'greenweb' === $provider ) {
        $res = wp_remote_post( 'http://api.greenweb.com.bd/api.php', array(
            'timeout' => 10,
            'body'    => array(
                'token'   => $api_key,
                'to'      => $digits,
                'message' => $message,
            ),
        ) );
        return ! is_wp_error( $res );
    }

    if ( 'sslwireless' === $provider ) {
        $res = wp_remote_post( 'https://smsplus.sslwireless.com/api/v3/send-sms', array(
            'timeout' => 10,
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( array(
                'api_token' => $api_key,
                'sid'       => $sender,
                'msisdn'    => $digits,
                'sms'       => $message,
                'csms_id'   => 'ZRF' . time(),
            ) ),
        ) );
        return ! is_wp_error( $res );
    }

    return false;
}

/**
 * 1. Auto SMS when customer places an order
 */
add_action( 'woocommerce_thankyou', function( $order_id ) {
    if ( ! $order_id || get_post_meta( $order_id, '_zorafe_order_sms_sent', true ) ) {
        return;
    }
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }
    $phone = $order->get_billing_phone();
    $name  = $order->get_billing_first_name() ?: 'Customer';
    $total = number_format( (float) $order->get_total(), 0 );

    $msg = "Hello {$name}, your Zorafe order #{$order_id} (Tk {$total}) is confirmed! Thank you for shopping with ZORAFE.";
    if ( zorafe_send_sms( $phone, $msg ) ) {
        update_post_meta( $order_id, '_zorafe_order_sms_sent', '1' );
    }
}, 20 );

/**
 * 2. Auto SMS when Admin assigns Courier + Tracking ID
 */
function zorafe_maybe_send_courier_sms( $order, $courier, $tracking_id ) {
    if ( ! $order || empty( $courier ) ) {
        return false;
    }
    $phone = $order->get_billing_phone();
    $name  = $order->get_billing_first_name() ?: 'Customer';
    $msg   = "Hello {$name}, your Zorafe order #{$order->get_id()} has been dispatched via {$courier}." . ( $tracking_id ? " Tracking ID: {$tracking_id}." : '' ) . ' - ZORAFE';
    return zorafe_send_sms( $phone, $msg );
}

