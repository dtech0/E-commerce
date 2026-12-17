<?php
/**
 * Zorafe Theme Functions & WooCommerce Integration
 *
 * @package Zorafe
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'ZORAFE_VERSION', '2.9.55' );

/**
 * Dynamically rewrite non-production dev host URLs (localhost / 127.0.0.1) to the active
 * domain or tunnel host when migrating or previewing on external devices.
 *
 * @param string $url
 * @return string
 */
function zorafe_dynamic_live_preview_url( $url ) {
    if ( ! is_string( $url ) || '' === $url ) {
        return $url;
    }

    $raw_host = '';
    if ( ! empty( $_SERVER['HTTP_X_ORIGINAL_HOST'] ) ) {
        $raw_host = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_ORIGINAL_HOST'] ) );
    } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) {
        $fwd_parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) );
        $raw_host  = trim( (string) $fwd_parts[0] );
    } elseif ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
        $raw_host = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
    }

    $current_host = trim( $raw_host );
    if ( '' === $current_host || ! preg_match( '/^[a-zA-Z0-9.\-]+(?::\d+)?$/', $current_host ) ) {
        return $url;
    }

    $parsed_url_host = wp_parse_url( $url, PHP_URL_HOST );
    if ( empty( $parsed_url_host ) ) {
        return $url;
    }

    $parsed_url_host_lc = strtolower( $parsed_url_host );
    $is_local_url       = (
        'localhost' === $parsed_url_host_lc
        || '127.0.0.1' === $parsed_url_host_lc
        || '.local' === substr( $parsed_url_host_lc, -6 )
    );

    if ( ! $is_local_url ) {
        return $url;
    }

    $current_host_only = strtolower( preg_replace( '/:\d+$/', '', $current_host ) );
    $parsed_port       = wp_parse_url( $url, PHP_URL_PORT );
    $full_url_host     = $parsed_port ? $parsed_url_host_lc . ':' . $parsed_port : $parsed_url_host_lc;

    if ( $full_url_host === strtolower( $current_host ) && $parsed_url_host_lc === $current_host_only ) {
        return $url;
    }

    $is_https = is_ssl()
        || ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ) )
        || ( ! empty( $_SERVER['HTTP_X_FORWARDED_SSL'] ) && 'on' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_SSL'] ) ) ) );
    $scheme   = $is_https ? 'https' : 'http';

    return preg_replace( '#^https?://[^/]+#i', $scheme . '://' . $current_host, $url, 1 );
}

function zorafe_dynamic_live_preview_option_url( $url ) {
    if ( is_admin() && ! wp_doing_ajax() ) {
        return $url;
    }
    return zorafe_dynamic_live_preview_url( $url );
}

add_filter( 'option_home', 'zorafe_dynamic_live_preview_option_url', 99 );
add_filter( 'option_siteurl', 'zorafe_dynamic_live_preview_option_url', 99 );
add_filter( 'home_url', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'site_url', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'admin_url', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'post_link', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'page_link', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'post_type_link', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'term_link', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'wp_get_attachment_url', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'style_loader_src', 'zorafe_dynamic_live_preview_url', 99 );
add_filter( 'script_loader_src', 'zorafe_dynamic_live_preview_url', 99 );

add_filter( 'wp_calculate_image_srcset', function( $sources ) {
    if ( is_array( $sources ) ) {
        foreach ( $sources as &$source ) {
            if ( isset( $source['url'] ) ) {
                $source['url'] = zorafe_dynamic_live_preview_url( $source['url'] );
            }
        }
    }
    return $sources;
}, 99 );

/**
 * Flush rewrite rules once after WooCommerce CPTs register so /product/<slug>/ never 404s.
 */
add_action( 'init', function() {
    if ( ! get_option( 'zorafe_permalinks_flushed_v203' ) ) {
        flush_rewrite_rules( false );
        update_option( 'zorafe_permalinks_flushed_v203', 1 );
    }
}, 99 );

/**
 * 1. Theme Setup & WooCommerce Support
 */
function zorafe_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );

    add_theme_support( 'woocommerce', array(
        'thumbnail_image_width' => 600,
        'single_image_width'    => 900,
        'product_grid'          => array(
            'default_rows'    => 3,
            'min_rows'        => 1,
            'default_columns' => 4,
            'min_columns'     => 2,
            'max_columns'     => 6,
        ),
    ) );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );

    register_nav_menus( array(
        'primary'           => __( 'Primary Header Menu', 'zorafe' ),
        'footer_categories' => __( 'Footer Top Categories', 'zorafe' ),
        'footer_info'       => __( 'Footer Information', 'zorafe' ),
        'footer_useful'     => __( 'Footer Useful Links', 'zorafe' ),
    ) );
}
add_action( 'after_setup_theme', 'zorafe_setup' );

/**
 * 2. Enqueue Fonts, Compiled Tailwind CSS & Theme JS
 */
function zorafe_enqueue_assets() {
    wp_enqueue_style(
        'zorafe-google-fonts',
        'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'zorafe-main-css',
        get_template_directory_uri() . '/assets/css/zorafe.css',
        array( 'zorafe-google-fonts' ),
        ZORAFE_VERSION
    );

    wp_enqueue_style(
        'zorafe-woo-css',
        get_template_directory_uri() . '/assets/css/zorafe-woocommerce.css',
        array( 'zorafe-main-css' ),
        ZORAFE_VERSION
    );

    wp_enqueue_script(
        'zorafe-main-js',
        get_template_directory_uri() . '/assets/js/zorafe.js',
        array(),
        ZORAFE_VERSION,
        true
    );

    wp_localize_script( 'zorafe-main-js', 'zorafeConfig', array(
        'ajaxUrl'     => admin_url( 'admin-ajax.php', 'relative' ),
        'nonce'       => wp_create_nonce( 'zorafe_ajax_nonce' ),
        'cartUrl'     => wp_make_link_relative( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ) ),
        'checkoutUrl' => wp_make_link_relative( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ) ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'zorafe_enqueue_assets' );

/**
 * 3. Custom Post Types: Hero Banners & Features Videos (Watch & Shop)
 */
function zorafe_register_cpts() {
    register_post_type( 'zorafe_banner', array(
        'labels' => array(
            'name'          => __( 'Hero Banners', 'zorafe' ),
            'singular_name' => __( 'Hero Banner', 'zorafe' ),
            'add_new_item'  => __( 'Add New Hero Banner', 'zorafe' ),
            'edit_item'     => __( 'Edit Hero Banner', 'zorafe' ),
        ),
        'public'        => false,
        'show_ui'       => true,
        'menu_icon'     => 'dashicons-images-alt2',
        'menu_position' => 25,
        'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
    ) );

    register_post_type( 'zorafe_video', array(
        'labels' => array(
            'name'          => __( 'Lookbook Models', 'zorafe' ),
            'singular_name' => __( 'Lookbook Model', 'zorafe' ),
            'add_new_item'  => __( 'Add New Lookbook Model', 'zorafe' ),
            'edit_item'     => __( 'Edit Lookbook Model', 'zorafe' ),
        ),
        'public'        => false,
        'show_ui'       => true,
        'menu_icon'     => 'dashicons-groups',
        'menu_position' => 26,
        'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
    ) );
}
add_action( 'init', 'zorafe_register_cpts' );

/**
 * 4. Admin Meta Boxes (Hero Banner Fields, Video Reel + Linked Products, Product Video URL)
 */
function zorafe_add_meta_boxes() {
    add_meta_box(
        'zorafe_banner_fields',
        __( 'Banner Details', 'zorafe' ),
        'zorafe_banner_meta_cb',
        'zorafe_banner',
        'normal',
        'high'
    );

    add_meta_box(
        'zorafe_video_fields',
        __( 'Lookbook Model & Linked Products (Shop the Look)', 'zorafe' ),
        'zorafe_video_meta_cb',
        'zorafe_video',
        'normal',
        'high'
    );

    add_meta_box(
        'zorafe_product_video_field',
        __( 'Zorafe Product Video', 'zorafe' ),
        'zorafe_product_video_meta_cb',
        'product',
        'side',
        'default'
    );
}
add_action( 'add_meta_boxes', 'zorafe_add_meta_boxes' );

function zorafe_banner_meta_cb( $post ) {
    wp_nonce_field( 'zorafe_save_meta', 'zorafe_meta_nonce' );
    $subtitle = get_post_meta( $post->ID, '_zorafe_banner_subtitle', true );
    $cta_text = get_post_meta( $post->ID, '_zorafe_banner_cta_text', true );
    $cta_link = get_post_meta( $post->ID, '_zorafe_banner_cta_link', true );
    ?>
    <p>
        <label><strong>Subtitle:</strong></label><br/>
        <input type="text" name="zorafe_banner_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" class="widefat" placeholder="WHERE MINIMAL MEETS CULTURE..." />
    </p>
    <p>
        <label><strong>Button Text:</strong></label><br/>
        <input type="text" name="zorafe_banner_cta_text" value="<?php echo esc_attr( $cta_text ); ?>" class="widefat" placeholder="Shop Now" />
    </p>
    <p>
        <label><strong>Button Link URL:</strong></label><br/>
        <input type="text" name="zorafe_banner_cta_link" value="<?php echo esc_attr( $cta_link ); ?>" class="widefat" placeholder="/shop/" />
    </p>
    <p class="description">Set the banner image using the <strong>Featured Image</strong> box on the right.</p>
    <?php
}

function zorafe_video_meta_cb( $post ) {
    wp_nonce_field( 'zorafe_save_meta', 'zorafe_meta_nonce' );
    $drop_label = get_post_meta( $post->ID, '_zorafe_video_drop', true );
    $subtitle   = get_post_meta( $post->ID, '_zorafe_video_subtitle', true );
    $video_url  = get_post_meta( $post->ID, '_zorafe_video_url', true );
    $duration   = get_post_meta( $post->ID, '_zorafe_video_duration', true );
    $linked_ids = (array) get_post_meta( $post->ID, '_zorafe_video_products', true );

    $all_products = function_exists( 'wc_get_products' )
        ? wc_get_products( array( 'limit' => 50, 'status' => 'publish' ) )
        : array();
    ?>
    <p>
        <label><strong>Drop Label:</strong></label><br/>
        <input type="text" name="zorafe_video_drop" value="<?php echo esc_attr( $drop_label ); ?>" class="widefat" placeholder="ZORAFE — DROP 01" />
    </p>
    <p>
        <label><strong>Subtitle:</strong></label><br/>
        <input type="text" name="zorafe_video_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" class="widefat" placeholder="Crisp silhouettes and effortless street styling." />
    </p>
    <p>
        <label><strong>Video Embed URL or MP4 URL (YouTube embed / Media Library MP4):</strong></label><br/>
        <input type="url" name="zorafe_video_url" value="<?php echo esc_attr( $video_url ); ?>" class="widefat" placeholder="https://www.youtube.com/embed/..." />
    </p>
    <p>
        <label><strong>Duration Badge:</strong></label><br/>
        <input type="text" name="zorafe_video_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text" placeholder="0:42" />
    </p>
    <p>
        <label><strong>Select Linked Products (up to 4 shown beside video):</strong></label><br/>
        <select name="zorafe_video_products[]" multiple="multiple" style="width:100%; min-height:140px;">
            <?php foreach ( $all_products as $prod ) : ?>
                <option value="<?php echo esc_attr( $prod->get_id() ); ?>" <?php selected( in_array( $prod->get_id(), $linked_ids ) ); ?>>
                    <?php echo esc_html( $prod->get_name() . ' (' . $prod->get_sku() . ')' ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">Hold Ctrl (Windows) or Cmd (Mac) to select up to 4 products. Set cover photo via Featured Image.</span>
    </p>
    <?php
}

function zorafe_product_video_meta_cb( $post ) {
    wp_nonce_field( 'zorafe_save_meta', 'zorafe_meta_nonce' );
    $video_url = get_post_meta( $post->ID, '_zorafe_product_video_url', true );
    ?>
    <p>
        <label for="zorafe_product_video_url"><strong>Video URL (YouTube embed or MP4):</strong></label>
        <input type="url" id="zorafe_product_video_url" name="zorafe_product_video_url" value="<?php echo esc_attr( $video_url ); ?>" class="widefat" placeholder="https://www.youtube.com/embed/..." />
    </p>
    <?php
}

function zorafe_save_meta_boxes( $post_id ) {
    if ( ! isset( $_POST['zorafe_meta_nonce'] ) || ! wp_verify_nonce( $_POST['zorafe_meta_nonce'], 'zorafe_save_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( isset( $_POST['zorafe_banner_subtitle'] ) ) {
        update_post_meta( $post_id, '_zorafe_banner_subtitle', sanitize_text_field( wp_unslash( $_POST['zorafe_banner_subtitle'] ) ) );
    }
    if ( isset( $_POST['zorafe_banner_cta_text'] ) ) {
        update_post_meta( $post_id, '_zorafe_banner_cta_text', sanitize_text_field( wp_unslash( $_POST['zorafe_banner_cta_text'] ) ) );
    }
    if ( isset( $_POST['zorafe_banner_cta_link'] ) ) {
        update_post_meta( $post_id, '_zorafe_banner_cta_link', esc_url_raw( wp_unslash( $_POST['zorafe_banner_cta_link'] ) ) );
    }

    if ( isset( $_POST['zorafe_video_drop'] ) ) {
        update_post_meta( $post_id, '_zorafe_video_drop', sanitize_text_field( wp_unslash( $_POST['zorafe_video_drop'] ) ) );
    }
    if ( isset( $_POST['zorafe_video_subtitle'] ) ) {
        update_post_meta( $post_id, '_zorafe_video_subtitle', sanitize_text_field( wp_unslash( $_POST['zorafe_video_subtitle'] ) ) );
    }
    if ( isset( $_POST['zorafe_video_url'] ) ) {
        update_post_meta( $post_id, '_zorafe_video_url', esc_url_raw( wp_unslash( $_POST['zorafe_video_url'] ) ) );
    }
    if ( isset( $_POST['zorafe_video_duration'] ) ) {
        update_post_meta( $post_id, '_zorafe_video_duration', sanitize_text_field( wp_unslash( $_POST['zorafe_video_duration'] ) ) );
    }
    if ( isset( $_POST['zorafe_video_products'] ) && is_array( $_POST['zorafe_video_products'] ) ) {
        $ids = array_map( 'intval', $_POST['zorafe_video_products'] );
        update_post_meta( $post_id, '_zorafe_video_products', $ids );
    }

    if ( isset( $_POST['zorafe_product_video_url'] ) ) {
        update_post_meta( $post_id, '_zorafe_product_video_url', esc_url_raw( wp_unslash( $_POST['zorafe_product_video_url'] ) ) );
    }
}
add_action( 'save_post', 'zorafe_save_meta_boxes' );

/**
 * 5. Theme Customizer: Store Settings, Outlets Marquee, Pixel, GA4
 */
function zorafe_customize_register( $wp_customize ) {
    $wp_customize->add_section( 'zorafe_store_settings', array(
        'title'    => __( 'Zorafe Store Settings', 'zorafe' ),
        'priority' => 30,
    ) );

    $fields = array(
        'zorafe_why_marquee'  => array( 'Why Zorafe Trust Bar (comma-separated)', 'CASH ON DELIVERY, DELIVERY ALL OVER BANGLADESH, WORLDWIDE SHIPPING, EASY EXCHANGE, NEW DROPS EVERY WEEK' ),
        'zorafe_outlets_list' => array( 'Outlet Branches (comma-separated)', 'Chattogram Flagship Branch' ),
        'zorafe_phone'        => array( 'Support Phone', '+8801815608888' ),
        'zorafe_email'        => array( 'Support Email', 'zorafe82@gmail.com' ),
        'zorafe_address'      => array( 'Store Address', 'Khulshi Nasirabad Properties, Road No- 9, J Noor Tower, Chattogram' ),
        'zorafe_whatsapp'     => array( 'WhatsApp Number (with 880)', '8801815608888' ),
        'zorafe_messenger'    => array( 'Facebook Messenger URL', 'https://www.facebook.com/share/1ChAqbBqsR/' ),
        'zorafe_facebook'     => array( 'Facebook Page URL', 'https://www.facebook.com/share/1ChAqbBqsR/' ),
        'zorafe_instagram'    => array( 'Instagram URL', 'https://www.instagram.com/zorafe_?avpt=aDlqajRwZmZldzI=' ),
        'zorafe_tiktok'       => array( 'TikTok URL', 'https://www.tiktok.com/@zorafe_?_r=1&_t=ZS-9C1kjbxyIDt' ),
        'zorafe_fb_pixel'     => array( 'Facebook Pixel ID', '' ),
        'zorafe_ga4_id'       => array( 'Google Analytics (GA4) ID', '' ),
    );

    foreach ( $fields as $key => $info ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $info[1],
            'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( $key, array(
            'label'   => $info[0],
            'section' => 'zorafe_store_settings',
            'type'    => 'text',
        ) );
    }
}
add_action( 'customize_register', 'zorafe_customize_register' );

// Add "Store Admin" quick link in WordPress Admin Bar & My Account Dashboard for Store Managers
add_action( 'admin_bar_menu', function( $wp_admin_bar ) {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    $wp_admin_bar->add_node( array(
        'id'    => 'zorafe-store-admin',
        'title' => 'Store Admin (Frontend)',
        'href'  => home_url( '/store-admin/' ),
        'meta'  => array( 'title' => 'Open Zorafe Store Manager Frontend' ),
    ) );
}, 90 );

add_action( 'woocommerce_before_my_account', function() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    ?>
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; border:1px solid #000000; background:#0a0a0a; color:#ffffff; padding:16px 20px; margin-bottom:22px;">
        <div>
            <strong style="display:block; font-size:13px; letter-spacing:0.12em; text-transform:uppercase;">Zorafe Store Manager</strong>
            <span style="font-size:12px; color:#d4d4d4;">Manage orders, courier dispatch, products, categories, banners &amp; videos.</span>
        </div>
        <a href="<?php echo esc_url( home_url( '/store-admin/' ) ); ?>" style="display:inline-block; background:#ffffff; color:#000000; padding:10px 18px; font-size:11px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; text-decoration:none; white-space:nowrap;">
            Open Store Admin &rarr;
        </a>
    </div>
    <?php
} );

