<?php
/**
 * Template Name: Zorafe Wishlist
 * Displays products saved in the visitor's wishlist (cookie / user meta).
 */

defined( 'ABSPATH' ) || exit;
get_header();

$shop_url      = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$wish_ids      = function_exists( 'zorafe_get_wishlist_ids' ) ? zorafe_get_wishlist_ids() : array();
$wish_products = array();

if ( function_exists( 'wc_get_product' ) && ! empty( $wish_ids ) ) {
    foreach ( $wish_ids as $wid ) {
        $prod = wc_get_product( $wid );
        if ( $prod && 'publish' === $prod->get_status() ) {
            $wish_products[] = $prod;
        }
    }
}
?>

<div class="bg-white text-black min-h-[75vh]">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 border-b border-neutral-200 pb-6 sm:flex-row sm:items-end">
            <div>
                <p class="text-[10px] font-semibold tracking-[0.22em] text-neutral-500 uppercase">Saved Picks</p>
                <h1 class="font-display mt-1 text-3xl font-semibold sm:text-4xl">MY WISHLIST</h1>
                <p class="mt-1 text-xs text-neutral-500">
                    <span id="zorafe-wishlist-page-count"><?php echo esc_html( count( $wish_products ) ); ?></span> saved item(s)
                </p>
            </div>
            <a href="<?php echo esc_url( $shop_url ); ?>" class="text-xs font-semibold tracking-wider text-black uppercase underline underline-offset-4 hover:text-neutral-600">
                Continue Shopping &rarr;
            </a>
        </div>

        <div id="zorafe-wishlist-grid" class="<?php echo empty( $wish_products ) ? 'hidden' : ''; ?> mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
            <?php foreach ( $wish_products as $wp ) : ?>
                <div data-wishlist-card="<?php echo esc_attr( $wp->get_id() ); ?>">
                    <?php
                    set_query_var( 'zorafe_product', $wp );
                    get_template_part( 'woocommerce/content-product' );
                    ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="zorafe-wishlist-empty" class="<?php echo empty( $wish_products ) ? '' : 'hidden'; ?> mt-8 rounded-md bg-[#f7f7f7] p-12 text-center">
            <p class="font-display text-2xl font-medium text-neutral-900">Your wishlist is empty.</p>
            <p class="mt-2 text-xs text-neutral-500">Tap the heart icon on any sneaker or accessory to save it here for later.</p>
            <a href="<?php echo esc_url( $shop_url ); ?>" class="mt-6 inline-block bg-black px-8 py-3 text-xs font-semibold tracking-[0.18em] text-white uppercase transition hover:bg-neutral-800">
                EXPLORE SNEAKERS
            </a>
        </div>
    </div>
</div>

<?php get_footer(); ?>

