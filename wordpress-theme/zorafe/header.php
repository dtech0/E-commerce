<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$cart_count      = function_exists( 'zorafe_get_cart_distinct_count' ) ? zorafe_get_cart_distinct_count() : 0;
$wish_count      = function_exists( 'zorafe_get_wishlist_ids' ) ? count( zorafe_get_wishlist_ids() ) : 0;
$shop_url        = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$acct_url        = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$home_href       = function_exists( 'wp_make_link_relative' ) ? ( wp_make_link_relative( home_url( '/' ) ) ?: '/' ) : '/';
$active_nav      = '';
$active_sub_slug = '';

if ( function_exists( 'is_product_category' ) && is_product_category() ) {
    $queried_cat = get_queried_object();
    if ( $queried_cat && isset( $queried_cat->term_id, $queried_cat->slug ) ) {
        $active_sub_slug = (string) $queried_cat->slug;
        $top_slug        = $active_sub_slug;
        $ancestors       = get_ancestors( (int) $queried_cat->term_id, 'product_cat', 'taxonomy' );
        if ( ! empty( $ancestors ) ) {
            $top_term = get_term( (int) end( $ancestors ), 'product_cat' );
            if ( $top_term && ! is_wp_error( $top_term ) ) {
                $top_slug = (string) $top_term->slug;
            }
        }
        $parent_fallback = array(
            'men-sneakers'      => 'sneakers',
            'women-sneakers'    => 'sneakers',
            'cleaning-products' => 'sneacare',
            'care-products'     => 'sneacare',
        );
        $active_nav = isset( $parent_fallback[ $top_slug ] ) ? $parent_fallback[ $top_slug ] : $top_slug;
    }
} elseif ( function_exists( 'is_shop' ) && is_shop() && ! is_search() && isset( $_GET['orderby'] ) && 'date' === sanitize_key( wp_unslash( $_GET['orderby'] ) ) ) {
    $active_nav = 'new-arrivals';
}

