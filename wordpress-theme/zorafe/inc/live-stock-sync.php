<?php
/**
 * Zorafe Real-Time Live Stock Sync (Product Page, Cart Drawer, Cart & Checkout)
 * - Polls live DB stock without stale cache
 * - Triggers monochrome alert popup BEFORE removing 0-stock items
 * - Removes item(s) only after customer clicks "OK"
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Helper: Read fresh stock info from MySQL directly (bypassing object/transient cache)
 */
function zorafe_get_fresh_stock_info( $product_id, $variation_id = 0 ) {
    $target_id = $variation_id ? $variation_id : $product_id;
    wp_cache_delete( $target_id, 'post_meta' );
    clean_post_cache( $target_id );
    if ( $variation_id ) {
        wp_cache_delete( $product_id, 'post_meta' );
        clean_post_cache( $product_id );
    }
    wc_delete_product_transients( $product_id );

    $fresh = wc_get_product( $target_id );
    if ( ! $fresh || ! $fresh->exists() || 'publish' !== get_post_status( $product_id ) ) {
        return array(
            'available' => false,
            'qty'       => 0,
            'manages'   => true,
            'name'      => $fresh ? $fresh->get_name() : 'Selected item',
        );
    }

    $manages  = (bool) $fresh->managing_stock();
    $qty      = $manages ? max( 0, (int) $fresh->get_stock_quantity() ) : ( $fresh->is_in_stock() ? 15 : 0 );
    $in_stock = $fresh->is_in_stock() && ( ! $manages || $qty > 0 );

    return array(
        'available' => $in_stock,
        'qty'       => $qty,
        'manages'   => $manages,
        'name'      => $fresh->get_name(),
    );
}

/**
 * Helper: Return list of depleted (0-stock) items currently sitting in WC()->cart
 */
function zorafe_get_cart_depleted_items() {
    $depleted = array();
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return $depleted;
    }
    foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
        $prod_id = (int) $cart_item['product_id'];
        $var_id  = ! empty( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;
        $info    = zorafe_get_fresh_stock_info( $prod_id, $var_id );
        if ( ! $info['available'] ) {
            $depleted[] = array(
                'key'  => $cart_item_key,
                'name' => $info['name'],
            );
        }
    }
    return $depleted;
}

/**
 * Convert Gutenberg Block Cart page to Classic [woocommerce_cart] once so styling & hooks match cleanly
 */
function zorafe_ensure_classic_cart_page() {
    if ( get_option( 'zorafe_classic_cart_ready_v1' ) || ! function_exists( 'wc_get_page_id' ) ) {
        return;
    }
    $cart_id = wc_get_page_id( 'cart' );
    if ( $cart_id > 0 ) {
        $post = get_post( $cart_id );
        if ( $post && false !== strpos( $post->post_content, 'wp:woocommerce/cart' ) ) {
            wp_update_post( array(
                'ID'           => $cart_id,
                'post_content' => '[woocommerce_cart]',
            ) );
        }
    }
    update_option( 'zorafe_classic_cart_ready_v1', '1' );
}
add_action( 'init', 'zorafe_ensure_classic_cart_page', 27 );

/**
 * Intercept default WooCommerce "Please fix the following error..." block notice on Cart/Checkout load
 * so our monochrome OK-popup handles 0-stock item removal cleanly instead.
 * (Actual order submission via wc-ajax=checkout still enforces strict stock validation.)
 */
function zorafe_defer_stock_notice_to_modal() {
    if ( wp_doing_ajax() || ! empty( $_POST['woocommerce-process-checkout-nonce'] ) ) {
        return;
    }
    if ( ! function_exists( 'wc_clear_notices' ) ) {
        return;
    }
    if ( ! empty( zorafe_get_cart_depleted_items() ) ) {
        wc_clear_notices();
    }
}
add_action( 'woocommerce_check_cart_items', 'zorafe_defer_stock_notice_to_modal', 99 );

