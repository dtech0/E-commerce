<?php
get_header();

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

// 1. Query Hero Banners (fallback to curated defaults if none published yet)
$banner_posts = get_posts( array(
    'post_type'      => 'zorafe_banner',
    'posts_per_page' => 5,
    'orderby'        => 'menu_order',
    'order'          => 'ASC',
) );

$banners = array();
foreach ( $banner_posts as $bp ) {
    $img = get_the_post_thumbnail_url( $bp->ID, 'full' );
    $banners[] = array(
        'style'    => get_post_meta( $bp->ID, '_zorafe_banner_style', true ) ?: 'overlay',
        'title'    => $bp->post_title,
        'subtitle' => get_post_meta( $bp->ID, '_zorafe_banner_subtitle', true ) ?: 'WHERE MINIMAL MEETS CULTURE — INTRODUCING OUR MONOCHROME DROP.',
        'ctaText'  => get_post_meta( $bp->ID, '_zorafe_banner_cta_text', true ) ?: 'Shop Now',
        'ctaLink'  => get_post_meta( $bp->ID, '_zorafe_banner_cta_link', true ) ?: $shop_url,
        'image'    => $img ?: 'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=1600&q=85',
    );
}
if ( empty( $banners ) ) {
    $banners = array(
        array(
            'style'    => 'overlay',
            'title'    => "Monochrome\nstreetwear vibes",
            'subtitle' => 'WHERE MINIMAL MEETS CULTURE — INTRODUCING OUR MONOCHROME DROP.',
            'ctaText'  => 'Shop Now',
            'ctaLink'  => $shop_url,
            'image'    => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=1600&q=85',
        ),
        array(
            'style'    => 'overlay',
            'title'    => "Stealth\nrunners 2026",
            'subtitle' => 'ENGINEERED COMFORT IN PURE BLACK AND CHALK WHITE.',
            'ctaText'  => 'Explore Sneakers',
            'ctaLink'  => home_url( '/product-category/sneakers/' ),
            'image'    => 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=1600&q=85',
        ),
    );
}

// 2. Query Outlet Branches for Marquee
$outlets_raw = get_theme_mod( 'zorafe_outlets_list', 'Bashundhara City Branch, Jamuna Future Park Branch, Dhanmondi Branch, Banani Branch, Uttara Branch, Chattogram Branch, Sylhet Branch' );
$outlet_items = array_filter( array_map( 'trim', explode( ',', $outlets_raw ) ) );

// 3. Query WooCommerce Products
$wc_products = function_exists( 'wc_get_products' )
    ? wc_get_products( array( 'limit' => 24, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) )
    : array();

// 4. Query Features Videos (Watch & Shop — admin-controlled Active status & Serial order)
$all_video_posts = get_posts( array(
    'post_type'      => 'zorafe_video',
    'posts_per_page' => 50,
    'post_status'    => 'publish',
    'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
) );
$video_posts = array_values( array_filter( $all_video_posts, function( $vp ) {
    return '0' !== get_post_meta( $vp->ID, '_zorafe_video_active', true );
} ) );

$video_sets = array();
foreach ( $video_posts as $vp ) {
    $linked_ids = (array) get_post_meta( $vp->ID, '_zorafe_video_products', true );
    $linked_products = array();
    if ( function_exists( 'wc_get_product' ) ) {
        foreach ( array_slice( $linked_ids, 0, 4 ) as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p ) $linked_products[] = $p;
        }
    }
    if ( empty( $linked_products ) && ! empty( $wc_products ) ) {
        $linked_products = array_slice( $wc_products, 0, 4 );
    }
    $video_sets[] = array(
        'dropLabel' => get_post_meta( $vp->ID, '_zorafe_video_drop', true ) ?: 'ZORAFE — DROP 01',
        'heading'   => $vp->post_title,
        'subtitle'  => get_post_meta( $vp->ID, '_zorafe_video_subtitle', true ) ?: 'Crisp silhouettes, monochrome palettes, and effortless Dhaka street styling.',
        'videoUrl'  => get_post_meta( $vp->ID, '_zorafe_video_url', true ) ?: 'https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1',
        'duration'  => get_post_meta( $vp->ID, '_zorafe_video_duration', true ) ?: '0:42',
        'cover'     => get_the_post_thumbnail_url( $vp->ID, 'large' ) ?: 'https://images.unsplash.com/photo-1552346154-21d32810aba3?auto=format&fit=crop&w=1000&q=85',
        'products'  => $linked_products,
    );
}
if ( empty( $all_video_posts ) ) {
    $video_sets[] = array(
        'dropLabel' => 'ZORAFE — DROP 01',
        'heading'   => 'THE ART OF MONOCHROME',
        'subtitle'  => 'Crisp silhouettes, monochrome palettes, and effortless Dhaka street styling.',
        'videoUrl'  => 'https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1',
        'duration'  => '0:42',
        'cover'     => 'https://images.unsplash.com/photo-1552346154-21d32810aba3?auto=format&fit=crop&w=1000&q=85',
        'products'  => array_slice( $wc_products, 0, 4 ),
    );
}

$custom_deal_id = (int) get_option( 'zorafe_deal_product_id', 0 );
$deal_product   = ( $custom_deal_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $custom_deal_id ) : null;
if ( ! $deal_product ) {
    $deal_product = ! empty( $wc_products ) ? $wc_products[0] : null;
}
$deal_style       = get_option( 'zorafe_deal_style', 'editorial' );
$deal_title       = get_option( 'zorafe_deal_title', 'A NEW STANDARD OF TIMELESS SNEAKERS' );
$deal_subtitle    = get_option( 'zorafe_deal_subtitle', 'Discover curated monochrome silhouettes crafted for everyday street rotation in Bangladesh.' );
$deal_banner_img  = get_option( 'zorafe_deal_banner_img', '' );
$deal_custom_link = get_option( 'zorafe_deal_custom_link', '' );
$deal_end_raw     = trim( (string) get_option( 'zorafe_deal_end_time', '' ) );
$deal_end_ts      = 0;
if ( '' !== $deal_end_raw ) {
    $deal_dt = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $deal_end_raw, wp_timezone() );
    if ( $deal_dt ) {
        $deal_end_ts = $deal_dt->getTimestamp();
    }
}
$fb_saved = trim( (string) get_theme_mod( 'zorafe_facebook', '' ) );
$ig_saved = trim( (string) get_theme_mod( 'zorafe_instagram', '' ) );
$tt_saved = trim( (string) get_theme_mod( 'zorafe_tiktok', '' ) );
$fb_url   = ( $fb_saved && 'https://facebook.com' !== untrailingslashit( $fb_saved ) ) ? $fb_saved : 'https://www.facebook.com/share/1ChAqbBqsR/';
$ig_url   = ( $ig_saved && 'https://instagram.com' !== untrailingslashit( $ig_saved ) ) ? $ig_saved : 'https://www.instagram.com/zorafe_?avpt=aDlqajRwZmZldzI=';
$tt_url   = ( $tt_saved && 'https://tiktok.com' !== untrailingslashit( $tt_saved ) ) ? $tt_saved : 'https://www.tiktok.com/@zorafe_?_r=1&_t=ZS-9C1kjbxyIDt';

