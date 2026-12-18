<?php
get_header();

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$img_base = get_template_directory_uri() . '/assets/images/';

// 1. Query Hero Banners (Always managed from Store Admin; falls back to 4-Slide Editorial if empty)
$banner_posts = get_posts( array(
    'post_type'      => 'zorafe_banner',
    'posts_per_page' => 10,
    'post_status'    => 'publish',
    'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
) );

$banners = array();
if ( ! empty( $banner_posts ) ) {
    foreach ( $banner_posts as $bp ) {
        $img    = get_the_post_thumbnail_url( $bp->ID, 'full' );
        $mob_id = (int) get_post_meta( $bp->ID, '_zorafe_banner_mobile_image_id', true );
        $banners[] = array(
            'style'       => get_post_meta( $bp->ID, '_zorafe_banner_style', true ) ?: 'editorial',
            'theme'       => get_post_meta( $bp->ID, '_zorafe_banner_theme', true ) ?: 'dark',
            'bgColor'     => get_post_meta( $bp->ID, '_zorafe_banner_bg_color', true ) ?: '#111111',
            'imageFit'    => get_post_meta( $bp->ID, '_zorafe_banner_image_fit', true ) ?: 'contain',
            'blendWhite'  => ( '1' === get_post_meta( $bp->ID, '_zorafe_banner_blend_white', true ) ),
            'eyebrow'     => get_post_meta( $bp->ID, '_zorafe_banner_eyebrow', true ) ?: '',
            'watermark'   => get_post_meta( $bp->ID, '_zorafe_banner_watermark', true ) ?: '',
            'title'       => $bp->post_title,
            'subtitle'    => get_post_meta( $bp->ID, '_zorafe_banner_subtitle', true ) ?: 'WHERE MINIMAL MEETS CULTURE — INTRODUCING OUR MONOCHROME DROP.',
            'ctaText'     => get_post_meta( $bp->ID, '_zorafe_banner_cta_text', true ) ?: 'Shop Now',
            'ctaLink'     => get_post_meta( $bp->ID, '_zorafe_banner_cta_link', true ) ?: $shop_url,
            'image'       => $img ?: ( get_template_directory_uri() . '/assets/images/banner-cutout-shoes.webp' ),
            'mobileImage' => $mob_id ? ( wp_get_attachment_image_url( $mob_id, 'full' ) ?: '' ) : '',
            'isSample'    => false,
        );
    }
}
if ( empty( $banners ) ) {
    $banners  = array(
        array(
            'style'      => 'editorial',
            'theme'      => 'dark',
            'bgColor'    => '#000000',
            'imageFit'   => 'cover',
            'blendWhite' => false,
            'eyebrow'    => 'WINTER COLLECTION',
            'watermark'  => '',
            'title'      => "Stay Warm.\nLook Sharp.",
            'subtitle'   => 'PREMIUM WINTER WEAR  ·  TIMELESS STYLE',
            'ctaText'    => 'SHOP NOW',
            'ctaLink'    => $shop_url,
            'image'      => $img_base . 'banner-winter-model.jpg',
            'isSample'   => false,
        ),
        array(
            'style'       => 'poster',
            'theme'       => 'light',
            'bgColor'     => '#f2f3f6',
            'imageFit'    => 'cover',
            'blendWhite'  => false,
            'eyebrow'     => '',
            'watermark'   => '',
            'title'       => "Wear the\nDifference.",
            'subtitle'    => '',
            'ctaText'     => 'SHOP NOW',
            'ctaLink'     => $shop_url,
            'image'       => $img_base . 'banner-poster-wear-desktop.jpg',
            'mobileImage' => $img_base . 'banner-poster-wear-mobile.jpg',
            'isSample'    => false,
        ),
        array(
            'style'      => 'editorial',
            'theme'      => 'dark',
            'bgColor'    => '#111111',
            'imageFit'   => 'contain',
            'blendWhite' => false,
            'eyebrow'    => 'NEW DROP  01  ·  SHOES',
            'watermark'  => 'MONO',
            'title'      => "Monochrome\nCulture.",
            'subtitle'   => "MEN'S FOOTWEAR FOR EVERY STREET",
            'ctaText'    => 'SHOP SHOES',
            'ctaLink'    => $shop_url,
            'image'      => $img_base . 'banner-cutout-shoes.webp',
            'isSample'   => false,
        ),
        array(
            'style'      => 'editorial',
            'theme'      => 'light',
            'bgColor'    => '#e5e5e5',
            'imageFit'   => 'contain',
            'blendWhite' => false,
            'eyebrow'    => 'SNEAKERS',
            'watermark'  => 'NOIR',
            'title'      => "Step Into\nthe Noir.",
            'subtitle'   => 'OBSIDIAN MESH TRAINER · Tk 4,650',
            'ctaText'    => 'SHOP SNEAKERS',
            'ctaLink'    => home_url( '/product-category/sneakers/' ),
            'image'      => $img_base . 'banner-cutout-sneakers.webp',
            'isSample'   => false,
        ),
        array(
            'style'      => 'editorial',
            'theme'      => 'light',
            'bgColor'    => '#b3b3b3',
            'imageFit'   => 'contain',
            'blendWhite' => false,
            'eyebrow'    => 'PUNJABI  ·  T-SHIRTS  ·  PANTS',
            'watermark'  => 'STYLE',
            'title'      => "Made For\nEvery Day.",
            'subtitle'   => 'CLEAN CUTS. EVERYDAY CONFIDENCE.',
            'ctaText'    => 'SHOP CLOTHING',
            'ctaLink'    => $shop_url,
            'image'      => $img_base . 'banner-cutout-clothing.webp',
            'isSample'   => false,
        ),
        array(
            'style'      => 'editorial',
            'theme'      => 'dark',
            'bgColor'    => '#111111',
            'imageFit'   => 'contain',
            'blendWhite' => false,
            'eyebrow'    => 'WATCHES  ·  PERFUME',
            'watermark'  => 'LOOK',
            'title'      => "Finish the\nLook.",
            'subtitle'   => 'THE DETAILS THAT MAKE THE DIFFERENCE',
            'ctaText'    => 'SHOP ACCESSORIES',
            'ctaLink'    => $shop_url,
            'image'      => $img_base . 'banner-cutout-accessories.webp',
            'isSample'   => false,
        ),
    );
}

