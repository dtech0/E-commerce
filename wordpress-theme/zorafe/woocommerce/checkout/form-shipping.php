<?php
/**
 * Checkout shipping information form (Same as Billing Address vs Add Different Address)
 *
 * @package Zorafe
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="woocommerce-shipping-fields">
    <?php if ( true === WC()->cart->needs_shipping_address() ) :
        $ship_different = (bool) apply_filters( 'woocommerce_ship_to_different_address_checked', 'shipping' === get_option( 'woocommerce_ship_to_destination' ) ? 1 : 0 );
        ?>
        <div class="zorafe-ship-choice-wrap">
            <h3><?php esc_html_e( 'Shipping Address', 'woocommerce' ); ?></h3>

            <!-- Hidden native WooCommerce trigger kept for full checkout compatibility -->
            <div id="ship-to-different-address" style="display:none;">
                <label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
                    <input
                        id="ship-to-different-address-checkbox"
                        class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox"
                        <?php checked( $ship_different, true ); ?>
                        type="checkbox"
                        name="ship_to_different_address"
                        value="1"
                    />
                    <span><?php esc_html_e( 'Ship to a different address?', 'woocommerce' ); ?></span>
                </label>
            </div>

            <div class="zorafe-ship-mode-grid" role="radiogroup" aria-label="Shipping address option">
                <label class="zorafe-ship-mode-card <?php echo ! $ship_different ? 'is-active' : ''; ?>" data-zorafe-ship-card="same">
                    <input
                        type="radio"
                        name="zorafe_ship_mode"
                        value="same"
                        <?php checked( ! $ship_different, true ); ?>
                        data-zorafe-ship-mode="same"
                    />
                    <span class="zorafe-ship-mode-body">
                        <strong class="zorafe-ship-mode-title">Same as Billing Address</strong>
                        <span class="zorafe-ship-mode-sub">Deliver to the billing address entered above</span>
                    </span>
                </label>

                <label class="zorafe-ship-mode-card <?php echo $ship_different ? 'is-active' : ''; ?>" data-zorafe-ship-card="different">
                    <input
                        type="radio"
                        name="zorafe_ship_mode"
                        value="different"
                        <?php checked( $ship_different, true ); ?>
                        data-zorafe-ship-mode="different"
                    />
                    <span class="zorafe-ship-mode-body">
                        <strong class="zorafe-ship-mode-title">Add Different Address</strong>
                        <span class="zorafe-ship-mode-sub">Deliver to another person or address</span>
                    </span>
                </label>
            </div>
        </div>

        <div class="shipping_address" style="<?php echo $ship_different ? '' : 'display:none;'; ?>">
            <?php do_action( 'woocommerce_before_checkout_shipping_form', $checkout ); ?>

            <div class="woocommerce-shipping-fields__field-wrapper">
                <?php
                $fields = $checkout->get_checkout_fields( 'shipping' );
                foreach ( $fields as $key => $field ) {
                    woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
                }
                ?>
            </div>

            <?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var radios = document.querySelectorAll('[data-zorafe-ship-mode]');
    var cb = document.getElementById('ship-to-different-address-checkbox');
    var shipBox = document.querySelector('.woocommerce-shipping-fields .shipping_address');
    if (!radios.length || !cb) return;

    function syncShippingMode(mode) {
        var isDiff = (mode === 'different');
        cb.checked = isDiff;
        document.querySelectorAll('.zorafe-ship-mode-card').forEach(function (card) {
            card.classList.toggle('is-active', card.getAttribute('data-zorafe-ship-card') === mode);
        });
        if (shipBox) {
            shipBox.style.display = isDiff ? 'block' : 'none';
        }
        if (window.jQuery) {
            window.jQuery(cb).trigger('change');
            window.jQuery(document.body).trigger('update_checkout');
        } else {
            cb.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (radio.checked) {
                syncShippingMode(radio.getAttribute('data-zorafe-ship-mode'));
            }
        });
    });

    // Enforce initial visibility cleanly in case WooCommerce JS ran earlier
    syncShippingMode(cb.checked ? 'different' : 'same');
})();
</script>

