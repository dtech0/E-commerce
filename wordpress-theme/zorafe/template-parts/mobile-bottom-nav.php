<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$cart_count = function_exists( 'zorafe_get_cart_distinct_count' ) ? zorafe_get_cart_distinct_count() : 0;
$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$acct_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$home_href  = function_exists( 'wp_make_link_relative' ) ? ( wp_make_link_relative( home_url( '/' ) ) ?: '/' ) : '/';

$is_home = is_front_page() || is_home();
$is_shop = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
$is_acct = function_exists( 'is_account_page' ) && is_account_page();
?>
<nav aria-label="Mobile bottom navigation" class="fixed bottom-0 left-0 right-0 z-40 border-t border-neutral-800 bg-black text-white md:hidden">
    <div class="zorafe-mobile-bottom-grid">
        <a href="<?php echo esc_url( $home_href ); ?>" class="flex flex-col items-center justify-center gap-1 text-[10px] tracking-wider uppercase <?php echo $is_home ? 'text-white font-semibold' : 'text-neutral-400 hover:text-white'; ?>">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            <span>Home</span>
        </a>

        <a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>" class="flex flex-col items-center justify-center gap-1 text-[10px] tracking-wider uppercase <?php echo $is_shop ? 'text-white font-semibold' : 'text-neutral-400 hover:text-white'; ?>">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2z" />
            </svg>
            <span>Arrival</span>
        </a>

        <button type="button" data-zorafe-open-cart class="relative flex flex-col items-center justify-center gap-1 text-[10px] tracking-wider uppercase text-neutral-400 hover:text-white">
            <div class="relative">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                    <line x1="3" y1="6" x2="21" y2="6" />
                    <path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
                <span id="zorafe-mobile-cart-badge" class="<?php echo $cart_count > 0 ? 'flex' : 'hidden'; ?> absolute -top-1.5 -right-2 h-4 w-4 items-center justify-center rounded-full bg-white text-[9px] font-bold text-black">
                    <?php echo esc_html( $cart_count ); ?>
                </span>
            </div>
            <span>Cart</span>
        </button>

        <a href="<?php echo esc_url( $acct_url ); ?>" class="flex flex-col items-center justify-center gap-1 text-[10px] tracking-wider uppercase <?php echo $is_acct ? 'text-white font-semibold' : 'text-neutral-400 hover:text-white'; ?>">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
            </svg>
            <span>Account</span>
        </a>
    </div>
</nav>
