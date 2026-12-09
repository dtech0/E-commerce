<?php
/**
 * Zorafe Simplified My Account Dashboard (Clean Orders View)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$user_id         = get_current_user_id();
$customer_orders = wc_get_orders( array(
    'customer' => $user_id,
    'limit'    => 25,
    'orderby'  => 'date',
    'order'    => 'DESC',
) );
?>

<div class="zorafe-acc-dashboard">
    <div class="zorafe-acc-recent">
        <div class="zorafe-acc-section-head">
            <h3>My Orders</h3>
            <span class="zorafe-acc-order-count">
                <?php echo esc_html( (string) count( $customer_orders ) ); ?> <?php echo 1 === count( $customer_orders ) ? 'order' : 'orders'; ?>
            </span>
        </div>

        <?php if ( ! empty( $customer_orders ) ) : ?>
            <div class="zorafe-acc-table-wrap">
                <table class="zorafe-acc-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $customer_orders as $order ) :
                            $status_slug = $order->get_status();
                            $items       = array_values( $order->get_items() );
                            $first_item  = ! empty( $items ) ? $items[0]->get_name() : 'Order items';
                            $extra_count = max( 0, count( $items ) - 1 );
                            $items_label = $extra_count > 0 ? $first_item . ' +' . $extra_count . ' more' : $first_item;
                            ?>
                            <tr>
                                <td>
                                    <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="zorafe-order-id">
                                        #<?php echo esc_html( $order->get_order_number() ); ?>
                                    </a>
                                </td>
                                <td><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></td>
                                <td style="max-width:210px;">
                                    <span style="display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?php echo esc_html( $items_label ); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="zorafe-status-badge status-<?php echo esc_attr( $status_slug ); ?>">
                                        <?php echo esc_html( wc_get_order_status_name( $status_slug ) ); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></td>
                                <td style="text-align:right;">
                                    <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="zorafe-order-view-btn">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="zorafe-acc-empty">
                <p>You haven&apos;t placed any orders yet.</p>
                <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="zorafe-acc-shop-btn">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );
