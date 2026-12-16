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

    // 4. Create 5 Splayd-Style Lookbook Models with 4 Linked Products each
    if ( function_exists( 'zorafe_sync_lookbook_models_to_db' ) ) {
        zorafe_sync_lookbook_models_to_db( $created_product_ids );
        $log[] = 'Lookbook Models synced (5 full-body models, each linked to 4 products).';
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

/**
 * 1-Click Sync: Ensure all 8 Zorafe Categories (with cover photos), 6 Products per Category,
 * and 4 Cutout Hero Banners (switching banner mode to default/cutouts) on any live site.
 */
function zorafe_sync_catalog_to_live() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return array( 'type' => 'error', 'text' => 'WooCommerce is not active.' );
    }
    @set_time_limit( 180 );

    $cat_defs = array(
        array( 'name' => 'Sneakers', 'slug' => 'sneakers', 'img' => 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'Punjabi', 'slug' => 'punjabi', 'img' => 'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'T-Shirts', 'slug' => 't-shirts', 'img' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'Pants', 'slug' => 'pants', 'img' => 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'Watches', 'slug' => 'watches', 'img' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'Perfume', 'slug' => 'perfume', 'img' => 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'Sandals', 'slug' => 'sandals', 'img' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=900&q=85' ),
        array( 'name' => 'Accessories', 'slug' => 'accessories', 'img' => 'https://images.unsplash.com/photo-1624222247344-550fb60583dc?auto=format&fit=crop&w=900&q=85' ),
    );

    $term_ids = array();
    foreach ( $cat_defs as $idx => $cd ) {
        $term = get_term_by( 'slug', $cd['slug'], 'product_cat' );
        if ( ! $term ) {
            $res = wp_insert_term( $cd['name'], 'product_cat', array( 'slug' => $cd['slug'] ) );
            if ( is_wp_error( $res ) ) {
                continue;
            }
            $tid = (int) $res['term_id'];
        } else {
            $tid = (int) $term->term_id;
            wp_update_term( $tid, 'product_cat', array( 'name' => $cd['name'] ) );
        }
        update_term_meta( $tid, 'order', $idx );
        $cur_thumb = (int) get_term_meta( $tid, 'thumbnail_id', true );
        if ( $cur_thumb <= 0 ) {
            $att_id = zorafe_sideload_image( $cd['img'], $cd['name'] );
            if ( $att_id > 0 ) {
                update_term_meta( $tid, 'thumbnail_id', $att_id );
            }
        }
        $term_ids[ $cd['slug'] ] = $tid;
    }

    $catalog = array(
        'sneakers' => array(
            array( 'name' => 'Zorafe Mono Glide Low', 'sku' => 'ZR-SNK-101', 'price' => 4250, 'sale' => 3850, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=800&q=80', 'short' => 'Clean monochrome leather low-top sneaker.' ),
            array( 'name' => 'Zorafe Phantom Knit Runner', 'sku' => 'ZR-SNK-102', 'price' => 4850, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80', 'short' => 'Breathable knit runner for Dhaka streets.' ),
            array( 'name' => 'Zorafe Obsidian Court Classic', 'sku' => 'ZR-SNK-103', 'price' => 4550, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=800&q=80', 'short' => 'Matte leather court silhouette.' ),
            array( 'name' => 'Zorafe Apex Street Trainer', 'sku' => 'ZR-SNK-104', 'price' => 5150, 'sale' => 4650, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1600185365926-3a2ce3cdb9eb?auto=format&fit=crop&w=800&q=80', 'short' => 'Chunky cushioned daily trainer.' ),
            array( 'name' => 'Zorafe Chalk Canvas Low', 'sku' => 'ZR-SNK-105', 'price' => 3650, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=800&q=80', 'short' => 'Minimalist vulcanized canvas low-top.' ),
            array( 'name' => 'Zorafe Stealth Mesh Pro', 'sku' => 'ZR-SNK-106', 'price' => 4950, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80', 'short' => 'All-black lightweight mesh sneaker.' ),
        ),
        'punjabi' => array(
            array( 'name' => 'Zorafe Noir Cotton Punjabi', 'sku' => 'ZR-PNJ-201', 'price' => 2450, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?auto=format&fit=crop&w=800&q=80', 'short' => '100% combed cotton tailored black Punjabi.' ),
            array( 'name' => 'Zorafe Ivory Heritage Punjabi', 'sku' => 'ZR-PNJ-202', 'price' => 2650, 'sale' => 2350, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=800&q=80', 'short' => 'Off-white textured slub cotton Punjabi.' ),
            array( 'name' => 'Zorafe Slate Linen Punjabi', 'sku' => 'ZR-PNJ-203', 'price' => 2850, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL' ), 'img' => 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?auto=format&fit=crop&w=800&q=80', 'short' => 'Relaxed linen-blend charcoal Punjabi.' ),
            array( 'name' => 'Zorafe Midnight Jacquard Punjabi', 'sku' => 'ZR-PNJ-204', 'price' => 3200, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?auto=format&fit=crop&w=800&q=80', 'short' => 'Subtle tonal jacquard evening Punjabi.' ),
            array( 'name' => 'Zorafe Stone Minimal Punjabi', 'sku' => 'ZR-PNJ-205', 'price' => 2350, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL' ), 'img' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=800&q=80', 'short' => 'Warm stone poplin slim-fit Punjabi.' ),
            array( 'name' => 'Zorafe Ash Embroidered Punjabi', 'sku' => 'ZR-PNJ-206', 'price' => 3450, 'sale' => 2990, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?auto=format&fit=crop&w=800&q=80', 'short' => 'Minimal tonal collar embroidery Punjabi.' ),
        ),
        't-shirts' => array(
            array( 'name' => 'Zorafe Heavyweight Box Tee Black', 'sku' => 'ZR-TSH-301', 'price' => 1150, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=80', 'short' => '240 GSM combed cotton boxy t-shirt.' ),
            array( 'name' => 'Zorafe Essential Tee White', 'sku' => 'ZR-TSH-302', 'price' => 1050, 'sale' => 890, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1581655353564-df123a1eb820?auto=format&fit=crop&w=800&q=80', 'short' => 'Crisp optic white everyday crew tee.' ),
            array( 'name' => 'Zorafe Charcoal Oversized Tee', 'sku' => 'ZR-TSH-303', 'price' => 1250, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL' ), 'img' => 'https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=800&q=80', 'short' => 'Washed charcoal relaxed street tee.' ),
            array( 'name' => 'Zorafe Stone Ribbed Polo Tee', 'sku' => 'ZR-TSH-304', 'price' => 1450, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=80', 'short' => 'Clean knit collar minimalist polo.' ),
            array( 'name' => 'Zorafe Mono Graphic Tee', 'sku' => 'ZR-TSH-305', 'price' => 1350, 'sale' => 0, 'sizes' => array( 'M', 'L', 'XL' ), 'img' => 'https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=800&q=80', 'short' => 'Minimal back-print monochrome tee.' ),
            array( 'name' => 'Zorafe Olive Mockneck Tee', 'sku' => 'ZR-TSH-306', 'price' => 1290, 'sale' => 1090, 'sizes' => array( 'M', 'L', 'XL', 'XXL' ), 'img' => 'https://images.unsplash.com/photo-1581655353564-df123a1eb820?auto=format&fit=crop&w=800&q=80', 'short' => 'Structured mock-neck tee for layering.' ),
        ),
        'pants' => array(
            array( 'name' => 'Zorafe Tailored Chino Black', 'sku' => 'ZR-PNT-401', 'price' => 2150, 'sale' => 0, 'sizes' => array( '30', '32', '34', '36' ), 'img' => 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&w=800&q=80', 'short' => 'Stretch cotton slim-tapered black chino.' ),
            array( 'name' => 'Zorafe Urban Cargo Pant', 'sku' => 'ZR-PNT-402', 'price' => 2450, 'sale' => 2190, 'sizes' => array( '30', '32', '34', '36' ), 'img' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=800&q=80', 'short' => 'Multi-pocket ripstop charcoal cargo.' ),
            array( 'name' => 'Zorafe Selvedge Raw Denim', 'sku' => 'ZR-PNT-403', 'price' => 2850, 'sale' => 0, 'sizes' => array( '30', '32', '34', '36' ), 'img' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=800&q=80', 'short' => 'Deep indigo straight-slim denim jean.' ),
            array( 'name' => 'Zorafe Pleated Trouser Grey', 'sku' => 'ZR-PNT-404', 'price' => 2550, 'sale' => 0, 'sizes' => array( '30', '32', '34', '36' ), 'img' => 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&w=800&q=80', 'short' => 'Single-pleat tailored wool-feel trouser.' ),
            array( 'name' => 'Zorafe Tech Jogger Noir', 'sku' => 'ZR-PNT-405', 'price' => 1950, 'sale' => 0, 'sizes' => array( '30', '32', '34', '36' ), 'img' => 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&w=800&q=80', 'short' => 'Minimalist matte nylon-cotton jogger.' ),
            array( 'name' => 'Zorafe Sand Relaxed Chino', 'sku' => 'ZR-PNT-406', 'price' => 2100, 'sale' => 1850, 'sizes' => array( '30', '32', '34', '36' ), 'img' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=800&q=80', 'short' => 'Warm sand brushed cotton chino.' ),
        ),
        'watches' => array(
            array( 'name' => 'Zorafe Chrono Stealth 40mm', 'sku' => 'ZR-WTC-501', 'price' => 5450, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80', 'short' => 'Matte black stainless steel minimalist watch.' ),
            array( 'name' => 'Zorafe Silver Mesh Classic', 'sku' => 'ZR-WTC-502', 'price' => 4850, 'sale' => 4400, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1524805444758-089113d48a6d?auto=format&fit=crop&w=800&q=80', 'short' => 'Brushed silver dial with Milanese mesh strap.' ),
            array( 'name' => 'Zorafe Leather Field Watch', 'sku' => 'ZR-WTC-503', 'price' => 4650, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=800&q=80', 'short' => 'Full-grain leather strap everyday timepiece.' ),
            array( 'name' => 'Zorafe Obsidian Diver 42mm', 'sku' => 'ZR-WTC-504', 'price' => 6200, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80', 'short' => 'Rotating bezel matte black sport watch.' ),
            array( 'name' => 'Zorafe Minimalist Gold Accent', 'sku' => 'ZR-WTC-505', 'price' => 5150, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1524805444758-089113d48a6d?auto=format&fit=crop&w=800&q=80', 'short' => 'Black dial with subtle brushed gold hands.' ),
            array( 'name' => 'Zorafe Titanium Dual Time', 'sku' => 'ZR-WTC-506', 'price' => 5900, 'sale' => 5250, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=800&q=80', 'short' => 'Lightweight gunmetal dual-zone timepiece.' ),
        ),
        'perfume' => array(
            array( 'name' => 'Zorafe Noir Oud EDP 100ml', 'sku' => 'ZR-PRF-601', 'price' => 2950, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=800&q=80', 'short' => 'Smoky oud, black pepper & amberwood EDP.' ),
            array( 'name' => 'Zorafe Bergamot Mist 100ml', 'sku' => 'ZR-PRF-602', 'price' => 2450, 'sale' => 2150, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=800&q=80', 'short' => 'Crisp Calabrian bergamot & white musk.' ),
            array( 'name' => 'Zorafe Velvet Cedar EDP 100ml', 'sku' => 'ZR-PRF-603', 'price' => 2750, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=800&q=80', 'short' => 'Warm cedarwood, cardamom & vetiver.' ),
            array( 'name' => 'Zorafe Midnight Amber 50ml', 'sku' => 'ZR-PRF-604', 'price' => 1950, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=800&q=80', 'short' => 'Rich spiced amber & tonka bean.' ),
            array( 'name' => 'Zorafe Ocean Vetiver EDP 100ml', 'sku' => 'ZR-PRF-605', 'price' => 2550, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=800&q=80', 'short' => 'Clean marine salt, sage & earthy vetiver.' ),
            array( 'name' => 'Zorafe Leather & Spice Extrait', 'sku' => 'ZR-PRF-606', 'price' => 3450, 'sale' => 3100, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=800&q=80', 'short' => 'Intense suede leather, saffron & sandalwood.' ),
        ),
        'sandals' => array(
            array( 'name' => 'Zorafe Cork Buckle Slide', 'sku' => 'ZR-SND-701', 'price' => 1650, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=800&q=80', 'short' => 'Anatomical cork footbed suede double-strap.' ),
            array( 'name' => 'Zorafe Stealth Matte Slide', 'sku' => 'ZR-SND-702', 'price' => 1350, 'sale' => 1150, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1587563871167-1ee9c731aefb?auto=format&fit=crop&w=800&q=80', 'short' => 'One-piece molded waterproof recovery slide.' ),
            array( 'name' => 'Zorafe Cross-Strap Leather Sandal', 'sku' => 'ZR-SND-703', 'price' => 2150, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=800&q=80', 'short' => 'Full-grain black leather crisscross sandal.' ),
            array( 'name' => 'Zorafe Fisherman Woven Sandal', 'sku' => 'ZR-SND-704', 'price' => 2350, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43' ), 'img' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=800&q=80', 'short' => 'Closed-toe breathable leather summer sandal.' ),
            array( 'name' => 'Zorafe Cloud Foam Flip', 'sku' => 'ZR-SND-705', 'price' => 1150, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1587563871167-1ee9c731aefb?auto=format&fit=crop&w=800&q=80', 'short' => 'Minimalist matte black comfort flip-flop.' ),
            array( 'name' => 'Zorafe Nomad Strap Sandal', 'sku' => 'ZR-SND-706', 'price' => 1850, 'sale' => 0, 'sizes' => array( '40', '41', '42', '43', '44' ), 'img' => 'https://images.unsplash.com/photo-1587563871167-1ee9c731aefb?auto=format&fit=crop&w=800&q=80', 'short' => 'Lightweight outdoor-ready velcro sandal.' ),
        ),
        'accessories' => array(
            array( 'name' => 'Zorafe Full-Grain Belt Black', 'sku' => 'ZR-ACC-801', 'price' => 1450, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1624222247344-550fb60583dc?auto=format&fit=crop&w=800&q=80', 'short' => 'Matte gunmetal buckle genuine leather belt.' ),
            array( 'name' => 'Zorafe Minimal Cardholder', 'sku' => 'ZR-ACC-802', 'price' => 1250, 'sale' => 1050, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=800&q=80', 'short' => 'RFID-protected slim pebbled leather wallet.' ),
            array( 'name' => 'Zorafe Matte Aviator Shades', 'sku' => 'ZR-ACC-803', 'price' => 1650, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=800&q=80', 'short' => 'UV400 polarized dark acetate sunglasses.' ),
            array( 'name' => 'Zorafe Crew Socks 3-Pack', 'sku' => 'ZR-ACC-804', 'price' => 650, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1586350977771-b3b0abd50c82?auto=format&fit=crop&w=800&q=80', 'short' => 'Combed cotton ribbed monochrome crew socks.' ),
            array( 'name' => 'Zorafe Leather Dopp Kit', 'sku' => 'ZR-ACC-805', 'price' => 2250, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1624222247344-550fb60583dc?auto=format&fit=crop&w=800&q=80', 'short' => 'Water-resistant travel grooming pouch.' ),
            array( 'name' => 'Zorafe Matte Cap Noir', 'sku' => 'ZR-ACC-806', 'price' => 950, 'sale' => 0, 'sizes' => array(), 'img' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=800&q=80', 'short' => 'Structured 6-panel cotton twill cap.' ),
        ),
    );

    $added_count = 0;
    foreach ( $catalog as $slug => $items ) {
        if ( empty( $term_ids[ $slug ] ) ) {
            continue;
        }
        $tid         = $term_ids[ $slug ];
        $existing_ids = wc_get_products( array(
            'category' => array( $slug ),
            'status'   => 'publish',
            'limit'    => -1,
            'return'   => 'ids',
        ) );
        $need = max( 0, 6 - count( $existing_ids ) );
        $done = 0;
        foreach ( $items as $it ) {
            if ( $done >= $need ) {
                break;
            }
            if ( wc_get_product_id_by_sku( $it['sku'] ) ) {
                continue;
            }
            $sizes = $it['sizes'];
            $prod  = ( ! empty( $sizes ) && taxonomy_exists( 'pa_size' ) ) ? new WC_Product_Variable() : new WC_Product_Simple();
            $prod->set_name( $it['name'] );
            $prod->set_status( 'publish' );
            $prod->set_catalog_visibility( 'visible' );
            $prod->set_short_description( $it['short'] );
            $prod->set_description( $it['short'] );
            $prod->set_regular_price( (string) $it['price'] );
            if ( ! empty( $it['sale'] ) ) {
                $prod->set_sale_price( (string) $it['sale'] );
            }
            $prod->set_sku( $it['sku'] );
            $prod->set_manage_stock( true );
            $prod->set_stock_quantity( 25 );
            $prod->set_stock_status( 'instock' );
            $prod->set_category_ids( array( $tid ) );
            $att_id = zorafe_sideload_image( $it['img'], $it['name'] );
            if ( $att_id > 0 ) {
                $prod->set_image_id( $att_id );
            }
            if ( $prod instanceof WC_Product_Variable ) {
                $attr = new WC_Product_Attribute();
                $attr->set_id( wc_attribute_taxonomy_id_by_name( 'pa_size' ) );
                $attr->set_name( 'pa_size' );
                $attr->set_options( $sizes );
                $attr->set_visible( true );
                $attr->set_variation( true );
                $prod->set_attributes( array( $attr ) );
                $pid = $prod->save();
                foreach ( $sizes as $sz ) {
                    $t_sz = get_term_by( 'name', $sz, 'pa_size' );
                    if ( ! $t_sz ) {
                        $ins   = wp_insert_term( $sz, 'pa_size' );
                        $tslug = ! is_wp_error( $ins ) ? get_term( $ins['term_id'], 'pa_size' )->slug : sanitize_title( $sz );
                    } else {
                        $tslug = $t_sz->slug;
                    }
                    $v = new WC_Product_Variation();
                    $v->set_parent_id( $pid );
                    $v->set_attributes( array( 'pa_size' => $tslug ) );
                    $v->set_regular_price( (string) $it['price'] );
                    if ( ! empty( $it['sale'] ) ) {
                        $v->set_sale_price( (string) $it['sale'] );
                    }
                    $v->set_manage_stock( true );
                    $v->set_stock_quantity( 15 );
                    $v->set_stock_status( 'instock' );
                    $v->save();
                }
                WC_Product_Variable::sync( $pid );
            } else {
                $prod->save();
            }
            $done++;
            $added_count++;
        }
    }

    wp_update_term_count_now( array_values( $term_ids ), 'product_cat' );

    return array(
        'type' => 'success',
        'text' => "Synced 8 categories (with cover photos) and added {$added_count} products (6 per category)!",
    );
}

/**
 * Seed the 4 Cutout Editorial Hero Banners into WordPress DB (`zorafe_banner`) so Store Admin controls them directly.
 */
function zorafe_seed_editorial_banners_to_db() {
    $existing = get_posts( array(
        'post_type'      => 'zorafe_banner',
        'posts_per_page' => 20,
        'post_status'    => 'publish',
    ) );

    $has_editorial_or_custom = false;
    foreach ( $existing as $ep ) {
        $old_titles = array( 'MONOCHROME CULTURE', 'STEALTH RUNNERS 2026' );
        $has_fit    = get_post_meta( $ep->ID, '_zorafe_banner_image_fit', true );
        if ( ! in_array( $ep->post_title, $old_titles, true ) || '' !== $has_fit ) {
            $has_editorial_or_custom = true;
            break;
        }
    }

    if ( $has_editorial_or_custom && ! empty( $existing ) ) {
        update_option( 'zorafe_banner_mode', 'custom' );
        return;
    }

    // Remove only the legacy 2-slide placeholder banners if no custom/editorial banners exist.
    foreach ( $existing as $ep ) {
        wp_delete_post( $ep->ID, true );
    }

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
    $img_dir  = trailingslashit( get_template_directory() ) . 'assets/images/';
    $samples  = array(
        array(
            'style'     => 'editorial',
            'theme'     => 'dark',
            'bgColor'   => '#000000',
            'imageFit'  => 'cover',
            'eyebrow'   => 'WINTER COLLECTION',
            'watermark' => '',
            'title'     => "Stay Warm.\nLook Sharp.",
            'subtitle'  => 'PREMIUM WINTER WEAR  ·  TIMELESS STYLE',
            'ctaText'   => 'SHOP NOW',
            'ctaLink'   => $shop_url,
            'file'      => 'banner-winter-model.jpg',
        ),
        array(
            'style'       => 'poster',
            'theme'       => 'light',
            'bgColor'     => '#f2f3f6',
            'imageFit'    => 'cover',
            'eyebrow'     => '',
            'watermark'   => '',
            'title'       => "Wear the\nDifference.",
            'subtitle'    => '',
            'ctaText'     => 'SHOP NOW',
            'ctaLink'     => $shop_url,
            'file'        => 'banner-poster-wear-desktop.jpg',
            'mobile_file' => 'banner-poster-wear-mobile.jpg',
        ),
        array(
            'style'     => 'editorial',
            'theme'     => 'dark',
            'bgColor'   => '#111111',
            'imageFit'  => 'contain',
            'eyebrow'   => 'NEW DROP  01  ·  SHOES',
            'watermark' => 'MONO',
            'title'     => "Monochrome\nCulture.",
            'subtitle'  => "MEN'S FOOTWEAR FOR EVERY STREET",
            'ctaText'   => 'SHOP SHOES',
            'ctaLink'   => $shop_url,
            'file'      => 'banner-cutout-shoes.webp',
        ),
        array(
            'style'     => 'editorial',
            'theme'     => 'light',
            'bgColor'   => '#e5e5e5',
            'imageFit'  => 'contain',
            'eyebrow'   => 'SNEAKERS',
            'watermark' => 'NOIR',
            'title'     => "Step Into\nthe Noir.",
            'subtitle'  => 'OBSIDIAN MESH TRAINER · Tk 4,650',
            'ctaText'   => 'SHOP SNEAKERS',
            'ctaLink'   => home_url( '/product-category/sneakers/' ),
            'file'      => 'banner-cutout-sneakers.webp',
        ),
        array(
            'style'     => 'editorial',
            'theme'     => 'light',
            'bgColor'   => '#b3b3b3',
            'imageFit'  => 'contain',
            'eyebrow'   => 'PUNJABI  ·  T-SHIRTS  ·  PANTS',
            'watermark' => 'STYLE',
            'title'     => "Made For\nEvery Day.",
            'subtitle'  => 'CLEAN CUTS. EVERYDAY CONFIDENCE.',
            'ctaText'   => 'SHOP CLOTHING',
            'ctaLink'   => $shop_url,
            'file'      => 'banner-cutout-clothing.webp',
        ),
        array(
            'style'     => 'editorial',
            'theme'     => 'dark',
            'bgColor'   => '#111111',
            'imageFit'  => 'contain',
            'eyebrow'   => 'WATCHES  ·  PERFUME',
            'watermark' => 'LOOK',
            'title'     => "Finish the\nLook.",
            'subtitle'  => 'THE DETAILS THAT MAKE THE DIFFERENCE',
            'ctaText'   => 'SHOP ACCESSORIES',
            'ctaLink'   => $shop_url,
            'file'      => 'banner-cutout-accessories.webp',
        ),
    );

    foreach ( $samples as $idx => $s ) {
        $bid = wp_insert_post( array(
            'post_type'   => 'zorafe_banner',
            'post_title'  => $s['title'],
            'post_status' => 'publish',
            'menu_order'  => $idx,
        ) );
        if ( ! $bid || is_wp_error( $bid ) ) {
            continue;
        }
        update_post_meta( $bid, '_zorafe_banner_style', $s['style'] );
        update_post_meta( $bid, '_zorafe_banner_theme', $s['theme'] );
        update_post_meta( $bid, '_zorafe_banner_bg_color', $s['bgColor'] );
        update_post_meta( $bid, '_zorafe_banner_image_fit', $s['imageFit'] );
        update_post_meta( $bid, '_zorafe_banner_blend_white', '0' );
        update_post_meta( $bid, '_zorafe_banner_eyebrow', $s['eyebrow'] );
        update_post_meta( $bid, '_zorafe_banner_watermark', $s['watermark'] );
        update_post_meta( $bid, '_zorafe_banner_subtitle', $s['subtitle'] );
        update_post_meta( $bid, '_zorafe_banner_cta_text', $s['ctaText'] );
        update_post_meta( $bid, '_zorafe_banner_cta_link', $s['ctaLink'] );

        $src_path = $img_dir . $s['file'];
        if ( file_exists( $src_path ) ) {
            $tmp = wp_tempnam( $s['file'] );
            if ( $tmp && copy( $src_path, $tmp ) ) {
                $att_id = media_handle_sideload( array(
                    'name'     => $s['file'],
                    'tmp_name' => $tmp,
                ), $bid );
                if ( ! is_wp_error( $att_id ) ) {
                    set_post_thumbnail( $bid, $att_id );
                } else {
                    @unlink( $tmp );
                }
            }
        }
        if ( ! empty( $s['mobile_file'] ) ) {
            $mob_path = $img_dir . $s['mobile_file'];
            if ( file_exists( $mob_path ) ) {
                $mtmp = wp_tempnam( $s['mobile_file'] );
                if ( $mtmp && copy( $mob_path, $mtmp ) ) {
                    $matt_id = media_handle_sideload( array(
                        'name'     => $s['mobile_file'],
                        'tmp_name' => $mtmp,
                    ), $bid );
                    if ( ! is_wp_error( $matt_id ) ) {
                        update_post_meta( $bid, '_zorafe_banner_mobile_image_id', $matt_id );
                    } else {
                        @unlink( $mtmp );
                    }
                }
            }
        }
    }
    update_option( 'zorafe_banner_mode', 'custom' );
}

/**
 * Ensure the Winter Collection Full-Bleed banner exists as Slide #1 without removing existing banners.
 */
function zorafe_ensure_winter_banner_in_db() {
    $existing = get_posts( array(
        'post_type'      => 'zorafe_banner',
        'posts_per_page' => 20,
        'post_status'    => 'publish',
        'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
    ) );
    foreach ( $existing as $ep ) {
        if ( false !== stripos( $ep->post_title, 'Stay Warm' ) ) {
            return;
        }
    }

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    // Shift existing banners down by 1 so Winter Collection opens first.
    foreach ( $existing as $idx => $ep ) {
        wp_update_post( array( 'ID' => $ep->ID, 'menu_order' => $idx + 1 ) );
    }

    $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
    $bid      = wp_insert_post( array(
        'post_type'   => 'zorafe_banner',
        'post_title'  => "Stay Warm.\nLook Sharp.",
        'post_status' => 'publish',
        'menu_order'  => 0,
    ) );
    if ( $bid && ! is_wp_error( $bid ) ) {
        update_post_meta( $bid, '_zorafe_banner_style', 'editorial' );
        update_post_meta( $bid, '_zorafe_banner_theme', 'dark' );
        update_post_meta( $bid, '_zorafe_banner_bg_color', '#000000' );
        update_post_meta( $bid, '_zorafe_banner_image_fit', 'cover' );
        update_post_meta( $bid, '_zorafe_banner_blend_white', '0' );
        update_post_meta( $bid, '_zorafe_banner_eyebrow', 'WINTER COLLECTION' );
        update_post_meta( $bid, '_zorafe_banner_watermark', '' );
        update_post_meta( $bid, '_zorafe_banner_subtitle', 'PREMIUM WINTER WEAR  ·  TIMELESS STYLE' );
        update_post_meta( $bid, '_zorafe_banner_cta_text', 'SHOP NOW' );
        update_post_meta( $bid, '_zorafe_banner_cta_link', $shop_url );

        $src_path = trailingslashit( get_template_directory() ) . 'assets/images/banner-winter-model.jpg';
        if ( file_exists( $src_path ) ) {
            $tmp = wp_tempnam( 'banner-winter-model.jpg' );
            if ( $tmp && copy( $src_path, $tmp ) ) {
                $att_id = media_handle_sideload( array(
                    'name'     => 'banner-winter-model.jpg',
                    'tmp_name' => $tmp,
                ), $bid );
                if ( ! is_wp_error( $att_id ) ) {
                    set_post_thumbnail( $bid, $att_id );
                } else {
                    @unlink( $tmp );
                }
            }
        }
    }
}

/**
 * Ensure the Wear the Difference Dual Poster banner exists as Slide #2 (updates v2.9.39 in-place if present).
 */
function zorafe_ensure_wear_difference_banner_in_db() {
    $existing = get_posts( array(
        'post_type'      => 'zorafe_banner',
        'posts_per_page' => 20,
        'post_status'    => 'publish',
        'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
    ) );
    $target_id = 0;
    foreach ( $existing as $ep ) {
        if ( false !== stripos( $ep->post_title, 'Wear the' ) ) {
            $target_id = (int) $ep->ID;
            break;
        }
    }

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

    if ( $target_id <= 0 ) {
        $order_cursor = 2;
        foreach ( $existing as $ep ) {
            if ( false !== stripos( $ep->post_title, 'Stay Warm' ) ) {
                wp_update_post( array( 'ID' => $ep->ID, 'menu_order' => 0 ) );
            } else {
                wp_update_post( array( 'ID' => $ep->ID, 'menu_order' => $order_cursor++ ) );
            }
        }
        $target_id = wp_insert_post( array(
            'post_type'   => 'zorafe_banner',
            'post_title'  => "Wear the\nDifference.",
            'post_status' => 'publish',
            'menu_order'  => 1,
        ) );
    }

    if ( $target_id && ! is_wp_error( $target_id ) ) {
        update_post_meta( $target_id, '_zorafe_banner_style', 'poster' );
        update_post_meta( $target_id, '_zorafe_banner_theme', 'light' );
        update_post_meta( $target_id, '_zorafe_banner_bg_color', '#f2f3f6' );
        update_post_meta( $target_id, '_zorafe_banner_image_fit', 'cover' );
        update_post_meta( $target_id, '_zorafe_banner_blend_white', '0' );
        update_post_meta( $target_id, '_zorafe_banner_eyebrow', '' );
        update_post_meta( $target_id, '_zorafe_banner_watermark', '' );
        update_post_meta( $target_id, '_zorafe_banner_subtitle', '' );
        update_post_meta( $target_id, '_zorafe_banner_cta_text', 'SHOP NOW' );
        update_post_meta( $target_id, '_zorafe_banner_cta_link', $shop_url );

        $img_dir   = trailingslashit( get_template_directory() ) . 'assets/images/';
        $desk_path = $img_dir . 'banner-poster-wear-desktop.jpg';
        if ( file_exists( $desk_path ) ) {
            $tmp = wp_tempnam( 'banner-poster-wear-desktop.jpg' );
            if ( $tmp && copy( $desk_path, $tmp ) ) {
                $att_id = media_handle_sideload( array(
                    'name'     => 'banner-poster-wear-desktop.jpg',
                    'tmp_name' => $tmp,
                ), $target_id );
                if ( ! is_wp_error( $att_id ) ) {
                    set_post_thumbnail( $target_id, $att_id );
                } else {
                    @unlink( $tmp );
                }
            }
        }

        $mob_path = $img_dir . 'banner-poster-wear-mobile.jpg';
        if ( file_exists( $mob_path ) ) {
            $mtmp = wp_tempnam( 'banner-poster-wear-mobile.jpg' );
            if ( $mtmp && copy( $mob_path, $mtmp ) ) {
                $matt_id = media_handle_sideload( array(
                    'name'     => 'banner-poster-wear-mobile.jpg',
                    'tmp_name' => $mtmp,
                ), $target_id );
                if ( ! is_wp_error( $matt_id ) ) {
                    update_post_meta( $target_id, '_zorafe_banner_mobile_image_id', $matt_id );
                } else {
                    @unlink( $mtmp );
                }
            }
        }
    }
}

/**
 * Sync the 5 Splayd-style Full-Body Lookbook Models into zorafe_video CPT (replacing old video demo items if any).
 */
function zorafe_sync_lookbook_models_to_db( $product_pool_ids = array() ) {
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    if ( empty( $product_pool_ids ) ) {
        $product_pool_ids = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => 24,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
    }

    $existing = get_posts( array(
        'post_type'      => 'zorafe_video',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ) );

    $old_demo_titles = array( 'Shadow Runner On-Feet Lookbook', 'How to Keep White Sneakers Spotless' );
    $custom_count    = 0;
    foreach ( $existing as $ep ) {
        if ( in_array( $ep->post_title, $old_demo_titles, true ) ) {
            wp_trash_post( $ep->ID );
        } else {
            $custom_count++;
        }
    }
    if ( $custom_count > 0 ) {
        return;
    }

    $looks = array(
        array(
            'title'    => 'THE ART OF WINTER',
            'drop'     => 'ZORAFE · WINTER EDIT',
            'subtitle' => 'Crisp outerwear layers built for Dhaka streets.',
            'file'     => 'lookbook-model-1.webp',
        ),
        array(
            'title'    => 'NOIR BOMBER ROTATION',
            'drop'     => 'ZORAFE · MONOCHROME',
            'subtitle' => 'Clean tonal fits paired with everyday comfort.',
            'file'     => 'lookbook-model-2.webp',
        ),
        array(
            'title'    => 'URBAN STREET STYLE',
            'drop'     => 'ZORAFE · STREET DROP',
            'subtitle' => 'Relaxed proportions with sharp footwear accents.',
            'file'     => 'lookbook-model-3.webp',
        ),
        array(
            'title'    => 'TAILORED EVERYDAY',
            'drop'     => 'ZORAFE · ESSENTIALS',
            'subtitle' => 'Refined smart-casual staples for any occasion.',
            'file'     => 'lookbook-model-4.webp',
        ),
        array(
            'title'    => 'CONTRAST COLLECTION',
            'drop'     => 'ZORAFE · SIGNATURE',
            'subtitle' => 'Bold monochrome contrast engineered to stand out.',
            'file'     => 'lookbook-model-5.webp',
        ),
    );

    $img_dir    = trailingslashit( get_template_directory() ) . 'assets/images/';
    $pool_total = count( $product_pool_ids );

    foreach ( $looks as $idx => $lk ) {
        $linked = array();
        if ( $pool_total > 0 ) {
            for ( $k = 0; $k < min( 4, $pool_total ); $k++ ) {
                $linked[] = (int) $product_pool_ids[ ( ( $idx * 4 ) + $k ) % $pool_total ];
            }
        }

        $vid = wp_insert_post( array(
            'post_type'   => 'zorafe_video',
            'post_title'  => $lk['title'],
            'post_status' => 'publish',
            'menu_order'  => $idx + 1,
        ) );
        if ( $vid && ! is_wp_error( $vid ) ) {
            update_post_meta( $vid, '_zorafe_video_drop', $lk['drop'] );
            update_post_meta( $vid, '_zorafe_video_subtitle', $lk['subtitle'] );
            update_post_meta( $vid, '_zorafe_video_products', $linked );
            update_post_meta( $vid, '_zorafe_video_active', '1' );
            update_post_meta( $vid, '_zorafe_lookbook_cutout', '1' );

            $src_path = $img_dir . $lk['file'];
            if ( file_exists( $src_path ) ) {
                $tmp = wp_tempnam( $lk['file'] );
                if ( $tmp && copy( $src_path, $tmp ) ) {
                    $att_id = media_handle_sideload( array(
                        'name'     => $lk['file'],
                        'tmp_name' => $tmp,
                    ), $vid );
                    if ( ! is_wp_error( $att_id ) ) {
                        set_post_thumbnail( $vid, $att_id );
                    } else {
                        @unlink( $tmp );
                    }
                }
            }
        }
    }
}

/**
 * Refresh the 5 seeded Lookbook Model posts with upgraded HD (1400px) cutout WebP attachments.
 */
function zorafe_refresh_lookbook_hd_images() {
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $title_to_file = array(
        'THE ART OF WINTER'     => 'lookbook-model-1.webp',
        'NOIR BOMBER ROTATION'  => 'lookbook-model-2.webp',
        'URBAN STREET STYLE'    => 'lookbook-model-3.webp',
        'TAILORED EVERYDAY'     => 'lookbook-model-4.webp',
        'CONTRAST COLLECTION'   => 'lookbook-model-5.webp',
    );
    $img_dir = trailingslashit( get_template_directory() ) . 'assets/images/';
    $posts   = get_posts( array(
        'post_type'      => 'zorafe_video',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ) );
    foreach ( $posts as $p ) {
        $fname = isset( $title_to_file[ $p->post_title ] ) ? $title_to_file[ $p->post_title ] : '';
        if ( ! $fname ) {
            continue;
        }
        $src_path = $img_dir . $fname;
        if ( ! file_exists( $src_path ) ) {
            continue;
        }
        $tmp = wp_tempnam( $fname );
        if ( $tmp && copy( $src_path, $tmp ) ) {
            $hd_name = str_replace( '.webp', '-hd.webp', $fname );
            $att_id  = media_handle_sideload( array(
                'name'     => $hd_name,
                'tmp_name' => $tmp,
            ), $p->ID );
            if ( ! is_wp_error( $att_id ) ) {
                set_post_thumbnail( $p->ID, $att_id );
                update_post_meta( $p->ID, '_zorafe_lookbook_cutout', '1' );
            } else {
                @unlink( $tmp );
            }
        }
    }
}

/**
 * Upgrade the 4 seeded editorial cutout banners to their lightweight WebP assets without modifying custom banners.
 */
function zorafe_refresh_seeded_banner_webp() {
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $banner_map = array(
        "Monochrome\nCulture." => 'banner-cutout-shoes.webp',
        "Step Into\nthe Noir."   => 'banner-cutout-sneakers.webp',
        "Made For\nEvery Day."   => 'banner-cutout-clothing.webp',
        "Finish the\nLook."      => 'banner-cutout-accessories.webp',
    );
    $img_dir = trailingslashit( get_template_directory() ) . 'assets/images/';
    $banners = get_posts( array(
        'post_type'      => 'zorafe_banner',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ) );
    foreach ( $banners as $b ) {
        $fname = isset( $banner_map[ $b->post_title ] ) ? $banner_map[ $b->post_title ] : '';
        if ( ! $fname ) {
            continue;
        }
        $src_path = $img_dir . $fname;
        if ( ! file_exists( $src_path ) ) {
            continue;
        }
        $tmp = wp_tempnam( $fname );
        if ( $tmp && copy( $src_path, $tmp ) ) {
            $att_id = media_handle_sideload( array(
                'name'     => $fname,
                'tmp_name' => $tmp,
            ), $b->ID );
            if ( ! is_wp_error( $att_id ) ) {
                set_post_thumbnail( $b->ID, $att_id );
            } else {
                @unlink( $tmp );
            }
        }
    }
}

/**
 * Automatically run 1-time catalog & editorial banner sync on theme deploy, then hand full control to WordPress/Store Admin.
 */
function zorafe_maybe_auto_sync_catalog() {
    if ( wp_doing_ajax() || wp_doing_cron() ) {
        return;
    }
    if ( '2.9.40' !== get_option( 'zorafe_banners_synced_ver' ) ) {
        update_option( 'zorafe_banners_synced_ver', '2.9.40', true );
        zorafe_seed_editorial_banners_to_db();
        zorafe_ensure_winter_banner_in_db();
        zorafe_ensure_wear_difference_banner_in_db();
    }
    if ( '2.9.51' !== get_option( 'zorafe_lookbook_synced_ver' ) ) {
        update_option( 'zorafe_lookbook_synced_ver', '2.9.51', true );
        zorafe_sync_lookbook_models_to_db();
        zorafe_refresh_lookbook_hd_images();
        zorafe_refresh_seeded_banner_webp();
    }
    if ( '2.9.19' === get_option( 'zorafe_catalog_synced_ver' ) ) {
        return;
    }
    if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'zorafe_sync_catalog_to_live' ) ) {
        return;
    }
    // Lock immediately before running so concurrent requests do not duplicate work.
    update_option( 'zorafe_catalog_synced_ver', '2.9.19', true );
    zorafe_sync_catalog_to_live();
}
add_action( 'init', 'zorafe_maybe_auto_sync_catalog', 20 );


