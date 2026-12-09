<?php
/**
 * Zorafe Active Wishlist & District-Based Auto Shipping (Inside Dhaka / Outside Dhaka)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Wishlist Helpers & AJAX Endpoints
 */
function zorafe_get_wishlist_ids() {
    $ids = array();
    if ( ! empty( $_COOKIE['zorafe_wishlist'] ) ) {
        $raw = explode( ',', sanitize_text_field( wp_unslash( $_COOKIE['zorafe_wishlist'] ) ) );
        $ids = array_merge( $ids, $raw );
    }
    if ( is_user_logged_in() ) {
        $meta = get_user_meta( get_current_user_id(), '_zorafe_wishlist', true );
        if ( is_array( $meta ) ) {
            $ids = array_merge( $ids, $meta );
        }
    }
    return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
}

function zorafe_ajax_toggle_wishlist() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );

    $pid = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    if ( ! $pid ) {
        wp_send_json_error( array( 'message' => 'Invalid product.' ) );
    }

    $ids   = zorafe_get_wishlist_ids();
    $idx   = array_search( $pid, $ids, true );
    $added = false;

    if ( false !== $idx ) {
        unset( $ids[ $idx ] );
        $ids = array_values( $ids );
    } else {
        $ids[] = $pid;
        $added = true;
    }

    setcookie(
        'zorafe_wishlist',
        implode( ',', $ids ),
        time() + 30 * DAY_IN_SECONDS,
        COOKIEPATH ? COOKIEPATH : '/',
        COOKIE_DOMAIN,
        is_ssl(),
        false
    );
    $_COOKIE['zorafe_wishlist'] = implode( ',', $ids );

    if ( is_user_logged_in() ) {
        update_user_meta( get_current_user_id(), '_zorafe_wishlist', $ids );
    }

    wp_send_json_success( array(
        'inWishlist' => $added,
        'count'      => count( $ids ),
        'ids'        => $ids,
    ) );
}
add_action( 'wp_ajax_zorafe_toggle_wishlist', 'zorafe_ajax_toggle_wishlist' );
add_action( 'wp_ajax_nopriv_zorafe_toggle_wishlist', 'zorafe_ajax_toggle_wishlist' );

/**
 * Auto-ensure /wishlist/ page exists and uses page-wishlist.php
 */
function zorafe_ensure_wishlist_page() {
    if ( get_option( 'zorafe_wishlist_page_ready' ) ) {
        return;
    }
    $existing = get_page_by_path( 'wishlist' );
    if ( $existing ) {
        if ( 'publish' !== $existing->post_status ) {
            wp_update_post( array( 'ID' => $existing->ID, 'post_status' => 'publish' ) );
        }
        update_post_meta( $existing->ID, '_wp_page_template', 'page-wishlist.php' );
        update_option( 'zorafe_wishlist_page_ready', '1' );
        return;
    }
    $pid = wp_insert_post( array(
        'post_title'   => 'Wishlist',
        'post_name'    => 'wishlist',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_content' => '',
    ) );
    if ( $pid && ! is_wp_error( $pid ) ) {
        update_post_meta( $pid, '_wp_page_template', 'page-wishlist.php' );
        update_option( 'zorafe_wishlist_page_ready', '1' );
        flush_rewrite_rules();
    }
}
add_action( 'init', 'zorafe_ensure_wishlist_page', 26 );

/**
 * 2. District-Based Auto Shipping (Dhaka -> Inside Dhaka, Other Districts -> Outside Dhaka)
 */
function zorafe_get_bd_shipping_rates_info() {
    $info = array(
        'inside_id'    => '',
        'inside_cost'  => '70',
        'outside_id'   => '',
        'outside_cost' => '130',
    );
    if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
        return $info;
    }
    foreach ( WC_Shipping_Zones::get_zones() as $z ) {
        $z_obj = WC_Shipping_Zones::get_zone( (int) $z['zone_id'] );
        if ( ! $z_obj ) {
            continue;
        }
        foreach ( $z_obj->get_shipping_methods( true ) as $inst_id => $method ) {
            if ( 'flat_rate' !== $method->id ) {
                continue;
            }
            $title = strtolower( (string) $method->title );
            if ( false !== strpos( $title, 'inside' ) ) {
                $info['inside_id']   = 'flat_rate:' . $inst_id;
                $info['inside_cost'] = (string) $method->cost;
            } elseif ( false !== strpos( $title, 'outside' ) ) {
                $info['outside_id']   = 'flat_rate:' . $inst_id;
                $info['outside_cost'] = (string) $method->cost;
            }
        }
    }
    return $info;
}