/**
 * Inject Facebook Pixel & Google Analytics (Req #9)
 */
function zorafe_inject_tracking_scripts() {
    $pixel_id = get_theme_mod( 'zorafe_fb_pixel', '' );
    $ga4_id   = get_theme_mod( 'zorafe_ga4_id', '' );

    if ( ! empty( $pixel_id ) ) : ?>
        <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
        document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '<?php echo esc_js( $pixel_id ); ?>');
        fbq('track', 'PageView');
        </script>
    <?php endif;

    if ( ! empty( $ga4_id ) ) : ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga4_id ); ?>"></script>
        <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo esc_js( $ga4_id ); ?>');
        </script>
    <?php endif;
}
add_action( 'wp_head', 'zorafe_inject_tracking_scripts' );

/**
 * 6. Helpers: Format Price as "Tk X,XXX.00", Badges & Distinct Cart Count
 */
function zorafe_format_price( $amount ) {
    return 'Tk ' . number_format( (float) $amount, 2 );
}

function zorafe_is_product_new( $product ) {
    if ( ! $product ) return false;
    $created = $product->get_date_created();
    if ( ! $created ) return false;
    return ( time() - $created->getTimestamp() ) <= ( 30 * DAY_IN_SECONDS );
}

function zorafe_get_cart_distinct_count() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) return 0;
    $buy_now_key = WC()->session ? (string) WC()->session->get( 'zorafe_buy_now_temp_key', '' ) : '';
    $product_ids = array();
    foreach ( WC()->cart->get_cart() as $cart_key => $cart_item ) {
        if ( '' !== $buy_now_key && (string) $cart_key === $buy_now_key ) {
            continue;
        }
        $product_ids[ $cart_item['product_id'] ] = true;
    }
    if ( '' !== $buy_now_key && WC()->session ) {
        $stashed = WC()->session->get( 'zorafe_stashed_unselected_items', array() );
        if ( is_array( $stashed ) ) {
            foreach ( $stashed as $s_item ) {
                if ( ! empty( $s_item['product_id'] ) ) {
                    $product_ids[ (int) $s_item['product_id'] ] = true;
                }
            }
        }
    }
    return count( $product_ids );
}

/**
 * Resolve WooCommerce product category URL safely (handles hierarchical subcategories).
 *
 * @param string $slug
 * @return string
 */
function zorafe_cat_url( $slug ) {
    $term = get_term_by( 'slug', $slug, 'product_cat' );
    if ( $term && ! is_wp_error( $term ) ) {
        $link = get_term_link( $term );
        if ( ! is_wp_error( $link ) ) {
            return $link;
        }
    }
    return home_url( '/product-category/' . $slug . '/' );
}

/**
 * Auto-create Cleaning Products & Care Products subcategories under Sneacare once.
 */
function zorafe_ensure_sneacare_subcategories_v1() {
    if ( ! taxonomy_exists( 'product_cat' ) || get_option( 'zorafe_sneacare_subcats_v1' ) ) {
        return;
    }

    $parent_term = term_exists( 'sneacare', 'product_cat' );
    if ( ! $parent_term ) {
        $parent_term = wp_insert_term( 'Sneacare', 'product_cat', array( 'slug' => 'sneacare' ) );
    }
    if ( is_wp_error( $parent_term ) || empty( $parent_term ) ) {
        return;
    }
    $parent_id = (int) ( is_array( $parent_term ) ? $parent_term['term_id'] : $parent_term );

    $children = array(
        'cleaning-products' => 'Cleaning Products',
        'care-products'     => 'Care Products',
    );
    $changed = false;
    foreach ( $children as $slug => $name ) {
        if ( ! term_exists( $slug, 'product_cat' ) ) {
            wp_insert_term(
                $name,
                'product_cat',
                array(
                    'slug'   => $slug,
                    'parent' => $parent_id,
                )
            );
            $changed = true;
        }
    }

    update_option( 'zorafe_sneacare_subcats_v1', 1 );
    if ( $changed ) {
        flush_rewrite_rules( false );
    }
}
add_action( 'init', 'zorafe_ensure_sneacare_subcategories_v1', 26 );

/**
 * 7. Render SVG Zorafe Logo Helper
 */
function zorafe_logo_svg( $variant = 'dark', $size = 'md' ) {
    $color       = ( 'dark' === $variant ) ? '#FFFFFF' : '#000000';
    $stroke      = ( 'lg' === $size ) ? '3.8' : '3.4';
    $mark_class  = ( 'lg' === $size ) ? 'h-9 w-auto' : 'h-7 w-auto';
    $text_class  = ( 'lg' === $size ) ? 'text-2xl font-bold' : 'text-xl font-semibold';

    ob_start();
    ?>
    <span class="inline-flex items-center gap-2.5">
        <svg viewBox="0 0 100 76" fill="none" xmlns="http://www.w3.org/2000/svg" class="<?php echo esc_attr( $mark_class ); ?>" aria-hidden="true">
            <path d="M18 10 H62 V28" stroke="<?php echo esc_attr( $color ); ?>" stroke-width="<?php echo esc_attr( $stroke ); ?>" stroke-linecap="square" stroke-linejoin="miter" />
            <path d="M18 20 H78 L12 64 V52 H78" stroke="<?php echo esc_attr( $color ); ?>" stroke-width="<?php echo esc_attr( $stroke ); ?>" stroke-linecap="square" stroke-linejoin="miter" />
            <path d="M75 31 L27 64 H78" stroke="<?php echo esc_attr( $color ); ?>" stroke-width="<?php echo esc_attr( $stroke ); ?>" stroke-linecap="square" stroke-linejoin="miter" />
        </svg>
        <span class="font-display tracking-[0.26em] uppercase leading-none <?php echo esc_attr( $text_class ); ?>" style="color: <?php echo esc_attr( $color ); ?>;">
            ZORAFE
        </span>
    </span>
    <?php
    return ob_get_clean();
}

/**
 * Output Zorafe geometric brand mark as browser tab favicon when no custom Site Icon is set.
 */
function zorafe_output_default_favicon() {
    if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
        return;
    }
    $icon_url = get_template_directory_uri() . '/assets/images/zorafe-favicon.svg?ver=' . ZORAFE_VERSION;
    echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( $icon_url ) . '" />' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url( $icon_url ) . '" />' . "\n";
}
add_action( 'wp_head', 'zorafe_output_default_favicon', 5 );
add_action( 'admin_head', 'zorafe_output_default_favicon', 5 );
add_action( 'login_head', 'zorafe_output_default_favicon', 5 );

/**
 * Style the native /wp-login.php screen with ZORAFE's luxury monochrome theme.
 */
function zorafe_custom_wp_login_styles() {
    $icon_url = get_template_directory_uri() . '/assets/images/zorafe-favicon.svg?ver=' . ZORAFE_VERSION;
    ?>
    <style>
        body.login { background: radial-gradient(circle at top, #1a1a1a 0%, #050505 70%); }
        body.login #login h1 a {
            background-image: url('<?php echo esc_url( $icon_url ); ?>');
            background-size: 64px 64px;
            width: 64px;
            height: 64px;
            border-radius: 14px;
            margin-bottom: 18px;
        }
        body.login form#loginform {
            border-radius: 14px;
            border: 1px solid #262626;
            padding: 28px 26px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5);
        }
        body.login form#loginform .input {
            border-radius: 8px;
            border: 1px solid #d4d4d4;
            padding: 8px 12px;
            font-size: 14px;
        }
        body.login form#loginform .input:focus {
            border-color: #000000;
            box-shadow: 0 0 0 2px rgba(0, 0, 0, 0.08);
        }
        body.login #wp-submit.button-primary {
            background: #000000;
            border-color: #000000;
            border-radius: 999px;
            padding: 4px 20px;
            font-weight: 600;
            text-shadow: none;
            box-shadow: none;
        }
        body.login #wp-submit.button-primary:hover { background: #262626; }
        body.login #nav a, body.login #backtoblog a { color: #d4d4d4 !important; }
        body.login #nav a:hover, body.login #backtoblog a:hover { color: #ffffff !important; }
    </style>
    <?php
}
add_action( 'login_enqueue_scripts', 'zorafe_custom_wp_login_styles' );
add_filter( 'login_headerurl', function() { return home_url( '/' ); } );
add_filter( 'login_headertext', function() { return 'ZORAFE'; } );
add_filter( 'show_admin_bar', '__return_false' );

/**
 * SEO-friendly Homepage Document Title.
 */
add_filter( 'pre_get_document_title', function( $title ) {
    if ( is_front_page() || is_home() ) {
        return 'Zorafe | Monochrome Sneakers in Bangladesh';
    }
    return $title;
}, 20 );

/**
 * Ensure WooCommerce session cookie exists for guest cart selection & stashing.
 */
function zorafe_ensure_wc_session_cookie() {
    if ( function_exists( 'WC' ) && WC()->session && ! WC()->session->has_session() ) {
        WC()->session->set_customer_session_cookie( true );
    }
}

/**
 * Ensure WooCommerce session & cart are initialized in admin-ajax.php context with no-cache headers.
 *
 * @param bool $create_session_cookie Whether to ensure a guest session cookie exists.
 * @return bool True when WC()->cart is ready.
 */
