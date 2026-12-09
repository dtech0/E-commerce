<?php
/**
 * Plugin Name: Zorafe Courier API (Pathao & Steadfast 1-Click)
 * Description: 1-Click automated parcel booking & consignment tracking for Pathao Merchant API v1 and Steadfast Courier API in WooCommerce and Zorafe Store Admin.
 * Version: 1.0.0
 * Author: Zorafe Bangladesh
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Zorafe_Courier_API' ) ) {

    class Zorafe_Courier_API {

        /**
         * Boot hooks once plugins are loaded.
         */
        public static function init() {
            add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
            add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );

            // AJAX actions (usable from both WP Admin & Frontend Store Admin)
            add_action( 'wp_ajax_zorafe_send_to_steadfast', array( __CLASS__, 'ajax_book_steadfast' ), 5 );
            add_action( 'wp_ajax_zorafe_send_to_pathao', array( __CLASS__, 'ajax_book_pathao' ), 5 );
            add_action( 'wp_ajax_zorafe_fetch_pathao_stores', array( __CLASS__, 'ajax_fetch_pathao_stores' ) );

            // Auto-book on order confirmation if enabled in Store Admin
            add_action( 'woocommerce_thankyou', array( __CLASS__, 'maybe_auto_book_order' ), 15 );

            // WooCommerce Order Edit Metabox (CPT + HPOS compatible)
            add_action( 'add_meta_boxes', array( __CLASS__, 'add_order_metabox' ) );

            // WP Admin WooCommerce Orders quick action column (HPOS + Legacy)
            add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'add_hpos_courier_column' ) );
            add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'render_hpos_courier_column' ), 10, 2 );
            add_action( 'admin_footer', array( __CLASS__, 'render_admin_orders_script' ) );
        }

        /**
         * Register WP Admin submenu under WooCommerce.
         */
        public static function register_admin_menu() {
            add_submenu_page(
                'woocommerce',
                'Courier API (Pathao & Steadfast)',
                'Courier API (1-Click)',
                'manage_woocommerce',
                'zorafe-courier-api',
                array( __CLASS__, 'render_settings_page' )
            );
        }

        /**
         * Register WordPress options shared cleanly with Zorafe Store Admin.
         */
        public static function register_settings() {
            $opts = array(
                'zorafe_steadfast_api_key',
                'zorafe_steadfast_secret_key',
                'zorafe_pathao_env',
                'zorafe_pathao_client_id',
                'zorafe_pathao_client_secret',
                'zorafe_pathao_username',
                'zorafe_pathao_password',
                'zorafe_pathao_store_id',
                'zorafe_courier_test_mode',
                'zorafe_auto_courier_mode',
            );
            foreach ( $opts as $opt ) {
                register_setting( 'zorafe_courier_api_group', $opt, 'sanitize_text_field' );
            }
        }

        /**
         * Format Bangladeshi mobile numbers cleanly to 11-digit 01XXXXXXXXX format.
         *
         * @param string $raw Raw billing/shipping phone.
         * @return string
         */
        public static function normalize_bd_phone( $raw ) {
            $digits = preg_replace( '/\D+/', '', (string) $raw );
            if ( 0 === strpos( $digits, '880' ) && strlen( $digits ) >= 13 ) {
                $digits = substr( $digits, 2 );
            } elseif ( 0 === strpos( $digits, '1' ) && 10 === strlen( $digits ) ) {
                $digits = '0' . $digits;
            }
            return $digits;
        }

        /**
         * Resolve preferred recipient address for an order (shipping first if set, else billing).
         *
         * @param WC_Order $order WooCommerce order.
         * @return array<string, string>
         */
        public static function get_recipient_details( $order ) {
            $has_shipping = (bool) trim( (string) $order->get_shipping_address_1() );
            $name         = $has_shipping
                ? ( trim( $order->get_formatted_shipping_full_name() ) ?: $order->get_formatted_billing_full_name() )
                : $order->get_formatted_billing_full_name();
            $phone_raw    = ( $has_shipping && $order->get_shipping_phone() )
                ? $order->get_shipping_phone()
                : $order->get_billing_phone();
            $addr_1       = $has_shipping ? $order->get_shipping_address_1() : $order->get_billing_address_1();
            $addr_2       = $has_shipping ? $order->get_shipping_address_2() : $order->get_billing_address_2();
            $city         = $has_shipping ? $order->get_shipping_city() : $order->get_billing_city();
            $state        = $has_shipping ? $order->get_shipping_state() : $order->get_billing_state();

            $address_parts = array_filter( array( $addr_1, $addr_2, $city, $state ), 'strlen' );
            $address_str   = implode( ', ', $address_parts );

            return array(
                'name'    => $name ?: 'Customer',
                'phone'   => self::normalize_bd_phone( $phone_raw ),
                'address' => $address_str ?: 'Dhaka, Bangladesh',
            );
        }

        /**
         * Get Pathao base URL for live or sandbox environment.
         *
         * @return string
         */
        public static function get_pathao_base_url() {
            $env = get_option( 'zorafe_pathao_env', 'live' );
            return ( 'sandbox' === $env )
                ? 'https://courier-api-sandbox.pathao.com'
                : 'https://api-hermes.pathao.com';
        }

        /**
         * Retrieve cached or fresh Pathao Bearer access token via OAuth password grant.
         *
         * @param bool $force_refresh Skip cache and request new token.
         * @return string|WP_Error
         */
        public static function get_pathao_token( $force_refresh = false ) {
            $env           = get_option( 'zorafe_pathao_env', 'live' );
            $transient_key = 'zorafe_pathao_token_' . $env;

            if ( ! $force_refresh ) {
                $cached = get_transient( $transient_key );
                if ( is_string( $cached ) && '' !== $cached ) {
                    return $cached;
                }
            }

            $client_id     = trim( (string) get_option( 'zorafe_pathao_client_id', '' ) );
            $client_secret = trim( (string) get_option( 'zorafe_pathao_client_secret', '' ) );
            $username      = trim( (string) get_option( 'zorafe_pathao_username', '' ) );
            $password      = (string) get_option( 'zorafe_pathao_password', '' );

            if ( '' === $client_id || '' === $client_secret || '' === $username || '' === $password ) {
                return new WP_Error( 'missing_creds', 'Add Pathao Client ID, Client Secret, Email & Password in Courier API Settings first.' );
            }

            $res = wp_remote_post( self::get_pathao_base_url() . '/aladdin/api/v1/issue-token', array(
                'timeout' => 20,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ),
                'body'    => wp_json_encode( array(
                    'client_id'     => $client_id,
                    'client_secret' => $client_secret,
                    'grant_type'    => 'password',
                    'username'      => $username,
                    'password'      => $password,
                ) ),
            ) );

            if ( is_wp_error( $res ) ) {
                return $res;
            }

            $code = wp_remote_retrieve_response_code( $res );
            $body = json_decode( wp_remote_retrieve_body( $res ), true );

            if ( empty( $body['access_token'] ) ) {
                $msg = ! empty( $body['message'] ) ? $body['message'] : "Pathao auth failed (HTTP {$code}). Check Merchant credentials.";
                return new WP_Error( 'pathao_auth_failed', $msg );
            }

            $ttl = ! empty( $body['expires_in'] ) ? max( 300, min( (int) $body['expires_in'] - 120, 3600 * 12 ) ) : 3600;
            set_transient( $transient_key, $body['access_token'], $ttl );

            return (string) $body['access_token'];
        }

        /**
         * Fetch Pathao Merchant pickup stores.
         *
         * @return array|WP_Error
         */
        public static function fetch_pathao_stores() {
            $token = self::get_pathao_token( false );
            if ( is_wp_error( $token ) ) {
                return $token;
            }

            $endpoint = self::get_pathao_base_url() . '/aladdin/api/v1/stores';
            $res      = wp_remote_get( $endpoint, array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                ),
            ) );

            if ( ! is_wp_error( $res ) && 401 === (int) wp_remote_retrieve_response_code( $res ) ) {
                $token = self::get_pathao_token( true );
                if ( is_wp_error( $token ) ) {
                    return $token;
                }
                $res = wp_remote_get( $endpoint, array(
                    'timeout' => 20,
                    'headers' => array(
                        'Authorization' => 'Bearer ' . $token,
                        'Accept'        => 'application/json',
                    ),
                ) );
            }

            if ( is_wp_error( $res ) ) {
                return $res;
            }

            $body   = json_decode( wp_remote_retrieve_body( $res ), true );
            $stores = isset( $body['data']['data'] ) && is_array( $body['data']['data'] ) ? $body['data']['data'] : array();
            if ( empty( $stores ) ) {
                $msg = ! empty( $body['message'] ) ? $body['message'] : 'No approved pickup stores returned by Pathao.';
                return new WP_Error( 'no_stores', $msg );
            }

            return $stores;
        }

        /**
         * Finalize order metadata, status & SMS after courier booking succeeds.
         *
         * @param WC_Order $order    Order object.
         * @param string   $courier  Courier label ('Steadfast' or 'Pathao').
         * @param string   $tracking Consignment / tracking ID.
         */
        public static function mark_order_dispatched( $order, $courier, $tracking ) {
            $order->update_meta_data( '_zorafe_courier', $courier );
            $order->update_meta_data( '_zorafe_tracking_id', $tracking );
            $order->update_status( 'processing', "Dispatched via {$courier} API. Tracking: {$tracking}" );
            $order->save();

            if ( ! $order->get_meta( '_zorafe_courier_sms_sent' ) && function_exists( 'zorafe_maybe_send_courier_sms' ) ) {
                if ( zorafe_maybe_send_courier_sms( $order, $courier, $tracking ) ) {
                    $order->update_meta_data( '_zorafe_courier_sms_sent', '1' );
                    $order->save();
                }
            }
        }

        /**
         * Check whether Simulation / Test Mode is enabled (allows testing 1-Click booking without live keys).
         *
         * @return bool
         */
        public static function is_test_mode() {
            return '1' === (string) get_option( 'zorafe_courier_test_mode', '0' );
        }

        /**
         * Automatically book an order to Steadfast or Pathao when Auto-Book mode is active.
         *
         * @param int $order_id WooCommerce Order ID.
         */
        public static function maybe_auto_book_order( $order_id ) {
            $mode = sanitize_key( (string) get_option( 'zorafe_auto_courier_mode', 'manual' ) );
            if ( ! in_array( $mode, array( 'steadfast', 'pathao' ), true ) ) {
                return;
            }
            $order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $order_id ) ) : null;
            if ( ! $order || in_array( $order->get_status(), array( 'failed', 'cancelled' ), true ) ) {
                return;
            }
            if ( $order->get_meta( '_zorafe_courier' ) || $order->get_meta( '_zorafe_auto_courier_attempted' ) ) {
                return;
            }

            $order->update_meta_data( '_zorafe_auto_courier_attempted', '1' );
            $order->save();

            $res = ( 'pathao' === $mode ) ? self::send_pathao( $order->get_id() ) : self::send_steadfast( $order->get_id() );
            if ( is_wp_error( $res ) ) {
                $order->add_order_note( 'Auto Courier (' . ucfirst( $mode ) . ') skipped: ' . $res->get_error_message() );
                $order->save();
            }
        }

        /**
         * Create a Steadfast Courier parcel from a WooCommerce Order.
         *
         * @param int $order_id WooCommerce Order ID.
         * @return array|WP_Error
         */
        public static function send_steadfast( $order_id ) {
            $order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $order_id ) ) : null;
            if ( ! $order ) {
                return new WP_Error( 'order_not_found', 'Order not found.' );
            }

            $recipient  = self::get_recipient_details( $order );
            $cod_amount = ( 'cod' === $order->get_payment_method() ) ? (float) $order->get_total() : 0;

            $payload = array(
                'invoice'           => 'ZRF-' . $order->get_id(),
                'recipient_name'    => $recipient['name'],
                'recipient_phone'   => $recipient['phone'],
                'recipient_address' => $recipient['address'],
                'cod_amount'        => $cod_amount,
                'note'              => $order->get_customer_note(),
            );

            if ( self::is_test_mode() ) {
                $tracking = 'SF-TEST-' . $order->get_id() . '-' . wp_rand( 1000, 9999 );
                $order->add_order_note( '[TEST MODE] Steadfast API payload prepared: ' . wp_json_encode( $payload ) );
                self::mark_order_dispatched( $order, 'Steadfast', $tracking );
                return array(
                    'courier'      => 'Steadfast',
                    'tracking'     => $tracking,
                    'status'       => 'processing',
                    'status_label' => wc_get_order_status_name( 'processing' ),
                    'message'      => "TEST Booked in Steadfast! ID: {$tracking}",
                );
            }

            $api_key    = trim( (string) get_option( 'zorafe_steadfast_api_key', '' ) );
            $secret_key = trim( (string) get_option( 'zorafe_steadfast_secret_key', '' ) );
            if ( '' === $api_key || '' === $secret_key ) {
                return new WP_Error( 'missing_keys', 'Add Steadfast API Key & Secret Key (or enable Test Mode) in Courier API Settings.' );
            }

            $res = wp_remote_post( 'https://portal.packzy.com/api/v1/create_order', array(
                'timeout' => 20,
                'headers' => array(
                    'Api-Key'      => $api_key,
                    'Secret-Key'   => $secret_key,
                    'Content-Type' => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
            ) );

            if ( is_wp_error( $res ) ) {
                return $res;
            }

            $body = json_decode( wp_remote_retrieve_body( $res ), true );
            if ( empty( $body['consignment']['tracking_code'] ) ) {
                $err = ! empty( $body['message'] ) ? $body['message'] : 'Steadfast API error. Check API keys or recipient phone.';
                return new WP_Error( 'steadfast_error', $err );
            }

            $tracking = sanitize_text_field( $body['consignment']['tracking_code'] );
            self::mark_order_dispatched( $order, 'Steadfast', $tracking );

            return array(
                'courier'      => 'Steadfast',
                'tracking'     => $tracking,
                'status'       => 'processing',
                'status_label' => wc_get_order_status_name( 'processing' ),
                'message'      => "Booked in Steadfast! ID: {$tracking}",
            );
        }

        /**
         * Create a Pathao Courier parcel from a WooCommerce Order.
         *
         * @param int $order_id WooCommerce Order ID.
         * @return array|WP_Error
         */
        public static function send_pathao( $order_id ) {
            $order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $order_id ) ) : null;
            if ( ! $order ) {
                return new WP_Error( 'order_not_found', 'Order not found.' );
            }

            $test_mode = self::is_test_mode();
            $store_id  = absint( get_option( 'zorafe_pathao_store_id', 0 ) );
            if ( ! $store_id ) {
                if ( $test_mode ) {
                    $store_id = 99901;
                } else {
                    $stores = self::fetch_pathao_stores();
                    if ( is_wp_error( $stores ) ) {
                        return $stores;
                    }
                    if ( ! empty( $stores[0]['store_id'] ) ) {
                        $store_id = absint( $stores[0]['store_id'] );
                        update_option( 'zorafe_pathao_store_id', (string) $store_id );
                    }
                }
            }

            if ( ! $store_id ) {
                return new WP_Error( 'missing_store', 'Add or fetch your Pathao Store ID in Courier API Settings first.' );
            }

            $recipient = self::get_recipient_details( $order );
            $cod_amt   = ( 'cod' === $order->get_payment_method() ) ? (int) round( (float) $order->get_total() ) : 0;

            $item_qty  = 0;
            $item_desc = array();
            foreach ( $order->get_items() as $item ) {
                $item_qty   += max( 1, (int) $item->get_quantity() );
                $item_desc[] = $item->get_name() . ' x' . max( 1, (int) $item->get_quantity() );
            }

            $payload = array(
                'store_id'            => $store_id,
                'merchant_order_id'   => 'ZRF-' . $order->get_id(),
                'recipient_name'      => $recipient['name'],
                'recipient_phone'     => $recipient['phone'],
                'recipient_address'   => $recipient['address'],
                'delivery_type'       => 48,
                'item_type'           => 2,
                'special_instruction' => (string) $order->get_customer_note(),
                'item_quantity'       => max( 1, $item_qty ),
                'item_weight'         => '0.5',
                'item_description'    => mb_substr( implode( ', ', $item_desc ), 0, 240 ),
                'amount_to_collect'   => $cod_amt,
            );

            if ( $test_mode ) {
                $tracking = 'PT-TEST-' . $order->get_id() . '-' . wp_rand( 1000, 9999 );
                $order->add_order_note( '[TEST MODE] Pathao API v1 payload prepared: ' . wp_json_encode( $payload ) );
                $order->update_meta_data( '_zorafe_pathao_consignment_id', $tracking );
                self::mark_order_dispatched( $order, 'Pathao', $tracking );
                return array(
                    'courier'      => 'Pathao',
                    'tracking'     => $tracking,
                    'status'       => 'processing',
                    'status_label' => wc_get_order_status_name( 'processing' ),
                    'message'      => "TEST Booked in Pathao! ID: {$tracking}",
                );
            }

            $token = self::get_pathao_token( false );
            if ( is_wp_error( $token ) ) {
                return $token;
            }

            $endpoint = self::get_pathao_base_url() . '/aladdin/api/v1/orders';
            $args     = array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
            );

            $res = wp_remote_post( $endpoint, $args );

            // Auto-refresh expired token once
            if ( ! is_wp_error( $res ) && 401 === (int) wp_remote_retrieve_response_code( $res ) ) {
                $token = self::get_pathao_token( true );
                if ( is_wp_error( $token ) ) {
                    return $token;
                }
                $args['headers']['Authorization'] = 'Bearer ' . $token;
                $res = wp_remote_post( $endpoint, $args );
            }

            if ( is_wp_error( $res ) ) {
                return $res;
            }

            $body = json_decode( wp_remote_retrieve_body( $res ), true );
            $cid  = '';
            if ( ! empty( $body['data']['consignment_id'] ) ) {
                $cid = (string) $body['data']['consignment_id'];
            } elseif ( ! empty( $body['consignment_id'] ) ) {
                $cid = (string) $body['consignment_id'];
            }

            if ( '' === $cid ) {
                $err = ! empty( $body['message'] ) ? $body['message'] : 'Pathao API error. Verify phone, address & Store ID.';
                if ( ! empty( $body['errors'] ) && is_array( $body['errors'] ) ) {
                    $first = reset( $body['errors'] );
                    $err   = is_array( $first ) ? reset( $first ) : (string) $first;
                }
                return new WP_Error( 'pathao_error', $err );
            }

            $tracking = sanitize_text_field( $cid );
            $order->update_meta_data( '_zorafe_pathao_consignment_id', $tracking );
            self::mark_order_dispatched( $order, 'Pathao', $tracking );

            return array(
                'courier'      => 'Pathao',
                'tracking'     => $tracking,
                'status'       => 'processing',
                'status_label' => wc_get_order_status_name( 'processing' ),
                'message'      => "Booked in Pathao! ID: {$tracking}",
            );
        }

        /**
         * Verify either Zorafe Store Admin nonce or WP Admin Courier nonce.
         */
        protected static function verify_booking_nonce() {
            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                wp_send_json_error( array( 'message' => 'Unauthorized' ) );
            }
            $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'zorafe_store_admin_nonce' ) && ! wp_verify_nonce( $nonce, 'zorafe_courier_admin_nonce' ) ) {
                wp_send_json_error( array( 'message' => 'Security check failed. Reload page and try again.' ) );
            }
        }

        /**
         * AJAX: 1-Click Book Steadfast.
         */
        public static function ajax_book_steadfast() {
            self::verify_booking_nonce();
            $order_id = absint( $_POST['order_id'] ?? 0 );
            $result   = self::send_steadfast( $order_id );
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            }
            wp_send_json_success( $result );
        }

        /**
         * AJAX: 1-Click Book Pathao.
         */
        public static function ajax_book_pathao() {
            self::verify_booking_nonce();
            $order_id = absint( $_POST['order_id'] ?? 0 );
            $result   = self::send_pathao( $order_id );
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            }
            wp_send_json_success( $result );
        }

        /**
         * AJAX: Fetch Pathao pickup stores using saved or submitted credentials.
         */
        public static function ajax_fetch_pathao_stores() {
            self::verify_booking_nonce();

            if ( self::is_test_mode() || ( isset( $_POST['test_mode'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['test_mode'] ) ) ) ) {
                if ( ! get_option( 'zorafe_pathao_store_id', '' ) ) {
                    update_option( 'zorafe_pathao_store_id', '99901' );
                }
                wp_send_json_success( array(
                    'stores'  => array(
                        array(
                            'store_id'   => 99901,
                            'store_name' => 'Zorafe Test Pickup Hub (Simulation)',
                            'address'    => 'Dhaka, Bangladesh',
                        ),
                    ),
                    'message' => 'TEST Mode Active! Demo store ready.',
                ) );
            }

            // Allow instant test with typed credentials before clicking Save Settings
            $map = array(
                'env'           => 'zorafe_pathao_env',
                'client_id'     => 'zorafe_pathao_client_id',
                'client_secret' => 'zorafe_pathao_client_secret',
                'username'      => 'zorafe_pathao_username',
                'password'      => 'zorafe_pathao_password',
            );
            foreach ( $map as $post_key => $opt_key ) {
                if ( isset( $_POST[ $post_key ] ) && '' !== trim( (string) wp_unslash( $_POST[ $post_key ] ) ) ) {
                    $val = ( 'password' === $post_key )
                        ? (string) wp_unslash( $_POST[ $post_key ] )
                        : sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) );
                    update_option( $opt_key, $val );
                }
            }

            delete_transient( 'zorafe_pathao_token_live' );
            delete_transient( 'zorafe_pathao_token_sandbox' );

            $stores = self::fetch_pathao_stores();
            if ( is_wp_error( $stores ) ) {
                wp_send_json_error( array( 'message' => $stores->get_error_message() ) );
            }

            $out = array();
            foreach ( $stores as $st ) {
                $out[] = array(
                    'store_id'   => (int) ( $st['store_id'] ?? 0 ),
                    'store_name' => sanitize_text_field( $st['store_name'] ?? ( 'Store #' . ( $st['store_id'] ?? '' ) ) ),
                    'address'    => sanitize_text_field( $st['store_address'] ?? '' ),
                );
            }
            if ( ! empty( $out[0]['store_id'] ) && ! get_option( 'zorafe_pathao_store_id', '' ) ) {
                update_option( 'zorafe_pathao_store_id', (string) $out[0]['store_id'] );
            }

            wp_send_json_success( array(
                'stores'  => $out,
                'message' => 'Connected! Found ' . count( $out ) . ' Pathao store(s).',
            ) );
        }

        /**
         * Add metabox on WooCommerce single order admin screen (CPT & HPOS).
         */
        public static function add_order_metabox() {
            $screens = array( 'shop_order' );
            if ( function_exists( 'wc_get_page_screen_id' ) ) {
                $screens[] = wc_get_page_screen_id( 'shop-order' );
            }
            add_meta_box(
                'zorafe-courier-1click-box',
                'Courier Dispatch (Pathao & Steadfast 1-Click)',
                array( __CLASS__, 'render_order_metabox' ),
                array_unique( $screens ),
                'side',
                'high'
            );
        }

        /**
         * Render 1-Click booking metabox inside WP Admin order edit view.
         *
         * @param WP_Post|WC_Order $post_or_order Order object or post.
         */
        public static function render_order_metabox( $post_or_order ) {
            $order = is_a( $post_or_order, 'WC_Order' )
                ? $post_or_order
                : ( function_exists( 'wc_get_order' ) ? wc_get_order( $post_or_order->ID ) : null );

            if ( ! $order ) {
                echo '<p>Order not available.</p>';
                return;
            }

            $courier  = $order->get_meta( '_zorafe_courier' );
            $tracking = $order->get_meta( '_zorafe_tracking_id' );
            ?>
            <div class="zorafe-wp-courier-box" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>">
                <p style="margin:0 0 8px;">
                    <strong>Courier:</strong> <span class="zwc-name"><?php echo $courier ? esc_html( $courier ) : 'Not booked'; ?></span><br/>
                    <strong>Tracking ID:</strong> <span class="zwc-tid"><?php echo $tracking ? esc_html( $tracking ) : '—'; ?></span>
                </p>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <button type="button" class="button button-primary zwc-book-btn" data-courier="pathao">
                        1-Click Book Pathao
                    </button>
                    <button type="button" class="button zwc-book-btn" data-courier="steadfast">
                        1-Click Book Steadfast
                    </button>
                </div>
                <p class="zwc-msg" style="margin:8px 0 0; font-size:12px; font-weight:600;"></p>
            </div>
            <?php
        }

        /**
         * Add Courier column in WooCommerce HPOS orders table.
         */
        public static function add_hpos_courier_column( $columns ) {
            $columns['zorafe_courier'] = 'Courier (1-Click)';
            return $columns;
        }

        /**
         * Render Courier / 1-Click buttons inside WooCommerce HPOS orders table.
         */
        public static function render_hpos_courier_column( $col, $order ) {
            if ( 'zorafe_courier' !== $col || ! is_a( $order, 'WC_Order' ) ) {
                return;
            }
            $c = $order->get_meta( '_zorafe_courier' );
            $t = $order->get_meta( '_zorafe_tracking_id' );
            echo '<div class="zorafe-wp-courier-box" data-order-id="' . esc_attr( $order->get_id() ) . '">';
            if ( $c ) {
                echo '<strong>' . esc_html( $c ) . '</strong>';
                if ( $t ) {
                    echo '<br/><small>' . esc_html( $t ) . '</small>';
                }
            } else {
                echo '<div style="display:flex; gap:4px; flex-wrap:wrap;">';
                echo '<button type="button" class="button button-small zwc-book-btn" data-courier="pathao">Pathao 1-Click</button>';
                echo '<button type="button" class="button button-small zwc-book-btn" data-courier="steadfast">Steadfast</button>';
                echo '</div>';
                echo '<span class="zwc-msg" style="display:block; font-size:11px; margin-top:3px;"></span>';
            }
            echo '</div>';
        }

        /**
         * Render JS handler in WP Admin for 1-click Pathao & Steadfast buttons.
         */
        public static function render_admin_orders_script() {
            $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
            if ( ! $screen || false === strpos( $screen->id, 'order' ) && 'woocommerce_page_zorafe-courier-api' !== $screen->id ) {
                return;
            }
            $nonce = wp_create_nonce( 'zorafe_courier_admin_nonce' );
            ?>
            <script>
            (function(){
                const nonce = <?php echo wp_json_encode( $nonce ); ?>;
                document.addEventListener('click', async function(e){
                    const btn = e.target.closest('.zwc-book-btn');
                    if (!btn) return;
                    const box = btn.closest('.zorafe-wp-courier-box');
                    if (!box) return;
                    const orderId = box.getAttribute('data-order-id');
                    const courier = btn.getAttribute('data-courier');
                    const msgEl = box.querySelector('.zwc-msg');
                    const action = courier === 'pathao' ? 'zorafe_send_to_pathao' : 'zorafe_send_to_steadfast';
                    const orig = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Booking...';
                    if (msgEl) { msgEl.style.color = '#525252'; msgEl.textContent = 'Connecting to ' + courier + '...'; }

                    const fd = new FormData();
                    fd.set('action', action);
                    fd.set('nonce', nonce);
                    fd.set('order_id', orderId);
                    try {
                        const res = await fetch(ajaxurl, { method: 'POST', body: fd });
                        const json = await res.json();
                        if (json && json.success && json.data) {
                            const nEl = box.querySelector('.zwc-name');
                            const tEl = box.querySelector('.zwc-tid');
                            if (nEl) nEl.textContent = json.data.courier;
                            if (tEl) tEl.textContent = json.data.tracking;
                            if (msgEl) { msgEl.style.color = '#15803d'; msgEl.textContent = json.data.message; }
                        } else {
                            if (msgEl) { msgEl.style.color = '#b91c1c'; msgEl.textContent = (json && json.data && json.data.message) ? json.data.message : 'Booking failed'; }
                        }
                    } catch (err) {
                        if (msgEl) { msgEl.style.color = '#b91c1c'; msgEl.textContent = 'Network error'; }
                    }
                    btn.disabled = false;
                    btn.textContent = orig;
                });
            })();
            </script>
            <?php
        }

        /**
         * Render WP Admin Settings UI (WooCommerce -> Courier API (1-Click)).
         */
        public static function render_settings_page() {
            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                return;
            }
            $nonce = wp_create_nonce( 'zorafe_courier_admin_nonce' );
            ?>
            <div class="wrap" style="max-width:860px;">
                <h1>Zorafe Courier API &mdash; Pathao &amp; Steadfast (1-Click Booking)</h1>
                <p>Configure your merchant credentials once. They automatically power <strong>1-Click Booking</strong> in both <strong>WP Admin &rarr; WooCommerce Orders</strong> and your frontend <strong>Store Admin &rarr; Orders</strong> dashboard.</p>

                <form method="post" action="options.php">
                    <?php settings_fields( 'zorafe_courier_api_group' ); ?>

                    <div style="background:#f6f7f7; border-left:4px solid #111; padding:12px 16px; margin:16px 0; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                        <label style="display:flex; align-items:center; gap:8px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="zorafe_courier_test_mode" value="1" <?php checked( get_option( 'zorafe_courier_test_mode', '0' ), '1' ); ?> />
                            <span>Enable Test / Simulation Mode (Test 1-Click Pathao &amp; Steadfast booking without real API keys)</span>
                        </label>
                        <div>
                            <label for="z_auto_mode" style="font-weight:600; margin-right:6px;">New Order Booking:</label>
                            <?php $auto_m = get_option( 'zorafe_auto_courier_mode', 'manual' ); ?>
                            <select id="z_auto_mode" name="zorafe_auto_courier_mode">
                                <option value="manual" <?php selected( $auto_m, 'manual' ); ?>>Manual (1-Click Button per Order)</option>
                                <option value="steadfast" <?php selected( $auto_m, 'steadfast' ); ?>>Automatic: Steadfast Courier</option>
                                <option value="pathao" <?php selected( $auto_m, 'pathao' ); ?>>Automatic: Pathao Courier</option>
                            </select>
                        </div>
                    </div>

                    <h2 style="margin-top:24px; border-bottom:1px solid #dcdcde; padding-bottom:8px;">Pathao Courier Merchant API v1</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="z_pathao_env">Environment</label></th>
                            <td>
                                <select id="z_pathao_env" name="zorafe_pathao_env">
                                    <option value="live" <?php selected( get_option( 'zorafe_pathao_env', 'live' ), 'live' ); ?>>Live Production (api-hermes.pathao.com)</option>
                                    <option value="sandbox" <?php selected( get_option( 'zorafe_pathao_env', 'live' ), 'sandbox' ); ?>>Sandbox Testing (courier-api-sandbox.pathao.com)</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="z_pathao_cid">Client ID</label></th>
                            <td><input id="z_pathao_cid" type="text" name="zorafe_pathao_client_id" value="<?php echo esc_attr( get_option( 'zorafe_pathao_client_id', '' ) ); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="z_pathao_csec">Client Secret</label></th>
                            <td><input id="z_pathao_csec" type="text" name="zorafe_pathao_client_secret" value="<?php echo esc_attr( get_option( 'zorafe_pathao_client_secret', '' ) ); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="z_pathao_user">Merchant Email (Username)</label></th>
                            <td><input id="z_pathao_user" type="text" name="zorafe_pathao_username" value="<?php echo esc_attr( get_option( 'zorafe_pathao_username', '' ) ); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="z_pathao_pass">Merchant Password</label></th>
                            <td><input id="z_pathao_pass" type="password" name="zorafe_pathao_password" value="<?php echo esc_attr( get_option( 'zorafe_pathao_password', '' ) ); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="z_pathao_sid">Pickup Store ID</label></th>
                            <td>
                                <input id="z_pathao_sid" type="text" name="zorafe_pathao_store_id" value="<?php echo esc_attr( get_option( 'zorafe_pathao_store_id', '' ) ); ?>" placeholder="Auto or click Fetch Stores" class="regular-text" />
                                <button type="button" id="z-fetch-pathao-stores" class="button" style="margin-left:6px;">Fetch Stores &amp; Test</button>
                                <p id="z-pathao-store-msg" class="description"></p>
                            </td>
                        </tr>
                    </table>

                    <h2 style="margin-top:24px; border-bottom:1px solid #dcdcde; padding-bottom:8px;">Steadfast Courier API</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="z_sf_key">Steadfast API Key</label></th>
                            <td><input id="z_sf_key" type="text" name="zorafe_steadfast_api_key" value="<?php echo esc_attr( get_option( 'zorafe_steadfast_api_key', '' ) ); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="z_sf_sec">Steadfast Secret Key</label></th>
                            <td><input id="z_sf_sec" type="text" name="zorafe_steadfast_secret_key" value="<?php echo esc_attr( get_option( 'zorafe_steadfast_secret_key', '' ) ); ?>" class="regular-text" /></td>
                        </tr>
                    </table>

                    <?php submit_button( 'Save Courier API Settings' ); ?>
                </form>
            </div>
            <script>
            document.getElementById('z-fetch-pathao-stores')?.addEventListener('click', async function(){
                const btn = this;
                const msg = document.getElementById('z-pathao-store-msg');
                btn.disabled = true;
                msg.textContent = 'Connecting to Pathao...';
                const fd = new FormData();
                fd.set('action', 'zorafe_fetch_pathao_stores');
                fd.set('nonce', <?php echo wp_json_encode( $nonce ); ?>);
                fd.set('env', document.getElementById('z_pathao_env').value);
                fd.set('client_id', document.getElementById('z_pathao_cid').value);
                fd.set('client_secret', document.getElementById('z_pathao_csec').value);
                fd.set('username', document.getElementById('z_pathao_user').value);
                fd.set('password', document.getElementById('z_pathao_pass').value);
                try {
                    const res = await fetch(ajaxurl, { method: 'POST', body: fd });
                    const json = await res.json();
                    if (json && json.success && json.data && json.data.stores && json.data.stores.length) {
                        const sidInput = document.getElementById('z_pathao_sid');
                        if (!sidInput.value) sidInput.value = String(json.data.stores[0].store_id);
                        msg.style.color = '#15803d';
                        msg.textContent = json.data.message + ' (' + json.data.stores.map(s => s.store_name + ': #' + s.store_id).join(', ') + ')';
                    } else {
                        msg.style.color = '#b91c1c';
                        msg.textContent = (json && json.data && json.data.message) ? json.data.message : 'Failed to fetch stores';
                    }
                } catch (err) {
                    msg.style.color = '#b91c1c';
                    msg.textContent = 'Network error.';
                }
                btn.disabled = false;
            });
            </script>
            <?php
        }
    }

    Zorafe_Courier_API::init();
}