function zorafe_is_dhaka_state( $state ) {
    $clean = strtoupper( trim( (string) $state ) );
    return in_array( $clean, array( 'BD-13', 'DHAKA' ), true );
}

/**
 * Sync selected shipping method automatically during Checkout AJAX review updates
 */
function zorafe_sync_shipping_with_district_ajax( $post_data ) {
    parse_str( (string) $post_data, $parsed );
    $state = isset( $parsed['billing_state'] ) ? sanitize_text_field( $parsed['billing_state'] ) : '';
    if ( '' === $state ) {
        return;
    }
    if ( function_exists( 'WC' ) && WC()->customer ) {
        WC()->customer->set_billing_state( $state );
        WC()->customer->set_shipping_state( $state );
    }
    $info   = zorafe_get_bd_shipping_rates_info();
    $target = zorafe_is_dhaka_state( $state ) ? $info['inside_id'] : $info['outside_id'];
    if ( ! empty( $target ) ) {
        $_POST['shipping_method'] = array( 0 => $target );
        if ( function_exists( 'WC' ) && WC()->session ) {
            WC()->session->set( 'chosen_shipping_methods', array( $target ) );
        }
    }
}
add_action( 'woocommerce_checkout_update_order_review', 'zorafe_sync_shipping_with_district_ajax', 5 );

/**
 * Show ONLY Inside Dhaka OR Outside Dhaka in Shipment options based on selected District
 */
function zorafe_filter_shipping_rates_by_district( $rates, $package ) {
    if ( ! is_array( $rates ) || count( $rates ) <= 1 ) {
        return $rates;
    }

    $state = '';
    if ( ! empty( $_POST['post_data'] ) ) {
        parse_str( (string) wp_unslash( $_POST['post_data'] ), $parsed );
        if ( ! empty( $parsed['billing_state'] ) ) {
            $state = sanitize_text_field( $parsed['billing_state'] );
        }
    }
    if ( '' === $state && ! empty( $_POST['billing_state'] ) ) {
        $state = sanitize_text_field( wp_unslash( $_POST['billing_state'] ) );
    }
    if ( '' === $state && ! empty( $package['destination']['state'] ) ) {
        $state = sanitize_text_field( $package['destination']['state'] );
    }
    if ( '' === $state && function_exists( 'WC' ) && WC()->customer ) {
        $state = (string) WC()->customer->get_billing_state();
    }

    $is_dhaka = ( '' === $state || zorafe_is_dhaka_state( $state ) );

    foreach ( $rates as $rate_id => $rate ) {
        $label = strtolower( (string) $rate->get_label() );
        if ( $is_dhaka && false !== strpos( $label, 'outside' ) ) {
            unset( $rates[ $rate_id ] );
        } elseif ( ! $is_dhaka && false !== strpos( $label, 'inside' ) ) {
            unset( $rates[ $rate_id ] );
        }
    }

    return $rates;
}
add_filter( 'woocommerce_package_rates', 'zorafe_filter_shipping_rates_by_district', 20, 2 );

/**
 * Set initial checkout shipping method based on customer's default District
 */
function zorafe_sync_initial_checkout_shipping() {
    if ( ! function_exists( 'WC' ) || ! WC()->customer || ! WC()->session ) {
        return;
    }
    $state  = WC()->customer->get_billing_state();
    $info   = zorafe_get_bd_shipping_rates_info();
    $target = ( '' === $state || zorafe_is_dhaka_state( $state ) ) ? $info['inside_id'] : $info['outside_id'];
    if ( ! empty( $target ) ) {
        WC()->session->set( 'chosen_shipping_methods', array( $target ) );
    }
}
add_action( 'woocommerce_checkout_init', 'zorafe_sync_initial_checkout_shipping', 5 );