function zorafe_bootstrap_ajax_cart( $create_session_cookie = true ) {
    nocache_headers();
    if ( ! function_exists( 'WC' ) ) {
        return false;
    }
    if ( function_exists( 'wc_load_cart' ) && ( is_null( WC()->cart ) || is_null( WC()->session ) ) ) {
        wc_load_cart();
    }
    if ( $create_session_cookie ) {
        zorafe_ensure_wc_session_cookie();
    }
    return (bool) WC()->cart;
}

/**
 * Calculate cart totals and explicitly flush WooCommerce session + cookies for live hosts.
 */
function zorafe_persist_ajax_cart() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return;
    }
    zorafe_ensure_wc_session_cookie();
    WC()->cart->calculate_totals();
    WC()->cart->set_session();
    WC()->cart->maybe_set_cart_cookies();
    if ( WC()->session && method_exists( WC()->session, 'save_data' ) ) {
        WC()->session->save_data();
    }
}

/**
 * Get unselected cart item keys stored in WooCommerce session.
 *
 * @return array<int, string>
 */
function zorafe_get_unselected_cart_keys() {
    if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) {
        return array();
    }
    $raw        = WC()->session->get( 'zorafe_unselected_keys', array() );
    $unselected = is_array( $raw ) ? array_map( 'strval', $raw ) : array();
    $valid_keys = array_keys( WC()->cart->get_cart() );
    if ( '' !== (string) WC()->session->get( 'zorafe_buy_now_temp_key', '' ) ) {
        $stashed = WC()->session->get( 'zorafe_stashed_unselected_items', array() );
        if ( is_array( $stashed ) ) {
            foreach ( array_keys( $stashed ) as $s_idx ) {
                $valid_keys[] = 'stash_' . (int) $s_idx;
            }
        }
    }
    return array_values( array_intersect( $unselected, $valid_keys ) );
}

/**
 * Persist unselected cart item keys into WooCommerce session.
 *
 * @param array<int, string> $keys
 */
function zorafe_set_unselected_cart_keys( $keys ) {
    if ( ! function_exists( 'WC' ) || ! WC()->session ) {
        return;
    }
    zorafe_ensure_wc_session_cookie();
    $clean = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', (array) $keys ) ) ) );
    WC()->session->set( 'zorafe_unselected_keys', $clean );
}

/**
 * Restore any stashed unselected items back into WC()->cart (preserving their unchecked state).
 *
 * @return bool True if any items were restored.
 */
function zorafe_restore_stashed_unselected_items() {
    if ( ! function_exists( 'WC' ) || ! WC()->session ) {
        return false;
    }
    $buy_now_key = (string) WC()->session->get( 'zorafe_buy_now_temp_key', '' );
    $stashed     = WC()->session->get( 'zorafe_stashed_unselected_items', array() );
    $has_stashed = is_array( $stashed ) && ! empty( $stashed );

    if ( '' === $buy_now_key && ! $has_stashed ) {
        return false;
    }

    // Clear session flags first to prevent duplicate restores on nested hooks.
    WC()->session->set( 'zorafe_buy_now_temp_key', '' );
    WC()->session->set( 'zorafe_stashed_unselected_items', array() );

    if ( function_exists( 'wc_load_cart' ) && is_null( WC()->cart ) ) {
        wc_load_cart();
    }
    if ( ! WC()->cart ) {
        return false;
    }

    $changed = false;
    if ( '' !== $buy_now_key && WC()->cart->get_cart_item( $buy_now_key ) ) {
        WC()->cart->remove_cart_item( $buy_now_key );
        $changed = true;
    }

    $restored_keys = array();
    if ( $has_stashed ) {
        foreach ( $stashed as $item ) {
            $prod_id   = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
            $var_id    = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
            $qty       = isset( $item['quantity'] ) ? max( 1, absint( $item['quantity'] ) ) : 1;
            $variation = ( isset( $item['variation'] ) && is_array( $item['variation'] ) ) ? $item['variation'] : array();
            $sel_size  = isset( $item['zorafe_selected_size'] ) ? sanitize_text_field( (string) $item['zorafe_selected_size'] ) : '';

            if ( ! $prod_id ) {
                continue;
            }
            $obj = wc_get_product( $var_id ? $var_id : $prod_id );
            if ( ! $obj || ! $obj->is_in_stock() ) {
                continue;
            }
            if ( $obj->managing_stock() ) {
                $avail = max( 0, (int) $obj->get_stock_quantity() );
                if ( $avail <= 0 ) {
                    continue;
                }
                $qty = min( $qty, $avail );
            }

            $restore_data = ( 0 === $var_id && '' !== $sel_size ) ? array( 'zorafe_selected_size' => $sel_size ) : array();
            $restored_key = WC()->cart->add_to_cart( $prod_id, $qty, $var_id, $variation, $restore_data );
            if ( $restored_key ) {
                $restored_keys[] = $restored_key;
            }
        }
    }

    if ( ! empty( $restored_keys ) ) {
        $existing_unselected = zorafe_get_unselected_cart_keys();
        zorafe_set_unselected_cart_keys( array_merge( $existing_unselected, $restored_keys ) );
        $changed = true;
    }

    if ( $changed ) {
        WC()->cart->calculate_totals();
        WC()->cart->set_session();
        WC()->cart->maybe_set_cart_cookies();
        return true;
    }

    return false;
}

/**
 * Remove WooCommerce persistent cart user meta for a given user ID.
 *
 * @param int $user_id WordPress user ID.
 */
function zorafe_clear_persistent_cart_for_user( $user_id ) {
    $user_id = absint( $user_id );
    if ( $user_id > 0 ) {
        delete_user_meta( $user_id, '_woocommerce_persistent_cart_' . get_current_blog_id() );
    }
}

/**
 * Guarantee ordered items from a completed/received order are removed from the active cart,
 * session, persistent cart user meta, and stashed unselected items.
 *
 * @param int $order_id WooCommerce Order ID.
 * @return bool True if cleanup executed for a valid non-failed order.
 */
function zorafe_remove_ordered_items_from_cart( $order_id ) {
    $order_id = absint( $order_id );
    if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
        return false;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return false;
    }

    // Do not clear cart if the order failed or was cancelled.
    if ( in_array( $order->get_status(), array( 'failed', 'cancelled' ), true ) ) {
        return false;
    }

    if ( function_exists( 'wc_load_cart' ) && ( ! function_exists( 'WC' ) || is_null( WC()->cart ) ) ) {
        wc_load_cart();
    }

    $ordered_qty = array();
    foreach ( $order->get_items() as $item ) {
        if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
            continue;
        }
        $p_id = (int) $item->get_product_id();
        $v_id = (int) $item->get_variation_id();
        $qty  = max( 1, (int) $item->get_quantity() );
        if ( $p_id > 0 ) {
            $pair_key                 = $p_id . ':' . $v_id;
            $ordered_qty[ $pair_key ] = ( isset( $ordered_qty[ $pair_key ] ) ? $ordered_qty[ $pair_key ] : 0 ) + $qty;
        }
    }

    if ( ! function_exists( 'WC' ) || ! WC()->session ) {
        zorafe_clear_persistent_cart_for_user( $order->get_user_id() );
        return true;
    }

    if ( WC()->session->get( 'zorafe_cleared_order_' . $order_id ) ) {
        return false;
    }

    // Clear temporary Buy Now marker before restoring any stashed bag items.
    WC()->session->set( 'zorafe_buy_now_temp_key', '' );

    // Remove ordered items if any somehow also remained inside stashed unselected items.
    $stashed = WC()->session->get( 'zorafe_stashed_unselected_items', array() );
    if ( is_array( $stashed ) && ! empty( $stashed ) && ! empty( $ordered_qty ) ) {
        $filtered_stash = array();
        foreach ( $stashed as $s_item ) {
            $s_pid  = isset( $s_item['product_id'] ) ? (int) $s_item['product_id'] : 0;
            $s_vid  = isset( $s_item['variation_id'] ) ? (int) $s_item['variation_id'] : 0;
            $s_pair = $s_pid . ':' . $s_vid;
            if ( isset( $ordered_qty[ $s_pair ] ) && $ordered_qty[ $s_pair ] > 0 ) {
                continue;
            }
            $filtered_stash[] = $s_item;
        }
        WC()->session->set( 'zorafe_stashed_unselected_items', $filtered_stash );
    }

    if ( WC()->cart ) {
        $unselected = zorafe_get_unselected_cart_keys();
        foreach ( WC()->cart->get_cart() as $cart_key => $cart_item ) {
            $c_pid  = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
            $c_vid  = ! empty( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;
            $c_qty  = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 0;
            $c_pair = $c_pid . ':' . $c_vid;

            if ( isset( $ordered_qty[ $c_pair ] ) && $ordered_qty[ $c_pair ] > 0 ) {
                $deduct                 = min( $c_qty, $ordered_qty[ $c_pair ] );
                $ordered_qty[ $c_pair ] -= $deduct;
                $new_qty                = $c_qty - $deduct;

                if ( $new_qty <= 0 ) {
                    WC()->cart->remove_cart_item( $cart_key );
                    $unselected = array_values( array_diff( $unselected, array( $cart_key ) ) );
                } else {
                    WC()->cart->set_quantity( $cart_key, $new_qty, false );
                }
            }
        }

        zorafe_set_unselected_cart_keys( $unselected );

        if ( WC()->cart->is_empty() ) {
            WC()->cart->empty_cart( true );
            zorafe_set_unselected_cart_keys( array() );
            zorafe_clear_persistent_cart_for_user( get_current_user_id() );
            zorafe_clear_persistent_cart_for_user( $order->get_user_id() );
        } else {
            WC()->cart->calculate_totals();
            WC()->cart->set_session();
            WC()->cart->maybe_set_cart_cookies();
        }
    } else {
        zorafe_clear_persistent_cart_for_user( get_current_user_id() );
        zorafe_clear_persistent_cart_for_user( $order->get_user_id() );
    }

    WC()->session->set( 'zorafe_cleared_order_' . $order_id, '1' );
    if ( method_exists( WC()->session, 'save_data' ) ) {
        WC()->session->save_data();
    }

    return true;
}

// Clear ordered items before header renders on Order Received, and restore stashed items cleanly.
add_action( 'template_redirect', function() {
    if ( is_admin() || wp_doing_ajax() || ! empty( $_GET['wc-ajax'] ) ) {
        return;
    }

    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
        $order_id = absint( get_query_var( 'order-received' ) );
        if ( $order_id && function_exists( 'wc_get_order' ) ) {
            $order     = wc_get_order( $order_id );
            $order_key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
            if ( $order && ( '' === $order_key || hash_equals( $order->get_order_key(), $order_key ) ) ) {
                zorafe_remove_ordered_items_from_cart( $order_id );
            }
        }
        zorafe_restore_stashed_unselected_items();
        return;
    }

    if ( function_exists( 'is_checkout' ) && ! is_checkout() ) {
        zorafe_restore_stashed_unselected_items();
    }
}, 20 );

// Guarantee ordered items are cleared on payment completion (e.g. IPN/webhook or gateway completion).
add_action( 'woocommerce_payment_complete', function( $order_id ) {
    zorafe_remove_ordered_items_from_cart( $order_id );
}, 5 );

// Fallback cleanup on thankyou hook (in case template_redirect missed a custom order-received route).
add_action( 'woocommerce_thankyou', function( $order_id ) {
    zorafe_remove_ordered_items_from_cart( $order_id );
}, 5 );

// Restore stashed unselected items after thankyou clears ordered items, and refresh Header badge + Cart drawer DOM.
add_action( 'woocommerce_thankyou', function() {
    zorafe_restore_stashed_unselected_items();
    $cart_count  = function_exists( 'zorafe_get_cart_distinct_count' ) ? (int) zorafe_get_cart_distinct_count() : 0;
    $drawer_html = function_exists( 'zorafe_render_cart_drawer_inner' ) ? zorafe_render_cart_drawer_inner() : '';
    ?>
    <script>
    (function(){
      var count = <?php echo (int) $cart_count; ?>;
      ["zorafe-header-cart-badge", "zorafe-mobile-cart-badge"].forEach(function(id){
        var el = document.getElementById(id);
        if (!el) return;
        el.textContent = count > 9 ? "9+" : String(count);
        el.style.display = count > 0 ? "flex" : "none";
      });
      var panel = document.getElementById("zorafe-cart-panel");
      if (panel) {
        panel.innerHTML = <?php echo wp_json_encode( $drawer_html ); ?>;
      }
    })();
    </script>
    <?php
}, 99 );

// Disable standalone /cart/ page: redirect visitors to homepage and auto-open Cart Sidebar.
add_action( 'template_redirect', function() {
    if ( is_admin() || wp_doing_ajax() || ! empty( $_GET['wc-ajax'] ) ) {
        return;
    }
    if ( function_exists( 'is_cart' ) && is_cart() ) {
        wp_safe_redirect( add_query_arg( 'open_cart', '1', home_url( '/' ) ) );
        exit;
    }
}, 15 );

// Suppress WooCommerce "View cart" notice links since Cart is drawer-only.
add_filter( 'wc_add_to_cart_message_html', '__return_empty_string' );

/**
 * 8. WooCommerce AJAX Cart Drawer Endpoints (Add, Update Qty, Selection, Partial Checkout)
 */
function zorafe_render_cart_drawer_inner() {
    ob_start();
    get_template_part( 'template-parts/cart-drawer-inner' );
    return ob_get_clean();
}