// 2. Query Why Zorafe Trust Marquee (Admin-editable)
$why_raw   = get_theme_mod( 'zorafe_why_marquee', 'CASH ON DELIVERY, DELIVERY ALL OVER BANGLADESH, WORLDWIDE SHIPPING, EASY EXCHANGE, NEW DROPS EVERY WEEK' );
$why_items = array_filter( array_map( 'trim', explode( ',', $why_raw ) ) );

// 3. Query WooCommerce Products
$wc_products = function_exists( 'wc_get_products' )
    ? wc_get_products( array( 'limit' => 24, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) )
    : array();

// 4. Query Lookbook Models (Splayd-style Full-Body Interactive Carousel — admin-controlled via zorafe_video CPT)
$all_video_posts = get_posts( array(
    'post_type'      => 'zorafe_video',
    'posts_per_page' => 50,
    'post_status'    => 'publish',
    'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
) );
$video_posts = array_values( array_filter( $all_video_posts, function( $vp ) {
    return '0' !== get_post_meta( $vp->ID, '_zorafe_video_active', true );
} ) );

$zorafe_slice_distinct_products = function( $pool, $offset_idx ) {
    $total = count( $pool );
    if ( 0 === $total ) {
        return array();
    }
    $picked = array();
    for ( $k = 0; $k < min( 4, $total ); $k++ ) {
        $picked[] = $pool[ ( ( $offset_idx * 4 ) + $k ) % $total ];
    }
    return $picked;
};

