<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $product;
$item = get_query_var( 'zorafe_product', $product );
if ( ! $item || ! is_a( $item, 'WC_Product' ) ) {
    return;
}

$main_img     = wp_get_attachment_image_url( $item->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
$gallery_ids  = $item->get_gallery_image_ids();
$second_img   = ! empty( $gallery_ids ) ? wp_get_attachment_image_url( $gallery_ids[0], 'woocommerce_thumbnail' ) : '';
$in_stock      = $item->is_in_stock();
$manages_stock = $item->managing_stock();
$stock_qty     = $manages_stock ? (int) $item->get_stock_quantity() : 99;

if ( $item->is_type( 'variable' ) && ! $manages_stock ) {
    $var_total   = 0;
    $any_managed = false;
    foreach ( $item->get_children() as $child_id ) {
        $var = wc_get_product( $child_id );
        if ( $var && $var->managing_stock() ) {
            $any_managed = true;
            $var_total  += max( 0, (int) $var->get_stock_quantity() );
        }
    }
    if ( $any_managed ) {
        $manages_stock = true;
        $stock_qty     = $var_total;
    }
}

$is_new       = zorafe_is_product_new( $item );
$is_limited   = $in_stock && $manages_stock && $stock_qty > 0 && $stock_qty <= 3;
$is_best      = $item->get_total_sales() > 0 || $item->is_featured();
$in_wishlist  = function_exists( 'zorafe_get_wishlist_ids' ) && in_array( (int) $item->get_id(), zorafe_get_wishlist_ids(), true );
?>
<div class="group relative flex flex-col bg-white" data-product-card data-is-new="<?php echo $is_new ? '1' : '0'; ?>" data-is-best="<?php echo $is_best ? '1' : '0'; ?>">
    <div class="relative aspect-[4/5] w-full overflow-hidden rounded-md bg-[#f5f5f5]">
        <button type="button" data-zorafe-wishlist-btn="<?php echo esc_attr( $item->get_id() ); ?>" aria-label="Toggle Wishlist" class="zorafe-wish-card-btn <?php echo $in_wishlist ? 'is-wishlisted' : ''; ?>">
            <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
            </svg>
        </button>
        <a href="<?php echo esc_url( $item->get_permalink() ); ?>" class="zorafe-card-media-link block h-full w-full">
            <img
                src="<?php echo esc_url( $main_img ); ?>"
                alt="<?php echo esc_attr( $item->get_name() ); ?>"
                loading="lazy"
                class="zorafe-card-img-main h-full w-full object-cover object-center transition-transform duration-500 <?php echo $second_img ? 'has-alt' : ''; ?>"
            />
            <?php if ( $second_img ) : ?>
                <img
                    src="<?php echo esc_url( $second_img ); ?>"
                    alt="<?php echo esc_attr( $item->get_name() ); ?>"
                    loading="lazy"
                    class="zorafe-card-img-alt absolute inset-0 h-full w-full object-cover object-center"
                />
            <?php endif; ?>
        </a>

        <!-- Top-Right Badges -->
        <div class="pointer-events-none absolute top-2.5 right-2.5 flex flex-col items-end gap-1">
            <?php if ( $is_new && $in_stock ) : ?>
                <span class="rounded-[2px] bg-[#e60000] px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-white uppercase">NEW</span>
            <?php endif; ?>
            <?php if ( $is_limited ) : ?>
                <span class="rounded-[2px] bg-black px-2 py-0.5 text-[9px] font-semibold tracking-wider text-white uppercase">STOCK LIMITED</span>
            <?php endif; ?>
            <?php if ( ! $in_stock ) : ?>
                <span class="rounded-[2px] bg-neutral-800 px-2.5 py-0.5 text-[10px] font-semibold tracking-wider text-white">Sold out</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="pt-3">
        <a href="<?php echo esc_url( $item->get_permalink() ); ?>" class="block text-[13px] font-semibold leading-snug text-neutral-900 line-clamp-2 hover:underline">
            <?php echo esc_html( $item->get_name() ); ?>
        </a>
        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-[13px] font-normal text-neutral-600">
                <?php echo esc_html( zorafe_format_price( $item->get_price() ) ); ?>
            </span>
            <?php if ( $item->is_on_sale() && $item->get_regular_price() ) : ?>
                <span class="text-[11px] text-neutral-400 line-through">
                    <?php echo esc_html( zorafe_format_price( $item->get_regular_price() ) ); ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>