function zorafe_ajax_add_to_cart() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'WooCommerce cart is not available.' ) );
    }

    $product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $quantity     = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;
    $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
    $size_val     = isset( $_POST['size'] ) ? sanitize_text_field( wp_unslash( $_POST['size'] ) ) : '';
    $attr_key     = isset( $_POST['attr_key'] ) ? sanitize_key( wp_unslash( $_POST['attr_key'] ) ) : 'attribute_size';
    $is_buy_now   = ! empty( $_POST['buy_now'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['buy_now'] ) );

    // If a variable product is added without variation_id (e.g. from quick-add), auto-pick first in-stock variation
    $parent_obj = wc_get_product( $product_id );
    if ( $parent_obj && $parent_obj->is_type( 'variable' ) && ! $variation_id ) {
        foreach ( $parent_obj->get_available_variations() as $v ) {
            $v_obj = wc_get_product( $v['variation_id'] );
            if ( $v_obj && $v_obj->is_in_stock() && ( ! $v_obj->managing_stock() || (int) $v_obj->get_stock_quantity() > 0 ) ) {
                $variation_id = (int) $v['variation_id'];
                if ( ! empty( $v['attributes'] ) ) {
                    $attr_key = array_key_first( $v['attributes'] );
                    $size_val = reset( $v['attributes'] );
                }
                break;
            }
        }
    }

    $product = wc_get_product( $variation_id ? $variation_id : $product_id );
    if ( ! $product || ! $product->is_in_stock() ) {
        wp_send_json_error( array( 'message' => 'This size is currently out of stock.' ) );
    }

    if ( $is_buy_now ) {
        // Direct Buy checks out ONLY the currently selected item & quantity; stash ALL prior cart items safely.
        zorafe_restore_stashed_unselected_items();
        $stash_payload = array();
        foreach ( WC()->cart->get_cart() as $existing_item ) {
            $e_pid = isset( $existing_item['product_id'] ) ? (int) $existing_item['product_id'] : 0;
            $e_vid = ! empty( $existing_item['variation_id'] ) ? (int) $existing_item['variation_id'] : 0;
            $stash_payload[] = array(
                'product_id'           => $e_pid,
                'variation_id'         => $e_vid,
                'quantity'             => isset( $existing_item['quantity'] ) ? (int) $existing_item['quantity'] : 1,
                'variation'            => ( ! empty( $existing_item['variation'] ) && is_array( $existing_item['variation'] ) ) ? $existing_item['variation'] : array(),
                'zorafe_selected_size' => isset( $existing_item['zorafe_selected_size'] ) ? (string) $existing_item['zorafe_selected_size'] : '',
            );
        }

        WC()->cart->empty_cart( true );
        WC()->session->set( 'zorafe_stashed_unselected_items', $stash_payload );
        zorafe_set_unselected_cart_keys( array() );
        if ( $product->managing_stock() ) {
            $available = max( 0, (int) $product->get_stock_quantity() );
            if ( $available <= 0 ) {
                wp_send_json_error( array( 'message' => 'This size is currently out of stock.' ) );
            }
            $quantity = min( $quantity, $available );
        }
    } else {
        zorafe_restore_stashed_unselected_items();
        if ( $product->managing_stock() ) {
            // Strict stock cap check for Add to Cart (cumulative in bag)
            $available = (int) $product->get_stock_quantity();
            $in_cart   = 0;
            foreach ( WC()->cart->get_cart() as $item ) {
                if ( $variation_id ) {
                    if ( (int) $item['variation_id'] === $variation_id ) {
                        $in_cart += (int) $item['quantity'];
                    }
                } elseif ( (int) $item['product_id'] === $product_id ) {
                    $in_cart += (int) $item['quantity'];
                }
            }
            $remaining = max( 0, $available - $in_cart );
            if ( $remaining <= 0 ) {
                wp_send_json_error( array(
                    'message'    => "Maximum available stock ({$available}) for this size is already in your bag.",
                    'cartCount'  => zorafe_get_cart_distinct_count(),
                    'drawerHtml' => zorafe_render_cart_drawer_inner(),
                ) );
            }
            $quantity = min( $quantity, $remaining );
        }
    }

    $variation_attrs = array();
    if ( $variation_id > 0 ) {
        $var_obj = wc_get_product( $variation_id );
        if ( $var_obj && method_exists( $var_obj, 'get_variation_attributes' ) ) {
            $variation_attrs = (array) $var_obj->get_variation_attributes();
        }
        if ( '' !== $size_val && ( ! isset( $variation_attrs[ $attr_key ] ) || '' === (string) $variation_attrs[ $attr_key ] ) ) {
            $variation_attrs[ $attr_key ] = $size_val;
        }
    }

    $cart_item_data = array();
    if ( 0 === $variation_id && '' !== $size_val ) {
        $cart_item_data['zorafe_selected_size'] = $size_val;
    }

    $added_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation_attrs, $cart_item_data );
    if ( ! $added_key ) {
        $err_msg = 'Could not add this item to your bag. Please try again.';
        if ( function_exists( 'wc_get_notices' ) ) {
            $wc_errors = wc_get_notices( 'error' );
            if ( ! empty( $wc_errors ) ) {
                $first     = reset( $wc_errors );
                $raw_notice = is_array( $first ) && isset( $first['notice'] ) ? $first['notice'] : ( is_string( $first ) ? $first : '' );
                $clean_msg = trim( wp_strip_all_tags( $raw_notice ) );
                if ( '' !== $clean_msg ) {
                    $err_msg = $clean_msg;
                }
            }
            if ( function_exists( 'wc_clear_notices' ) ) {
                wc_clear_notices();
            }
        }
        if ( $is_buy_now && function_exists( 'zorafe_restore_stashed_unselected_items' ) ) {
            zorafe_restore_stashed_unselected_items();
        }
        zorafe_persist_ajax_cart();
        wp_send_json_error( array(
            'message'    => $err_msg,
            'cartCount'  => zorafe_get_cart_distinct_count(),
            'drawerHtml' => zorafe_render_cart_drawer_inner(),
        ) );
    }

    if ( function_exists( 'wc_clear_notices' ) ) {
        wc_clear_notices();
    }
    if ( $is_buy_now && WC()->session ) {
        WC()->session->set( 'zorafe_buy_now_temp_key', (string) $added_key );
    } elseif ( ! $is_buy_now ) {
        $unselected = zorafe_get_unselected_cart_keys();
        $unselected = array_values( array_diff( $unselected, array( $added_key ) ) );
        zorafe_set_unselected_cart_keys( $unselected );
    }
    zorafe_persist_ajax_cart();

    wp_send_json_success( array(
        'cartCount'  => zorafe_get_cart_distinct_count(),
        'drawerHtml' => zorafe_render_cart_drawer_inner(),
    ) );
}
add_action( 'wp_ajax_zorafe_add_to_cart', 'zorafe_ajax_add_to_cart' );
add_action( 'wp_ajax_nopriv_zorafe_add_to_cart', 'zorafe_ajax_add_to_cart' );

add_filter( 'woocommerce_get_item_data', function( $item_data, $cart_item ) {
    if ( ! empty( $cart_item['zorafe_selected_size'] ) ) {
        $item_data[] = array(
            'key'   => 'Size',
            'value' => wc_clean( (string) $cart_item['zorafe_selected_size'] ),
        );
    }
    return $item_data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function( $item, $cart_item_key, $values ) {
    if ( ! empty( $values['zorafe_selected_size'] ) ) {
        $item->add_meta_data( 'Size', wc_clean( (string) $values['zorafe_selected_size'] ), true );
    }
}, 10, 3 );

/**
 * Extract size/variation options with stock & formatted pricing for any WooCommerce product.
 *
 * @param WC_Product $product Product instance.
 * @return array<int, array<string, mixed>>
 */
function zorafe_get_product_size_options( $product ) {
    if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! function_exists( 'zorafe_format_price' ) ) {
        return array();
    }

    $size_options = array();
    if ( $product->is_type( 'variable' ) ) {
        foreach ( $product->get_children() as $var_id ) {
            $var_obj = wc_get_product( $var_id );
            if ( ! $var_obj || ! $var_obj->is_type( 'variation' ) ) {
                continue;
            }
            $attrs      = $var_obj->get_variation_attributes();
            $size_label = '';
            $attr_key   = '';
            foreach ( $attrs as $k => $v ) {
                if ( false !== stripos( $k, 'size' ) ) {
                    $size_label = $v;
                    $attr_key   = $k;
                    break;
                }
            }
            if ( '' === $size_label && ! empty( $attrs ) ) {
                $attr_key   = array_key_first( $attrs );
                $size_label = reset( $attrs );
            }
            if ( '' === $size_label ) {
                continue;
            }

            $v_in_stock  = $var_obj->is_in_stock();
            $v_manages   = $var_obj->managing_stock();
            $v_stock_qty = $v_manages ? max( 0, (int) $var_obj->get_stock_quantity() ) : ( $v_in_stock ? 15 : 0 );
            if ( $v_manages && $v_stock_qty <= 0 ) {
                $v_in_stock = false;
            }

            $v_price = $var_obj->get_price();
            if ( '' === $v_price ) {
                $v_price = $product->get_price();
            }

            $size_options[] = array(
                'label'        => strtoupper( $size_label ),
                'raw_value'    => $size_label,
                'attr_key'     => $attr_key,
                'variation_id' => (int) $var_id,
                'in_stock'     => $v_in_stock,
                'stock_qty'    => $v_stock_qty,
                'price_num'    => (float) $v_price,
                'price_fmt'    => zorafe_format_price( $v_price ),
                'regular_fmt'  => $var_obj->is_on_sale() && $var_obj->get_regular_price() ? zorafe_format_price( $var_obj->get_regular_price() ) : '',
            );
        }
    }

    if ( empty( $size_options ) ) {
        $sizes_attr = $product->get_attribute( 'pa_size' ) ?: $product->get_attribute( 'Size' ) ?: $product->get_attribute( 'size' );
        $sizes_raw  = $sizes_attr ? array_values( array_filter( array_map( 'trim', preg_split( '/[|,]/', $sizes_attr ) ) ) ) : array();
        if ( empty( $sizes_raw ) ) {
            $name_lower = strtolower( $product->get_name() );
            $is_care    = (bool) preg_match( '/\b(kit|clean|cleaner|foam|care|lace|laces|sock|socks|brush|insole|insoles|bag)\b/', $name_lower )
                || has_term( array( 'accessories', 'shoe-care', 'care', 'cleaning' ), 'product_cat', $product->get_id() );
            $sizes_raw  = $is_care ? array( 'One Size' ) : array( '40', '41', '42', '43', '44' );
        }

        $p_in_stock = $product->is_in_stock();
        $p_stock    = $product->managing_stock() ? max( 0, (int) $product->get_stock_quantity() ) : ( $p_in_stock ? 15 : 0 );
        foreach ( $sizes_raw as $sz ) {
            $size_options[] = array(
                'label'        => $sz,
                'raw_value'    => $sz,
                'attr_key'     => 'attribute_size',
                'variation_id' => 0,
                'in_stock'     => $p_in_stock,
                'stock_qty'    => $p_stock,
                'price_num'    => (float) $product->get_price(),
                'price_fmt'    => zorafe_format_price( $product->get_price() ),
                'regular_fmt'  => $product->is_on_sale() && $product->get_regular_price() ? zorafe_format_price( $product->get_regular_price() ) : '',
            );
        }
    }

    return $size_options;
}

/**
 * AJAX: Add multiple selected items (e.g. from SHOP THIS drawer) to cart in one request.
 */
function zorafe_ajax_add_bundle_to_cart() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'WooCommerce cart is not available.' ) );
    }

    $raw_items = isset( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : '';
    $items     = is_string( $raw_items ) ? json_decode( $raw_items, true ) : (array) $raw_items;
    if ( ! is_array( $items ) || empty( $items ) ) {
        wp_send_json_error( array( 'message' => 'Please select at least one available product.' ) );
    }

    zorafe_restore_stashed_unselected_items();
    $unselected  = zorafe_get_unselected_cart_keys();
    $added_count = 0;

    foreach ( $items as $entry ) {
        if ( ! is_array( $entry ) ) {
            continue;
        }
        $product_id   = isset( $entry['product_id'] ) ? absint( $entry['product_id'] ) : 0;
        $variation_id = isset( $entry['variation_id'] ) ? absint( $entry['variation_id'] ) : 0;
        $quantity     = isset( $entry['quantity'] ) ? max( 1, absint( $entry['quantity'] ) ) : 1;
        $size_val     = isset( $entry['size'] ) ? sanitize_text_field( (string) $entry['size'] ) : '';
        $attr_key     = isset( $entry['attr_key'] ) ? sanitize_key( (string) $entry['attr_key'] ) : 'attribute_size';

        if ( ! $product_id ) {
            continue;
        }
        $target_obj = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $target_obj || ! $target_obj->is_in_stock() ) {
            continue;
        }
        if ( $target_obj->managing_stock() ) {
            $available = (int) $target_obj->get_stock_quantity();
            $in_cart   = 0;
            foreach ( WC()->cart->get_cart() as $c_item ) {
                if ( $variation_id ) {
                    if ( (int) $c_item['variation_id'] === $variation_id ) {
                        $in_cart += (int) $c_item['quantity'];
                    }
                } elseif ( (int) $c_item['product_id'] === $product_id ) {
                    $in_cart += (int) $c_item['quantity'];
                }
            }
            $remaining = max( 0, $available - $in_cart );
            if ( $remaining <= 0 ) {
                continue;
            }
            $quantity = min( $quantity, $remaining );
        }

        $variation_attrs = array();
        if ( $variation_id > 0 ) {
            if ( $target_obj && method_exists( $target_obj, 'get_variation_attributes' ) ) {
                $variation_attrs = (array) $target_obj->get_variation_attributes();
            }
            if ( '' !== $size_val && ( ! isset( $variation_attrs[ $attr_key ] ) || '' === (string) $variation_attrs[ $attr_key ] ) ) {
                $variation_attrs[ $attr_key ] = $size_val;
            }
        }

        $cart_item_data = ( 0 === $variation_id && '' !== $size_val ) ? array( 'zorafe_selected_size' => $size_val ) : array();
        $added_key      = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation_attrs, $cart_item_data );
        if ( $added_key ) {
            $added_count++;
            $unselected = array_values( array_diff( $unselected, array( $added_key ) ) );
        }
    }

    if ( function_exists( 'wc_clear_notices' ) ) {
        wc_clear_notices();
    }

    if ( $added_count <= 0 ) {
        zorafe_persist_ajax_cart();
        wp_send_json_error( array(
            'message'    => 'Selected items are out of stock or already at max stock in your bag.',
            'cartCount'  => zorafe_get_cart_distinct_count(),
            'drawerHtml' => zorafe_render_cart_drawer_inner(),
        ) );
    }

    zorafe_set_unselected_cart_keys( $unselected );
    zorafe_persist_ajax_cart();

    wp_send_json_success( array(
        'cartCount'  => zorafe_get_cart_distinct_count(),
        'drawerHtml' => zorafe_render_cart_drawer_inner(),
    ) );
}
add_action( 'wp_ajax_zorafe_add_bundle_to_cart', 'zorafe_ajax_add_bundle_to_cart' );
add_action( 'wp_ajax_nopriv_zorafe_add_bundle_to_cart', 'zorafe_ajax_add_bundle_to_cart' );

