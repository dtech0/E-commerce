<?php
/**
 * Shopify / Splayd-Style One-Page Checkout Template
 *
 * @package Zorafe
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
    echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
    return;
}

$cart_total_html = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_total() : '';
?>

<form name="checkout" method="post" class="checkout woocommerce-checkout zorafe-sp-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'woocommerce' ); ?>">

    <?php if ( $checkout->get_checkout_fields() ) : ?>
        <div class="zorafe-sp-grid">
            <!-- Mobile Collapsible Order Summary Bar (Matches Shopify Mobile Checkout) -->
            <div class="zorafe-sp-mobile-bar">
                <button type="button" id="zorafe-sp-mobile-toggle" class="zorafe-sp-mobile-toggle" aria-expanded="false">
                    <span class="zorafe-sp-mobile-left">
                        <span>Order summary</span>
                        <svg class="zorafe-sp-mobile-chev" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </span>
                    <strong id="zorafe-sp-mobile-total"><?php echo wp_kses_post( $cart_total_html ); ?></strong>
                </button>
            </div>

            <!-- RIGHT COLUMN ON DESKTOP: Sticky Grey Order Summary (Shopify Style) -->
            <div id="order_review" class="woocommerce-checkout-review-order zorafe-sp-right">
                <div id="zorafe-sp-summary-body" class="zorafe-sp-summary-body">
                    <h3 class="zorafe-sp-summary-title">Order summary</h3>

                    <?php echo zorafe_render_shopify_summary_items(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                    <?php zorafe_checkout_your_order_coupon_ui(); ?>

                    <?php woocommerce_order_review(); ?>
                </div>
            </div>

            <!-- LEFT COLUMN ON DESKTOP: Contact, Delivery, Shipping Method & Payment -->
            <div class="zorafe-sp-left">
                <?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

                <div id="customer_details" class="zorafe-sp-customer-col">
                    <div class="zorafe-sp-section">
                        <div class="zorafe-sp-head-row">
                            <h3 class="zorafe-sp-heading">Contact &amp; Delivery</h3>
                            <?php if ( ! is_user_logged_in() && function_exists( 'wc_get_page_permalink' ) ) : ?>
                                <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="zorafe-sp-login-link">Log in</a>
                            <?php endif; ?>
                        </div>
                        <?php do_action( 'woocommerce_checkout_billing' ); ?>
                    </div>

                    <div class="zorafe-sp-section">
                        <?php do_action( 'woocommerce_checkout_shipping' ); ?>
                    </div>
                </div>

                <?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

                <?php if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping() ) : ?>
                    <div class="zorafe-sp-section zorafe-sp-ship-section">
                        <h3 class="zorafe-sp-heading">Shipping method</h3>
                        <?php echo zorafe_render_shopify_shipping_methods(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                <?php endif; ?>

                <div class="zorafe-sp-section zorafe-sp-pay-section">
                    <?php woocommerce_checkout_payment(); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>