$video_sets = array();
foreach ( $video_posts as $vp_idx => $vp ) {
    $linked_ids      = (array) get_post_meta( $vp->ID, '_zorafe_video_products', true );
    $linked_products = array();
    if ( function_exists( 'wc_get_product' ) ) {
        foreach ( array_slice( $linked_ids, 0, 4 ) as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p ) {
                $linked_products[] = $p;
            }
        }
    }
    if ( empty( $linked_products ) && ! empty( $wc_products ) ) {
        $linked_products = $zorafe_slice_distinct_products( $wc_products, $vp_idx );
    }
    $fallback_img = $img_base . 'lookbook-model-' . ( ( $vp_idx % 5 ) + 1 ) . '.webp';
    $thumb_url    = get_the_post_thumbnail_url( $vp->ID, 'full' ) ?: $fallback_img;
    $is_cutout    = ( '1' === get_post_meta( $vp->ID, '_zorafe_lookbook_cutout', true ) ) || ( false !== stripos( $thumb_url, '.png' ) ) || ( false !== stripos( $thumb_url, '.webp' ) );
    $video_sets[] = array(
        'dropLabel' => get_post_meta( $vp->ID, '_zorafe_video_drop', true ) ?: 'ZORAFE · DROP 01',
        'heading'   => $vp->post_title,
        'subtitle'  => get_post_meta( $vp->ID, '_zorafe_video_subtitle', true ) ?: 'Crisp silhouettes, monochrome palettes, and effortless street styling.',
        'cover'     => $thumb_url,
        'isCutout'  => $is_cutout,
        'products'  => $linked_products,
    );
}
if ( empty( $all_video_posts ) ) {
    $default_looks = array(
        array(
            'dropLabel' => 'ZORAFE · WINTER EDIT',
            'heading'   => 'THE ART OF WINTER',
            'subtitle'  => 'Crisp outerwear layers built for Dhaka streets.',
            'img'       => 'lookbook-model-1.webp',
        ),
        array(
            'dropLabel' => 'ZORAFE · MONOCHROME',
            'heading'   => 'NOIR BOMBER ROTATION',
            'subtitle'  => 'Clean tonal fits paired with everyday comfort.',
            'img'       => 'lookbook-model-2.webp',
        ),
        array(
            'dropLabel' => 'ZORAFE · STREET DROP',
            'heading'   => 'URBAN STREET STYLE',
            'subtitle'  => 'Relaxed proportions with sharp footwear accents.',
            'img'       => 'lookbook-model-3.webp',
        ),
        array(
            'dropLabel' => 'ZORAFE · ESSENTIALS',
            'heading'   => 'TAILORED EVERYDAY',
            'subtitle'  => 'Refined smart-casual staples for any occasion.',
            'img'       => 'lookbook-model-4.webp',
        ),
        array(
            'dropLabel' => 'ZORAFE · SIGNATURE',
            'heading'   => 'CONTRAST COLLECTION',
            'subtitle'  => 'Bold monochrome contrast engineered to stand out.',
            'img'       => 'lookbook-model-5.webp',
        ),
    );
    foreach ( $default_looks as $dl_idx => $dl ) {
        $video_sets[] = array(
            'dropLabel' => $dl['dropLabel'],
            'heading'   => $dl['heading'],
            'subtitle'  => $dl['subtitle'],
            'cover'     => $img_base . $dl['img'],
            'isCutout'  => true,
            'products'  => $zorafe_slice_distinct_products( $wc_products, $dl_idx ),
        );
    }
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

$cat_tiles     = array();
$used_cat_imgs = array();
$wc_cat_terms  = get_terms( array(
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
    'number'     => 16,
    'orderby'    => 'menu_order',
    'order'      => 'ASC',
) );
if ( ! is_wp_error( $wc_cat_terms ) && ! empty( $wc_cat_terms ) ) {
    foreach ( $wc_cat_terms as $c_term ) {
        if ( in_array( $c_term->slug, array( 'uncategorized', 'deal-of-the-day' ), true ) ) {
            continue;
        }
        $t_img_id = (int) get_term_meta( $c_term->term_id, 'thumbnail_id', true );
        $t_img    = $t_img_id ? wp_get_attachment_image_url( $t_img_id, 'large' ) : '';
        if ( ! $t_img && function_exists( 'wc_get_products' ) ) {
            $cat_prods = wc_get_products( array(
                'category' => array( $c_term->slug ),
                'limit'    => 6,
                'status'   => 'publish',
            ) );
            foreach ( $cat_prods as $cp_item ) {
                $cand_u = wp_get_attachment_image_url( $cp_item->get_image_id(), 'large' ) ?: '';
                if ( $cand_u && ! in_array( $cand_u, $used_cat_imgs, true ) ) {
                    $t_img = $cand_u;
                    break;
                }
                if ( ! $t_img && $cand_u ) {
                    $t_img = $cand_u;
                }
            }
        }
        if ( ! $t_img ) {
            continue;
        }
        $used_cat_imgs[] = $t_img;
        $cat_link        = get_term_link( $c_term );
        $cat_tiles[]     = array(
            'title' => $c_term->name,
            'link'  => ! is_wp_error( $cat_link ) ? $cat_link : $shop_url,
            'image' => $t_img,
        );
        if ( count( $cat_tiles ) >= 7 ) {
            break;
        }
    }
}
if ( empty( $cat_tiles ) ) {
    foreach ( array_slice( zorafe_get_home_collections(), 0, 7 ) as $c_item ) {
        if ( empty( $c_item['image'] ) ) continue;
        $cat_tiles[] = array(
            'title' => $c_item['title'] ?? '',
            'link'  => $c_item['link'] ?? $shop_url,
            'image' => $c_item['image'],
        );
    }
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
    <!-- 1. Full-Width Campaign Hero Slider (Editorial + Custom Layouts) -->
    <?php $first_theme = $banners[0]['theme'] ?? 'dark'; ?>
    <section id="zorafe-hero-slider" class="relative w-full overflow-hidden bg-black <?php echo 'light' === $first_theme ? 'is-light-active' : ''; ?>">
        <?php foreach ( $banners as $idx => $b ) :
            $b_style     = $b['style'] ?? 'editorial';
            $b_theme     = $b['theme'] ?? 'dark';
            $b_bg        = $b['bgColor'] ?? ( 'light' === $b_theme ? '#e5e5e5' : '#111111' );
            $b_fit       = $b['imageFit'] ?? 'cover';
            $b_eyebrow   = $b['eyebrow'] ?? '';
            $b_watermark = $b['watermark'] ?? '';
            ?>
            <div data-hero-slide data-hero-theme="<?php echo esc_attr( $b_theme ); ?>" data-hero-style="<?php echo esc_attr( $b_style ); ?>" class="absolute inset-0 transition-opacity duration-700 <?php echo 0 === $idx ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'; ?>">
                <?php if ( 'editorial' === $b_style ) : ?>
                    <div class="zorafe-hero-ed <?php echo 'light' === $b_theme ? 'is-light' : 'is-dark'; ?> <?php echo 'cover' === $b_fit ? 'is-cover-photo' : ''; ?>" style="background-color: <?php echo esc_attr( $b_bg ); ?>;">
                        <div class="zorafe-hero-ed-inner">
                            <div class="zorafe-hero-ed-left">
                                <?php if ( ! empty( $b_eyebrow ) ) : ?>
                                    <p class="zorafe-hero-ed-eyebrow"><?php echo esc_html( $b_eyebrow ); ?></p>
                                <?php endif; ?>
                                <h1 class="zorafe-hero-ed-title"><?php echo nl2br( esc_html( $b['title'] ) ); ?></h1>
                                <?php if ( ! empty( $b['subtitle'] ) ) : ?>
                                    <p class="zorafe-hero-ed-sub"><?php echo esc_html( $b['subtitle'] ); ?></p>
                                <?php endif; ?>
                                <?php if ( ! empty( $b['ctaText'] ) ) : ?>
                                    <a href="<?php echo esc_url( $b['ctaLink'] ); ?>" class="zorafe-hero-ed-btn">
                                        <?php echo esc_html( $b['ctaText'] ); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="zorafe-hero-ed-right">
                                <?php if ( ! empty( $b_watermark ) ) : ?>
                                    <span class="zorafe-hero-ed-wm" aria-hidden="true"><?php echo esc_html( $b_watermark ); ?></span>
                                <?php endif; ?>
                                <img src="<?php echo esc_url( $b['image'] ); ?>" alt="<?php echo esc_attr( $b['title'] ); ?>" class="zorafe-hero-ed-img <?php echo ! empty( $b['blendWhite'] ) ? 'is-blend-white' : ''; ?>" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async" />
                                <?php if ( ! empty( $b['isSample'] ) ) : ?>
                                    <span class="zorafe-hero-ed-note">SAMPLE ART &middot; USE REAL PRODUCT PHOTOS</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php elseif ( 'poster' === $b_style ) : ?>
                    <a href="<?php echo esc_url( $b['ctaLink'] ); ?>" class="zorafe-hero-poster-link" style="background-color: <?php echo esc_attr( $b_bg ); ?>;" aria-label="<?php echo esc_attr( $b['title'] ); ?>">
                        <picture class="zorafe-hero-poster-pic">
                            <?php if ( ! empty( $b['mobileImage'] ) ) : ?>
                                <source media="(max-width: 767px)" srcset="<?php echo esc_url( $b['mobileImage'] ); ?>" />
                            <?php endif; ?>
                            <img src="<?php echo esc_url( $b['image'] ); ?>" alt="<?php echo esc_attr( $b['title'] ); ?>" class="zorafe-hero-poster-img" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async" />
                        </picture>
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
            <div id="zorafe-hero-dots" class="zorafe-hero-dots" aria-label="Hero slide pagination">
                <?php foreach ( $banners as $d_idx => $unused_b ) : ?>
                    <button type="button" data-hero-dot="<?php echo esc_attr( $d_idx ); ?>" class="zorafe-hero-dot <?php echo 0 === $d_idx ? 'is-active' : ''; ?>" aria-label="Go to slide <?php echo esc_attr( $d_idx + 1 ); ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="zorafe-hero-progress-track" aria-hidden="true">
                <div id="zorafe-hero-progress" class="zorafe-hero-progress-bar"></div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Centered WHY ZORAFE Pill + Infinite Trust Signals Marquee -->
    <div class="flex justify-center bg-[#d9d9d9] py-3.5">
        <span class="rounded-full bg-black px-7 py-2 text-[11px] font-semibold tracking-[0.2em] text-white uppercase">
            WHY ZORAFE
        </span>
    </div>

    <div class="overflow-hidden border-y border-neutral-800 bg-black py-2.5 text-white">
        <div class="animate-marquee items-center gap-8 text-[11px] font-medium tracking-[0.16em] uppercase">
            <?php foreach ( array_merge( $why_items, $why_items ) as $w_item ) :
                $is_hotline = (bool) preg_match( '/(\+?880|01\d{3,}|hotline)/i', $w_item );
                ?>
                <span class="inline-flex items-center gap-8">
                    <?php if ( $is_hotline ) : ?>
                        <span style="font-size:14px; font-weight:800; color:#ffffff; letter-spacing:0.14em;"><?php echo esc_html( $w_item ); ?></span>
                    <?php else : ?>
                        <span><?php echo esc_html( $w_item ); ?></span>
                    <?php endif; ?>
                    <span class="text-neutral-500">-</span>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 2. SPLAYD-STYLE LOOKBOOK — Interactive Perspective Model & 2x2 Outfit Grid -->
    <?php if ( ! empty( $video_sets ) ) :
        $total_looks = count( $video_sets );
        $first_look  = $video_sets[0];
        ?>
    <section class="zorafe-lb-section border-y border-neutral-200 bg-white" id="zorafe-lookbook">
        <div class="grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Column: Active Look 2x2 Products + SHOP THE LOOK CTA -->
            <div class="zorafe-lb-left order-2 flex flex-col justify-between border-t border-neutral-200 bg-white lg:order-1 lg:col-span-4 lg:border-t-0 lg:border-r">
                <div class="zorafe-lb-products-wrap">
                    <?php foreach ( $video_sets as $v_idx => $vset ) : ?>
                        <div data-lookbook-products-panel="<?php echo esc_attr( $v_idx ); ?>" class="zorafe-lb-products-panel <?php echo 0 === $v_idx ? 'is-active' : ''; ?>">
                            <div class="zorafe-fv-grid-modern">
                                <?php foreach ( $vset['products'] as $vp ) :
                                    $vp_img       = wp_get_attachment_image_url( $vp->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
                                    $vp_in_stock  = $vp->is_in_stock();
                                    ?>
                                    <div class="zorafe-fv-card-modern">
                                        <a href="<?php echo esc_url( $vp->get_permalink() ); ?>" class="zorafe-fv-card-img relative">
                                            <img src="<?php echo esc_url( $vp_img ); ?>" alt="<?php echo esc_attr( $vp->get_name() ); ?>" loading="lazy" decoding="async" />
                                            <?php if ( ! $vp_in_stock ) : ?>
                                                <span class="zorafe-lb-sold-badge">SOLD OUT</span>
                                            <?php endif; ?>
                                        </a>
                                        <div class="zorafe-fv-card-meta">
                                            <div class="zorafe-fv-card-text">
                                                <a href="<?php echo esc_url( $vp->get_permalink() ); ?>" class="zorafe-fv-card-title">
                                                    <?php echo esc_html( $vp->get_name() ); ?>
                                                </a>
                                                <p class="zorafe-fv-card-price"><?php echo esc_html( zorafe_format_price( $vp->get_price() ) ); ?></p>
                                            </div>
                                            <?php if ( $vp_in_stock ) : ?>
                                                <button type="button" data-zorafe-quick-add data-product-id="<?php echo esc_attr( $vp->get_id() ); ?>" aria-label="Quick add <?php echo esc_attr( $vp->get_name() ); ?>" class="zorafe-fv-card-plus">+</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="zorafe-lb-cta-wrap">
                    <button type="button" id="zorafe-lb-shop-btn" data-zorafe-open-shop-this="0" class="zorafe-lb-shop-btn">
                        <span>SHOP THE LOOK</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Right Column: Perspective Full-Body Model Lineup Stage -->
            <div class="zorafe-lb-stage-col order-1 lg:order-2 lg:col-span-8">
                <div class="zorafe-lb-header" id="zorafe-lb-header">
                    <div class="zorafe-lb-eyebrow-row">
                        <span class="zorafe-lb-eyebrow-line" aria-hidden="true"></span>
                        <span id="zorafe-lb-drop"><?php echo esc_html( $first_look['dropLabel'] ); ?></span>
                    </div>
                    <h2 id="zorafe-lb-heading" class="zorafe-lb-heading"><?php echo esc_html( $first_look['heading'] ); ?></h2>
                    <p id="zorafe-lb-subtitle" class="zorafe-lb-subtitle"><?php echo esc_html( $first_look['subtitle'] ); ?></p>
                </div>

                <div class="zorafe-lb-stage" data-lookbook-stage>
                    <div class="zorafe-lb-floor-shadow" aria-hidden="true"></div>
                    <?php foreach ( $video_sets as $v_idx => $vset ) :
                        $slot_attr = ( $v_idx <= 4 ) ? (string) $v_idx : 'parked';
                        ?>
                        <button type="button"
                                class="zorafe-lb-model"
                                data-lookbook-model="<?php echo esc_attr( $v_idx ); ?>"
                                data-slot="<?php echo esc_attr( $slot_attr ); ?>"
                                data-drop="<?php echo esc_attr( $vset['dropLabel'] ); ?>"
                                data-heading="<?php echo esc_attr( $vset['heading'] ); ?>"
                                data-subtitle="<?php echo esc_attr( $vset['subtitle'] ); ?>"
                                aria-label="<?php echo esc_attr( 'View look ' . ( $v_idx + 1 ) . ': ' . $vset['heading'] ); ?>">
                            <img src="<?php echo esc_url( $vset['cover'] ); ?>"
                                 alt="<?php echo esc_attr( $vset['heading'] ); ?>"
                                 class="zorafe-lb-model-img <?php echo ! empty( $vset['isCutout'] ) ? 'is-cutout' : 'is-photo'; ?>"
                                 loading="<?php echo 0 === $v_idx ? 'eager' : 'lazy'; ?>"
                                 decoding="async" />
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="zorafe-lb-controls">
                    <span id="zorafe-lb-counter" class="zorafe-lb-counter">
                        <?php echo esc_html( '01 / ' . str_pad( $total_looks, 2, '0', STR_PAD_LEFT ) ); ?>
                    </span>
                    <span class="zorafe-lb-controls-line" aria-hidden="true"></span>
                    <?php if ( $total_looks > 1 ) : ?>
                        <div class="zorafe-lb-nav-group">
                            <button type="button" data-lookbook-nav="prev" aria-label="Previous look" class="zorafe-lb-nav-btn">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <polyline points="15 18 9 12 15 6" />
                                </svg>
                            </button>
                            <button type="button" data-lookbook-nav="next" aria-label="Next look" class="zorafe-lb-nav-btn">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <polyline points="9 18 15 12 9 6" />
                                </svg>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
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

    <!-- 4. SHOP BY CATEGORY — 7 Numbered Category Tiles + Dark View All Tile (4x2 Grid) -->
    <section class="w-full bg-white px-4 py-14 sm:px-6 lg:px-8">
        <div class="zorafe-nbs-header">
            <div>
                <p class="zorafe-nbs-eyebrow">CATEGORIES</p>
                <h2 class="zorafe-nbs-title">Shop by Category</h2>
            </div>
            <a href="<?php echo esc_url( $shop_url ); ?>" class="zorafe-cat-viewall">VIEW ALL &rsaquo;</a>
        </div>

        <div class="zorafe-cat-grid">
            <?php foreach ( $cat_tiles as $ct ) : ?>
                <a href="<?php echo esc_url( $ct['link'] ); ?>" class="zorafe-cat-tile">
                    <img src="<?php echo esc_url( $ct['image'] ); ?>" alt="<?php echo esc_attr( $ct['title'] ); ?>" class="zorafe-cat-bg" loading="lazy" decoding="async" />
                    <div class="zorafe-cat-grad" aria-hidden="true"></div>
                    <div class="zorafe-cat-foot">
                        <span class="zorafe-cat-name"><?php echo esc_html( $ct['title'] ); ?></span>
                        <span class="zorafe-cat-arrow" aria-hidden="true">&rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>

            <a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>" class="zorafe-cat-tile zorafe-cat-tile-dark">
                <div class="zorafe-cat-dark-inner">
                    <span class="zorafe-cat-dark-title">VIEW ALL</span>
                    <span class="zorafe-cat-dark-sub">NEW ARRIVALS</span>
                </div>
            </a>
        </div>
    </section>

    <!-- 5. NEW & BEST SELLERS — Editorial Left-Aligned Header + Underlined Tabs -->
    <section class="w-full bg-white px-4 py-10 sm:px-6 lg:px-8">
        <div class="zorafe-nbs-header">
            <div>
                <p class="zorafe-nbs-eyebrow">JUST IN</p>
                <h2 class="zorafe-nbs-title">New &amp; Best Sellers</h2>
            </div>
            <div class="zorafe-nbs-tabs">
                <button type="button" data-home-tab="new" class="zorafe-home-tab is-active">NEW ARRIVALS</button>
                <button type="button" data-home-tab="best" class="zorafe-home-tab">BEST SELLERS</button>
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

    <!-- 6. @zorafe.com Social Showcase + Official Color Pills -->
    <section class="relative overflow-hidden bg-white py-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 select-none overflow-hidden">
            <div class="animate-marquee-slow items-center gap-12 font-display text-6xl font-normal tracking-wide text-neutral-200/70 sm:text-8xl">
                <?php for ( $i = 0; $i < 4; $i++ ) : ?>
                    <span class="inline-flex items-center gap-12"><span>✦</span><span>Social Media</span></span>
                <?php endfor; ?>
            </div>
        </div>

        <div class="relative z-10 mx-auto max-w-4xl px-4 text-center">
            <p class="font-display text-2xl font-medium tracking-wide text-black sm:text-3xl">@zorafe.com</p>

            <div class="zorafe-social-fan">
                <?php
                $fan_cards = array(
                    'is-left'   => array(
                        'img' => get_template_directory_uri() . '/assets/images/fan-model-left.webp',
                        'alt' => 'Zorafe Fashion Model Left',
                    ),
                    'is-center' => array(
                        'img' => get_template_directory_uri() . '/assets/images/fan-model-center.webp',
                        'alt' => 'Zorafe Fashion Model Center',
                    ),
                    'is-right'  => array(
                        'img' => get_template_directory_uri() . '/assets/images/fan-model-right.webp',
                        'alt' => 'Zorafe Fashion Model Right',
                    ),
                );
                foreach ( $fan_cards as $role_cls => $card ) :
                    ?>
                    <div class="zorafe-fan-card <?php echo esc_attr( $role_cls ); ?>" style="cursor:default;">
                        <img src="<?php echo esc_url( $card['img'] ); ?>" alt="<?php echo esc_attr( $card['alt'] ); ?>" />
                    </div>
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
                <h2 class="zorafe-community-title">THE ZORAFE COMMUNITY</h2>
                <p class="zorafe-community-sub">STYLE IS PERSONAL. ELEGANCE IS TIMELESS.</p>
            </div>
            <div class="zorafe-community-marquee-wrap">
                <div class="zorafe-community-grid">
                    <?php for ( $comm_pass = 0; $comm_pass < 2; $comm_pass++ ) : ?>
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
                    <?php endfor; ?>
                </div>
            </div>
            <p class="zorafe-community-foot">DISCOVER THE WORLD OF ZORAFE</p>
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