function zorafe_ajax_update_cart_qty() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'Cart unavailable.' ) );
    }
    $cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
    $quantity      = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 1;

    if ( 0 === strpos( $cart_item_key, 'stash_' ) ) {
        $stash_idx = absint( substr( $cart_item_key, 6 ) );
        $stashed   = WC()->session ? WC()->session->get( 'zorafe_stashed_unselected_items', array() ) : array();
        if ( is_array( $stashed ) && isset( $stashed[ $stash_idx ] ) ) {
            $entry = $stashed[ $stash_idx ];
            $pid   = isset( $entry['product_id'] ) ? absint( $entry['product_id'] ) : 0;
            $vid   = isset( $entry['variation_id'] ) ? absint( $entry['variation_id'] ) : 0;
            $prod  = ( $vid || $pid ) ? wc_get_product( $vid ? $vid : $pid ) : null;
            if ( $quantity <= 0 ) {
                unset( $stashed[ $stash_idx ] );
                $stashed = array_values( $stashed );
                zorafe_set_unselected_cart_keys( array() );
            } else {
                if ( $prod && $prod->managing_stock() ) {
                    $max_stock = max( 0, (int) $prod->get_stock_quantity() );
                    if ( $max_stock <= 0 ) {
                        unset( $stashed[ $stash_idx ] );
                        $stashed = array_values( $stashed );
                        zorafe_set_unselected_cart_keys( array() );
                    } else {
                        $stashed[ $stash_idx ]['quantity'] = max( 1, min( $quantity, $max_stock ) );
                    }
                } else {
                    $stashed[ $stash_idx ]['quantity'] = max( 1, $quantity );
                }
            }
            if ( WC()->session ) {
                WC()->session->set( 'zorafe_stashed_unselected_items', $stashed );
                if ( method_exists( WC()->session, 'save_data' ) ) {
                    WC()->session->save_data();
                }
            }
        }
        wp_send_json_success( array(
            'cartCount'  => zorafe_get_cart_distinct_count(),
            'drawerHtml' => zorafe_render_cart_drawer_inner(),
        ) );
    }

    if ( $quantity <= 0 ) {
        WC()->cart->remove_cart_item( $cart_item_key );
    } else {
        $cart_item = WC()->cart->get_cart_item( $cart_item_key );
        if ( $cart_item && isset( $cart_item['data'] ) ) {
            $prod = $cart_item['data'];
            if ( $prod->managing_stock() ) {
                $max_stock = max( 0, (int) $prod->get_stock_quantity() );
                $quantity  = min( $quantity, $max_stock );
            }
        }
        WC()->cart->set_quantity( $cart_item_key, $quantity, true );
    }

    zorafe_persist_ajax_cart();
    wp_send_json_success( array(
        'cartCount'  => zorafe_get_cart_distinct_count(),
        'drawerHtml' => zorafe_render_cart_drawer_inner(),
    ) );
}
add_action( 'wp_ajax_zorafe_update_cart_qty', 'zorafe_ajax_update_cart_qty' );
add_action( 'wp_ajax_nopriv_zorafe_update_cart_qty', 'zorafe_ajax_update_cart_qty' );

function zorafe_ajax_sync_cart_selection() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'Cart unavailable.' ) );
    }

    $raw  = isset( $_POST['unselected_keys'] ) ? sanitize_text_field( wp_unslash( $_POST['unselected_keys'] ) ) : '';
    $keys = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
    zorafe_set_unselected_cart_keys( $keys );
    if ( WC()->session && method_exists( WC()->session, 'save_data' ) ) {
        WC()->session->save_data();
    }

    wp_send_json_success( array( 'saved' => true ) );
}
add_action( 'wp_ajax_zorafe_sync_cart_selection', 'zorafe_ajax_sync_cart_selection' );
add_action( 'wp_ajax_nopriv_zorafe_sync_cart_selection', 'zorafe_ajax_sync_cart_selection' );

function zorafe_ajax_prepare_selected_checkout() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'Cart unavailable.' ) );
    }

    $raw      = isset( $_POST['selected_keys'] ) ? sanitize_text_field( wp_unslash( $_POST['selected_keys'] ) ) : '';
    $selected = array_values( array_unique( array_filter( array_map( 'trim', explode( ',', $raw ) ) ) ) );

    $buy_now_key        = WC()->session ? (string) WC()->session->get( 'zorafe_buy_now_temp_key', '' ) : '';
    $has_stash_selected = false;
    foreach ( $selected as $s_key ) {
        if ( 0 === strpos( $s_key, 'stash_' ) ) {
            $has_stash_selected = true;
            break;
        }
    }

    if ( '' !== $buy_now_key && $has_stash_selected ) {
        $stashed         = WC()->session ? WC()->session->get( 'zorafe_stashed_unselected_items', array() ) : array();
        $stashed         = is_array( $stashed ) ? $stashed : array();
        $chosen          = array();
        $remaining_stash = array();

        foreach ( $stashed as $s_idx => $s_item ) {
            if ( in_array( 'stash_' . (int) $s_idx, $selected, true ) ) {
                $chosen[] = $s_item;
            } else {
                $remaining_stash[] = $s_item;
            }
        }

        if ( empty( $chosen ) ) {
            wp_send_json_error( array( 'message' => 'Please select at least one product to check out.' ) );
        }

        WC()->session->set( 'zorafe_buy_now_temp_key', '' );
        WC()->cart->empty_cart( true );

        $added_count = 0;
        foreach ( $chosen as $c_item ) {
            $prod_id   = isset( $c_item['product_id'] ) ? absint( $c_item['product_id'] ) : 0;
            $var_id    = isset( $c_item['variation_id'] ) ? absint( $c_item['variation_id'] ) : 0;
            $qty       = isset( $c_item['quantity'] ) ? max( 1, absint( $c_item['quantity'] ) ) : 1;
            $variation = ( isset( $c_item['variation'] ) && is_array( $c_item['variation'] ) ) ? $c_item['variation'] : array();
            $sel_size  = isset( $c_item['zorafe_selected_size'] ) ? sanitize_text_field( (string) $c_item['zorafe_selected_size'] ) : '';

            if ( ! $prod_id ) {
                continue;
            }
            $obj = wc_get_product( $var_id ? $var_id : $prod_id );
            if ( ! $obj || ! $obj->is_in_stock() ) {
                continue;
            }
            if ( $obj->managing_stock() ) {
                $avail = max( 0, (int) $obj->get_stock_quantity() );
                if ( $avail <= 0 ) {
                    continue;
                }
                $qty = min( $qty, $avail );
            }
            $extra_data = ( 0 === $var_id && '' !== $sel_size ) ? array( 'zorafe_selected_size' => $sel_size ) : array();
            if ( WC()->cart->add_to_cart( $prod_id, $qty, $var_id, $variation, $extra_data ) ) {
                $added_count++;
            }
        }

        if ( $added_count <= 0 ) {
            wp_send_json_error( array( 'message' => 'Selected products are currently out of stock.' ) );
        }

        WC()->session->set( 'zorafe_stashed_unselected_items', array_values( $remaining_stash ) );
        zorafe_set_unselected_cart_keys( array() );
        zorafe_persist_ajax_cart();

        wp_send_json_success( array(
            'checkoutUrl' => wp_make_link_relative( wc_get_checkout_url() ),
        ) );
    }

    zorafe_restore_stashed_unselected_items();

    $cart     = WC()->cart->get_cart();
    $matched  = 0;
    $to_stash = array();

    foreach ( $cart as $key => $item ) {
        if ( in_array( $key, $selected, true ) ) {
            $matched++;
        } else {
            $to_stash[] = array(
                'product_id'           => (int) $item['product_id'],
                'variation_id'         => ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : 0,
                'quantity'             => (int) $item['quantity'],
                'variation'            => ( ! empty( $item['variation'] ) && is_array( $item['variation'] ) ) ? $item['variation'] : array(),
                'zorafe_selected_size' => isset( $item['zorafe_selected_size'] ) ? (string) $item['zorafe_selected_size'] : '',
                'key'                  => $key,
            );
        }
    }

    if ( $matched <= 0 ) {
        wp_send_json_error( array( 'message' => 'Please select at least one product to check out.' ) );
    }

    zorafe_ensure_wc_session_cookie();
    $stash_payload = array();
    foreach ( $to_stash as $s ) {
        WC()->cart->remove_cart_item( $s['key'] );
        $stash_payload[] = array(
            'product_id'           => $s['product_id'],
            'variation_id'         => $s['variation_id'],
            'quantity'             => $s['quantity'],
            'variation'            => $s['variation'],
            'zorafe_selected_size' => $s['zorafe_selected_size'],
        );
    }

    WC()->session->set( 'zorafe_stashed_unselected_items', $stash_payload );
    zorafe_set_unselected_cart_keys( array() );

    zorafe_persist_ajax_cart();

    wp_send_json_success( array(
        'checkoutUrl' => wp_make_link_relative( wc_get_checkout_url() ),
    ) );
}
add_action( 'wp_ajax_zorafe_prepare_selected_checkout', 'zorafe_ajax_prepare_selected_checkout' );
add_action( 'wp_ajax_nopriv_zorafe_prepare_selected_checkout', 'zorafe_ajax_prepare_selected_checkout' );

/**
 * 9. Remove default WooCommerce wrappers so our Tailwind templates control layout cleanly
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * 9b. Splayd-style Clean Bangladesh Checkout Fields & Product Thumbnails
 */
function zorafe_customize_checkout_fields( $fields ) {
    // Remove unnecessary clutter fields for Bangladesh customers
    unset( $fields['billing']['billing_company'] );
    unset( $fields['billing']['billing_last_name'] );
    unset( $fields['billing']['billing_address_2'] );
    unset( $fields['billing']['billing_city'] );
    unset( $fields['billing']['billing_postcode'] );

    // Clean labels, placeholders & full-width layout
    if ( isset( $fields['billing']['billing_first_name'] ) ) {
        $fields['billing']['billing_first_name']['label']       = 'Full Name';
        $fields['billing']['billing_first_name']['placeholder'] = 'Enter your full name';
        $fields['billing']['billing_first_name']['class']       = array( 'form-row-wide' );
        $fields['billing']['billing_first_name']['priority']    = 10;
    }
    if ( isset( $fields['billing']['billing_phone'] ) ) {
        $fields['billing']['billing_phone']['label']       = 'Mobile Number';
        $fields['billing']['billing_phone']['placeholder'] = '017XXXXXXXX';
        $fields['billing']['billing_phone']['required']    = true;
        $fields['billing']['billing_phone']['class']       = array( 'form-row-first' );
        $fields['billing']['billing_phone']['priority']    = 20;
    }
    if ( isset( $fields['billing']['billing_email'] ) ) {
        $fields['billing']['billing_email']['label']       = 'Email Address';
        $fields['billing']['billing_email']['placeholder'] = 'you@example.com';
        $fields['billing']['billing_email']['required']    = false;
        $fields['billing']['billing_email']['class']       = array( 'form-row-last' );
        $fields['billing']['billing_email']['priority']    = 25;
    }
    if ( isset( $fields['billing']['billing_country'] ) ) {
        $fields['billing']['billing_country']['priority'] = 30;
    }
    if ( isset( $fields['billing']['billing_state'] ) ) {
        $fields['billing']['billing_state']['label']    = 'District';
        $fields['billing']['billing_state']['class']    = array( 'form-row-wide' );
        $fields['billing']['billing_state']['priority'] = 35;
    }
    if ( isset( $fields['billing']['billing_address_1'] ) ) {
        $fields['billing']['billing_address_1']['label']       = 'Full Delivery Address';
        $fields['billing']['billing_address_1']['placeholder'] = 'House, Road, Block, Area (e.g., House 12, Road 9/A, Dhanmondi)';
        $fields['billing']['billing_address_1']['class']       = array( 'form-row-wide' );
        $fields['billing']['billing_address_1']['priority']    = 40;
    }

    // Clean Shipping Fields ("Add Different Address" option on Checkout)
    unset( $fields['shipping']['shipping_company'] );
    unset( $fields['shipping']['shipping_last_name'] );
    unset( $fields['shipping']['shipping_address_2'] );
    unset( $fields['shipping']['shipping_city'] );
    unset( $fields['shipping']['shipping_postcode'] );

    if ( isset( $fields['shipping']['shipping_first_name'] ) ) {
        $fields['shipping']['shipping_first_name']['label']       = 'Recipient Full Name';
        $fields['shipping']['shipping_first_name']['placeholder'] = 'Enter recipient full name';
        $fields['shipping']['shipping_first_name']['required']    = true;
        $fields['shipping']['shipping_first_name']['class']       = array( 'form-row-first' );
        $fields['shipping']['shipping_first_name']['priority']    = 10;
    }
    $fields['shipping']['shipping_phone'] = array(
        'label'       => 'Recipient Mobile Number',
        'placeholder' => '017XXXXXXXX',
        'required'    => true,
        'type'        => 'tel',
        'class'       => array( 'form-row-last' ),
        'priority'    => 20,
    );
    if ( isset( $fields['shipping']['shipping_country'] ) ) {
        $fields['shipping']['shipping_country']['class']    = array( 'form-row-first' );
        $fields['shipping']['shipping_country']['priority'] = 30;
    }
    if ( isset( $fields['shipping']['shipping_state'] ) ) {
        $fields['shipping']['shipping_state']['label']    = 'Shipping District';
        $fields['shipping']['shipping_state']['required'] = true;
        $fields['shipping']['shipping_state']['class']    = array( 'form-row-last' );
        $fields['shipping']['shipping_state']['priority'] = 35;
    }
    if ( isset( $fields['shipping']['shipping_address_1'] ) ) {
        $fields['shipping']['shipping_address_1']['label']       = 'Full Shipping Address';
        $fields['shipping']['shipping_address_1']['placeholder'] = 'House, Road, Block, Area (e.g., House 12, Road 9/A, Dhanmondi)';
        $fields['shipping']['shipping_address_1']['required']    = true;
        $fields['shipping']['shipping_address_1']['class']       = array( 'form-row-wide' );
        $fields['shipping']['shipping_address_1']['priority']    = 40;
    }

    unset( $fields['order']['order_comments'] );

    return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'zorafe_customize_checkout_fields', 999 );

