<?php
/**
 * Zorafe 1-Click Store Demo Setup (Categories, Products, Banners, Videos, Shipping, COD, Coupon, Pages)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register WP Admin submenu under Tools (and top-level quick access)
 */
function zorafe_register_setup_page() {
    add_menu_page(
        'Zorafe 1-Click Setup',
        'Zorafe Setup',
        'manage_options',
        'zorafe-setup',
        'zorafe_render_setup_page',
        'dashicons-store',
        25
    );
}
add_action( 'admin_menu', 'zorafe_register_setup_page' );

/**
 * Helper: Sideload remote image into Media Library (safe fallback if offline)
 */
function zorafe_sideload_image( $url, $desc = '' ) {
    if ( empty( $url ) ) {
        return 0;
    }

    // Reuse existing attachment if already imported by source URL
    $existing = get_posts( array(
        'post_type'      => 'attachment',
        'meta_key'       => '_zorafe_source_url',
        'meta_value'     => $url,
        'posts_per_page' => 1,
        'fields'         => 'ids',
    ) );
    if ( ! empty( $existing ) ) {
        return (int) $existing[0];
    }

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $tmp = download_url( $url, 15 );
    if ( is_wp_error( $tmp ) ) {
        return 0;
    }

    $file_array = array(
        'name'     => sanitize_file_name( ( $desc ? $desc : 'zorafe-img' ) . '-' . substr( md5( $url ), 0, 6 ) . '.jpg' ),
        'tmp_name' => $tmp,
    );

    $id = media_handle_sideload( $file_array, 0, $desc );
    if ( is_wp_error( $id ) ) {
        @unlink( $tmp );
        return 0;
    }

    update_post_meta( $id, '_zorafe_source_url', $url );
    return (int) $id;
}

/**
 * Run the full 1-Click Setup
 */
