<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$has_wc     = function_exists( 'WC' ) && WC()->cart;
$cart_items = $has_wc ? WC()->cart->get_cart() : array();
$cart_count = function_exists( 'zorafe_get_cart_distinct_count' ) ? zorafe_get_cart_distinct_count() : 0;
$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

$unselected_keys = function_exists( 'zorafe_get_unselected_cart_keys' ) ? zorafe_get_unselected_cart_keys() : array();
$buy_now_key     = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( 'zorafe_buy_now_temp_key', '' ) : '';

$visible_items     = array();
$selected_rows     = 0;
$selected_subtotal = 0.0;

foreach ( $cart_items as $cart_item_key => $cart_item ) {
    if ( '' !== $buy_now_key && (string) $cart_item_key === $buy_now_key ) {
        continue;
    }
    $_product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
    if ( ! $_product || ! $_product->exists() ) {
        continue;
    }
    $qty        = (int) $cart_item['quantity'];
    $unit_price = (float) $_product->get_price();
    $line_total = $unit_price * $qty;
    $is_sel     = ! in_array( (string) $cart_item_key, $unselected_keys, true );
    $size_label = '';
    if ( ! empty( $cart_item['zorafe_selected_size'] ) ) {
        $size_label = sanitize_text_field( (string) $cart_item['zorafe_selected_size'] );
    } elseif ( ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
        $size_label = implode( ' / ', array_map( 'strtoupper', array_filter( array_map( 'strval', $cart_item['variation'] ) ) ) );
    }

    if ( $is_sel ) {
        $selected_rows++;
        $selected_subtotal += $line_total;
    }

    $visible_items[] = array(
        'key'        => (string) $cart_item_key,
        'product'    => $_product,
        'qty'        => $qty,
        'unit_price' => $unit_price,
        'line_total' => $line_total,
        'selected'   => $is_sel,
        'size_label' => $size_label,
    );
}

if ( '' !== $buy_now_key && function_exists( 'WC' ) && WC()->session ) {
    $stashed_items = WC()->session->get( 'zorafe_stashed_unselected_items', array() );
    if ( is_array( $stashed_items ) && ! empty( $stashed_items ) ) {
        foreach ( $stashed_items as $s_idx => $s_item ) {
            $s_pid    = isset( $s_item['product_id'] ) ? absint( $s_item['product_id'] ) : 0;
            $s_vid    = isset( $s_item['variation_id'] ) ? absint( $s_item['variation_id'] ) : 0;
            $_product = function_exists( 'wc_get_product' ) ? wc_get_product( $s_vid ? $s_vid : $s_pid ) : null;
            if ( ! $_product || ! $_product->exists() ) {
                continue;
            }
            $qty        = isset( $s_item['quantity'] ) ? max( 1, absint( $s_item['quantity'] ) ) : 1;
            $unit_price = (float) $_product->get_price();
            $line_total = $unit_price * $qty;
            $stash_key  = 'stash_' . (int) $s_idx;
            $is_sel     = ! in_array( $stash_key, $unselected_keys, true );
            $size_label = '';
            if ( ! empty( $s_item['zorafe_selected_size'] ) ) {
                $size_label = sanitize_text_field( (string) $s_item['zorafe_selected_size'] );
            } elseif ( ! empty( $s_item['variation'] ) && is_array( $s_item['variation'] ) ) {
                $size_label = implode( ' / ', array_map( 'strtoupper', array_filter( array_map( 'strval', $s_item['variation'] ) ) ) );
            }

            if ( $is_sel ) {
                $selected_rows++;
                $selected_subtotal += $line_total;
            }

            $visible_items[] = array(
                'key'        => $stash_key,
                'product'    => $_product,
                'qty'        => $qty,
                'unit_price' => $unit_price,
                'line_total' => $line_total,
                'selected'   => $is_sel,
                'size_label' => $size_label,
            );
        }
    }
}

$total_rows   = count( $visible_items );
$all_selected = ( $total_rows > 0 && $selected_rows === $total_rows );
?>
<!-- Header -->
<div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
    <h2 class="text-xs font-bold tracking-[0.18em] uppercase">
        SHOPPING CART <?php echo $cart_count > 0 ? '(' . esc_html( $cart_count ) . ')' : ''; ?>
    </h2>
    <button type="button" data-zorafe-close-cart aria-label="Close cart" class="p-1 text-neutral-500 transition hover:text-black">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
        </svg>
    </button>
</div>

<?php if ( $total_rows > 0 ) : ?>
    <!-- Select All Bar -->
    <div class="zorafe-cart-select-bar">
        <label class="zorafe-cart-select-all-label">
            <input type="checkbox" id="zorafe-cart-select-all" class="zorafe-cart-checkbox" data-zorafe-select-all <?php checked( $all_selected ); ?> />
            <span>Select All</span>
        </label>
        <span id="zorafe-cart-selected-summary" class="zorafe-cart-selected-count">
            <?php echo esc_html( $selected_rows ); ?> of <?php echo esc_html( $total_rows ); ?> selected
        </span>
    </div>