// Remove "Additional information" / Order Notes block cleanly
add_filter( 'woocommerce_enable_order_notes_field', '__return_false', 999 );

// Remove default WooCommerce privacy policy notice from Checkout
remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20 );
add_filter( 'woocommerce_get_privacy_policy_text', '__return_empty_string', 999 );

// Clean Checkout Payment Header ("Payment / All transactions are secure and encrypted.") & Card Badges
add_action( 'woocommerce_review_order_before_payment', function() {
    ?>
    <div class="zorafe-pay-head">
        <h3 class="zorafe-pay-title">Payment</h3>
        <p class="zorafe-pay-sub">All transactions are secure and encrypted.</p>
    </div>
    <?php
}, 20 );

add_filter( 'woocommerce_gateway_title', function( $title, $gateway_id ) {
    if ( 'cod' === $gateway_id ) {
        return 'Cash on Delivery (COD)';
    }
    if ( false !== stripos( $gateway_id, 'ssl' ) || false !== stripos( $title, 'Pay Online' ) || false !== stripos( $title, 'SSLCommerz' ) ) {
        return 'SSLCOMMERZ';
    }
    return trim( (string) preg_replace( '/\s*\([^)]*\)/', '', $title ) ) ?: $title;
}, 999, 2 );

add_filter( 'woocommerce_gateway_description', function( $desc, $gateway_id ) {
    if ( 'cod' !== $gateway_id && ( false !== stripos( $gateway_id, 'ssl' ) || false !== stripos( $desc, 'SSLCommerz' ) || false !== stripos( $desc, 'Credit/Debit' ) ) ) {
        return "You'll be redirected to SSLCOMMERZ to complete your purchase";
    }
    return $desc;
}, 999, 2 );

add_filter( 'woocommerce_gateway_icon', function( $icon, $gateway_id ) {
    if ( 'cod' === $gateway_id ) {
        return '';
    }
    $img_url = get_template_directory_uri() . '/assets/images/checkout-payment-cards.png?ver=' . ZORAFE_VERSION;
    return '<img src="' . esc_url( $img_url ) . '" alt="VISA, Mastercard, AMEX, +2" class="zorafe-pay-badges-img" />';
}, 999, 2 );

// Force Phone field to be required across WooCommerce billing/checkout settings
add_filter( 'option_woocommerce_checkout_phone_field', function() {
    return 'required';
} );

add_filter( 'woocommerce_billing_fields', function( $billing_fields ) {
    if ( isset( $billing_fields['billing_phone'] ) ) {
        $billing_fields['billing_phone']['required'] = true;
        $billing_fields['billing_phone']['label']    = 'Mobile Number';
    }
    return $billing_fields;
}, 999 );

add_action( 'woocommerce_checkout_process', function() {
    $phone_raw    = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
    $phone_digits = preg_replace( '/\D+/', '', $phone_raw );
    if ( '' === trim( $phone_raw ) || strlen( $phone_digits ) < 8 ) {
        wc_add_notice( '<strong>Mobile Number</strong> is required. Please enter a valid phone number.', 'error' );
    }

    if ( ! empty( $_POST['ship_to_different_address'] ) ) {
        $s_phone_raw    = isset( $_POST['shipping_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_phone'] ) ) : '';
        $s_phone_digits = preg_replace( '/\D+/', '', $s_phone_raw );
        if ( '' === trim( $s_phone_raw ) || strlen( $s_phone_digits ) < 8 ) {
            wc_add_notice( '<strong>Recipient Mobile Number</strong> is required for shipping address.', 'error' );
        }
    }
} );

// Enable Shipping Address choice on Checkout (default: Same as Billing Address)
add_filter( 'option_woocommerce_ship_to_destination', function( $val ) {
    return ( 'billing_only' === $val || empty( $val ) ) ? 'billing' : $val;
} );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_true' );
add_filter( 'woocommerce_ship_to_different_address_checked', '__return_false' );

// Show product thumbnail in Checkout Order Summary (like Splayd / Shopify)
function zorafe_checkout_item_thumbnail( $name, $cart_item, $cart_item_key ) {
    if ( ! is_checkout() ) {
        return $name;
    }
    $product = $cart_item['data'];
    $thumb   = $product ? $product->get_image( array( 52, 52 ), array( 'class' => 'zorafe-checkout-thumb' ) ) : '';
    return '<span class="zorafe-checkout-item">' . $thumb . '<span class="zorafe-checkout-item-name">' . $name . '</span></span>';
}
add_filter( 'woocommerce_cart_item_name', 'zorafe_checkout_item_thumbnail', 10, 3 );

// Cleaner Place Order button label
add_filter( 'woocommerce_order_button_text', function() {
    return 'COMPLETE ORDER';
} );

// Move Checkout Coupon from top of page directly into "YOUR ORDER" box & remove Returning Customer prompt
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
add_action( 'wp', function() {
    remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
}, 20 );

function zorafe_get_applied_coupons_payload() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return array();
    }
    $out = array();
    foreach ( WC()->cart->get_applied_coupons() as $code ) {
        $amt   = (float) WC()->cart->get_coupon_discount_amount( $code, WC()->cart->display_cart_ex_tax );
        $out[] = array(
            'code'     => strtoupper( (string) $code ),
            'raw_code' => (string) $code,
            'discount' => function_exists( 'zorafe_format_price' ) ? zorafe_format_price( $amt ) : ( 'Tk ' . number_format( $amt, 2 ) ),
        );
    }
    return $out;
}

/**
 * Render "Apply Coupon / Discount code" trigger + box inside Checkout Order Summary
 */
function zorafe_checkout_your_order_coupon_ui() {
    $applied = zorafe_get_applied_coupons_payload();
    ?>
    <div id="zorafe-chk-coupon-wrap" class="zorafe-chk-coupon-wrap zorafe-sp-coupon-wrap">
        <div class="zorafe-sp-discount-bar">
            <input
                type="text"
                id="zorafe-chk-coupon-input"
                class="zorafe-chk-coupon-input"
                placeholder="Discount code"
                autocomplete="off"
            />
            <button type="button" id="zorafe-chk-coupon-apply" class="zorafe-chk-coupon-apply-btn">Apply</button>
        </div>
        <div id="zorafe-chk-coupon-msg" class="zorafe-chk-coupon-msg" style="display:none;"></div>
        <div id="zorafe-chk-applied-list" class="zorafe-chk-applied-list" style="<?php echo empty( $applied ) ? 'display:none;' : 'display:flex;'; ?>">
            <?php foreach ( $applied as $cp ) : ?>
                <span class="zorafe-chk-applied-pill">
                    <span><strong><?php echo esc_html( $cp['code'] ); ?></strong> (-<?php echo esc_html( $cp['discount'] ); ?>)</span>
                    <button type="button" class="zorafe-chk-applied-rm" data-zorafe-remove-coupon="<?php echo esc_attr( $cp['raw_code'] ); ?>" aria-label="Remove coupon">&times;</button>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

/**
 * Render Shopify/Splayd-style Product Items List for Order Summary
 */
function zorafe_render_shopify_summary_items() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return '<div class="zorafe-sp-items-box"></div>';
    }
    ob_start();
    ?>
    <div class="zorafe-sp-items-box">
        <?php foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
            $_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
            if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 ) {
                continue;
            }
            $thumb_url = wp_get_attachment_image_url( $_product->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
            $p_title   = $_product->get_title();
            $var_meta  = function_exists( 'wc_get_formatted_cart_item_data' ) ? trim( wp_strip_all_tags( wc_get_formatted_cart_item_data( $cart_item, true ) ) ) : '';
            if ( '' === $var_meta && ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
                $parts = array();
                foreach ( $cart_item['variation'] as $vk => $vv ) {
                    if ( '' !== $vv ) {
                        $parts[] = strtoupper( (string) $vv );
                    }
                }
                $var_meta = implode( ' / ', $parts );
            }
            $line_subtotal = WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] );
            ?>
            <div class="zorafe-sp-item-row">
                <div class="zorafe-sp-thumb-wrap">
                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $p_title ); ?>" class="zorafe-sp-thumb" />
                    <span class="zorafe-sp-qty-badge"><?php echo esc_html( (int) $cart_item['quantity'] ); ?></span>
                </div>
                <div class="zorafe-sp-item-info">
                    <div class="zorafe-sp-item-title"><?php echo esc_html( $p_title ); ?></div>
                    <?php if ( '' !== $var_meta ) : ?>
                        <div class="zorafe-sp-item-meta"><?php echo esc_html( $var_meta ); ?></div>
                    <?php endif; ?>
                </div>
                <div class="zorafe-sp-item-price">
                    <?php echo wp_kses_post( $line_subtotal ); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render Shopify/Splayd-style Shipping Method Radio Cards in Left Checkout Column
 */
function zorafe_render_shopify_shipping_methods() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->shipping() ) {
        return '<div class="zorafe-sp-ship-methods"></div>';
    }
    WC()->cart->calculate_shipping();
    $packages = WC()->shipping()->get_packages();
    ob_start();
    ?>
    <div class="zorafe-sp-ship-methods">
        <?php if ( empty( $packages ) ) : ?>
            <p class="zorafe-sp-muted">Shipping will be calculated based on your delivery district.</p>
        <?php else : ?>
            <?php foreach ( $packages as $i => $package ) :
                $chosen_method     = isset( WC()->session->chosen_shipping_methods[ $i ] ) ? WC()->session->chosen_shipping_methods[ $i ] : '';
                $available_methods = isset( $package['rates'] ) ? $package['rates'] : array();
                ?>
                <?php if ( ! empty( $available_methods ) ) : ?>
                    <ul id="shipping_method" class="woocommerce-shipping-methods zorafe-sp-ship-list">
                        <?php foreach ( $available_methods as $method ) :
                            $is_checked = ( $method->id === $chosen_method );
                            $cost_val   = (float) $method->get_cost();
                            $cost_txt   = $cost_val > 0 ? wc_price( $cost_val ) : '<strong>Free</strong>';
                            ?>
                            <li class="zorafe-sp-ship-card <?php echo $is_checked ? 'is-selected' : ''; ?>">
                                <input
                                    type="radio"
                                    name="shipping_method[<?php echo esc_attr( $i ); ?>]"
                                    data-index="<?php echo esc_attr( $i ); ?>"
                                    id="shipping_method_<?php echo esc_attr( $i . '_' . sanitize_title( $method->id ) ); ?>"
                                    value="<?php echo esc_attr( $method->id ); ?>"
                                    class="shipping_method"
                                    <?php checked( $method->id, $chosen_method ); ?>
                                />
                                <label for="shipping_method_<?php echo esc_attr( $i . '_' . sanitize_title( $method->id ) ); ?>">
                                    <span class="zorafe-sp-ship-name"><?php echo esc_html( $method->get_label() ); ?></span>
                                    <span class="zorafe-sp-ship-cost"><?php echo wp_kses_post( $cost_txt ); ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="zorafe-sp-muted">No shipping options available for the selected region.</p>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

add_filter( 'woocommerce_update_order_review_fragments', function( $fragments ) {
    $fragments['.zorafe-sp-ship-methods'] = zorafe_render_shopify_shipping_methods();
    $fragments['.zorafe-sp-items-box']    = zorafe_render_shopify_summary_items();
    if ( function_exists( 'WC' ) && WC()->cart ) {
        $fragments['#zorafe-sp-mobile-total'] = '<strong id="zorafe-sp-mobile-total">' . wp_kses_post( WC()->cart->get_total() ) . '</strong>';
    }
    return $fragments;
} );