/**
 * AJAX 1: Check live stock for Cart items & optional Single Product Page
 */
function zorafe_ajax_check_live_stock() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );

    if ( function_exists( 'wc_load_cart' ) && ( ! function_exists( 'WC' ) || is_null( WC()->cart ) ) ) {
        wc_load_cart();
    }

    $pdp_id       = isset( $_POST['pdp_product_id'] ) ? absint( $_POST['pdp_product_id'] ) : 0;
    $is_checkout  = ! empty( $_POST['is_checkout'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['is_checkout'] ) );
    $depleted     = array();
    $qty_adjusted = false;

    if ( ! $is_checkout && function_exists( 'zorafe_restore_stashed_unselected_items' ) ) {
        if ( zorafe_restore_stashed_unselected_items() ) {
            $qty_adjusted = true;
        }
    }

    if ( function_exists( 'WC' ) && WC()->cart ) {
        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $prod_id = (int) $cart_item['product_id'];
            $var_id  = ! empty( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;
            $info    = zorafe_get_fresh_stock_info( $prod_id, $var_id );

            if ( ! $info['available'] ) {
                // Do NOT remove silently yet — send back so popup alerts the user first
                $depleted[] = array(
                    'key'  => $cart_item_key,
                    'name' => $info['name'],
                );
            } elseif ( $info['manages'] && (int) $cart_item['quantity'] > $info['qty'] ) {
                WC()->cart->set_quantity( $cart_item_key, $info['qty'], true );
                $qty_adjusted = true;
            }
        }
        if ( $qty_adjusted ) {
            WC()->cart->calculate_totals();
        }
    }

    // Optional live stock snapshot for Single Product Page
    $pdp_stock = null;
    if ( $pdp_id > 0 && function_exists( 'wc_get_product' ) ) {
        clean_post_cache( $pdp_id );
        wc_delete_product_transients( $pdp_id );
        $pdp_obj = wc_get_product( $pdp_id );
        if ( $pdp_obj ) {
            if ( $pdp_obj->is_type( 'variable' ) ) {
                $vars = array();
                foreach ( $pdp_obj->get_children() as $cid ) {
                    $cinfo = zorafe_get_fresh_stock_info( $pdp_id, $cid );
                    $vars[ $cid ] = array(
                        'inStock' => $cinfo['available'],
                        'qty'     => $cinfo['qty'],
                    );
                }
                $pdp_stock = array(
                    'type'       => 'variable',
                    'variations' => $vars,
                );
            } else {
                $sinfo = zorafe_get_fresh_stock_info( $pdp_id, 0 );
                $pdp_stock = array(
                    'type'   => 'simple',
                    'simple' => array(
                        'inStock' => $sinfo['available'],
                        'qty'     => $sinfo['qty'],
                    ),
                );
            }
        }
    }

    $cart_count = function_exists( 'zorafe_get_cart_distinct_count' ) ? (int) zorafe_get_cart_distinct_count() : 0;
    $client_count = isset( $_POST['client_cart_count'] ) ? absint( $_POST['client_cart_count'] ) : -1;
    $cart_changed = $qty_adjusted || ( $client_count >= 0 && $client_count !== $cart_count );

    wp_send_json_success( array(
        'depleted'    => $depleted,
        'qtyAdjusted' => $qty_adjusted,
        'cartChanged' => $cart_changed,
        'cartCount'   => $cart_count,
        'drawerHtml'  => ( $cart_changed && function_exists( 'zorafe_render_cart_drawer_inner' ) ) ? zorafe_render_cart_drawer_inner() : '',
        'pdpStock'    => $pdp_stock,
    ) );
}
add_action( 'wp_ajax_zorafe_check_live_stock', 'zorafe_ajax_check_live_stock' );
add_action( 'wp_ajax_nopriv_zorafe_check_live_stock', 'zorafe_ajax_check_live_stock' );