<?php endif; ?>

<!-- Body -->
<div class="flex-1 overflow-y-auto px-5 py-4 space-y-5">
    <div id="zorafe-drawer-notice" class="hidden border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800"></div>

    <?php if ( 0 === $total_rows ) : ?>
        <div class="flex h-64 flex-col items-center justify-center text-center">
            <p class="text-sm font-medium text-neutral-700">Your shopping cart is empty.</p>
            <a href="<?php echo esc_url( $shop_url ); ?>" class="mt-4 bg-black px-6 py-2.5 text-[11px] font-semibold tracking-widest text-white uppercase">
                Explore Sneakers
            </a>
        </div>
    <?php else : ?>
        <div class="divide-y divide-neutral-100">
            <?php foreach ( $visible_items as $row ) :
                $cart_item_key = $row['key'];
                $_product      = $row['product'];
                $qty           = $row['qty'];
                $max_qty       = $_product->managing_stock() ? max( 0, (int) $_product->get_stock_quantity() ) : 99;
                $img_url       = wp_get_attachment_image_url( $_product->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
                ?>
                <div class="zorafe-cart-row <?php echo $row['selected'] ? '' : 'is-unselected'; ?>" data-zorafe-cart-row data-key="<?php echo esc_attr( $cart_item_key ); ?>" data-line-total="<?php echo esc_attr( number_format( $row['line_total'], 2, '.', '' ) ); ?>">
                    <input type="checkbox" class="zorafe-cart-checkbox" data-zorafe-item-check data-key="<?php echo esc_attr( $cart_item_key ); ?>" aria-label="Select <?php echo esc_attr( $_product->get_name() ); ?>" <?php checked( $row['selected'] ); ?> />

                    <a href="<?php echo esc_url( $_product->get_permalink() ); ?>" class="h-24 w-20 shrink-0 overflow-hidden bg-[#f5f5f5]">
                        <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $_product->get_name() ); ?>" class="h-full w-full object-cover" />
                    </a>

                    <div class="flex flex-1 flex-col justify-between min-w-0">
                        <div>
                            <a href="<?php echo esc_url( $_product->get_permalink() ); ?>" class="block truncate text-xs font-semibold text-black hover:underline">
                                <?php echo esc_html( $_product->get_name() ); ?>
                            </a>
                            <?php if ( ! empty( $row['size_label'] ) ) : ?>
                                <p class="mt-0.5 text-[11px] font-medium text-neutral-500">Size: <?php echo esc_html( $row['size_label'] ); ?></p>
                            <?php endif; ?>
                            <p class="mt-1 text-xs font-medium text-neutral-800">
                                <?php echo esc_html( zorafe_format_price( $row['unit_price'] ) ); ?>
                            </p>
                            <?php if ( $_product->managing_stock() && $qty >= $max_qty ) : ?>
                                <p class="mt-1 text-[10px] font-medium text-amber-700">Max stock (<?php echo esc_html( $max_qty ); ?>) in bag</p>
                            <?php endif; ?>
                        </div>

                        <div class="mt-2.5 flex items-center gap-3">
                            <div class="inline-flex h-8 items-center border border-neutral-300">
                                <button type="button" data-zorafe-qty-btn data-key="<?php echo esc_attr( $cart_item_key ); ?>" data-qty="<?php echo esc_attr( $qty - 1 ); ?>" class="px-2.5 py-1 hover:bg-neutral-100">-</button>
                                <span class="w-7 text-center text-xs font-medium"><?php echo esc_html( $qty ); ?></span>
                                <button type="button" <?php disabled( $qty >= $max_qty ); ?> data-zorafe-qty-btn data-key="<?php echo esc_attr( $cart_item_key ); ?>" data-qty="<?php echo esc_attr( $qty + 1 ); ?>" class="px-2.5 py-1 hover:bg-neutral-100 disabled:opacity-30">+</button>
                            </div>
                            <button type="button" data-zorafe-qty-btn data-key="<?php echo esc_attr( $cart_item_key ); ?>" data-qty="0" aria-label="Remove item" class="p-1 text-neutral-400 hover:text-black">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <polyline points="3 6 5 6 21 6" />
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ( $total_rows > 0 && $has_wc ) : ?>
    <div class="border-t border-neutral-200 bg-white px-5 py-4 space-y-3">
        <div class="flex items-center justify-between text-sm font-bold">
            <span>SubTotal:</span>
            <span id="zorafe-drawer-subtotal"><?php echo esc_html( zorafe_format_price( $selected_subtotal ) ); ?> BDT</span>
        </div>
        <button type="button" id="zorafe-drawer-checkout-btn" data-zorafe-drawer-checkout <?php disabled( 0 === $selected_rows ); ?> class="zorafe-drawer-checkout-btn">
            <?php echo $selected_rows > 0 ? 'CHECK OUT (' . esc_html( $selected_rows ) . ')' : 'SELECT ITEMS TO CHECK OUT'; ?>
        </button>
    </div>
<?php endif; ?>