function zorafe_ajax_apply_checkout_coupon() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'Coupon is not available' ) );
    }

    $raw_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
    $code     = function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $raw_code ) : strtolower( trim( $raw_code ) );

    if ( '' === $code || ! class_exists( 'WC_Coupon' ) ) {
        wp_send_json_error( array( 'message' => 'Coupon is not available' ) );
    }

    if ( WC()->cart->has_discount( $code ) ) {
        wp_send_json_error( array(
            'message' => 'This coupon is already applied.',
            'coupons' => zorafe_get_applied_coupons_payload(),
        ) );
    }

    $coupon = new WC_Coupon( $code );
    if ( ! $coupon->get_id() ) {
        wp_send_json_error( array( 'message' => 'Coupon is not available' ) );
    }

    $discounts = new WC_Discounts( WC()->cart );
    $valid     = $discounts->is_coupon_valid( $coupon );
    if ( is_wp_error( $valid ) ) {
        wp_send_json_error( array( 'message' => 'Coupon is not available' ) );
    }

    $applied = WC()->cart->apply_coupon( $code );
    if ( function_exists( 'wc_clear_notices' ) ) {
        wc_clear_notices();
    }

    if ( ! $applied ) {
        wp_send_json_error( array( 'message' => 'Coupon is not available' ) );
    }

    zorafe_persist_ajax_cart();

    wp_send_json_success( array(
        'message' => 'Coupon "' . strtoupper( $code ) . '" applied!',
        'coupons' => zorafe_get_applied_coupons_payload(),
    ) );
}
add_action( 'wp_ajax_zorafe_apply_checkout_coupon', 'zorafe_ajax_apply_checkout_coupon' );
add_action( 'wp_ajax_nopriv_zorafe_apply_checkout_coupon', 'zorafe_ajax_apply_checkout_coupon' );

function zorafe_ajax_remove_checkout_coupon() {
    if ( ! zorafe_bootstrap_ajax_cart( true ) ) {
        wp_send_json_error( array( 'message' => 'Cart unavailable.' ) );
    }

    $raw_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
    $code     = function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $raw_code ) : strtolower( trim( $raw_code ) );

    if ( '' !== $code ) {
        WC()->cart->remove_coupon( $code );
        if ( function_exists( 'wc_clear_notices' ) ) {
            wc_clear_notices();
        }
        zorafe_persist_ajax_cart();
    }

    wp_send_json_success( array(
        'message' => 'Coupon removed.',
        'coupons' => zorafe_get_applied_coupons_payload(),
    ) );
}
add_action( 'wp_ajax_zorafe_remove_checkout_coupon', 'zorafe_ajax_remove_checkout_coupon' );
add_action( 'wp_ajax_nopriv_zorafe_remove_checkout_coupon', 'zorafe_ajax_remove_checkout_coupon' );

/**
 * Ensure Bangladesh Shipping Zone always shows BOTH Inside Dhaka (Tk 70) & Outside Dhaka (Tk 130)
 */
function zorafe_ensure_bd_shipping_options() {
    if ( ! class_exists( 'WC_Shipping_Zones' ) || get_option( 'zorafe_bd_shipping_v2' ) ) {
        return;
    }

    // Remove old split zones or any Free Shipping methods
    $zones = WC_Shipping_Zones::get_zones();
    foreach ( $zones as $z ) {
        if ( in_array( $z['zone_name'], array( 'Inside Dhaka', 'Outside Dhaka', 'Bangladesh (Inside & Outside Dhaka)' ), true ) ) {
            WC_Shipping_Zones::delete_zone( (int) $z['zone_id'] );
        } else {
            $zone_obj = WC_Shipping_Zones::get_zone( (int) $z['zone_id'] );
            if ( $zone_obj ) {
                foreach ( $zone_obj->get_shipping_methods() as $inst_id => $method ) {
                    if ( 'free_shipping' === $method->id ) {
                        $zone_obj->delete_shipping_method( $inst_id );
                    }
                }
            }
        }
    }

    // Also remove Free Shipping from Zone 0 ("Locations not covered by your other zones")
    $zone_zero = WC_Shipping_Zones::get_zone( 0 );
    if ( $zone_zero ) {
        foreach ( $zone_zero->get_shipping_methods() as $inst_id => $method ) {
            if ( 'free_shipping' === $method->id ) {
                $zone_zero->delete_shipping_method( $inst_id );
            }
        }
    }

    // Create single Bangladesh zone with BOTH Inside Dhaka & Outside Dhaka radio options
    $zone_bd = new WC_Shipping_Zone();
    $zone_bd->set_zone_name( 'Bangladesh (Inside & Outside Dhaka)' );
    $zone_bd->set_zone_order( 0 );
    $zone_bd->add_location( 'BD', 'country' );
    $zone_bd->save();

    $inst_inside = $zone_bd->add_shipping_method( 'flat_rate' );
    update_option( 'woocommerce_flat_rate_' . $inst_inside . '_settings', array(
        'title'      => 'Inside Dhaka',
        'tax_status' => 'none',
        'cost'       => '70',
    ) );

    $inst_outside = $zone_bd->add_shipping_method( 'flat_rate' );
    update_option( 'woocommerce_flat_rate_' . $inst_outside . '_settings', array(
        'title'      => 'Outside Dhaka',
        'tax_status' => 'none',
        'cost'       => '130',
    ) );

    if ( class_exists( 'WC_Cache_Helper' ) ) {
        WC_Cache_Helper::get_transient_version( 'shipping', true );
    }
    if ( function_exists( 'WC' ) && WC()->session ) {
        WC()->session->set( 'shipping_for_package_0', null );
    }

    update_option( 'zorafe_bd_shipping_v2', '1' );
}
add_action( 'init', 'zorafe_ensure_bd_shipping_options', 20 );

/**
 * Remove duplicate 'DEAL OF THE DAY' slide from Hero Banners once
 */
function zorafe_clean_demo_deal_slide_v1() {
    if ( get_option( 'zorafe_cleaned_deal_slide_v1' ) ) {
        return;
    }
    $banners = get_posts( array(
        'post_type'      => 'zorafe_banner',
        'posts_per_page' => 20,
        'post_status'    => 'publish',
    ) );
    foreach ( $banners as $b ) {
        if ( 'DEAL OF THE DAY' === strtoupper( trim( $b->post_title ) ) ) {
            wp_trash_post( $b->ID );
        }
    }
    update_option( 'zorafe_cleaned_deal_slide_v1', '1' );
}
add_action( 'init', 'zorafe_clean_demo_deal_slide_v1', 22 );

/**
 * Get Homepage "SHOP BY COLLECTION" items (editable in Store Manager -> Collections)
 */
function zorafe_get_home_collections() {
    $saved = get_option( 'zorafe_home_collections', null );
    if ( is_array( $saved ) ) {
        return array_values( $saved );
    }
    $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
    return array(
        array(
            'title' => 'AIR JORDAN',
            'link'  => add_query_arg( 's', 'Jordan', $shop_url ),
            'image' => 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'title' => 'SB DUNK',
            'link'  => add_query_arg( 's', 'Dunk', $shop_url ),
            'image' => 'https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'title' => 'AIR FORCE 1',
            'link'  => add_query_arg( 's', 'Force', $shop_url ),
            'image' => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'title' => 'NEW BALANCE',
            'link'  => add_query_arg( 's', 'Balance', $shop_url ),
            'image' => 'https://images.unsplash.com/photo-1539185441755-769473a23570?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'title' => 'CHELSEA BOOTS',
            'link'  => home_url( '/product-category/boots/' ),
            'image' => 'https://images.unsplash.com/photo-1638247025967-b4e38f787b76?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'title' => 'SNEACARE',
            'link'  => home_url( '/product-category/sneacare/' ),
            'image' => 'https://images.unsplash.com/photo-1556906781-9a412961c28c?auto=format&fit=crop&w=700&q=80',
        ),
    );
}

/**
 * Get Homepage "TRUSTED BY COMMUNITY" items (fans & celebrities, editable in Store Manager -> Community)
 *
 * @return array
 */
function zorafe_get_community_items() {
    $saved = get_option( 'zorafe_community_items', null );
    if ( is_array( $saved ) ) {
        return array_values( $saved );
    }
    return array(
        array(
            'name'    => 'Ayman & Friends',
            'role'    => 'Celebrity',
            'caption' => 'Monochrome rotation for the weekend. #ZorafeBD',
            'image'   => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'name'    => '@rafi.kicks',
            'role'    => 'Creator',
            'caption' => 'Crisp silhouettes for Dhaka street rotation.',
            'image'   => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'name'    => 'Nabil Hasan',
            'role'    => 'Fan',
            'caption' => 'Weekend pickup at Zorafe Banani studio.',
            'image'   => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'name'    => 'Sadia Rahman',
            'role'    => 'Celebrity',
            'caption' => 'Effortless everyday styling in pure monochrome.',
            'image'   => 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'name'    => '@dhaka.fits',
            'role'    => 'Creator',
            'caption' => 'Verified Zorafe Community fit check.',
            'image'   => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=700&q=80',
        ),
        array(
            'name'    => 'Tasnim Karim',
            'role'    => 'Fan',
            'caption' => 'All-day comfort on the streets of Dhaka.',
            'image'   => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=700&q=80',
        ),
    );
}

/**
 * 9b. Product Listing Page (PLP): Load full catalog batch for instant Filter + 4-Option Sort + Load More
 */
add_filter( 'loop_shop_per_page', function() {
    return 200;
}, 99 );

add_filter( 'woocommerce_catalog_orderby', function() {
    return array(
        'date'       => 'Sort: Newest',
        'popularity' => 'Sort: Best Selling',
        'price'      => 'Price: Low to High',
        'price-desc' => 'Price: High to Low',
    );
}, 99 );

/**
 * Extract normalized Brand, Size, Color, Price, Sales, and Date metadata for PLP filtering & sorting.
 *
 * @param WC_Product $product Product object.
 * @return array
 */
function zorafe_get_product_filter_meta( $product ) {
    $id    = (int) $product->get_id();
    $title = (string) $product->get_name();
    $price = (float) $product->get_price();

    // 1. Brand
    $brand = trim( (string) get_post_meta( $id, '_zorafe_brand', true ) );
    if ( '' === $brand ) {
        $brand = trim( (string) $product->get_attribute( 'Brand' ) );
    }
    if ( '' === $brand ) {
        if ( false !== stripos( $title, 'Jordan' ) ) {
            $brand = 'Air Jordan';
        } elseif ( false !== stripos( $title, 'Dunk' ) ) {
            $brand = 'Nike SB';
        } elseif ( false !== stripos( $title, 'Force' ) ) {
            $brand = 'Nike';
        } elseif ( false !== stripos( $title, 'Balance' ) ) {
            $brand = 'New Balance';
        } elseif ( false !== stripos( $title, 'Adidas' ) || false !== stripos( $title, 'Yeezy' ) ) {
            $brand = 'Adidas';
        } else {
            $brand = 'Zorafe';
        }
    }

    // 2. Sizes
    $sizes = array();
    if ( $product->is_type( 'variable' ) ) {
        foreach ( $product->get_children() as $child_id ) {
            $var = wc_get_product( $child_id );
            if ( ! $var || ! $var->is_in_stock() ) {
                continue;
            }
            $sz = trim( (string) $var->get_attribute( 'size' ) );
            if ( '' === $sz ) {
                $sz = trim( (string) $var->get_attribute( 'pa_size' ) );
            }
            if ( '' === $sz ) {
                $v_attrs = $var->get_attributes();
                if ( isset( $v_attrs['size'] ) ) {
                    $sz = trim( (string) $v_attrs['size'] );
                }
            }
            if ( '' !== $sz && ! in_array( $sz, $sizes, true ) ) {
                $sizes[] = $sz;
            }
        }
    }
    if ( empty( $sizes ) ) {
        $raw_size = trim( (string) $product->get_attribute( 'Size' ) );
        if ( '' === $raw_size ) {
            $raw_size = trim( (string) $product->get_attribute( 'pa_size' ) );
        }
        if ( '' !== $raw_size ) {
            $parts = preg_split( '/[|,]/', $raw_size );
            foreach ( $parts as $p ) {
                $p = trim( (string) $p );
                if ( '' !== $p && ! in_array( $p, $sizes, true ) ) {
                    $sizes[] = $p;
                }
            }
        }
    }
    if ( empty( $sizes ) ) {
        $sizes = array( 'One Size' );
    }

    // 3. Colors
    $colors    = array();
    $raw_color = trim( (string) get_post_meta( $id, '_zorafe_color', true ) );
    if ( '' === $raw_color ) {
        $raw_color = trim( (string) $product->get_attribute( 'Color' ) );
    }
    if ( '' === $raw_color ) {
        $raw_color = trim( (string) $product->get_attribute( 'pa_color' ) );
    }
    if ( '' !== $raw_color ) {
        $c_parts = preg_split( '/[|,]/', $raw_color );
        foreach ( $c_parts as $cp ) {
            $cp = trim( (string) $cp );
            if ( '' !== $cp && ! in_array( $cp, $colors, true ) ) {
                $colors[] = $cp;
            }
        }
    }
    if ( empty( $colors ) ) {
        if ( false !== stripos( $title, 'Olive' ) ) {
            $colors[] = 'Olive Sail';
        } elseif ( false !== stripos( $title, 'Black' ) || false !== stripos( $title, 'Noir' ) || false !== stripos( $title, 'Obsidian' ) ) {
            $colors[] = 'Black';
        } elseif ( false !== stripos( $title, 'White' ) || false !== stripos( $title, 'Cloud' ) || false !== stripos( $title, 'Mono' ) ) {
            $colors[] = 'White';
        } else {
            $colors[] = 'Monochrome';
        }
    }

    // 4. Sales & Date
    $sales     = (int) $product->get_total_sales() + ( $product->is_featured() ? 1 : 0 );
    $date_obj  = $product->get_date_created();
    $timestamp = $date_obj ? (int) $date_obj->getTimestamp() : (int) get_post_time( 'U', true, $id );

    return array(
        'id'     => $id,
        'price'  => $price,
        'brand'  => $brand,
        'sizes'  => $sizes,
        'colors' => $colors,
        'sales'  => $sales,
        'date'   => $timestamp,
    );
}

/**
 * 9c. Product Reviews (1 Review per User + Edit & Delete + Live Stats)
 */