/**
 * AJAX 2: Remove 0-stock / unavailable items ONLY after user clicks "OK" on popup
 */
function zorafe_ajax_confirm_remove_unavailable() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );

    if ( function_exists( 'wc_load_cart' ) && ( ! function_exists( 'WC' ) || is_null( WC()->cart ) ) ) {
        wc_load_cart();
    }

    $keys_raw = isset( $_POST['keys'] ) ? sanitize_text_field( wp_unslash( $_POST['keys'] ) ) : '';
    $keys     = array_filter( array_map( 'trim', explode( ',', $keys_raw ) ) );

    if ( function_exists( 'WC' ) && WC()->cart ) {
        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $prod_id = (int) $cart_item['product_id'];
            $var_id  = ! empty( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;
            $info    = zorafe_get_fresh_stock_info( $prod_id, $var_id );

            if ( ! $info['available'] || ( in_array( $cart_item_key, $keys, true ) && ! $info['available'] ) ) {
                WC()->cart->remove_cart_item( $cart_item_key );
            }
        }
        WC()->cart->calculate_totals();
        WC()->cart->set_session();
        WC()->cart->maybe_set_cart_cookies();
        if ( function_exists( 'wc_clear_notices' ) ) {
            wc_clear_notices();
        }
    }

    wp_send_json_success( array(
        'cartCount'  => function_exists( 'zorafe_get_cart_distinct_count' ) ? zorafe_get_cart_distinct_count() : 0,
        'isEmpty'    => ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->is_empty() : true,
        'drawerHtml' => function_exists( 'zorafe_render_cart_drawer_inner' ) ? zorafe_render_cart_drawer_inner() : '',
        'shopUrl'    => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ),
    ) );
}
add_action( 'wp_ajax_zorafe_confirm_remove_unavailable', 'zorafe_ajax_confirm_remove_unavailable' );
add_action( 'wp_ajax_nopriv_zorafe_confirm_remove_unavailable', 'zorafe_ajax_confirm_remove_unavailable' );

/**
 * Render Monochrome Out-of-Stock Alert Modal in Footer
 */
function zorafe_render_live_stock_modal() {
    if ( is_page_template( 'page-store-admin.php' ) ) {
        return;
    }
    $initial_depleted = zorafe_get_cart_depleted_items();
    ?>
    <div id="zorafe-stock-modal" class="zorafe-stock-modal" role="dialog" aria-modal="true" aria-labelledby="zorafe-stock-modal-title">
        <div class="zorafe-stock-modal-card">
            <span class="zorafe-stock-modal-pill">STOCK ALERT</span>
            <h3 id="zorafe-stock-modal-title" class="zorafe-stock-modal-title">Item No Longer Available</h3>
            <p class="zorafe-stock-modal-desc">
                The following item(s) just went out of stock and are no longer available. Click <strong>OK</strong> to remove them from your bag.
            </p>
            <ul id="zorafe-stock-modal-list" class="zorafe-stock-modal-list"></ul>
            <button type="button" id="zorafe-stock-modal-ok" class="zorafe-stock-modal-ok">OK</button>
        </div>
    </div>
    <script>
        window.zorafeInitialDepleted = <?php echo wp_json_encode( $initial_depleted ); ?>;
    </script>
    <?php
}
add_action( 'wp_footer', 'zorafe_render_live_stock_modal', 5 );


/**
 * Atomic Checkout Stock Reservation (Prevents Race Conditions & Negative Stock)
 * Uses MySQL row-level locking (SELECT ... FOR UPDATE) inside a transaction so
 * concurrent orders for the last remaining unit(s) never oversell or go negative.
 */
function zorafe_atomic_reserve_stock_on_checkout( $order, $data ) {
    global $wpdb;

    if ( ! is_a( $order, 'WC_Order' ) || '1' === $order->get_meta( '_zorafe_atomic_stock_reserved' ) ) {
        return;
    }

    $targets = array();
    foreach ( $order->get_items() as $item ) {
        if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
            continue;
        }
        $prod = $item->get_product();
        if ( ! $prod || ! $prod->managing_stock() || $prod->backorders_allowed() ) {
            continue;
        }
        $target_id = $prod->get_stock_managed_by_id();
        $qty       = max( 1, (int) $item->get_quantity() );
        if ( ! isset( $targets[ $target_id ] ) ) {
            $targets[ $target_id ] = array(
                'qty'     => 0,
                'prod_id' => (int) $item->get_product_id(),
                'name'    => $prod->get_name(),
            );
        }
        $targets[ $target_id ]['qty'] += $qty;
    }

    if ( empty( $targets ) ) {
        return;
    }

    // Lock in deterministic ID order to prevent deadlocks across concurrent checkouts.
    ksort( $targets, SORT_NUMERIC );

    $wpdb->query( 'START TRANSACTION' );
    $updated_ids = array();

    try {
        foreach ( $targets as $target_id => $info ) {
            $row_val = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_stock' LIMIT 1 FOR UPDATE",
                    $target_id
                )
            );
            $current_stock = ( null !== $row_val ) ? (int) floor( floatval( $row_val ) ) : 0;

            if ( $current_stock < $info['qty'] ) {
                $wpdb->query( 'ROLLBACK' );
                throw new Exception(
                    sprintf(
                        'Sorry, "%s" just sold out (only %d left in stock).',
                        esc_html( $info['name'] ),
                        max( 0, $current_stock )
                    )
                );
            }

            $new_stock  = $current_stock - $info['qty'];
            $new_status = $new_stock > 0 ? 'instock' : 'outofstock';

            $wpdb->update(
                $wpdb->postmeta,
                array( 'meta_value' => (string) $new_stock ),
                array( 'post_id' => $target_id, 'meta_key' => '_stock' ),
                array( '%s' ),
                array( '%d', '%s' )
            );
            $wpdb->update(
                $wpdb->postmeta,
                array( 'meta_value' => $new_status ),
                array( 'post_id' => $target_id, 'meta_key' => '_stock_status' ),
                array( '%s' ),
                array( '%d', '%s' )
            );

            $lookup_table = $wpdb->prefix . 'wc_product_meta_lookup';
            if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup_table ) ) === $lookup_table ) {
                $wpdb->update(
                    $lookup_table,
                    array(
                        'stock_quantity' => $new_stock,
                        'stock_status'   => $new_status,
                    ),
                    array( 'product_id' => $target_id ),
                    array( '%d', '%s' ),
                    array( '%d' )
                );
            }

            $updated_ids[] = array( 'target' => $target_id, 'parent' => $info['prod_id'] );
        }

        $wpdb->query( 'COMMIT' );
    } catch ( Exception $e ) {
        $wpdb->query( 'ROLLBACK' );
        throw $e;
    }

    foreach ( $updated_ids as $ids ) {
        wp_cache_delete( $ids['target'], 'post_meta' );
        clean_post_cache( $ids['target'] );
        wc_delete_product_transients( $ids['parent'] );
        if ( $ids['parent'] !== $ids['target'] ) {
            WC_Product_Variable::sync( $ids['parent'] );
        }
    }

    $order->update_meta_data( '_zorafe_atomic_stock_reserved', '1' );
    $order->update_meta_data( '_order_stock_reduced', 'yes' );
}
add_action( 'woocommerce_checkout_create_order', 'zorafe_atomic_reserve_stock_on_checkout', 20, 2 );

/**
 * Prevent WooCommerce from reducing stock a second time when already reserved atomically.
 */
add_filter( 'woocommerce_can_reduce_order_stock', function( $can_reduce, $order ) {
    if ( is_a( $order, 'WC_Order' ) && '1' === $order->get_meta( '_zorafe_atomic_stock_reserved' ) ) {
        return false;
    }
    return $can_reduce;
}, 10, 2 );