// Build dynamic Header categories (default order preserved + any new categories added via Admin)
$header_cats = array();
if ( taxonomy_exists( 'product_cat' ) ) {
    $all_cat_terms = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'orderby'    => 'id',
        'order'      => 'ASC',
    ) );
    if ( ! is_wp_error( $all_cat_terms ) && ! empty( $all_cat_terms ) ) {
        $children_by_parent = array();
        $top_by_slug        = array();
        $extra_tops         = array();
        foreach ( $all_cat_terms as $term_item ) {
            if ( in_array( $term_item->slug, array( 'uncategorized', 'deal-of-the-day' ), true ) ) {
                continue;
            }
            if ( (int) $term_item->parent > 0 ) {
                $children_by_parent[ (int) $term_item->parent ][] = $term_item;
            } else {
                $top_by_slug[ $term_item->slug ] = $term_item;
            }
        }

        $preferred_order = array( 'sneakers', 'punjabi', 't-shirts', 'pants', 'watches', 'perfume', 'sandals' );
        foreach ( $preferred_order as $pslug ) {
            if ( isset( $top_by_slug[ $pslug ] ) ) {
                $t             = $top_by_slug[ $pslug ];
                $header_cats[] = array(
                    'term'     => $t,
                    'children' => isset( $children_by_parent[ (int) $t->term_id ] ) ? $children_by_parent[ (int) $t->term_id ] : array(),
                );
                unset( $top_by_slug[ $pslug ] );
            }
        }
        foreach ( $top_by_slug as $t ) {
            $header_cats[] = array(
                'term'     => $t,
                'children' => isset( $children_by_parent[ (int) $t->term_id ] ) ? $children_by_parent[ (int) $t->term_id ] : array(),
            );
        }
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="h-full antialiased">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php wp_head(); ?>
</head>
<body <?php body_class( 'min-h-full flex flex-col bg-white text-black' ); ?>>
<?php wp_body_open(); ?>

<?php
$zorafe_is_home_header = is_front_page();
$zorafe_header_cls     = $zorafe_is_home_header
    ? 'zorafe-header-transparent fixed top-0 left-0 right-0 z-40 w-full text-white'
    : 'sticky top-0 z-40 w-full bg-black text-white border-b border-neutral-900';
?>
<header id="zorafe-site-header" class="<?php echo esc_attr( $zorafe_header_cls ); ?>">
    <div class="mx-auto flex h-[68px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <!-- Left (Fixed): Mobile Menu + Zorafe Logo -->
        <div class="flex shrink-0 items-center gap-3">
            <button type="button" id="zorafe-mobile-menu-open" aria-label="Open menu" class="p-1.5 text-white lg:hidden">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <line x1="3" y1="6" x2="21" y2="6" />
                    <line x1="3" y1="12" x2="21" y2="12" />
                    <line x1="3" y1="18" x2="21" y2="18" />
                </svg>
            </button>
            <a href="<?php echo esc_url( $home_href ); ?>" aria-label="Zorafe Home" style="text-decoration:none;">
                <span class="zorafe-header-wordmark">ZORAFE</span>
            </a>
        </div>

        <!-- Center (Horizontally Scrollable Categories on overflow): Logo & Right Actions stay fixed -->
        <div id="zorafe-header-nav-shell" class="zorafe-header-nav-shell hidden lg:flex">
            <button type="button" data-zorafe-nav-scroll="prev" aria-label="Scroll categories left" class="zorafe-header-nav-arrow">&lsaquo;</button>
            <nav id="zorafe-desktop-nav" class="zorafe-header-nav-track" aria-label="Main navigation">
                <a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>" data-zorafe-nav-key="new-arrivals" class="zorafe-nav-link <?php echo 'new-arrivals' === $active_nav ? 'is-active' : ''; ?> text-[11px] font-medium tracking-[0.14em] uppercase transition">
                    New Arrivals
                </a>

                <?php foreach ( $header_cats as $hcat ) :
                    $hc_term     = $hcat['term'];
                    $hc_children = $hcat['children'];
                    $hc_slug     = (string) $hc_term->slug;
                    $hc_link     = get_term_link( $hc_term );
                    if ( is_wp_error( $hc_link ) ) {
                        $hc_link = zorafe_cat_url( $hc_slug );
                    }
                    $is_top_active = ( $hc_slug === $active_nav );
                    if ( ! empty( $hc_children ) ) :
                        ?>
                        <div class="zorafe-nav-dd-wrap" data-zorafe-dd-wrap>
                            <a href="<?php echo esc_url( $hc_link ); ?>" data-zorafe-nav-key="<?php echo esc_attr( $hc_slug ); ?>" class="zorafe-nav-link <?php echo $is_top_active ? 'is-active' : ''; ?> flex items-center gap-1 text-[11px] font-medium tracking-[0.14em] uppercase transition">
                                <?php echo esc_html( $hc_term->name ); ?>
                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <polyline points="6 9 12 15 18 9" />
                                </svg>
                            </a>
                            <div class="zorafe-nav-dd-menu" data-zorafe-dd-menu>
                                <a href="<?php echo esc_url( $hc_link ); ?>" data-zorafe-nav-parent="<?php echo esc_attr( $hc_slug ); ?>" class="zorafe-subnav-link <?php echo $hc_slug === $active_sub_slug ? 'is-active' : ''; ?> block px-4 py-2 text-[11px] tracking-wider text-neutral-300 hover:bg-neutral-900 hover:text-white">
                                    All <?php echo esc_html( $hc_term->name ); ?>
                                </a>
                                <?php foreach ( $hc_children as $child_term ) :
                                    $c_link = get_term_link( $child_term );
                                    if ( is_wp_error( $c_link ) ) {
                                        continue;
                                    }
                                    ?>
                                    <a href="<?php echo esc_url( $c_link ); ?>" data-zorafe-nav-parent="<?php echo esc_attr( $hc_slug ); ?>" class="zorafe-subnav-link <?php echo ( (string) $child_term->slug === $active_sub_slug ) ? 'is-active' : ''; ?> block px-4 py-2 text-[11px] tracking-wider text-neutral-300 hover:bg-neutral-900 hover:text-white">
                                        <?php echo esc_html( $child_term->name ); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $hc_link ); ?>" data-zorafe-nav-key="<?php echo esc_attr( $hc_slug ); ?>" class="zorafe-nav-link <?php echo $is_top_active ? 'is-active' : ''; ?> text-[11px] font-medium tracking-[0.14em] uppercase transition">
                            <?php echo esc_html( $hc_term->name ); ?>
                        </a>
                    <?php endif;
                endforeach; ?>
            </nav>
            <button type="button" data-zorafe-nav-scroll="next" aria-label="Scroll categories right" class="zorafe-header-nav-arrow">&rsaquo;</button>
        </div>

        <!-- Right (Fixed): Search, Wishlist, Account, Cart -->
        <div class="flex shrink-0 items-center gap-3 sm:gap-4">
            <button type="button" id="zorafe-search-toggle" aria-label="Search" class="p-1.5 text-neutral-200 transition hover:text-white">
                <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
            </button>

            <a href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" aria-label="Wishlist" class="relative p-1.5 text-neutral-200 transition hover:text-white">
                <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                </svg>
                <span id="zorafe-header-wishlist-badge" class="<?php echo $wish_count > 0 ? 'flex' : 'hidden'; ?> absolute -top-0.5 -right-0.5 h-4 w-4 items-center justify-center rounded-full bg-white text-[9px] font-bold text-black">
                    <?php echo esc_html( $wish_count ); ?>
                </span>
            </a>

            <a href="<?php echo esc_url( $acct_url ); ?>" aria-label="Account" class="zorafe-desktop-only-action p-1.5 text-neutral-200 transition hover:text-white">
                <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                </svg>
            </a>

            <button type="button" data-zorafe-open-cart aria-label="Cart" class="zorafe-desktop-only-action relative p-1.5 text-neutral-200 transition hover:text-white">
                <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                    <line x1="3" y1="6" x2="21" y2="6" />
                    <path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
                <span id="zorafe-header-cart-badge" class="<?php echo $cart_count > 0 ? 'flex' : 'hidden'; ?> absolute -top-0.5 -right-0.5 h-4 w-4 items-center justify-center rounded-full bg-white text-[9px] font-bold text-black">
                    <?php echo esc_html( $cart_count ); ?>
                </span>
            </button>
        </div>
    </div>

    <!-- Expandable Search Bar -->
    <div id="zorafe-search-bar" class="hidden border-t border-neutral-800 bg-neutral-950 px-4 py-3">
        <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="mx-auto flex max-w-2xl items-center gap-2">
            <input type="hidden" name="post_type" value="product" />
            <input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Search sneakers, boots, Jordan, Sneacare..." class="w-full border border-neutral-700 bg-black px-4 py-2 text-sm text-white placeholder-neutral-500 focus:border-white focus:outline-none" />
            <button type="submit" class="bg-white px-5 py-2 text-xs font-semibold tracking-wider text-black uppercase hover:bg-neutral-200">
                Search
            </button>
        </form>
    </div>

    <!-- Mobile Drawer Menu -->
    <div id="zorafe-mobile-drawer" class="fixed inset-0 z-50 hidden lg:hidden">
        <div id="zorafe-mobile-backdrop" class="fixed inset-0 bg-black/70"></div>
        <div class="relative z-10 flex w-72 max-w-full flex-col bg-black p-6 text-white h-full">
            <div class="flex items-center justify-between border-b border-neutral-800 pb-4">
                <?php echo zorafe_logo_svg( 'dark', 'md' ); ?>
                <button type="button" id="zorafe-mobile-menu-close" class="p-1 text-neutral-400 hover:text-white" aria-label="Close menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
            <div class="mt-4 flex flex-col gap-1 overflow-y-auto text-xs tracking-wider uppercase">
                <a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>" class="zorafe-mobile-nav-link <?php echo 'new-arrivals' === $active_nav ? 'is-active' : ''; ?> border-b border-neutral-900 py-3">New Arrivals</a>
                <?php foreach ( $header_cats as $hcat ) :
                    $hc_term     = $hcat['term'];
                    $hc_children = $hcat['children'];
                    $hc_slug     = (string) $hc_term->slug;
                    $hc_link     = get_term_link( $hc_term );
                    if ( is_wp_error( $hc_link ) ) {
                        continue;
                    }
                    $is_hc_act = ( ! empty( $hc_children ) ) ? ( $hc_slug === $active_sub_slug ) : ( $hc_slug === $active_nav );
                    ?>
                    <a href="<?php echo esc_url( $hc_link ); ?>" class="zorafe-mobile-nav-link <?php echo $is_hc_act ? 'is-active' : ''; ?> border-b border-neutral-900 py-3">
                        <?php echo ! empty( $hc_children ) ? 'All ' . esc_html( $hc_term->name ) : esc_html( $hc_term->name ); ?>
                    </a>
                    <?php foreach ( $hc_children as $child_term ) :
                        $c_link = get_term_link( $child_term );
                        if ( is_wp_error( $c_link ) ) {
                            continue;
                        }
                        ?>
                        <a href="<?php echo esc_url( $c_link ); ?>" class="zorafe-mobile-nav-link <?php echo ( (string) $child_term->slug === $active_sub_slug ) ? 'is-active' : ''; ?> border-b border-neutral-900 py-2.5 pl-3 text-neutral-400">
                            <?php echo esc_html( $child_term->name ); ?>
                        </a>
                    <?php endforeach;
                endforeach; ?>
                <a href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" class="py-3 text-neutral-300">Wishlist</a>
            </div>
        </div>
    </div>
    <script>
    (function () {
        var topLinks = document.querySelectorAll('.zorafe-nav-link[data-zorafe-nav-key]');
        function setActiveTop(key) {
            topLinks.forEach(function (a) {
                a.classList.toggle('is-active', a.getAttribute('data-zorafe-nav-key') === key);
            });
        }
        topLinks.forEach(function (a) {
            a.addEventListener('click', function () {
                setActiveTop(a.getAttribute('data-zorafe-nav-key'));
            });
        });
        document.querySelectorAll('.zorafe-subnav-link[data-zorafe-nav-parent]').forEach(function (sub) {
            sub.addEventListener('click', function () {
                setActiveTop(sub.getAttribute('data-zorafe-nav-parent'));
            });
        });
    })();
    </script>
</header>

<main class="flex-1">