function zorafe_get_review_guest_token( $create_if_missing = false ) {
    static $session_token = '';
    if ( '' !== $session_token ) {
        return $session_token;
    }

    $cookie_token = isset( $_COOKIE['zorafe_rev_token'] ) ? sanitize_key( wp_unslash( $_COOKIE['zorafe_rev_token'] ) ) : '';
    if ( strlen( $cookie_token ) >= 16 ) {
        $session_token = $cookie_token;
        return $session_token;
    }

    if ( ! $create_if_missing ) {
        return '';
    }

    $new_token     = strtolower( wp_generate_password( 24, false, false ) );
    $session_token = $new_token;
    if ( ! headers_sent() ) {
        setcookie(
            'zorafe_rev_token',
            $new_token,
            time() + YEAR_IN_SECONDS,
            defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
            defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '',
            is_ssl(),
            true
        );
    }
    $_COOKIE['zorafe_rev_token'] = $new_token;
    return $session_token;
}

function zorafe_get_user_review_for_product( $product_id, $user_id = 0, $guest_token = '' ) {
    $comments = get_comments( array(
        'post_id' => $product_id,
        'status'  => 'approve',
        'orderby' => 'comment_date_gmt',
        'order'   => 'DESC',
    ) );
    foreach ( $comments as $cm ) {
        if ( $user_id > 0 && (int) $cm->user_id === (int) $user_id ) {
            return $cm;
        }
        if ( 0 === (int) $user_id && 0 === (int) $cm->user_id && '' !== $guest_token ) {
            $saved_token = (string) get_comment_meta( $cm->comment_ID, '_zorafe_review_token', true );
            if ( '' !== $saved_token && hash_equals( (string) $guest_token, $saved_token ) ) {
                return $cm;
            }
        }
    }
    return null;
}

function zorafe_user_owns_review( $comment_id ) {
    $cm = get_comment( $comment_id );
    if ( ! $cm || 'product' !== get_post_type( $cm->comment_post_ID ) ) {
        return false;
    }
    $user_id = get_current_user_id();
    if ( $user_id > 0 ) {
        return ( (int) $cm->user_id === (int) $user_id || current_user_can( 'manage_woocommerce' ) );
    }
    if ( 0 !== (int) $cm->user_id ) {
        return false;
    }
    $guest_token = zorafe_get_review_guest_token( false );
    $saved_token = (string) get_comment_meta( $cm->comment_ID, '_zorafe_review_token', true );
    return ( '' !== $guest_token && '' !== $saved_token && hash_equals( $guest_token, $saved_token ) );
}

function zorafe_get_product_review_stats( $product_id ) {
    $comments    = get_comments( array(
        'post_id' => $product_id,
        'status'  => 'approve',
    ) );
    $star_counts = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
    $rating_sum  = 0;
    $total_count = 0;

    foreach ( $comments as $cm ) {
        $r_val = (int) get_comment_meta( $cm->comment_ID, 'rating', true );
        if ( $r_val < 1 || $r_val > 5 ) {
            $r_val = 5;
        }
        $star_counts[ $r_val ]++;
        $rating_sum += $r_val;
        $total_count++;
    }

    return array(
        'review_count' => $total_count,
        'avg_rating'   => $total_count > 0 ? number_format( $rating_sum / $total_count, 1 ) : '5.0',
        'star_counts'  => $star_counts,
    );
}

function zorafe_ajax_submit_product_review() {
    check_ajax_referer( 'zorafe_review_nonce', 'nonce' );

    $product_id = absint( $_POST['product_id'] ?? 0 );
    $rating     = absint( $_POST['rating'] ?? 0 );
    $comment    = trim( (string) wp_unslash( $_POST['comment'] ?? '' ) );

    $product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
    if ( ! $product ) {
        wp_send_json_error( array( 'message' => 'Product not found.' ) );
    }
    if ( $rating < 1 || $rating > 5 ) {
        wp_send_json_error( array( 'message' => 'Please select a star rating (1 to 5).' ) );
    }
    if ( '' === $comment ) {
        wp_send_json_error( array( 'message' => 'Please write your review comment.' ) );
    }

    $user_id     = get_current_user_id();
    $guest_token = ( 0 === $user_id ) ? zorafe_get_review_guest_token( true ) : '';

    $existing = zorafe_get_user_review_for_product( $product_id, $user_id, $guest_token );
    if ( $existing ) {
        wp_send_json_error( array( 'message' => 'You have already reviewed this product. You can edit or delete your review below.' ) );
    }

    if ( $user_id > 0 ) {
        $user         = wp_get_current_user();
        $author_name  = $user->display_name ?: $user->user_login;
        $author_email = $user->user_email ?: 'customer@noreply.zorafe.com';
    } else {
        $author_name  = 'Customer';
        $author_email = 'guest@noreply.zorafe.com';
    }

    $comment_id = wp_insert_comment( array(
        'comment_post_ID'      => $product_id,
        'comment_author'       => $author_name,
        'comment_author_email' => $author_email,
        'comment_content'      => wp_kses_post( $comment ),
        'comment_type'         => 'review',
        'comment_parent'       => 0,
        'user_id'              => $user_id,
        'comment_approved'     => 1,
    ) );

    if ( ! $comment_id || is_wp_error( $comment_id ) ) {
        wp_send_json_error( array( 'message' => 'Could not save review. Please try again.' ) );
    }

    update_comment_meta( $comment_id, 'rating', $rating );
    if ( '' !== $guest_token ) {
        update_comment_meta( $comment_id, '_zorafe_review_token', $guest_token );
    }

    $verified = false;
    if ( function_exists( 'wc_customer_bought_product' ) ) {
        $verified = (bool) wc_customer_bought_product( $author_email, $user_id, $product_id );
    }
    update_comment_meta( $comment_id, 'verified', $verified ? 1 : 0 );

    if ( class_exists( 'WC_Comments' ) && method_exists( 'WC_Comments', 'clear_transients' ) ) {
        WC_Comments::clear_transients( $product_id );
    }

    $stats = zorafe_get_product_review_stats( $product_id );

    wp_send_json_success( array(
        'message' => 'Thank you! Your review has been published.',
        'review'  => array(
            'id'       => (int) $comment_id,
            'author'   => $author_name,
            'rating'   => $rating,
            'comment'  => $comment,
            'date'     => date_i18n( 'M j, Y' ),
            'verified' => $verified,
            'is_mine'  => true,
        ),
        'stats'   => $stats,
    ) );
}
add_action( 'wp_ajax_zorafe_submit_product_review', 'zorafe_ajax_submit_product_review' );
add_action( 'wp_ajax_nopriv_zorafe_submit_product_review', 'zorafe_ajax_submit_product_review' );

function zorafe_ajax_edit_product_review() {
    check_ajax_referer( 'zorafe_review_nonce', 'nonce' );

    $comment_id = absint( $_POST['review_id'] ?? 0 );
    $rating     = absint( $_POST['rating'] ?? 0 );
    $comment    = trim( (string) wp_unslash( $_POST['comment'] ?? '' ) );

    if ( ! $comment_id || ! zorafe_user_owns_review( $comment_id ) ) {
        wp_send_json_error( array( 'message' => 'You do not have permission to edit this review.' ) );
    }
    if ( $rating < 1 || $rating > 5 ) {
        wp_send_json_error( array( 'message' => 'Please select a star rating (1 to 5).' ) );
    }
    if ( '' === $comment ) {
        wp_send_json_error( array( 'message' => 'Please write your review comment.' ) );
    }

    $cm         = get_comment( $comment_id );
    $product_id = (int) $cm->comment_post_ID;

    wp_update_comment( array(
        'comment_ID'      => $comment_id,
        'comment_content' => wp_kses_post( $comment ),
    ) );
    update_comment_meta( $comment_id, 'rating', $rating );

    if ( class_exists( 'WC_Comments' ) && method_exists( 'WC_Comments', 'clear_transients' ) ) {
        WC_Comments::clear_transients( $product_id );
    }

    $stats = zorafe_get_product_review_stats( $product_id );

    wp_send_json_success( array(
        'message' => 'Your review has been updated!',
        'review'  => array(
            'id'      => (int) $comment_id,
            'rating'  => $rating,
            'comment' => $comment,
        ),
        'stats'   => $stats,
    ) );
}
add_action( 'wp_ajax_zorafe_edit_product_review', 'zorafe_ajax_edit_product_review' );
add_action( 'wp_ajax_nopriv_zorafe_edit_product_review', 'zorafe_ajax_edit_product_review' );

function zorafe_ajax_delete_product_review() {
    check_ajax_referer( 'zorafe_review_nonce', 'nonce' );

    $comment_id = absint( $_POST['review_id'] ?? 0 );
    if ( ! $comment_id || ! zorafe_user_owns_review( $comment_id ) ) {
        wp_send_json_error( array( 'message' => 'You do not have permission to delete this review.' ) );
    }

    $cm         = get_comment( $comment_id );
    $product_id = (int) $cm->comment_post_ID;

    $deleted = wp_delete_comment( $comment_id, true );
    if ( ! $deleted ) {
        wp_send_json_error( array( 'message' => 'Could not delete review.' ) );
    }

    if ( class_exists( 'WC_Comments' ) && method_exists( 'WC_Comments', 'clear_transients' ) ) {
        WC_Comments::clear_transients( $product_id );
    }

    $stats = zorafe_get_product_review_stats( $product_id );

    wp_send_json_success( array(
        'message'    => 'Your review has been deleted.',
        'deleted_id' => $comment_id,
        'stats'      => $stats,
    ) );
}
add_action( 'wp_ajax_zorafe_delete_product_review', 'zorafe_ajax_delete_product_review' );
add_action( 'wp_ajax_nopriv_zorafe_delete_product_review', 'zorafe_ajax_delete_product_review' );

/**
 * AJAX: Save Footer Newsletter Subscriber email for Store Admin CRM
 */
function zorafe_ajax_subscribe_newsletter() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );

    $raw_email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    $email     = strtolower( trim( $raw_email ) );
    if ( '' === $email || ! is_email( $email ) ) {
        wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ) );
    }

    $subs = get_option( 'zorafe_newsletter_subscribers', array() );
    if ( ! is_array( $subs ) ) {
        $subs = array();
    }
    if ( ! isset( $subs[ $email ] ) ) {
        $subs[ $email ] = array(
            'email'         => $email,
            'subscribed_at' => current_time( 'mysql' ),
        );
        update_option( 'zorafe_newsletter_subscribers', $subs, false );
    }

    wp_send_json_success( array(
        'message' => 'Thank you for subscribing to Zorafe drops.',
    ) );
}
add_action( 'wp_ajax_zorafe_subscribe_newsletter', 'zorafe_ajax_subscribe_newsletter' );
add_action( 'wp_ajax_nopriv_zorafe_subscribe_newsletter', 'zorafe_ajax_subscribe_newsletter' );

/**
 * 9b. Contact Us Form Submission AJAX Handler (/contact-us/)
 */
function zorafe_ajax_submit_contact_form() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );

    $name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
    $email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    $message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

    if ( '' === $name || ! is_email( $email ) || '' === $message ) {
        wp_send_json_error( array(
            'message' => 'Please enter your name, a valid email address, and your message.',
        ) );
    }

    $entries = get_option( 'zorafe_contact_messages', array() );
    if ( ! is_array( $entries ) ) {
        $entries = array();
    }
    array_unshift( $entries, array(
        'name'       => $name,
        'email'      => $email,
        'message'    => $message,
        'created_at' => current_time( 'mysql' ),
    ) );
    if ( count( $entries ) > 200 ) {
        $entries = array_slice( $entries, 0, 200 );
    }
    update_option( 'zorafe_contact_messages', $entries, false );

    $raw_to = trim( (string) get_theme_mod( 'zorafe_email', '' ) );
    $to     = ( $raw_to && is_email( $raw_to ) && 'support@zorafe.com.bd' !== $raw_to ) ? $raw_to : 'zorafe82@gmail.com';
    $subj   = sprintf( '[ZORAFE Contact] New message from %s', $name );
    $body   = "Name: {$name}\nEmail: {$email}\n\nMessage:\n{$message}\n";
    $hdrs   = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
    @wp_mail( $to, $subj, $body, $hdrs );

    wp_send_json_success( array(
        'message' => 'Thank you! Your message has been received. Our team will get back to you shortly.',
    ) );
}
add_action( 'wp_ajax_zorafe_submit_contact', 'zorafe_ajax_submit_contact_form' );
add_action( 'wp_ajax_nopriv_zorafe_submit_contact', 'zorafe_ajax_submit_contact_form' );

/**
 * 10. Zorafe 1-Click Store Demo Setup (Categories, Products, Banners, Videos, Shipping, COD, Coupon)
 */
if ( file_exists( get_template_directory() . '/inc/demo-setup.php' ) ) {
    require_once get_template_directory() . '/inc/demo-setup.php';
}
if ( file_exists( get_template_directory() . '/inc/store-admin-handlers.php' ) ) {
    require_once get_template_directory() . '/inc/store-admin-handlers.php';
}
if ( file_exists( get_template_directory() . '/inc/auth-phone-email.php' ) ) {
    require_once get_template_directory() . '/inc/auth-phone-email.php';
}
if ( file_exists( get_template_directory() . '/inc/sms-notifications.php' ) ) {
    require_once get_template_directory() . '/inc/sms-notifications.php';
}
if ( file_exists( get_template_directory() . '/inc/wishlist-and-shipping.php' ) ) {
    require_once get_template_directory() . '/inc/wishlist-and-shipping.php';
}
if ( file_exists( get_template_directory() . '/inc/live-stock-sync.php' ) ) {
    require_once get_template_directory() . '/inc/live-stock-sync.php';
}
if ( file_exists( get_template_directory() . '/inc/store-pages-seeder.php' ) ) {
    require_once get_template_directory() . '/inc/store-pages-seeder.php';
}
if ( ! class_exists( 'Zorafe_Courier_API' ) && file_exists( get_template_directory() . '/inc/courier-api.php' ) ) {
    require_once get_template_directory() . '/inc/courier-api.php';
}