/**
 * Render live District Delivery Notice banner below Checkout billing form
 */
function zorafe_render_district_shipping_notice() {
    $info        = zorafe_get_bd_shipping_rates_info();
    $inside_cost = esc_attr( $info['inside_cost'] );
    $out_cost    = esc_attr( $info['outside_cost'] );
    $cur_state   = ( function_exists( 'WC' ) && WC()->customer ) ? WC()->customer->get_billing_state() : 'BD-13';
    $is_dhaka    = ( '' === $cur_state || zorafe_is_dhaka_state( $cur_state ) );
    ?>
    <div id="zorafe-district-shipping-notice" class="zorafe-district-notice" data-inside-cost="<?php echo $inside_cost; ?>" data-outside-cost="<?php echo $out_cost; ?>">
        <?php if ( $is_dhaka ) : ?>
            <strong>Inside Dhaka Delivery (Tk <?php echo esc_html( $info['inside_cost'] ); ?>)</strong> &mdash; Auto-selected because your district is <strong>Dhaka</strong>.
        <?php else : ?>
            <strong>Outside Dhaka Delivery (Tk <?php echo esc_html( $info['outside_cost'] ); ?>)</strong> &mdash; Auto-selected for <strong><?php echo esc_html( $cur_state ); ?></strong> district.
        <?php endif; ?>
    </div>
    <?php
}
add_action( 'woocommerce_after_checkout_billing_form', 'zorafe_render_district_shipping_notice' );

/**
 * Watch #billing_state (District Select2 / native select) on Checkout and auto-update shipping + notice
 */
function zorafe_checkout_district_watcher_script() {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) {
        return;
    }
    ?>
    <script>
    (function ($) {
        if (!$) return;
        function syncDistrictNoticeAndRate(triggerUpdate) {
            var $state = $('#billing_state');
            var $notice = $('#zorafe-district-shipping-notice');
            if (!$state.length || !$notice.length) return;

            var val = ($state.val() || '').toString().trim();
            var label = $state.find('option:selected').text().trim() || val || 'Selected';
            var isDhaka = (val === 'BD-13' || val.toUpperCase() === 'DHAKA' || label.toUpperCase() === 'DHAKA');
            var insideCost = $notice.attr('data-inside-cost') || '70';
            var outsideCost = $notice.attr('data-outside-cost') || '130';

            if (!val) {
                $notice.html('Select your <strong>District</strong> above to auto-calculate delivery fee (Inside Dhaka Tk ' + insideCost + ' / Outside Dhaka Tk ' + outsideCost + ').');
            } else if (isDhaka) {
                $notice.html('<strong>Inside Dhaka Delivery (Tk ' + insideCost + ')</strong> &mdash; Auto-selected because your district is <strong>' + $('<div>').text(label).html() + '</strong>.');
            } else {
                $notice.html('<strong>Outside Dhaka Delivery (Tk ' + outsideCost + ')</strong> &mdash; Auto-selected for <strong>' + $('<div>').text(label).html() + '</strong> district.');
            }

            // Match and select the corresponding shipping radio button
            var targetKey = isDhaka ? 'inside' : 'outside';
            var matched = false;
            $('#shipping_method input[type="radio"]').each(function () {
                var txt = $(this).closest('li').text().toLowerCase();
                if (txt.indexOf(targetKey) !== -1) {
                    if (!$(this).is(':checked')) {
                        $(this).prop('checked', true);
                    }
                    matched = true;
                }
            });

            if (triggerUpdate) {
                $(document.body).trigger('update_checkout');
            }
        }

        $(document.body).on('change', '#billing_state', function () {
            syncDistrictNoticeAndRate(true);
        });

        $(document.body).on('updated_checkout', function () {
            syncDistrictNoticeAndRate(false);
        });

        $(function () {
            syncDistrictNoticeAndRate(false);
        });
    })(window.jQuery);
    </script>
    <?php
}
add_action( 'wp_footer', 'zorafe_checkout_district_watcher_script', 50 );