function zorafe_run_demo_setup() {
    $log = array();

    if ( ! class_exists( 'WooCommerce' ) ) {
        return array( 'error' => 'WooCommerce is not active! Please activate WooCommerce first.' );
    }

    // 1. Create 8 WooCommerce Categories
    $cats = array(
        'sneakers'        => array( 'name' => 'Sneakers', 'parent' => 0 ),
        'men-sneakers'    => array( 'name' => "Men's Sneakers", 'parent' => 'sneakers' ),
        'women-sneakers'  => array( 'name' => "Women's Sneakers", 'parent' => 'sneakers' ),
        'boots'             => array( 'name' => 'Boots', 'parent' => 0 ),
        'sandals'           => array( 'name' => 'Sandals', 'parent' => 0 ),
        'sneacare'          => array( 'name' => 'Sneacare', 'parent' => 0 ),
        'cleaning-products' => array( 'name' => 'Cleaning Products', 'parent' => 'sneacare' ),
        'care-products'     => array( 'name' => 'Care Products', 'parent' => 'sneacare' ),
        'accessories'       => array( 'name' => 'Accessories', 'parent' => 0 ),
        'deal-of-the-day' => array( 'name' => 'Deal of the Day', 'parent' => 0 ),
    );

    $cat_ids = array();
    foreach ( $cats as $slug => $info ) {
        $existing = term_exists( $slug, 'product_cat' );
        if ( $existing ) {
            $cat_ids[ $slug ] = (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
        } else {
            $parent_id = 0;
            if ( is_string( $info['parent'] ) && isset( $cat_ids[ $info['parent'] ] ) ) {
                $parent_id = $cat_ids[ $info['parent'] ];
            }
            $created = wp_insert_term( $info['name'], 'product_cat', array(
                'slug'   => $slug,
                'parent' => $parent_id,
            ) );
            if ( ! is_wp_error( $created ) ) {
                $cat_ids[ $slug ] = (int) $created['term_id'];
            }
        }
    }
    $log[] = 'Categories ready (' . count( $cat_ids ) . ' categories).';

    // 2. Create 10 Sample Products
    $sample_products = array(
        array(
            'sku'   => 'ZRF-SNK-001',
            'name'  => 'Zorafe Shadow Runner Low',
            'reg'   => 4850,
            'sale'  => 4250,
            'stock' => 4,
            'cats'  => array( 'sneakers', 'men-sneakers', 'deal-of-the-day' ),
            'sizes' => '40 | 41 | 42 | 43 | 44',
            'color' => 'Triple Black',
            'img'   => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=900&q=80',
            'desc'  => 'Minimalist monochrome street sneaker engineered for all-day comfort in Dhaka city streets. Breathable knit upper with ultra-light EVA midsole.',
        ),
        array(
            'sku'   => 'ZRF-SNK-002',
            'name'  => 'Zorafe Mono Court Classic',
            'reg'   => 4500,
            'sale'  => '',
            'stock' => 14,
            'cats'  => array( 'sneakers', 'men-sneakers' ),
            'sizes' => '40 | 41 | 42 | 43 | 44',
            'color' => 'Pure White / Black',
            'img'   => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=900&q=80',
            'desc'  => 'Crisp court silhouette crafted with full-grain vegan leather and contrast matte black heel tab.',
        ),
        array(
            'sku'   => 'ZRF-SNK-003',
            'name'  => 'Zorafe Aura Platform Sneaker',
            'reg'   => 4200,
            'sale'  => 3790,
            'stock' => 3,
            'cats'  => array( 'sneakers', 'women-sneakers', 'deal-of-the-day' ),
            'sizes' => '36 | 37 | 38 | 39 | 40',
            'color' => 'Chalk White',
            'img'   => 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=900&q=80',
            'desc'  => 'Elevated monochrome platform silhouette designed for effortless everyday styling.',
        ),
        array(
            'sku'   => 'ZRF-SNK-004',
            'name'  => 'Zorafe Obsidian Mesh Trainer',
            'reg'   => 5200,
            'sale'  => 4650,
            'stock' => 9,
            'cats'  => array( 'sneakers', 'men-sneakers' ),
            'sizes' => '40 | 41 | 42 | 43 | 44 | 45',
            'color' => 'Carbon / Smoke',
            'img'   => 'https://images.unsplash.com/photo-1606107557195-0e29a4b5b4aa?w=900&q=80',
            'desc'  => 'Performance-inspired monochrome trainer with sculpted sole unit and reflective accents.',
        ),
        array(
            'sku'   => 'ZRF-SNK-005',
            'name'  => 'Zorafe Cloud Glide Low',
            'reg'   => 3950,
            'sale'  => '',
            'stock' => 12,
            'cats'  => array( 'sneakers', 'women-sneakers' ),
            'sizes' => '36 | 37 | 38 | 39 | 40',
            'color' => 'Off White / Slate',
            'img'   => 'https://images.unsplash.com/photo-1560769629-975ec94e6a86?w=900&q=80',
            'desc'  => 'Featherlight daily sneaker with memory foam footbed and clean monochrome lines.',
        ),
        array(
            'sku'   => 'ZRF-BOT-001',
            'name'  => 'Zorafe Noir Chelsea Boot',
            'reg'   => 6400,
            'sale'  => 5800,
            'stock' => 5,
            'cats'  => array( 'boots' ),
            'sizes' => '40 | 41 | 42 | 43 | 44',
            'color' => 'Matte Black',
            'img'   => 'https://images.unsplash.com/photo-1638247025967-b4e38f787b76?w=900&q=80',
            'desc'  => 'Hand-finished matte black Chelsea boot with chunky lug sole and elastic side panels.',
        ),
        array(
            'sku'   => 'ZRF-SND-001',
            'name'  => 'Zorafe Studio Recovery Slide',
            'reg'   => 1850,
            'sale'  => 1550,
            'stock' => 18,
            'cats'  => array( 'sandals' ),
            'sizes' => '39 | 40 | 41 | 42 | 43 | 44',
            'color' => 'Jet Black',
            'img'   => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?w=900&q=80',
            'desc'  => 'Molded cloud-foam recovery slide with subtle embossed ZORAFE branding.',
        ),
        array(
            'sku'   => 'ZRF-CAR-001',
            'name'  => 'Zorafe Sneacare Foam Cleaning Kit',
            'reg'   => 1250,
            'sale'  => 990,
            'stock' => 25,
            'cats'  => array( 'sneacare' ),
            'sizes' => 'One Size',
            'color' => 'Standard Kit',
            'img'   => 'https://images.unsplash.com/photo-1584735935682-2f2b69dff9d2?w=900&q=80',
            'desc'  => 'Complete sneaker care kit: foaming cleanser, soft bristle brush, and microfiber towel.',
        ),
        array(
            'sku'   => 'ZRF-ACC-001',
            'name'  => 'Zorafe Monochrome Crew Socks (3-Pack)',
            'reg'   => 890,
            'sale'  => '',
            'stock' => 30,
            'cats'  => array( 'accessories' ),
            'sizes' => 'Free Size (39-44)',
            'color' => 'Black / White / Grey',
            'img'   => 'https://images.unsplash.com/photo-1586350977771-b3b0abd50c82?w=900&q=80',
            'desc'  => 'Combed cotton ribbed crew socks engineered to pair with low-top sneakers.',
        ),
        array(
            'sku'   => 'ZRF-ACC-002',
            'name'  => 'Zorafe Minimalist Sneaker Shield',
            'reg'   => 650,
            'sale'  => 550,
            'stock' => 20,
            'cats'  => array( 'accessories', 'sneacare' ),
            'sizes' => 'S/M | L/XL',
            'color' => 'Black',
            'img'   => 'https://images.unsplash.com/photo-1514989940723-e8e51635b782?w=900&q=80',
            'desc'  => 'Breathable anti-crease toe box protectors to keep your sneakers looking brand new.',
        ),
    );

    $created_product_ids = array();
    $new_products_count  = 0;

    foreach ( $sample_products as $sp ) {
        $existing_id = wc_get_product_id_by_sku( $sp['sku'] );
        if ( $existing_id ) {
            $created_product_ids[] = (int) $existing_id;
            continue;
        }

        $product = new WC_Product_Simple();
        $product->set_name( $sp['name'] );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'visible' );
        $product->set_description( $sp['desc'] );
        $product->set_short_description( $sp['desc'] );
        $product->set_sku( $sp['sku'] );
        $product->set_regular_price( (string) $sp['reg'] );
        if ( ! empty( $sp['sale'] ) ) {
            $product->set_sale_price( (string) $sp['sale'] );
        }
        $product->set_manage_stock( true );
        $product->set_stock_quantity( (int) $sp['stock'] );
        $product->set_stock_status( 'instock' );

        // Assign categories
        $p_cats = array();
        foreach ( $sp['cats'] as $c_slug ) {
            if ( isset( $cat_ids[ $c_slug ] ) ) {
                $p_cats[] = $cat_ids[ $c_slug ];
            }
        }
        $product->set_category_ids( $p_cats );

        // Add Brand, Size & Color attributes
        $p_brand    = ! empty( $sp['brand'] ) ? $sp['brand'] : 'Zorafe';
        $attr_brand = new WC_Product_Attribute();
        $attr_brand->set_name( 'Brand' );
        $attr_brand->set_options( array( $p_brand ) );
        $attr_brand->set_visible( true );
        $attr_brand->set_variation( false );

        $attr_size = new WC_Product_Attribute();
        $attr_size->set_name( 'Size' );
        $attr_size->set_options( array_map( 'trim', explode( '|', $sp['sizes'] ) ) );
        $attr_size->set_visible( true );
        $attr_size->set_variation( false );

        $attr_color = new WC_Product_Attribute();
        $attr_color->set_name( 'Color' );
        $attr_color->set_options( array( $sp['color'] ) );
        $attr_color->set_visible( true );
        $attr_color->set_variation( false );

        $product->set_attributes( array( $attr_brand, $attr_size, $attr_color ) );

        $img_id = zorafe_sideload_image( $sp['img'], $sp['name'] );
        if ( $img_id ) {
            $product->set_image_id( $img_id );
        }

        $pid = $product->save();
        if ( $pid ) {
            update_post_meta( $pid, '_zorafe_brand', $p_brand );
            update_post_meta( $pid, '_zorafe_color', $sp['color'] );
            $created_product_ids[] = (int) $pid;
            $new_products_count++;
        }
    }
    $log[] = 'Sample Products ready (' . $new_products_count . ' newly created, ' . count( $created_product_ids ) . ' total).';

    // 2b. Create a Variable Sneaker Product with real Size-Wise Stock (matches Splayd layout)
    $var_sku = 'ZRF-VAR-001';
    if ( ! wc_get_product_id_by_sku( $var_sku ) ) {
        $v_prod = new WC_Product_Variable();
        $v_prod->set_name( 'Zorafe Jordan 1 Low Olive Sail 1:1' );
        $v_prod->set_status( 'publish' );
        $v_prod->set_catalog_visibility( 'visible' );
        $v_prod->set_sku( $var_sku );
        $v_prod->set_description( 'Premium monochrome low-top sneaker with per-size inventory tracking. Crafted with soft suede overlays and breathable perforated toe box.' );
        $v_prod->set_short_description( 'Size-wise stock enabled sneaker.' );

        $v_cats = array();
        foreach ( array( 'sneakers', 'men-sneakers', 'deal-of-the-day' ) as $cs ) {
            if ( isset( $cat_ids[ $cs ] ) ) {
                $v_cats[] = $cat_ids[ $cs ];
            }
        }
        $v_prod->set_category_ids( $v_cats );

        $size_stock_map = array(
            '39' => 3,
            '41' => 0,
            '43' => 4,
            '44' => 2,
            '45' => 5,
            '46' => 1,
        );

        $v_brand_attr = new WC_Product_Attribute();
        $v_brand_attr->set_name( 'Brand' );
        $v_brand_attr->set_options( array( 'Air Jordan' ) );
        $v_brand_attr->set_visible( true );
        $v_brand_attr->set_variation( false );

        $v_color_attr = new WC_Product_Attribute();
        $v_color_attr->set_name( 'Color' );
        $v_color_attr->set_options( array( 'Olive Sail' ) );
        $v_color_attr->set_visible( true );
        $v_color_attr->set_variation( false );

        $v_attr = new WC_Product_Attribute();
        $v_attr->set_name( 'Size' );
        $v_attr->set_options( array_keys( $size_stock_map ) );
        $v_attr->set_visible( true );
        $v_attr->set_variation( true );
        $v_prod->set_attributes( array( $v_attr, $v_brand_attr, $v_color_attr ) );

        $v_img = zorafe_sideload_image( 'https://images.unsplash.com/photo-1600185365926-3a2ce3cdb9eb?w=900&q=80', 'Zorafe Jordan 1 Low' );
        if ( $v_img ) {
            $v_prod->set_image_id( $v_img );
        }
        $v_pid = $v_prod->save();

        if ( $v_pid ) {
            update_post_meta( $v_pid, '_zorafe_brand', 'Air Jordan' );
            update_post_meta( $v_pid, '_zorafe_color', 'Olive Sail' );
            foreach ( $size_stock_map as $sz => $qty ) {
                $variation = new WC_Product_Variation();
                $variation->set_parent_id( $v_pid );
                $variation->set_attributes( array( 'size' => $sz ) );
                $variation->set_regular_price( '5800' );
                $variation->set_manage_stock( true );
                $variation->set_stock_quantity( $qty );
                $variation->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
                $variation->save();
            }
            WC_Product_Variable::sync( $v_pid );
            $created_product_ids[] = (int) $v_pid;
            $log[] = 'Variable Sneaker created with Size-Wise Stock (39: 3, 41: Out of Stock, 43: 4, 44: 2, 45: 5, 46: 1).';
        }
    } else {
        $log[] = 'Variable Sneaker (Size-Wise Stock) already exists (skipped).';
    }

    // 3. Create 2 Hero Banners
    $existing_banners = get_posts( array( 'post_type' => 'zorafe_banner', 'posts_per_page' => 1, 'fields' => 'ids' ) );
    if ( empty( $existing_banners ) ) {
        $banners = array(
            array(
                'title'    => 'MONOCHROME CULTURE',
                'subtitle' => 'LIMITED SNEAKER DROPS FOR BANGLADESH STREETS',
                'cta_text' => 'SHOP NEW ARRIVALS',
                'cta_link' => home_url( '/shop/' ),
                'img'      => 'https://images.unsplash.com/photo-1552346154-21d32810aba3?w=1600&q=80',
            ),
            array(
                'title'    => 'STEALTH RUNNERS 2026',
                'subtitle' => 'ENGINEERED COMFORT IN PURE BLACK AND CHALK WHITE',
                'cta_text' => 'EXPLORE SNEAKERS',
                'cta_link' => home_url( '/product-category/sneakers/' ),
                'img'      => 'https://images.unsplash.com/photo-1556906781-9a412961c28c?w=1600&q=80',
            ),
        );
        foreach ( $banners as $b ) {
            $bid = wp_insert_post( array(
                'post_type'   => 'zorafe_banner',
                'post_title'  => $b['title'],
                'post_status' => 'publish',
            ) );
            if ( $bid && ! is_wp_error( $bid ) ) {
                update_post_meta( $bid, '_zorafe_banner_subtitle', $b['subtitle'] );
                update_post_meta( $bid, '_zorafe_banner_cta_text', $b['cta_text'] );
                update_post_meta( $bid, '_zorafe_banner_cta_link', $b['cta_link'] );
                $img_id = zorafe_sideload_image( $b['img'], $b['title'] );
                if ( $img_id ) {
                    set_post_thumbnail( $bid, $img_id );
                }
            }
        }
        $log[] = 'Hero Banners created (2 slides).';
    } else {
        $log[] = 'Hero Banners already exist (skipped).';
    }

    // 4. Create 2 Features Videos (Watch & Shop) with 4 Linked Products each
    $existing_videos = get_posts( array( 'post_type' => 'zorafe_video', 'posts_per_page' => 1, 'fields' => 'ids' ) );
    if ( empty( $existing_videos ) ) {
        $videos = array(
            array(
                'title'    => 'Shadow Runner On-Feet Lookbook',
                'drop'     => 'ZORAFE — DROP 01',
                'subtitle' => 'Crisp monochrome silhouettes built for Dhaka streetwear.',
                'url'      => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'duration' => '0:42',
                'img'      => 'https://images.unsplash.com/photo-1515955656352-a1fa3ffcd111?w=900&q=80',
                'products' => array_slice( $created_product_ids, 0, 4 ),
            ),
            array(
                'title'    => 'How to Keep White Sneakers Spotless',
                'drop'     => 'ZORAFE — SNEACARE',
                'subtitle' => '2-minute deep clean tutorial using Zorafe Sneacare Kit.',
                'url'      => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'duration' => '1:15',
                'img'      => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?w=900&q=80',
                'products' => array_slice( $created_product_ids, 4, 4 ),
            ),
        );
        foreach ( $videos as $v ) {
            $vid = wp_insert_post( array(
                'post_type'   => 'zorafe_video',
                'post_title'  => $v['title'],
                'post_status' => 'publish',
            ) );
            if ( $vid && ! is_wp_error( $vid ) ) {
                update_post_meta( $vid, '_zorafe_video_drop', $v['drop'] );
                update_post_meta( $vid, '_zorafe_video_subtitle', $v['subtitle'] );
                update_post_meta( $vid, '_zorafe_video_url', $v['url'] );
                update_post_meta( $vid, '_zorafe_video_duration', $v['duration'] );
                update_post_meta( $vid, '_zorafe_video_products', $v['products'] );
                $img_id = zorafe_sideload_image( $v['img'], $v['title'] );
                if ( $img_id ) {
                    set_post_thumbnail( $vid, $img_id );
                }
            }
        }
        $log[] = 'Features Videos created (2 reels, each linked to 4 products).';
    } else {
        $log[] = 'Features Videos already exist (skipped).';
    }

    // 5. Configure ONE Bangladesh Shipping Zone with BOTH Inside Dhaka (Tk 70) & Outside Dhaka (Tk 130)
    if ( class_exists( 'WC_Shipping_Zones' ) ) {
        $zones         = WC_Shipping_Zones::get_zones();
        $has_bd_shared = false;
        foreach ( $zones as $z ) {
            if ( 'Bangladesh (Inside & Outside Dhaka)' === $z['zone_name'] ) {
                $has_bd_shared = true;
                break;
            }
        }
        if ( ! $has_bd_shared ) {
            // Remove old split Dhaka/Outside zones so both options appear together
            foreach ( $zones as $z ) {
                if ( in_array( $z['zone_name'], array( 'Inside Dhaka', 'Outside Dhaka' ), true ) ) {
                    WC_Shipping_Zones::delete_zone( (int) $z['zone_id'] );
                }
            }

            $zone_bd = new WC_Shipping_Zone();
            $zone_bd->set_zone_name( 'Bangladesh (Inside & Outside Dhaka)' );
            $zone_bd->set_zone_order( 1 );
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
            $log[] = 'Shipping configured: Both "Inside Dhaka (Tk 70)" and "Outside Dhaka (Tk 130)" will now show together on Checkout.';
        } else {
            $log[] = 'Shipping Zone already configured (skipped).';
        }
    }

    // 6. Enable Cash on Delivery (COD)
    $cod_settings = get_option( 'woocommerce_cod_settings', array() );
    $cod_settings['enabled']      = 'yes';
    $cod_settings['title']        = 'Cash on Delivery (COD)';
    $cod_settings['description']  = 'Pay with cash upon delivery anywhere in Bangladesh.';
    $cod_settings['instructions'] = 'Please keep exact cash ready when our delivery rider arrives.';
    update_option( 'woocommerce_cod_settings', $cod_settings );
    $log[] = 'Cash on Delivery (COD) enabled.';

    // 7. Enable Guest Checkout & Accounts
    update_option( 'woocommerce_enable_guest_checkout', 'yes' );
    update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
    update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
    $log[] = 'Guest Checkout + Customer Accounts enabled.';

    // 8. Create sample coupon ZORAFE10 (10% off)
    if ( ! wc_get_coupon_id_by_code( 'ZORAFE10' ) ) {
        $coupon = new WC_Coupon();
        $coupon->set_code( 'ZORAFE10' );
        $coupon->set_discount_type( 'percent' );
        $coupon->set_amount( 10 );
        $coupon->set_description( '10% Welcome Discount for Zorafe Customers' );
        $coupon->save();
        $log[] = 'Sample Coupon created: ZORAFE10 (10% off).';
    } else {
        $log[] = 'Coupon ZORAFE10 already exists (skipped).';
    }

    // Flush rewrite rules
    flush_rewrite_rules();

    return array( 'log' => $log );
}

