<?php
/**
 * Shopify / Splayd-Style Order Summary Totals Table (Right Column)
 *
 * @package Zorafe
 */

defined( 'ABSPATH' ) || exit;

$item_count = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
$ship_total = function_exists( 'WC' ) && WC()->cart ? (float) WC()->cart->get_shipping_total() : 0;

$chosen_ship_label = '';
if ( function_exists( 'WC' ) && WC()->shipping() ) {
    $packages = WC()->shipping()->get_packages();
    foreach ( $packages as $i => $pkg ) {
        $chosen = isset( WC()->session->chosen_shipping_methods[ $i ] ) ? WC()->session->chosen_shipping_methods[ $i ] : '';
        if ( $chosen && isset( $pkg['rates'][ $chosen ] ) ) {
            $chosen_ship_label = $pkg['rates'][ $chosen ]->get_label();
            break;
        }
    }
}
?>
<table class="shop_table woocommerce-checkout-review-order-table zorafe-sp-totals-table">
    <tbody>
        <tr class="cart-subtotal">
            <th>
                Subtotal
                <?php if ( $item_count > 0 ) : ?>
                    <span class="zorafe-sp-sub-count">&middot; <?php echo esc_html( $item_count ); ?> <?php echo 1 === $item_count ? 'item' : 'items'; ?></span>
                <?php endif; ?>
            </th>
            <td><?php wc_cart_totals_subtotal_html(); ?></td>
        </tr>

        <?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
            <tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
                <th><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
                <td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
            </tr>
        <?php endforeach; ?>

        <?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
            <tr class="zorafe-sp-shipping-summary-row">
                <th>
                    Shipping
                    <?php if ( '' !== $chosen_ship_label ) : ?>
                        <span class="zorafe-sp-ship-tag">(<?php echo esc_html( $chosen_ship_label ); ?>)</span>
                    <?php endif; ?>
                </th>
                <td><?php echo $ship_total > 0 ? wp_kses_post( wc_price( $ship_total ) ) : 'Free'; ?></td>
            </tr>
        <?php endif; ?>

        <?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
            <tr class="fee">
                <th><?php echo esc_html( $fee->name ); ?></th>
                <td><?php wc_cart_totals_fee_html( $fee ); ?></td>
            </tr>
        <?php endforeach; ?>

        <?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
            <?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
                <?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : ?>
                    <tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
                        <th><?php echo esc_html( $tax->label ); ?></th>
                        <td><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr class="tax-total">
                    <th><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></th>
                    <td><?php wc_cart_totals_taxes_total_html(); ?></td>
                </tr>
            <?php endif; ?>
        <?php endif; ?>

        <?php do_action( 'woocommerce_review_order_before_order_total' ); ?>

        <tr class="order-total">
            <th>Total</th>
            <td>
                <span class="zorafe-sp-bdt">BDT</span>
                <?php wc_cart_totals_order_total_html(); ?>
            </td>
        </tr>

        <?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
    </tbody>
</table>