$collections = array();
foreach ( zorafe_get_home_collections() as $c_idx => $c_item ) {
    $collections[] = array(
        str_pad( (string) ( $c_idx + 1 ), 2, '0', STR_PAD_LEFT ),
        $c_item['title'] ?? '',
        $c_item['link'] ?? $shop_url,
        $c_item['image'] ?? '',
    );
}

$social_posts = array(
    array( 'Instagram', '@zorafe.bd', 'Monochrome rotation for the weekend. #ZorafeBD', 'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=600&q=80' ),
    array( 'Facebook', 'Zorafe Official', 'Restock alert: Jordan 1 Low Panda sizes 40-44.', 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=600&q=80' ),
    array( 'Instagram', '@zorafe.bd', 'Keep your kicks spotless this monsoon with Sneacare.', 'https://images.unsplash.com/photo-1584735935682-2f2b69dff9d2?auto=format&fit=crop&w=600&q=80' ),
    array( 'Instagram', '@zorafe.bd', 'Stealth slides just landed. Inside Dhaka same-day dispatch.', 'https://images.unsplash.com/photo-1587563871167-1ee9c731aefb?auto=format&fit=crop&w=600&q=80' ),
    array( 'Facebook', 'Zorafe Official', 'Chelsea Leather Boot Noir — handcrafted matte finish.', 'https://images.unsplash.com/photo-1638247025967-b4e38f787b76?auto=format&fit=crop&w=600&q=80' ),
    array( 'Instagram', '@zorafe.bd', 'Weekend pickup at Zorafe. DM for sizing advice.', 'https://images.unsplash.com/photo-1556906781-9a412961c28c?auto=format&fit=crop&w=600&q=80' ),
);
?>

<div class="bg-white text-black">
    <!-- 1. Full-Width Campaign Hero Slider (3 Selectable Layout Types) -->
    <section id="zorafe-hero-slider" class="relative h-[380px] w-full overflow-hidden bg-black sm:h-[440px] lg:h-[480px]">
        <?php foreach ( $banners as $idx => $b ) :
            $b_style = $b['style'] ?? 'overlay';
            ?>
            <div data-hero-slide class="absolute inset-0 transition-opacity duration-700 <?php echo 0 === $idx ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'; ?>">
                <?php if ( 'poster' === $b_style ) : ?>
                    <a href="<?php echo esc_url( $b['ctaLink'] ); ?>" class="zorafe-hero-poster-link" aria-label="<?php echo esc_attr( $b['title'] ); ?>">
                        <img src="<?php echo esc_url( $b['image'] ); ?>" alt="<?php echo esc_attr( $b['title'] ); ?>" class="zorafe-hero-poster-img" />
                    </a>
                <?php elseif ( 'split' === $b_style ) : ?>
                    <div class="zorafe-hero-split">
                        <div class="zorafe-hero-split-text">
                            <?php if ( ! empty( $b['subtitle'] ) ) : ?>
                                <p class="zorafe-hero-split-eyebrow"><?php echo esc_html( $b['subtitle'] ); ?></p>
                            <?php endif; ?>
                            <h1 class="zorafe-hero-split-title font-display"><?php echo esc_html( $b['title'] ); ?></h1>
                            <?php if ( ! empty( $b['ctaText'] ) ) : ?>
                                <a href="<?php echo esc_url( $b['ctaLink'] ); ?>" class="zorafe-hero-split-btn">
                                    <?php echo esc_html( $b['ctaText'] ); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="zorafe-hero-split-media">
                            <img src="<?php echo esc_url( $b['image'] ); ?>" alt="<?php echo esc_attr( $b['title'] ); ?>" />
                        </div>
                    </div>
                <?php else : ?>
                    <img src="<?php echo esc_url( $b['image'] ); ?>" alt="<?php echo esc_attr( $b['title'] ); ?>" class="h-full w-full object-cover opacity-55 grayscale" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/45 to-black/30"></div>
                    <div class="absolute inset-0 mx-auto flex max-w-5xl flex-col items-center justify-center px-4 text-center">
                        <h1 class="font-display whitespace-pre-line text-4xl font-normal leading-[0.95] tracking-tight text-white sm:text-6xl lg:text-[72px]">
                            <?php echo esc_html( $b['title'] ); ?>
                        </h1>
                        <p class="mt-5 max-w-2xl text-[10px] font-medium tracking-[0.26em] text-neutral-200 uppercase sm:text-xs">
                            <?php echo esc_html( $b['subtitle'] ); ?>
                        </p>
                        <div class="mt-7">
                            <a href="<?php echo esc_url( $b['ctaLink'] ); ?>" class="inline-block rounded-full bg-white px-8 py-2.5 text-sm font-medium text-black shadow-sm transition hover:bg-neutral-200">
                                <?php echo esc_html( $b['ctaText'] ); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ( count( $banners ) > 1 ) : ?>
            <button type="button" id="zorafe-hero-prev" aria-label="Previous slide" class="absolute left-4 top-1/2 z-20 -translate-y-1/2 rounded-full border border-white/25 bg-black/40 p-2 text-white backdrop-blur-sm transition hover:bg-black">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polyline points="15 18 9 12 15 6" /></svg>
            </button>
            <button type="button" id="zorafe-hero-next" aria-label="Next slide" class="absolute right-4 top-1/2 z-20 -translate-y-1/2 rounded-full border border-white/25 bg-black/40 p-2 text-white backdrop-blur-sm transition hover:bg-black">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polyline points="9 18 15 12 9 6" /></svg>
            </button>
        <?php endif; ?>
    </section>

    <!-- Centered OUR OUTLETS Badge + Infinite Outlet Branches Marquee -->
    <div class="flex justify-center bg-white py-5">
        <span class="bg-black px-8 py-2.5 text-[11px] font-semibold tracking-[0.2em] text-white uppercase">
            OUR OUTLETS
        </span>
    </div>

    <div class="overflow-hidden border-y border-neutral-800 bg-black py-2.5 text-white">
        <div class="animate-marquee items-center gap-8 text-xs font-medium tracking-wider">
            <?php foreach ( array_merge( $outlet_items, $outlet_items ) as $branch ) : ?>
                <span class="inline-flex items-center gap-8">
                    <span><?php echo esc_html( $branch ); ?></span>
                    <span class="text-neutral-600">•</span>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 2. FEATURES VIDEO — Interactive Watch & Shop Split Section -->
    <?php if ( ! empty( $video_sets ) ) : ?>
    <section class="bg-white pt-8" id="zorafe-features-video">
        <div class="pb-5 text-center">
            <h2 class="text-xl font-bold tracking-wide text-black uppercase sm:text-2xl">FEATURES VIDEO</h2>
            <div class="mx-auto mt-2 h-[2px] w-10 bg-black"></div>
        </div>

        <?php foreach ( $video_sets as $v_idx => $vset ) : ?>
            <div data-video-set="<?php echo esc_attr( $v_idx ); ?>" class="<?php echo 0 === $v_idx ? 'grid' : 'hidden'; ?> grid-cols-1 border-y border-neutral-200 lg:grid-cols-12">
                <!-- Left 2x2 Quick-Add Grid -->
                <div class="zorafe-fv-products flex flex-col justify-between bg-white lg:col-span-4 border-b border-neutral-200 lg:border-b-0 lg:border-r">
                    <div class="grid grid-cols-2 divide-x divide-y divide-neutral-200 border-b border-neutral-200">
                        <?php foreach ( $vset['products'] as $vp ) :
                            $vp_img = wp_get_attachment_image_url( $vp->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
                            ?>
                            <div class="relative flex flex-col justify-between p-2.5 sm:p-3">
                                <a href="<?php echo esc_url( $vp->get_permalink() ); ?>" class="block h-32 w-full overflow-hidden rounded-sm bg-[#f4f4f4] sm:h-36">
                                    <img src="<?php echo esc_url( $vp_img ); ?>" alt="<?php echo esc_attr( $vp->get_name() ); ?>" loading="lazy" class="h-full w-full object-cover transition duration-300 hover:scale-105" />
                                </a>
                                <div class="mt-2 pr-8">
                                    <a href="<?php echo esc_url( $vp->get_permalink() ); ?>" class="block text-[11px] font-medium leading-snug text-neutral-900 line-clamp-1 hover:underline">
                                        <?php echo esc_html( $vp->get_name() ); ?>
                                    </a>
                                    <p class="mt-0.5 text-[11px] text-neutral-500"><?php echo esc_html( zorafe_format_price( $vp->get_price() ) ); ?></p>
                                </div>
                                <button type="button" data-zorafe-quick-add data-product-id="<?php echo esc_attr( $vp->get_id() ); ?>" aria-label="Quick add" class="absolute bottom-2.5 right-2.5 flex h-7 w-7 items-center justify-center rounded-full border border-neutral-300 bg-white text-black transition hover:border-black hover:bg-black hover:text-white">
                                    +
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="p-3">
                        <button type="button" data-zorafe-open-shop-this="<?php echo esc_attr( $v_idx ); ?>" class="flex w-full items-center justify-center gap-2 bg-black py-2.5 text-[11px] font-semibold tracking-[0.2em] text-white uppercase transition hover:bg-neutral-800 cursor-pointer">
                            SHOP THIS
                        </button>
                    </div>
                </div>

                <!-- Right Video Showcase -->
                <div class="zorafe-fv-showcase relative flex min-h-[420px] flex-col justify-between bg-[#f5f4f0] p-5 sm:p-7 lg:col-span-8 lg:min-h-0 lg:p-8">
                    <div class="flex flex-col items-end text-right">
                        <div class="flex items-center gap-2 text-[10px] font-semibold tracking-[0.22em] text-neutral-500 uppercase">
                            <span class="h-[1px] w-6 bg-neutral-400"></span>
                            <span>WATCH &amp; SHOP • <?php echo esc_html( $vset['dropLabel'] ); ?></span>
                        </div>
                        <h3 class="mt-1.5 text-xl font-bold tracking-tight text-black uppercase sm:text-2xl"><?php echo esc_html( $vset['heading'] ); ?></h3>
                        <p class="mt-1 max-w-xs text-xs leading-relaxed text-neutral-500"><?php echo esc_html( $vset['subtitle'] ); ?></p>
                    </div>

                    <div class="my-3 flex items-end justify-center gap-4 sm:gap-5">
                        <div class="zorafe-fv-player-box relative overflow-hidden rounded-sm bg-black shadow-md">
                            <button type="button" data-zorafe-play-video="<?php echo esc_url( $vset['videoUrl'] ); ?>" class="group relative block h-full w-full">
                                <img src="<?php echo esc_url( $vset['cover'] ); ?>" alt="<?php echo esc_attr( $vset['heading'] ); ?>" class="h-full w-full object-cover opacity-90 transition duration-500 group-hover:scale-105" />
                                <span class="absolute inset-0 flex items-center justify-center">
                                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-black shadow-lg transition group-hover:scale-110">▶</span>
                                </span>
                                <span class="absolute top-3 right-3 rounded-sm bg-black/75 px-2 py-0.5 text-[10px] font-semibold text-white">
                                    <?php echo esc_html( $vset['duration'] ); ?>
                                </span>
                            </button>
                        </div>
                    </div>

                    <?php if ( count( $video_sets ) > 1 ) : ?>
                        <div class="flex items-center justify-end gap-4">
                            <span class="text-xs font-semibold tracking-widest text-black">
                                <?php echo esc_html( str_pad( $v_idx + 1, 2, '0', STR_PAD_LEFT ) . ' / ' . str_pad( count( $video_sets ), 2, '0', STR_PAD_LEFT ) ); ?>
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" data-video-nav="prev" class="flex h-8 w-8 items-center justify-center rounded-full border border-neutral-300 bg-white text-black hover:border-black">&lt;</button>
                                <button type="button" data-video-nav="next" class="flex h-8 w-8 items-center justify-center rounded-full border border-neutral-300 bg-white text-black hover:border-black">&gt;</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Slide-Over SHOP THIS (COMPLETE THE LOOK) Sidebar Drawer -->
    <div id="zorafe-shop-this-drawer" aria-hidden="true" class="pointer-events-none invisible fixed inset-0 z-50 flex justify-end transition-visibility duration-500">
        <div id="zorafe-shop-this-backdrop" class="fixed inset-0 bg-black/60 opacity-0 backdrop-blur-[1px] transition-opacity duration-500 ease-out"></div>
        <div id="zorafe-shop-this-panel" class="zorafe-st-panel relative z-10 flex h-full translate-x-full transform flex-col bg-white text-black shadow-2xl transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]">
            <div class="zorafe-st-header">
                <div>
                    <p class="zorafe-st-eyebrow">COMPLETE THE LOOK</p>
                    <h2 data-zorafe-st-heading class="zorafe-st-title-heading"><?php echo esc_html( $video_sets[0]['heading'] ); ?></h2>
                </div>
                <button type="button" data-zorafe-close-shop-this aria-label="Close shop this" class="p-1 text-neutral-500 transition hover:text-black cursor-pointer">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="zorafe-st-body">
                <div id="zorafe-shop-this-notice" class="mt-3 hidden border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800"></div>

                <?php foreach ( $video_sets as $v_idx => $vset ) : ?>
                    <div data-shop-this-set="<?php echo esc_attr( $v_idx ); ?>" data-heading="<?php echo esc_attr( $vset['heading'] ); ?>" class="hidden">
                        <?php foreach ( $vset['products'] as $vp ) :
                            $vp_img       = wp_get_attachment_image_url( $vp->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
                            $size_options = function_exists( 'zorafe_get_product_size_options' ) ? zorafe_get_product_size_options( $vp ) : array();
                            $active_idx   = 0;
                            $any_in_stock = false;
                            foreach ( $size_options as $s_idx => $opt ) {
                                if ( ! empty( $opt['in_stock'] ) ) {
                                    $active_idx   = $s_idx;
                                    $any_in_stock = true;
                                    break;
                                }
                            }
                            $has_multi_sizes = count( $size_options ) > 1;
                            $active_opt      = ! empty( $size_options ) ? $size_options[ $active_idx ] : array(
                                'label'        => 'One Size',
                                'raw_value'    => 'One Size',
                                'attr_key'     => 'attribute_size',
                                'variation_id' => 0,
                                'in_stock'     => $vp->is_in_stock(),
                                'price_num'    => (float) $vp->get_price(),
                                'price_fmt'    => zorafe_format_price( $vp->get_price() ),
                                'regular_fmt'  => '',
                            );
                            if ( empty( $size_options ) ) {
                                $any_in_stock = ! empty( $active_opt['in_stock'] );
                            }
                            $base_price_num  = isset( $active_opt['price_num'] ) ? (float) $active_opt['price_num'] : (float) $vp->get_price();
                            ?>
                            <div class="zorafe-st-card"
                                 data-zorafe-st-card
                                 data-product-id="<?php echo esc_attr( $vp->get_id() ); ?>"
                                 data-variation-id="<?php echo esc_attr( $has_multi_sizes ? 0 : $active_opt['variation_id'] ); ?>"
                                 data-size="<?php echo esc_attr( $has_multi_sizes ? '' : $active_opt['raw_value'] ); ?>"
                                 data-attr-key="<?php echo esc_attr( $active_opt['attr_key'] ); ?>"
                                 data-price-num="<?php echo esc_attr( number_format( $base_price_num, 2, '.', '' ) ); ?>"
                                 data-has-multi-sizes="<?php echo $has_multi_sizes ? '1' : '0'; ?>"
                                 data-size-chosen="<?php echo $has_multi_sizes ? '0' : '1'; ?>"
                                 data-in-stock="<?php echo $any_in_stock ? '1' : '0'; ?>">

                                <input type="checkbox"
                                       class="zorafe-st-check"
                                       data-zorafe-st-check
                                       aria-label="Select <?php echo esc_attr( $vp->get_name() ); ?>"
                                       <?php checked( $any_in_stock ); ?>
                                       <?php disabled( ! $any_in_stock ); ?> />

                                <a href="<?php echo esc_url( $vp->get_permalink() ); ?>" class="zorafe-st-thumb">
                                    <img src="<?php echo esc_url( $vp_img ); ?>" alt="<?php echo esc_attr( $vp->get_name() ); ?>" />
                                </a>

                                <div class="zorafe-st-info">
                                    <a href="<?php echo esc_url( $vp->get_permalink() ); ?>" class="zorafe-st-prod-title">
                                        <?php echo esc_html( $vp->get_name() ); ?>
                                    </a>
                                    <div class="zorafe-st-price-row">
                                        <span data-st-price><?php echo esc_html( $active_opt['price_fmt'] ); ?></span>
                                        <span data-st-regular class="zorafe-st-reg <?php echo empty( $active_opt['regular_fmt'] ) ? 'hidden' : ''; ?>">
                                            <?php echo esc_html( $active_opt['regular_fmt'] ); ?>
                                        </span>
                                    </div>

                                    <?php if ( $has_multi_sizes ) : ?>
                                        <div class="zorafe-st-sz-label">
                                            SIZE: <span data-st-size-label><?php echo $any_in_stock ? 'SELECT' : 'SOLD OUT'; ?></span>
                                        </div>
                                        <div class="zorafe-st-pills">
                                            <?php foreach ( $size_options as $opt ) :
                                                $is_oos_sz = empty( $opt['in_stock'] );
                                                $opt_pnum  = isset( $opt['price_num'] ) ? (float) $opt['price_num'] : $base_price_num;
                                                ?>
                                                <button type="button"
                                                        data-zorafe-st-size
                                                        <?php disabled( $is_oos_sz ); ?>
                                                        data-variation-id="<?php echo esc_attr( $opt['variation_id'] ); ?>"
                                                        data-size="<?php echo esc_attr( $opt['raw_value'] ); ?>"
                                                        data-size-label="<?php echo esc_attr( $opt['label'] ); ?>"
                                                        data-attr-key="<?php echo esc_attr( $opt['attr_key'] ); ?>"
                                                        data-price="<?php echo esc_attr( $opt['price_fmt'] ); ?>"
                                                        data-price-num="<?php echo esc_attr( number_format( $opt_pnum, 2, '.', '' ) ); ?>"
                                                        data-regular="<?php echo esc_attr( $opt['regular_fmt'] ); ?>"
                                                        class="zorafe-st-pill <?php echo $is_oos_sz ? 'is-oos' : ''; ?>">
                                                    <?php echo esc_html( $opt['label'] ); ?>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if ( $any_in_stock ) : ?>
                                            <p data-st-size-hint class="zorafe-st-hint">Select size</p>
                                        <?php else : ?>
                                            <p class="zorafe-st-hint is-error">Currently out of stock</p>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <div class="zorafe-st-sz-label">
                                            SIZE: <span data-st-size-label class="is-chosen"><?php echo esc_html( $active_opt['label'] ); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="zorafe-st-footer">
                <div class="zorafe-st-total-row">
                    <span>Total</span>
                    <strong id="zorafe-st-total">Tk 0.00</strong>
                </div>
                <button type="button" data-zorafe-shop-this-add-all class="zorafe-st-add-all-btn">
                    ADD SELECTED TO BAG (<span id="zorafe-st-sel-count">0</span>)
                </button>
            </div>
        </div>
    </div>

    <?php
    $quick_add_map = array();
    foreach ( $video_sets as $vset ) {
        foreach ( $vset['products'] as $vp ) {
            $pid = (int) $vp->get_id();
            if ( isset( $quick_add_map[ $pid ] ) ) {
                continue;
            }
            $img_ids = array();
            if ( $vp->get_image_id() ) {
                $img_ids[] = (int) $vp->get_image_id();
            }
            foreach ( (array) $vp->get_gallery_image_ids() as $gid ) {
                $gid = (int) $gid;
                if ( $gid && ! in_array( $gid, $img_ids, true ) ) {
                    $img_ids[] = $gid;
                }
            }
            $qa_images = array();
            foreach ( $img_ids as $iid ) {
                $full_u  = wp_get_attachment_image_url( $iid, 'large' ) ?: wp_get_attachment_image_url( $iid, 'full' );
                $thumb_u = wp_get_attachment_image_url( $iid, 'woocommerce_thumbnail' ) ?: $full_u;
                if ( $full_u ) {
                    $qa_images[] = array(
                        'full'  => $full_u,
                        'thumb' => $thumb_u,
                    );
                }
            }
            if ( empty( $qa_images ) ) {
                $ph          = wc_placeholder_img_src();
                $qa_images[] = array(
                    'full'  => $ph,
                    'thumb' => $ph,
                );
            }

            $qa_sizes    = function_exists( 'zorafe_get_product_size_options' ) ? zorafe_get_product_size_options( $vp ) : array();
            $qa_in_stock = false;
            foreach ( $qa_sizes as $qs ) {
                if ( ! empty( $qs['in_stock'] ) ) {
                    $qa_in_stock = true;
                    break;
                }
            }
            if ( empty( $qa_sizes ) ) {
                $qa_in_stock = $vp->is_in_stock();
            }

            $quick_add_map[ $pid ] = array(
                'id'          => $pid,
                'title'       => $vp->get_name(),
                'url'         => $vp->get_permalink(),
                'price_fmt'   => zorafe_format_price( $vp->get_price() ),
                'regular_fmt' => ( $vp->is_on_sale() && $vp->get_regular_price() ) ? zorafe_format_price( $vp->get_regular_price() ) : '',
                'in_stock'    => $qa_in_stock,
                'images'      => $qa_images,
                'sizes'       => $qa_sizes,
            );
        }
    }
    ?>
    <script id="zorafe-qa-data" type="application/json"><?php echo wp_json_encode( $quick_add_map ); ?></script>

    <!-- Centered QUICK ADD (+) Modal Popup (Splayd-Style) -->
    <div id="zorafe-quick-add-modal" class="zorafe-qa-overlay hidden" aria-hidden="true">
        <div class="zorafe-qa-card" role="dialog" aria-modal="true" aria-labelledby="zorafe-qa-title">
            <button type="button" data-zorafe-close-quick-add aria-label="Close quick add" class="zorafe-qa-close">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>

            <div class="zorafe-qa-media">
                <div class="zorafe-qa-main-wrap">
                    <img id="zorafe-qa-main-img" src="" alt="" />
                </div>
                <div id="zorafe-qa-thumbs" class="zorafe-qa-thumbs"></div>
            </div>

            <div class="zorafe-qa-details">
                <p class="zorafe-qa-eyebrow">QUICK ADD</p>
                <h2 id="zorafe-qa-title" class="zorafe-qa-title"></h2>
                <div class="zorafe-qa-price-row">
                    <span id="zorafe-qa-price"></span>
                    <span id="zorafe-qa-regular" class="zorafe-st-reg hidden"></span>
                </div>

                <div id="zorafe-qa-size-wrap">
                    <div class="zorafe-st-sz-label">
                        SIZE: <span id="zorafe-qa-size-label">SELECT</span>
                    </div>
                    <div id="zorafe-qa-pills" class="zorafe-st-pills"></div>
                    <p id="zorafe-qa-hint" class="zorafe-st-hint hidden">Please select a size</p>
                </div>

                <div id="zorafe-qa-notice" class="mt-3 hidden border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800"></div>

                <button type="button" id="zorafe-qa-add-btn" class="zorafe-qa-add-btn">ADD TO BAG</button>

                <a id="zorafe-qa-full-link" href="#" class="zorafe-qa-full-link">VIEW FULL DETAILS</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 3. Deal of the Day Feature Banner (3 Selectable Layout Types) -->
    <?php
    $deal_enabled = ( '0' !== get_option( 'zorafe_deal_enabled', '1' ) );
    if ( $deal_enabled && ( $deal_product || ! empty( $deal_banner_img ) ) ) :
        $deal_prod_img   = $deal_product ? ( wp_get_attachment_image_url( $deal_product->get_image_id(), 'large' ) ?: wc_placeholder_img_src() ) : wc_placeholder_img_src();
        $deal_visual_img = ! empty( $deal_banner_img ) ? $deal_banner_img : $deal_prod_img;
        $deal_href       = ! empty( $deal_custom_link ) ? $deal_custom_link : ( $deal_product ? $deal_product->get_permalink() : $shop_url );
        ?>
        <?php if ( 'poster' === $deal_style ) : ?>
            <section class="zorafe-deal-poster-sec">
                <a href="<?php echo esc_url( $deal_href ); ?>" class="zorafe-deal-poster-link" aria-label="<?php echo esc_attr( $deal_title ); ?>">
                    <img src="<?php echo esc_url( $deal_visual_img ); ?>" alt="<?php echo esc_attr( $deal_title ); ?>" class="zorafe-deal-poster-img" />
                </a>
            </section>
        <?php elseif ( 'split' === $deal_style ) : ?>
            <section class="zorafe-deal-split-sec">
                <div class="zorafe-deal-split-inner">
                    <div class="zorafe-deal-split-text">
                        <span class="inline-block bg-[#e60000] px-2.5 py-1 text-[10px] font-bold tracking-[0.2em] text-white uppercase">DEAL OF THE DAY</span>
                        <h2 class="mt-3 text-2xl font-bold tracking-tight text-black uppercase sm:text-3xl lg:text-4xl"><?php echo esc_html( $deal_title ); ?></h2>
                        <p class="mt-3 text-xs leading-relaxed text-neutral-600 sm:text-sm"><?php echo esc_html( $deal_subtitle ); ?></p>
                        <?php if ( $deal_product ) : ?>
                            <div class="mt-3 text-sm font-bold text-black">
                                <?php echo esc_html( $deal_product->get_name() ); ?> &mdash; <?php echo esc_html( zorafe_format_price( $deal_product->get_price() ) ); ?>
                            </div>
                        <?php endif; ?>
                        <div id="zorafe-deal-countdown" data-end-ts="<?php echo esc_attr( $deal_end_ts ); ?>" class="mt-4 flex items-center gap-2 text-xs font-semibold tracking-widest text-black">
                            <span class="border border-neutral-300 bg-white px-3 py-1.5" data-cd-h>11H</span>:
                            <span class="border border-neutral-300 bg-white px-3 py-1.5" data-cd-m>42M</span>:
                            <span class="border border-neutral-300 bg-white px-3 py-1.5" data-cd-s>18S</span>
                        </div>
                        <div class="mt-5">
                            <a href="<?php echo esc_url( $deal_href ); ?>" class="inline-block rounded-full bg-black px-8 py-3 text-xs font-semibold tracking-wider text-white uppercase transition hover:bg-neutral-800">Shop Deal</a>
                        </div>
                    </div>
                    <a href="<?php echo esc_url( $deal_href ); ?>" class="zorafe-deal-split-media">
                        <img src="<?php echo esc_url( $deal_visual_img ); ?>" alt="<?php echo esc_attr( $deal_title ); ?>" />
                    </a>
                </div>
            </section>
        <?php else : ?>
            <section class="relative overflow-hidden bg-black text-white">
                <div class="relative mx-auto flex min-h-[440px] max-w-7xl flex-col items-center justify-between gap-8 px-4 py-12 sm:px-6 lg:min-h-[500px] lg:flex-row lg:px-8">
                    <div class="max-w-lg space-y-4">
                        <span class="inline-block bg-[#e60000] px-2.5 py-1 text-[10px] font-bold tracking-[0.2em] text-white uppercase">DEAL OF THE DAY</span>
                        <h2 class="text-2xl font-bold tracking-tight uppercase sm:text-3xl lg:text-4xl"><?php echo esc_html( $deal_title ); ?></h2>
                        <p class="text-xs leading-relaxed text-neutral-300 sm:text-sm"><?php echo esc_html( $deal_subtitle ); ?></p>
                        <div id="zorafe-deal-countdown" data-end-ts="<?php echo esc_attr( $deal_end_ts ); ?>" class="flex items-center gap-2 pt-1 text-xs font-semibold tracking-widest">
                            <span class="border border-white/30 bg-black/50 px-3 py-1.5" data-cd-h>11H</span>:
                            <span class="border border-white/30 bg-black/50 px-3 py-1.5" data-cd-m>42M</span>:
                            <span class="border border-white/30 bg-black/50 px-3 py-1.5" data-cd-s>18S</span>
                        </div>
                        <div class="pt-2">
                            <a href="<?php echo esc_url( $deal_href ); ?>" class="inline-block rounded-full bg-white px-7 py-2.5 text-xs font-semibold tracking-wider text-black uppercase hover:bg-neutral-200">Shop Deal</a>
                        </div>
                    </div>

                    <?php if ( $deal_product ) : ?>
                        <a href="<?php echo esc_url( $deal_href ); ?>" class="group relative flex aspect-[3/4] w-full max-w-[290px] flex-col justify-between bg-[#eff1f5] p-4 text-black shadow-2xl transition hover:-translate-y-1 lg:max-w-[330px]">
                            <div class="relative flex-1 overflow-hidden">
                                <img src="<?php echo esc_url( $deal_visual_img ); ?>" alt="<?php echo esc_attr( $deal_product->get_name() ); ?>" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
                            </div>
                            <div class="mt-3 flex items-baseline justify-between gap-2 border-t border-neutral-200 pt-2 text-[10px] font-semibold tracking-wider uppercase">
                                <span class="truncate"><?php echo esc_html( $deal_product->get_name() ); ?></span>
                                <span class="shrink-0 text-neutral-700"><?php echo esc_html( zorafe_format_price( $deal_product->get_price() ) ); ?></span>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 4. SHOP BY COLLECTION — Full-Width Numbered Portrait Slider -->
    <section class="w-full px-4 py-14 sm:px-6 lg:px-8">
        <div class="text-center">
            <h2 class="text-xl font-bold tracking-wide text-black uppercase sm:text-2xl">SHOP BY COLLECTION</h2>
            <div class="mx-auto my-2.5 h-[2px] w-10 bg-black"></div>
            <p class="text-xs text-neutral-500">Every detail. Every expression.</p>
        </div>

        <div class="mt-8 flex gap-4 overflow-x-auto pb-2 snap-x snap-mandatory lg:grid lg:grid-cols-6 lg:overflow-visible">
            <?php foreach ( $collections as $col ) : ?>
                <a href="<?php echo esc_url( $col[2] ); ?>" class="group relative aspect-[3/4] w-52 shrink-0 snap-start overflow-hidden rounded-sm bg-neutral-100 transition duration-300 hover:-translate-y-1 hover:shadow-xl lg:w-auto">
                    <img src="<?php echo esc_url( $col[3] ); ?>" alt="<?php echo esc_attr( $col[1] ); ?>" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-black/25"></div>
                    <span class="absolute top-3 left-3 text-xs font-semibold tracking-wider text-white/90"><?php echo esc_html( $col[0] ); ?></span>
                    <div class="absolute inset-x-2.5 bottom-3 flex items-center justify-between rounded-full bg-white/85 py-1.5 pl-3.5 pr-1.5 backdrop-blur-md">
                        <span class="truncate text-[10px] font-bold tracking-wider text-black uppercase"><?php echo esc_html( $col[1] ); ?></span>
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-black text-white">↗</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 5. NEW & BEST SELLERS — Full-Width Sticky 3-Tab Grid -->
    <section class="w-full px-4 py-10 sm:px-6 lg:px-8">
        <div class="sticky top-[68px] z-20 -mx-4 bg-white/95 px-4 py-4 backdrop-blur-sm sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <div class="text-center">
                <h2 class="text-xl font-bold tracking-wide text-black uppercase sm:text-2xl">NEW &amp; BEST SELLERS</h2>
                <div class="mx-auto my-2 h-[2px] w-10 bg-black"></div>
            </div>
            <div class="mt-4 flex items-center justify-center gap-2 overflow-x-auto pb-1">
                <button type="button" data-home-tab="new" class="rounded-full border border-black bg-black px-5 py-1.5 text-[11px] font-medium tracking-wide text-white transition">NEW ARRIVALS</button>
                <button type="button" data-home-tab="best" class="rounded-full border border-neutral-400 bg-white px-5 py-1.5 text-[11px] font-medium tracking-wide text-neutral-800 transition hover:border-black">BEST SELLERS</button>
                <button type="button" data-home-tab="all" class="rounded-full border border-neutral-400 bg-white px-5 py-1.5 text-[11px] font-medium tracking-wide text-neutral-800 transition hover:border-black">ALL</button>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-6">
            <?php
            foreach ( $wc_products as $wc_prod ) {
                set_query_var( 'zorafe_product', $wc_prod );
                get_template_part( 'woocommerce/content-product' );
            }
            ?>
        </div>
    </section>

    <!-- 6. @zorafe.bd Social Showcase + Official Color Pills -->
    <section class="relative overflow-hidden bg-white py-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 select-none overflow-hidden">
            <div class="animate-marquee-slow items-center gap-12 font-display text-6xl font-normal tracking-wide text-neutral-200/70 sm:text-8xl">
                <?php for ( $i = 0; $i < 8; $i++ ) : ?>
                    <span class="inline-flex items-center gap-12"><span>✦</span><span>Social Media</span></span>
                <?php endfor; ?>
            </div>
        </div>

        <div class="relative z-10 mx-auto max-w-4xl px-4 text-center">
            <p class="font-display text-2xl font-medium tracking-wide text-black sm:text-3xl">@zorafe.bd</p>

            <div class="zorafe-social-fan">
                <?php
                $fan_cards = array(
                    'is-left'   => array(
                        'img'  => get_template_directory_uri() . '/assets/images/fan-model-left.jpg',
                        'alt'  => 'Zorafe Fashion Model Left',
                        'href' => $ig_url,
                    ),
                    'is-center' => array(
                        'img'  => get_template_directory_uri() . '/assets/images/fan-model-center.jpg',
                        'alt'  => 'Zorafe Fashion Model Center',
                        'href' => $fb_url,
                    ),
                    'is-right'  => array(
                        'img'  => get_template_directory_uri() . '/assets/images/fan-model-right.jpg',
                        'alt'  => 'Zorafe Fashion Model Right',
                        'href' => $tt_url,
                    ),
                );
                foreach ( $fan_cards as $role_cls => $card ) :
                    ?>
                    <a href="<?php echo esc_url( $card['href'] ); ?>" target="_blank" rel="noreferrer" class="zorafe-fan-card <?php echo esc_attr( $role_cls ); ?>">
                        <img src="<?php echo esc_url( $card['img'] ); ?>" alt="<?php echo esc_attr( $card['alt'] ); ?>" />
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noreferrer" class="inline-flex min-w-[165px] items-center justify-center gap-2.5 rounded-full border border-neutral-300 bg-white px-7 py-2.5 text-sm font-medium text-black transition hover:border-black hover:bg-neutral-50">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" aria-hidden="true">
                        <circle cx="12" cy="12" r="12" fill="#1877F2" />
                        <path d="M15.67 15.27l.53-3.46h-3.32V9.56c0-.95.46-1.87 1.95-1.87h1.51V4.74s-1.37-.23-2.68-.23c-2.74 0-4.53 1.66-4.53 4.66v2.64H6.09v3.46h3.04V23.6a12.1 12.1 0 0 0 3.75 0v-8.33h2.79z" fill="#FFFFFF" />
                    </svg>
                    <span>Facebook</span>
                </a>
                <a href="<?php echo esc_url( $ig_url ); ?>" target="_blank" rel="noreferrer" class="inline-flex min-w-[165px] items-center justify-center gap-2.5 rounded-full border border-neutral-300 bg-white px-7 py-2.5 text-sm font-medium text-black transition hover:border-black hover:bg-neutral-50">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" aria-hidden="true">
                        <defs>
                            <linearGradient id="ig-grad-wp" x1="0%" y1="100%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#FEDA75" />
                                <stop offset="25%" stop-color="#FA7E1E" />
                                <stop offset="55%" stop-color="#D62976" />
                                <stop offset="80%" stop-color="#962FBF" />
                                <stop offset="100%" stop-color="#4F5BD5" />
                            </linearGradient>
                        </defs>
                        <rect width="24" height="24" rx="6" fill="url(#ig-grad-wp)" />
                        <rect x="4.5" y="4.5" width="15" height="15" rx="4.2" fill="none" stroke="#FFFFFF" stroke-width="1.75" />
                        <circle cx="12" cy="12" r="3.5" fill="none" stroke="#FFFFFF" stroke-width="1.75" />
                        <circle cx="16.4" cy="7.6" r="1.05" fill="#FFFFFF" />
                    </svg>
                    <span>Instagram</span>
                </a>
                <a href="<?php echo esc_url( $tt_url ); ?>" target="_blank" rel="noreferrer" class="inline-flex min-w-[165px] items-center justify-center gap-2.5 rounded-full border border-neutral-300 bg-white px-7 py-2.5 text-sm font-medium text-black transition hover:border-black hover:bg-neutral-50">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" aria-hidden="true">
                        <rect width="24" height="24" rx="6" fill="#000000" />
                        <path d="M16.6 8.3a4.1 4.1 0 0 1-2.5-2.6V5h-2.5v9.4a2.2 2.2 0 1 1-1.5-2.1V9.7a4.7 4.7 0 1 0 4 4.7V9.9a6.4 6.4 0 0 0 3.3 1V8.4c-.3 0-.5 0-.8-.1z" fill="#25F4EE" transform="translate(-0.6,-0.5)" />
                        <path d="M16.6 8.3a4.1 4.1 0 0 1-2.5-2.6V5h-2.5v9.4a2.2 2.2 0 1 1-1.5-2.1V9.7a4.7 4.7 0 1 0 4 4.7V9.9a6.4 6.4 0 0 0 3.3 1V8.4c-.3 0-.5 0-.8-.1z" fill="#FE2C55" transform="translate(0.6,0.5)" />
                        <path d="M16.6 8.3a4.1 4.1 0 0 1-2.5-2.6V5h-2.5v9.4a2.2 2.2 0 1 1-1.5-2.1V9.7a4.7 4.7 0 1 0 4 4.7V9.9a6.4 6.4 0 0 0 3.3 1V8.4c-.3 0-.5 0-.8-.1z" fill="#FFFFFF" />
                    </svg>
                    <span>TikTok</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 7. TRUSTED BY COMMUNITY (Splayd-Style Portrait Strip + 2-Column Lightbox Popup) -->
    <?php
    $raw_community = function_exists( 'zorafe_get_community_items' ) ? zorafe_get_community_items() : array();
    $comm_js_items = array();
    foreach ( $raw_community as $cm ) {
        $cm_img = $cm['image'] ?? '';
        if ( empty( $cm_img ) ) {
            continue;
        }
        $cm_name = trim( (string) ( $cm['name'] ?? '' ) );
        $cm_role = trim( (string) ( $cm['role'] ?? '' ) );
        $cm_cap  = trim( (string) ( $cm['caption'] ?? '' ) );
        $comm_js_items[] = array(
            'image'   => $cm_img,
            'name'    => $cm_name ?: '@zorafe.bd',
            'role'    => $cm_role ?: 'Community',
            'caption' => $cm_cap ?: 'Spotted in Zorafe monochrome rotation. #ZorafeBD',
        );
    }
    if ( ! empty( $comm_js_items ) ) :
        ?>
        <section class="zorafe-community-sec">
            <div class="zorafe-community-head">
                <h2 class="zorafe-community-title">TRUSTED BY COMMUNITY</h2>
            </div>
            <div class="zorafe-community-grid">
                <?php foreach ( $comm_js_items as $c_idx => $cm ) : ?>
                    <button
                        type="button"
                        class="zorafe-community-card"
                        data-zorafe-comm-idx="<?php echo esc_attr( $c_idx ); ?>"
                        aria-label="<?php echo esc_attr( $cm['name'] . ' — ' . $cm['caption'] ); ?>"
                    >
                        <img src="<?php echo esc_url( $cm['image'] ); ?>" alt="<?php echo esc_attr( $cm['caption'] ); ?>" loading="lazy" class="zorafe-community-img" />
                        <span class="zorafe-community-hover" aria-hidden="true"></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Community 2-Column Lightbox Modal -->
        <div id="zorafe-comm-lightbox" class="zorafe-comm-lb" aria-hidden="true">
            <div id="zorafe-comm-lb-backdrop" class="zorafe-comm-lb-backdrop"></div>
            <div class="zorafe-comm-lb-dialog" role="dialog" aria-modal="true" aria-label="Community Showcase">
                <div class="zorafe-comm-lb-media">
                    <img id="zorafe-comm-lb-img" src="" alt="" />
                </div>
                <div class="zorafe-comm-lb-body">
                    <div>
                        <div class="zorafe-comm-lb-head">
                            <div class="zorafe-comm-lb-user">
                                <span id="zorafe-comm-lb-avatar" class="zorafe-comm-lb-avatar">Z</span>
                                <div>
                                    <p id="zorafe-comm-lb-name" class="zorafe-comm-lb-name">@zorafe.bd</p>
                                    <p id="zorafe-comm-lb-role" class="zorafe-comm-lb-role">Community</p>
                                </div>
                            </div>
                            <button type="button" id="zorafe-comm-lb-close" class="zorafe-comm-lb-close" aria-label="Close modal">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                        <p id="zorafe-comm-lb-caption" class="zorafe-comm-lb-caption"></p>
                    </div>
                    <div class="zorafe-comm-lb-foot">
                        <span id="zorafe-comm-lb-count" class="zorafe-comm-lb-count">01 / 06</span>
                        <div class="zorafe-comm-lb-nav">
                            <button type="button" id="zorafe-comm-lb-prev" class="zorafe-comm-lb-nav-btn" aria-label="Previous photo">&lsaquo;</button>
                            <button type="button" id="zorafe-comm-lb-next" class="zorafe-comm-lb-nav-btn" aria-label="Next photo">&rsaquo;</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function () {
            var items = <?php echo wp_json_encode( $comm_js_items ); ?>;
            var modal = document.getElementById('zorafe-comm-lightbox');
            if (!modal || !Array.isArray(items) || !items.length) return;

            var backdrop = document.getElementById('zorafe-comm-lb-backdrop');
            var closeBtn = document.getElementById('zorafe-comm-lb-close');
            var prevBtn = document.getElementById('zorafe-comm-lb-prev');
            var nextBtn = document.getElementById('zorafe-comm-lb-next');
            var imgEl = document.getElementById('zorafe-comm-lb-img');
            var avatarEl = document.getElementById('zorafe-comm-lb-avatar');
            var nameEl = document.getElementById('zorafe-comm-lb-name');
            var roleEl = document.getElementById('zorafe-comm-lb-role');
            var captionEl = document.getElementById('zorafe-comm-lb-caption');
            var countEl = document.getElementById('zorafe-comm-lb-count');
            var curIdx = 0;

            function pad2(n) {
                return (n < 10 ? '0' : '') + String(n);
            }

            function render(idx) {
                curIdx = (idx + items.length) % items.length;
                var item = items[curIdx];
                if (imgEl) {
                    imgEl.src = item.image || '';
                    imgEl.alt = item.caption || item.name || 'Zorafe Community';
                }
                var displayName = item.name || '@zorafe.bd';
                var cleanFirst = displayName.replace(/^@/, '').trim().charAt(0).toUpperCase() || 'Z';
                if (avatarEl) avatarEl.textContent = cleanFirst;
                if (nameEl) nameEl.textContent = displayName;
                if (roleEl) roleEl.textContent = item.role || 'Community';
                if (captionEl) captionEl.textContent = item.caption || '';
                if (countEl) countEl.textContent = pad2(curIdx + 1) + ' / ' + pad2(items.length);
            }

            function openLightbox(idx) {
                render(idx);
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            }

            function closeLightbox() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            document.querySelectorAll('[data-zorafe-comm-idx]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-zorafe-comm-idx') || '0', 10);
                    openLightbox(isNaN(idx) ? 0 : idx);
                });
            });

            if (backdrop) backdrop.addEventListener('click', closeLightbox);
            if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
            if (prevBtn) prevBtn.addEventListener('click', function () { render(curIdx - 1); });
            if (nextBtn) nextBtn.addEventListener('click', function () { render(curIdx + 1); });

            document.addEventListener('keydown', function (e) {
                if (!modal.classList.contains('is-open')) return;
                if (e.key === 'Escape') closeLightbox();
                else if (e.key === 'ArrowLeft') render(curIdx - 1);
                else if (e.key === 'ArrowRight') render(curIdx + 1);
            });
        })();
        </script>
    <?php endif; ?>
</div>

<?php get_footer(); ?>