/**
 * Render the Zorafe 1-Click Setup Admin Page
 */
function zorafe_render_setup_page() {
    $result = null;
    if ( isset( $_POST['zorafe_run_setup'] ) && check_admin_referer( 'zorafe_setup_action', 'zorafe_setup_nonce' ) ) {
        $result = zorafe_run_demo_setup();
    }
    ?>
    <div class="wrap" style="max-width: 760px;">
        <h1 style="font-weight:700; margin-bottom:12px;">Zorafe — 1-Click Store Setup</h1>
        <p style="font-size:14px; color:#444;">
            Click the button below once to automatically create all Zorafe categories, 10 sample products (with images, SKUs, stock, sizes), Hero Banners, Features Videos (Watch &amp; Shop with linked products), Shipping Zones (Inside Dhaka Tk 70 / Outside Dhaka Tk 130), Cash on Delivery, and Coupon <code>ZORAFE10</code>.
        </p>

        <?php if ( is_array( $result ) && ! empty( $result['error'] ) ) : ?>
            <div class="notice notice-error"><p><strong><?php echo esc_html( $result['error'] ); ?></strong></p></div>
        <?php elseif ( is_array( $result ) && ! empty( $result['log'] ) ) : ?>
            <div class="notice notice-success" style="padding:14px 16px;">
                <p style="font-weight:700; margin-top:0;">Setup Complete! Here is what was configured:</p>
                <ul style="list-style:disc; padding-left:20px; margin-bottom:10px;">
                    <?php foreach ( $result['log'] as $line ) : ?>
                        <li><?php echo esc_html( $line ); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p style="margin-bottom:0;">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" class="button button-primary">Visit Zorafe Storefront &rarr;</a>
                </p>
            </div>
        <?php endif; ?>

        <form method="post" style="margin-top:20px; background:#fff; border:1px solid #ddd; padding:24px;">
            <?php wp_nonce_field( 'zorafe_setup_action', 'zorafe_setup_nonce' ); ?>
            <h2 style="margin-top:0;">What this will set up automatically:</h2>
            <ul style="list-style:disc; padding-left:20px; line-height:1.8;">
                <li><strong>8 WooCommerce Categories:</strong> Sneakers (Men &amp; Women), Boots, Sandals, Sneacare, Accessories, Deal of the Day</li>
                <li><strong>10 Sample Products:</strong> Photos, BDT prices, SKUs, Stock tracking, Sizes (40–44) &amp; Colors</li>
                <li><strong>2 Hero Banners</strong> for Homepage slider</li>
                <li><strong>2 Features Videos</strong> (Watch &amp; Shop) linked to 4 products each</li>
                <li><strong>Bangladesh Shipping Zones:</strong> Inside Dhaka (Tk 70) &amp; Outside Dhaka (Tk 130)</li>
                <li><strong>Cash on Delivery (COD)</strong> + Guest Checkout enabled</li>
                <li><strong>Coupon Code:</strong> <code>ZORAFE10</code> (10% discount)</li>
            </ul>
            <p style="margin-top:18px; margin-bottom:0;">
                <button type="submit" name="zorafe_run_setup" value="1" class="button button-primary button-hero">
                    Run 1-Click Zorafe Setup
                </button>
            </p>
            <p class="description" style="margin-top:8px;">Safe to click — skips items that already exist so nothing is duplicated. Takes ~10–15 seconds to import sample product images.</p>
        </form>
    </div>
    <?php
}

