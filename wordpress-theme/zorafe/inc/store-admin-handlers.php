<?php
/**
 * Zorafe Frontend Client Store Manager — Form & Upload Handlers
 * Handles Orders/Courier, Products (with Size-Wise Stock), Hero Banners,
 * Features Videos, Coupons, Shipping Rates, Store Settings & Pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Auto-create the /store-admin/ page once using the Store Admin template
 */
function zorafe_ensure_store_admin_page() {
    $stored_id = (int) get_option( 'zorafe_store_admin_page_created', 0 );
    if ( $stored_id && 'publish' === get_post_status( $stored_id ) ) {
        return;
    }
    $existing = get_page_by_path( 'store-admin' );
    if ( $existing ) {
        if ( 'publish' !== $existing->post_status ) {
            wp_update_post( array( 'ID' => $existing->ID, 'post_status' => 'publish' ) );
        }
        update_post_meta( $existing->ID, '_wp_page_template', 'page-store-admin.php' );
        update_option( 'zorafe_store_admin_page_created', $existing->ID );
        flush_rewrite_rules();
        return;
    }
    $page_id = wp_insert_post( array(
        'post_title'   => 'Store Admin',
        'post_name'    => 'store-admin',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_content' => '',
    ) );
    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_post_meta( $page_id, '_wp_page_template', 'page-store-admin.php' );
        update_option( 'zorafe_store_admin_page_created', $page_id );
        flush_rewrite_rules();
    }
}
add_action( 'init', 'zorafe_ensure_store_admin_page', 25 );

/**
 * Helper: Handle single image upload into WordPress Media Library
 */
function zorafe_admin_handle_upload( $file_key ) {
    if ( empty( $_FILES[ $file_key ]['name'] ) || UPLOAD_ERR_OK !== $_FILES[ $file_key ]['error'] ) {
        return 0;
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $att_id = media_handle_upload( $file_key, 0 );
    return is_wp_error( $att_id ) ? 0 : (int) $att_id;
}

/**
 * Helper: Handle multiple gallery image uploads
 */
function zorafe_admin_handle_multi_upload( $file_key ) {
    $ids = array();
    if ( empty( $_FILES[ $file_key ]['name'] ) || ! is_array( $_FILES[ $file_key ]['name'] ) ) {
        return $ids;
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $files = $_FILES[ $file_key ];
    foreach ( $files['name'] as $idx => $name ) {
        if ( empty( $name ) || UPLOAD_ERR_OK !== $files['error'][ $idx ] ) {
            continue;
        }
        $_FILES['zorafe_tmp_gallery_item'] = array(
            'name'     => $files['name'][ $idx ],
            'type'     => $files['type'][ $idx ],
            'tmp_name' => $files['tmp_name'][ $idx ],
            'error'    => $files['error'][ $idx ],
            'size'     => $files['size'][ $idx ],
        );
        $att_id = media_handle_upload( 'zorafe_tmp_gallery_item', 0 );
        if ( ! is_wp_error( $att_id ) ) {
            $ids[] = (int) $att_id;
        }
    }
    unset( $_FILES['zorafe_tmp_gallery_item'] );
    return $ids;
}

/**
 * Process all POST actions from /store-admin/
 */
function zorafe_process_store_admin_actions() {
    if ( ! isset( $_POST['zorafe_admin_action'] ) || ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) ) {
        return null;
    }
    if ( ! isset( $_POST['zorafe_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zorafe_admin_nonce'] ) ), 'zorafe_store_admin_nonce' ) ) {
        return array( 'type' => 'error', 'text' => 'Security check failed. Please try again.' );
    }

    $action = sanitize_key( wp_unslash( $_POST['zorafe_admin_action'] ) );

    // 1. Update Order Status + Courier + Tracking ID
    if ( 'update_order' === $action && function_exists( 'wc_get_order' ) ) {
        $order_id    = absint( $_POST['order_id'] ?? 0 );
        $new_status  = sanitize_key( $_POST['order_status'] ?? '' );
        $courier     = sanitize_text_field( wp_unslash( $_POST['courier_name'] ?? '' ) );
        $tracking_id = sanitize_text_field( wp_unslash( $_POST['tracking_id'] ?? '' ) );

        $order = wc_get_order( $order_id );
        if ( $order ) {
            $order->update_meta_data( '_zorafe_courier', $courier );
            $order->update_meta_data( '_zorafe_tracking_id', $tracking_id );
            if ( $new_status && $new_status !== $order->get_status() ) {
                $order->update_status( $new_status, 'Updated via Zorafe Store Manager.' );
            } else {
                $order->save();
            }
            $sms_note = '';
            if ( ! empty( $courier ) && function_exists( 'zorafe_maybe_send_courier_sms' ) ) {
                if ( zorafe_maybe_send_courier_sms( $order, $courier, $tracking_id ) ) {
                    $sms_note = ' Auto SMS sent to customer.';
                }
            }
            return array( 'type' => 'success', 'text' => "Order #{$order_id} updated successfully.{$sms_note}" );
        }
    }

    // 2. Add New Product (Simple or Size-Wise Variable)
    if ( 'add_product' === $action && class_exists( 'WC_Product_Simple' ) ) {
        $name      = sanitize_text_field( wp_unslash( $_POST['prod_name'] ?? '' ) );
        $sku       = sanitize_text_field( wp_unslash( $_POST['prod_sku'] ?? '' ) );
        $brand     = sanitize_text_field( wp_unslash( $_POST['prod_brand'] ?? '' ) );
        $color     = sanitize_text_field( wp_unslash( $_POST['prod_color'] ?? '' ) );
        $reg_price = sanitize_text_field( wp_unslash( $_POST['prod_reg_price'] ?? '' ) );
        $sale_pr   = sanitize_text_field( wp_unslash( $_POST['prod_sale_price'] ?? '' ) );
        $desc      = wp_kses_post( wp_unslash( $_POST['prod_desc'] ?? '' ) );
        $vid_url   = esc_url_raw( wp_unslash( $_POST['prod_video_url'] ?? '' ) );
        $cats      = isset( $_POST['prod_cats'] ) ? array_map( 'absint', (array) $_POST['prod_cats'] ) : array();
        $mode      = sanitize_key( $_POST['stock_mode'] ?? 'sizes' );
        $one_stock = absint( $_POST['one_size_stock'] ?? 10 );
        $size_qtys = isset( $_POST['size_qty'] ) && is_array( $_POST['size_qty'] ) ? $_POST['size_qty'] : array();

        if ( empty( $name ) || empty( $reg_price ) ) {
            return array( 'type' => 'error', 'text' => 'Product Name and Regular Price are required.' );
        }
        if ( empty( $sku ) ) {
            $sku = 'ZRF-' . strtoupper( substr( md5( $name . time() ), 0, 6 ) );
        }

        $main_img_id = zorafe_admin_handle_upload( 'prod_image' );
        $gallery_ids = zorafe_admin_handle_multi_upload( 'prod_gallery' );

        // Collect non-empty sizes
        $active_sizes = array();
        foreach ( $size_qtys as $sz => $qty_raw ) {
            if ( '' !== trim( (string) $qty_raw ) ) {
                $active_sizes[ sanitize_text_field( $sz ) ] = max( 0, intval( $qty_raw ) );
            }
        }

        $extra_attrs = array();
        if ( '' !== $brand ) {
            $attr_brand = new WC_Product_Attribute();
            $attr_brand->set_name( 'Brand' );
            $attr_brand->set_options( array( $brand ) );
            $attr_brand->set_visible( true );
            $attr_brand->set_variation( false );
            $extra_attrs[] = $attr_brand;
        }
        if ( '' !== $color ) {
            $attr_color = new WC_Product_Attribute();
            $attr_color->set_name( 'Color' );
            $attr_color->set_options( array_values( array_filter( array_map( 'trim', preg_split( '/[|,]/', $color ) ) ) ) );
            $attr_color->set_visible( true );
            $attr_color->set_variation( false );
            $extra_attrs[] = $attr_color;
        }

        if ( 'sizes' === $mode && ! empty( $active_sizes ) ) {
            $product = new WC_Product_Variable();
            $product->set_name( $name );
            $product->set_status( 'publish' );
            $product->set_catalog_visibility( 'visible' );
            $product->set_sku( $sku );
            $product->set_description( $desc );
            $product->set_short_description( $desc );
            $product->set_category_ids( $cats );

            $attr = new WC_Product_Attribute();
            $attr->set_name( 'Size' );
            $attr->set_options( array_keys( $active_sizes ) );
            $attr->set_visible( true );
            $attr->set_variation( true );
            $product->set_attributes( array_merge( array( $attr ), $extra_attrs ) );

            if ( $main_img_id ) {
                $product->set_image_id( $main_img_id );
            }
            if ( ! empty( $gallery_ids ) ) {
                $product->set_gallery_image_ids( $gallery_ids );
            }
            $pid = $product->save();

            if ( $pid ) {
                foreach ( $active_sizes as $sz => $qty ) {
                    $var = new WC_Product_Variation();
                    $var->set_parent_id( $pid );
                    $var->set_attributes( array( 'size' => $sz ) );
                    $var->set_regular_price( $reg_price );
                    if ( '' !== $sale_pr ) {
                        $var->set_sale_price( $sale_pr );
                    }
                    $var->set_manage_stock( true );
                    $var->set_stock_quantity( $qty );
                    $var->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
                    $var->save();
                }
                WC_Product_Variable::sync( $pid );
                if ( $vid_url ) {
                    update_post_meta( $pid, '_zorafe_product_video_url', $vid_url );
                }
                if ( '' !== $brand ) {
                    update_post_meta( $pid, '_zorafe_brand', $brand );
                }
                if ( '' !== $color ) {
                    update_post_meta( $pid, '_zorafe_color', $color );
                }
                return array( 'type' => 'success', 'text' => "Product \"{$name}\" added with size-wise stock!" );
            }
        } else {
            $product = new WC_Product_Simple();
            $product->set_name( $name );
            $product->set_status( 'publish' );
            $product->set_catalog_visibility( 'visible' );
            $product->set_sku( $sku );
            $product->set_regular_price( $reg_price );
            if ( '' !== $sale_pr ) {
                $product->set_sale_price( $sale_pr );
            }
            $product->set_description( $desc );
            $product->set_short_description( $desc );
            $product->set_category_ids( $cats );
            $product->set_manage_stock( true );
            $product->set_stock_quantity( $one_stock );
            $product->set_stock_status( $one_stock > 0 ? 'instock' : 'outofstock' );

            $attr_one_size = new WC_Product_Attribute();
            $attr_one_size->set_name( 'Size' );
            $attr_one_size->set_options( array( 'One Size' ) );
            $attr_one_size->set_visible( true );
            $attr_one_size->set_variation( false );
            $product->set_attributes( array_merge( array( $attr_one_size ), $extra_attrs ) );

            if ( $main_img_id ) {
                $product->set_image_id( $main_img_id );
            }
            if ( ! empty( $gallery_ids ) ) {
                $product->set_gallery_image_ids( $gallery_ids );
            }
            $pid = $product->save();
            if ( $pid ) {
                if ( $vid_url ) {
                    update_post_meta( $pid, '_zorafe_product_video_url', $vid_url );
                }
                if ( '' !== $brand ) {
                    update_post_meta( $pid, '_zorafe_brand', $brand );
                }
                if ( '' !== $color ) {
                    update_post_meta( $pid, '_zorafe_color', $color );
                }
            }
            return array( 'type' => 'success', 'text' => "Product \"{$name}\" added successfully!" );
        }
    }

    // 3. Quick Update Product Price / Stock (or Variation Stock)
    if ( 'quick_update_product' === $action && function_exists( 'zorafe_apply_quick_product_update' ) ) {
        $res = zorafe_apply_quick_product_update( $_POST );
        if ( ! is_wp_error( $res ) ) {
            return array( 'type' => 'success', 'text' => $res );
        }
        return array( 'type' => 'error', 'text' => $res->get_error_message() );
    }

    // 4. Delete Product
    if ( 'delete_product' === $action ) {
        $pid = absint( $_POST['product_id'] ?? 0 );
        if ( $pid ) {
            wp_trash_post( $pid );
            return array( 'type' => 'success', 'text' => 'Product moved to trash.' );
        }
    }

    // 4b. Switch Hero Banner Display Mode
    if ( 'set_banner_mode' === $action ) {
        $bmode = ( 'custom' === ( $_POST['banner_mode'] ?? '' ) ) ? 'custom' : 'editorial_demo';
        update_option( 'zorafe_banner_mode', $bmode );
        return array( 'type' => 'success', 'text' => 'Hero Banner display mode updated!' );
    }

    // 5. Add or Update Hero Banner
    if ( 'add_banner' === $action ) {
        $edit_id   = absint( $_POST['banner_id'] ?? 0 );
        $style     = sanitize_key( wp_unslash( $_POST['banner_style'] ?? 'editorial' ) );
        $style     = in_array( $style, array( 'editorial', 'overlay', 'poster', 'split' ), true ) ? $style : 'editorial';
        $theme     = ( 'light' === ( $_POST['banner_theme'] ?? '' ) ) ? 'light' : 'dark';
        $bg_color  = sanitize_hex_color( wp_unslash( $_POST['banner_bg_color'] ?? '#111111' ) ) ?: '#111111';
        $image_fit   = ( 'contain' === ( $_POST['banner_image_fit'] ?? '' ) ) ? 'contain' : 'cover';
        $blend_white = ! empty( $_POST['banner_blend_white'] ) ? '1' : '0';
        $eyebrow   = sanitize_text_field( wp_unslash( $_POST['banner_eyebrow'] ?? '' ) );
        $watermark = sanitize_text_field( wp_unslash( $_POST['banner_watermark'] ?? '' ) );
        $title     = sanitize_text_field( wp_unslash( $_POST['banner_title'] ?? '' ) );
        $subtitle  = sanitize_text_field( wp_unslash( $_POST['banner_subtitle'] ?? '' ) );
        $cta_text  = sanitize_text_field( wp_unslash( $_POST['banner_cta_text'] ?? 'SHOP NOW' ) );
        $cta_link      = esc_url_raw( wp_unslash( $_POST['banner_cta_link'] ?? home_url( '/shop/' ) ) );
        $img_id        = zorafe_admin_handle_upload( 'banner_image' );
        $mobile_img_id = zorafe_admin_handle_upload( 'banner_mobile_image' );

        if ( 'poster' === $style ) {
            if ( $img_id <= 0 && ( $edit_id <= 0 || ! has_post_thumbnail( $edit_id ) ) ) {
                return array( 'type' => 'error', 'text' => 'Please upload a Banner Image for Canva / Ready Poster.' );
            }
            if ( '' === $title ) {
                $title = 'Poster Banner — ' . date_i18n( 'M j' );
            }
        } elseif ( empty( $title ) ) {
            return array( 'type' => 'error', 'text' => 'Banner headline is required.' );
        }

        if ( $edit_id > 0 && 'zorafe_banner' === get_post_type( $edit_id ) ) {
            wp_update_post( array(
                'ID'         => $edit_id,
                'post_title' => $title,
            ) );
            $bid = $edit_id;
            $msg = 'Hero Banner updated!';
        } else {
            $count = wp_count_posts( 'zorafe_banner' );
            $order = isset( $count->publish ) ? (int) $count->publish : 0;
            $bid   = wp_insert_post( array(
                'post_type'   => 'zorafe_banner',
                'post_title'  => $title,
                'post_status' => 'publish',
                'menu_order'  => $order,
            ) );
            $msg = 'Hero Banner published!';
        }

        if ( $bid && ! is_wp_error( $bid ) ) {
            update_post_meta( $bid, '_zorafe_banner_style', $style );
            update_post_meta( $bid, '_zorafe_banner_theme', $theme );
            update_post_meta( $bid, '_zorafe_banner_bg_color', $bg_color );
            update_post_meta( $bid, '_zorafe_banner_image_fit', $image_fit );
            update_post_meta( $bid, '_zorafe_banner_blend_white', $blend_white );
            update_post_meta( $bid, '_zorafe_banner_eyebrow', $eyebrow );
            update_post_meta( $bid, '_zorafe_banner_watermark', $watermark );
            update_post_meta( $bid, '_zorafe_banner_subtitle', $subtitle );
            update_post_meta( $bid, '_zorafe_banner_cta_text', $cta_text );
            update_post_meta( $bid, '_zorafe_banner_cta_link', $cta_link );
            if ( $img_id > 0 ) {
                set_post_thumbnail( $bid, $img_id );
            }
            if ( $mobile_img_id > 0 ) {
                update_post_meta( $bid, '_zorafe_banner_mobile_image_id', $mobile_img_id );
            }
            update_option( 'zorafe_banner_mode', 'custom' );
            return array( 'type' => 'success', 'text' => $msg );
        }
    }

    // 5b. Reorder Hero Banner (Up / Down)
    if ( 'move_banner' === $action ) {
        $post_id = absint( $_POST['post_id'] ?? 0 );
        $dir     = ( 'up' === ( $_POST['direction'] ?? '' ) ) ? 'up' : 'down';
        $all_b   = get_posts( array(
            'post_type'      => 'zorafe_banner',
            'posts_per_page' => 50,
            'post_status'    => 'publish',
            'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
        ) );
        $ids = wp_list_pluck( $all_b, 'ID' );
        $pos = array_search( $post_id, $ids, true );
        if ( false !== $pos ) {
            $swap = ( 'up' === $dir ) ? $pos - 1 : $pos + 1;
            if ( isset( $ids[ $swap ] ) ) {
                $tmp          = $ids[ $swap ];
                $ids[ $swap ] = $ids[ $pos ];
                $ids[ $pos ]  = $tmp;
                foreach ( $ids as $order_idx => $id_item ) {
                    wp_update_post( array( 'ID' => $id_item, 'menu_order' => $order_idx ) );
                }
                return array( 'type' => 'success', 'text' => 'Banner order updated!' );
            }
        }
    }

    // 6. Delete Post (Banner or Video)
    if ( 'delete_post' === $action ) {
        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( $post_id && in_array( get_post_type( $post_id ), array( 'zorafe_banner', 'zorafe_video' ), true ) ) {
            wp_trash_post( $post_id );
            return array( 'type' => 'success', 'text' => 'Item removed.' );
        }
    }

    // 6b. Update Deal of the Day Layout Style, Image, Text & Featured Product
    if ( 'save_deal_of_day' === $action ) {
        $deal_style       = sanitize_key( wp_unslash( $_POST['deal_style'] ?? 'editorial' ) );
        $deal_style       = in_array( $deal_style, array( 'editorial', 'poster', 'split' ), true ) ? $deal_style : 'editorial';
        $deal_title       = sanitize_text_field( wp_unslash( $_POST['deal_title'] ?? '' ) );
        $deal_subtitle    = sanitize_text_field( wp_unslash( $_POST['deal_subtitle'] ?? '' ) );
        $deal_prod_id     = absint( $_POST['deal_product_id'] ?? 0 );
        $deal_custom_link = esc_url_raw( wp_unslash( $_POST['deal_custom_link'] ?? '' ) );
        $deal_end_time    = sanitize_text_field( wp_unslash( $_POST['deal_end_time'] ?? '' ) );

        update_option( 'zorafe_deal_enabled', '1' );
        update_option( 'zorafe_deal_style', $deal_style );
        update_option( 'zorafe_deal_custom_link', $deal_custom_link );
        update_option( 'zorafe_deal_end_time', $deal_end_time );

        if ( '' !== $deal_title ) {
            update_option( 'zorafe_deal_title', $deal_title );
        }
        if ( '' !== $deal_subtitle ) {
            update_option( 'zorafe_deal_subtitle', $deal_subtitle );
        }
        update_option( 'zorafe_deal_product_id', $deal_prod_id );

        if ( ! empty( $_POST['clear_deal_banner_img'] ) ) {
            delete_option( 'zorafe_deal_banner_img' );
        }

        $deal_att_id = zorafe_admin_handle_upload( 'deal_banner_image' );
        if ( $deal_att_id > 0 ) {
            $deal_uploaded_url = wp_get_attachment_image_url( $deal_att_id, 'full' );
            if ( $deal_uploaded_url ) {
                update_option( 'zorafe_deal_banner_img', $deal_uploaded_url );
            }
        }

        return array( 'type' => 'success', 'text' => 'Deal of the Day updated!' );
    }

    // 6b2. Add or Edit a Single Collection Card
    if ( 'add_collection' === $action ) {
        $edit_idx = isset( $_POST['edit_col_index'] ) ? intval( $_POST['edit_col_index'] ) : -1;
        $title    = sanitize_text_field( wp_unslash( $_POST['new_col_title'] ?? '' ) );
        if ( '' === $title ) {
            return array( 'type' => 'error', 'text' => 'Collection Name is required.' );
        }
        $link = esc_url_raw( wp_unslash( $_POST['new_col_link'] ?? '' ) );
        if ( empty( $link ) ) {
            $link = home_url( '/shop/' );
        }

        $cols     = function_exists( 'zorafe_get_home_collections' ) ? zorafe_get_home_collections() : array();
        $is_edit  = ( $edit_idx >= 0 && isset( $cols[ $edit_idx ] ) );
        $img_url  = $is_edit ? ( $cols[ $edit_idx ]['image'] ?? '' ) : ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '' );
        $att_id   = zorafe_admin_handle_upload( 'new_col_img' );
        if ( $att_id > 0 ) {
            $uploaded_url = wp_get_attachment_image_url( $att_id, 'large' );
            if ( $uploaded_url ) {
                $img_url = $uploaded_url;
            }
        }

        $entry = array(
            'title' => $title,
            'link'  => $link,
            'image' => $img_url,
        );

        if ( $is_edit ) {
            $cols[ $edit_idx ] = $entry;
            update_option( 'zorafe_home_collections', array_values( $cols ) );
            return array( 'type' => 'success', 'text' => 'Collection updated!' );
        }

        array_unshift( $cols, $entry );
        update_option( 'zorafe_home_collections', array_values( $cols ) );
        return array( 'type' => 'success', 'text' => 'New collection added!' );
    }

    // 6d. Add or Update WooCommerce Category (Dedicated Categories Tab)
    if ( 'save_category' === $action ) {
        $cat_id    = absint( $_POST['cat_id'] ?? 0 );
        $cat_name  = sanitize_text_field( wp_unslash( $_POST['cat_name'] ?? '' ) );
        $cat_par   = absint( $_POST['cat_parent'] ?? 0 );
        $cat_order = absint( $_POST['cat_order'] ?? 0 );

        if ( '' === $cat_name ) {
            return array( 'type' => 'error', 'text' => 'Category name is required.' );
        }
        if ( $cat_id > 0 && $cat_par === $cat_id ) {
            $cat_par = 0;
        }

        if ( $cat_id > 0 ) {
            $res = wp_update_term( $cat_id, 'product_cat', array(
                'name'   => $cat_name,
                'parent' => $cat_par,
            ) );
            if ( is_wp_error( $res ) ) {
                return array( 'type' => 'error', 'text' => $res->get_error_message() );
            }
            $term_id = $cat_id;
            $msg     = 'Category updated!';
        } else {
            $res = wp_insert_term( $cat_name, 'product_cat', array(
                'parent' => $cat_par,
            ) );
            if ( is_wp_error( $res ) ) {
                return array( 'type' => 'error', 'text' => $res->get_error_message() );
            }
            $term_id = (int) $res['term_id'];
            $msg     = 'Category created!';
        }

        update_term_meta( $term_id, 'order', $cat_order );
        $att_id = zorafe_admin_handle_upload( 'cat_image' );
        if ( $att_id > 0 ) {
            update_term_meta( $term_id, 'thumbnail_id', $att_id );
        }
        return array( 'type' => 'success', 'text' => $msg );
    }

    // 6e. Delete WooCommerce Category
    if ( 'delete_category' === $action ) {
        $cat_id     = absint( $_POST['cat_id'] ?? 0 );
        $default_id = (int) get_option( 'default_product_cat', 0 );
        $term       = $cat_id ? get_term( $cat_id, 'product_cat' ) : null;
        if ( ! $term || is_wp_error( $term ) ) {
            return array( 'type' => 'error', 'text' => 'Category not found.' );
        }
        if ( (int) $term->term_id === $default_id || 'uncategorized' === $term->slug ) {
            return array( 'type' => 'error', 'text' => 'Default Uncategorized category cannot be deleted.' );
        }
        $del = wp_delete_term( $cat_id, 'product_cat' );
        if ( is_wp_error( $del ) ) {
            return array( 'type' => 'error', 'text' => $del->get_error_message() );
        }
        return array( 'type' => 'success', 'text' => 'Category deleted! Products inside remain safe.' );
    }

    // 6f. 1-Click Sync Categories, 6 Products Each & Cutout Banners
    if ( 'sync_catalog' === $action && function_exists( 'zorafe_sync_catalog_to_live' ) ) {
        return zorafe_sync_catalog_to_live();
    }

    // 6c. Update Homepage "SHOP BY COLLECTION" Cards
    if ( 'save_collections' === $action ) {
        $col_titles = isset( $_POST['col_title'] ) && is_array( $_POST['col_title'] ) ? $_POST['col_title'] : array();
        $col_links  = isset( $_POST['col_link'] ) && is_array( $_POST['col_link'] ) ? $_POST['col_link'] : array();
        $col_imgs   = isset( $_POST['col_existing_img'] ) && is_array( $_POST['col_existing_img'] ) ? $_POST['col_existing_img'] : array();
        $col_remove = isset( $_POST['col_remove'] ) && is_array( $_POST['col_remove'] ) ? $_POST['col_remove'] : array();

        $new_collections = array();
        foreach ( $col_titles as $idx => $raw_title ) {
            if ( ! empty( $col_remove[ $idx ] ) ) {
                continue;
            }
            $title = sanitize_text_field( wp_unslash( $raw_title ) );
            if ( '' === $title ) {
                continue;
            }
            $link    = esc_url_raw( wp_unslash( $col_links[ $idx ] ?? '' ) );
            $img_url = esc_url_raw( wp_unslash( $col_imgs[ $idx ] ?? '' ) );
            if ( empty( $link ) ) {
                $link = home_url( '/shop/' );
            }
            $att_id = zorafe_admin_handle_upload( 'col_new_img_' . intval( $idx ) );
            if ( $att_id > 0 ) {
                $uploaded_url = wp_get_attachment_image_url( $att_id, 'large' );
                if ( $uploaded_url ) {
                    $img_url = $uploaded_url;
                }
            }
            $new_collections[] = array(
                'title' => $title,
                'link'  => $link,
                'image' => $img_url,
            );
        }

        update_option( 'zorafe_home_collections', $new_collections );
        return array( 'type' => 'success', 'text' => 'Shop by Collection cards updated!' );
    }

    // 7. Add Lookbook Model (Shop the Look)
    if ( 'add_video' === $action ) {
        $title      = sanitize_text_field( wp_unslash( $_POST['video_title'] ?? '' ) );
        $drop       = sanitize_text_field( wp_unslash( $_POST['video_drop'] ?? 'ZORAFE · COLLECTION' ) );
        $subtitle   = sanitize_text_field( wp_unslash( $_POST['video_subtitle'] ?? '' ) );
        $url        = esc_url_raw( wp_unslash( $_POST['video_url'] ?? '' ) );
        $duration   = sanitize_text_field( wp_unslash( $_POST['video_duration'] ?? '' ) );
        $menu_order = max( 1, absint( $_POST['video_order'] ?? 1 ) );
        $is_active  = ! empty( $_POST['video_active'] ) ? '1' : '0';
        $linked     = isset( $_POST['video_products'] ) ? array_slice( array_map( 'absint', (array) $_POST['video_products'] ), 0, 4 ) : array();
        $cover_id   = zorafe_admin_handle_upload( 'video_cover' );

        if ( empty( $title ) ) {
            return array( 'type' => 'error', 'text' => 'Look Heading is required.' );
        }

        if ( 1 === $menu_order ) {
            $existing_videos = get_posts( array(
                'post_type'      => 'zorafe_video',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
            ) );
            foreach ( $existing_videos as $ev ) {
                wp_update_post( array(
                    'ID'         => $ev->ID,
                    'menu_order' => max( 1, (int) $ev->menu_order ) + 1,
                ) );
            }
        }

        $vid = wp_insert_post( array(
            'post_type'   => 'zorafe_video',
            'post_title'  => $title,
            'post_status' => 'publish',
            'menu_order'  => $menu_order,
        ) );
        if ( $vid && ! is_wp_error( $vid ) ) {
            update_post_meta( $vid, '_zorafe_video_drop', $drop );
            update_post_meta( $vid, '_zorafe_video_subtitle', $subtitle );
            update_post_meta( $vid, '_zorafe_video_url', $url );
            update_post_meta( $vid, '_zorafe_video_duration', $duration );
            update_post_meta( $vid, '_zorafe_video_products', $linked );
            update_post_meta( $vid, '_zorafe_video_active', $is_active );
            if ( $cover_id ) {
                set_post_thumbnail( $vid, $cover_id );
                $mime = get_post_mime_type( $cover_id );
                if ( 'image/png' === $mime ) {
                    update_post_meta( $vid, '_zorafe_lookbook_cutout', '1' );
                }
            }
            return array( 'type' => 'success', 'text' => 'Lookbook model published with linked products!' );
        }
    }

    // 7b. Update linked products for an existing Features Video (controls 2x2 grid & SHOP THIS sidebar)
    if ( 'update_video_products' === $action ) {
        $vid    = absint( $_POST['video_id'] ?? 0 );
        $linked = isset( $_POST['video_products'] ) ? array_slice( array_map( 'absint', (array) $_POST['video_products'] ), 0, 4 ) : array();
        if ( $vid && 'zorafe_video' === get_post_type( $vid ) ) {
            update_post_meta( $vid, '_zorafe_video_products', $linked );
            return array( 'type' => 'success', 'text' => 'Linked SHOP THIS products updated (' . count( $linked ) . ' selected)!' );
        }
        return array( 'type' => 'error', 'text' => 'Video not found.' );
    }

    // 8. Create Coupon
    if ( 'add_coupon' === $action && class_exists( 'WC_Coupon' ) ) {
        $code   = strtoupper( sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) ) );
        $type   = sanitize_key( $_POST['discount_type'] ?? 'percent' );
        $amount = floatval( $_POST['coupon_amount'] ?? 0 );
        if ( empty( $code ) || $amount <= 0 ) {
            return array( 'type' => 'error', 'text' => 'Enter a valid coupon code and amount.' );
        }
        $coupon = new WC_Coupon();
        $coupon->set_code( $code );
        $coupon->set_discount_type( in_array( $type, array( 'percent', 'fixed_cart' ), true ) ? $type : 'percent' );
        $coupon->set_amount( $amount );
        $coupon->save();
        return array( 'type' => 'success', 'text' => "Coupon {$code} created!" );
    }

    // 9. Delete Coupon
    if ( 'delete_coupon' === $action ) {
        $cid = absint( $_POST['coupon_id'] ?? 0 );
        if ( $cid ) {
            wp_trash_post( $cid );
            return array( 'type' => 'success', 'text' => 'Coupon deleted.' );
        }
    }

    // 10. Update Store Settings & Shipping Rates
    if ( 'save_store_settings' === $action ) {
        $mods = array(
            'zorafe_why_marquee',
            'zorafe_outlets_list',
            'zorafe_phone',
            'zorafe_email',
            'zorafe_address',
            'zorafe_whatsapp',
            'zorafe_messenger',
            'zorafe_facebook',
            'zorafe_instagram',
            'zorafe_tiktok',
            'zorafe_fb_pixel',
            'zorafe_ga4_id',
        );
        foreach ( $mods as $m ) {
            if ( isset( $_POST[ $m ] ) ) {
                set_theme_mod( $m, sanitize_text_field( wp_unslash( $_POST[ $m ] ) ) );
            }
        }

        // Save Auto SMS Gateway Settings
        update_option( 'zorafe_sms_enabled', ! empty( $_POST['zorafe_sms_enabled'] ) ? '1' : '0' );
        if ( isset( $_POST['zorafe_sms_provider'] ) ) {
            update_option( 'zorafe_sms_provider', sanitize_key( wp_unslash( $_POST['zorafe_sms_provider'] ) ) );
        }
        if ( isset( $_POST['zorafe_sms_api_key'] ) ) {
            update_option( 'zorafe_sms_api_key', sanitize_text_field( wp_unslash( $_POST['zorafe_sms_api_key'] ) ) );
        }
        if ( isset( $_POST['zorafe_sms_sender_id'] ) ) {
            update_option( 'zorafe_sms_sender_id', sanitize_text_field( wp_unslash( $_POST['zorafe_sms_sender_id'] ) ) );
        }

        // Save Steadfast & Pathao API Credentials + Test Mode & Auto-Book Mode
        update_option( 'zorafe_courier_test_mode', ! empty( $_POST['zorafe_courier_test_mode'] ) ? '1' : '0' );
        if ( isset( $_POST['zorafe_auto_courier_mode'] ) ) {
            $auto_m = sanitize_key( wp_unslash( $_POST['zorafe_auto_courier_mode'] ) );
            if ( ! in_array( $auto_m, array( 'manual', 'steadfast', 'pathao' ), true ) ) {
                $auto_m = 'manual';
            }
            update_option( 'zorafe_auto_courier_mode', $auto_m );
        }
        if ( isset( $_POST['zorafe_steadfast_api_key'] ) ) {
            update_option( 'zorafe_steadfast_api_key', sanitize_text_field( wp_unslash( $_POST['zorafe_steadfast_api_key'] ) ) );
        }
        if ( isset( $_POST['zorafe_steadfast_secret_key'] ) ) {
            update_option( 'zorafe_steadfast_secret_key', sanitize_text_field( wp_unslash( $_POST['zorafe_steadfast_secret_key'] ) ) );
        }

        // Save Pathao Merchant API v1 Credentials
        if ( isset( $_POST['zorafe_pathao_env'] ) ) {
            $env_val = ( 'sandbox' === $_POST['zorafe_pathao_env'] ) ? 'sandbox' : 'live';
            update_option( 'zorafe_pathao_env', $env_val );
        }
        if ( isset( $_POST['zorafe_pathao_client_id'] ) ) {
            update_option( 'zorafe_pathao_client_id', sanitize_text_field( wp_unslash( $_POST['zorafe_pathao_client_id'] ) ) );
        }
        if ( isset( $_POST['zorafe_pathao_client_secret'] ) ) {
            update_option( 'zorafe_pathao_client_secret', sanitize_text_field( wp_unslash( $_POST['zorafe_pathao_client_secret'] ) ) );
        }
        if ( isset( $_POST['zorafe_pathao_username'] ) ) {
            update_option( 'zorafe_pathao_username', sanitize_text_field( wp_unslash( $_POST['zorafe_pathao_username'] ) ) );
        }
        if ( isset( $_POST['zorafe_pathao_password'] ) ) {
            update_option( 'zorafe_pathao_password', (string) wp_unslash( $_POST['zorafe_pathao_password'] ) );
        }
        if ( isset( $_POST['zorafe_pathao_store_id'] ) ) {
            update_option( 'zorafe_pathao_store_id', sanitize_text_field( wp_unslash( $_POST['zorafe_pathao_store_id'] ) ) );
        }
        delete_transient( 'zorafe_pathao_token_live' );
        delete_transient( 'zorafe_pathao_token_sandbox' );

        // Update Inside/Outside Dhaka Flat Rate costs if provided
        if ( class_exists( 'WC_Shipping_Zones' ) && isset( $_POST['shipping_cost'] ) && is_array( $_POST['shipping_cost'] ) ) {
            foreach ( $_POST['shipping_cost'] as $inst_id => $cost ) {
                $opt_key  = 'woocommerce_flat_rate_' . absint( $inst_id ) . '_settings';
                $existing = get_option( $opt_key, array() );
                if ( is_array( $existing ) ) {
                    $existing['cost'] = sanitize_text_field( wp_unslash( $cost ) );
                    update_option( $opt_key, $existing );
                }
            }
            if ( class_exists( 'WC_Cache_Helper' ) ) {
                WC_Cache_Helper::get_transient_version( 'shipping', true );
            }
        }
        return array( 'type' => 'success', 'text' => 'Store Settings & Shipping Rates saved!' );
    }

    // 11. Add or Edit "Trusted by Community" Photo (Fans & Celebrities)
    if ( 'save_community_item' === $action ) {
        $edit_idx = isset( $_POST['edit_comm_index'] ) ? intval( $_POST['edit_comm_index'] ) : -1;
        $name     = sanitize_text_field( wp_unslash( $_POST['comm_name'] ?? '' ) );
        $role     = sanitize_text_field( wp_unslash( $_POST['comm_role'] ?? '' ) );
        $caption  = sanitize_text_field( wp_unslash( $_POST['comm_caption'] ?? '' ) );

        $items   = function_exists( 'zorafe_get_community_items' ) ? zorafe_get_community_items() : array();
        $is_edit = ( $edit_idx >= 0 && isset( $items[ $edit_idx ] ) );
        $img_url = $is_edit ? ( $items[ $edit_idx ]['image'] ?? '' ) : '';

        $att_id = zorafe_admin_handle_upload( 'comm_img' );
        if ( $att_id > 0 ) {
            $uploaded_url = wp_get_attachment_image_url( $att_id, 'large' );
            if ( $uploaded_url ) {
                $img_url = $uploaded_url;
            }
        }

        if ( empty( $img_url ) ) {
            return array( 'type' => 'error', 'text' => 'Please upload a photo for the Community card.' );
        }

        $entry = array(
            'name'    => $name,
            'role'    => $role,
            'caption' => $caption,
            'image'   => $img_url,
        );

        if ( $is_edit ) {
            $items[ $edit_idx ] = $entry;
            update_option( 'zorafe_community_items', array_values( $items ) );
            do_action( 'litespeed_purge_all' );
            return array( 'type' => 'success', 'text' => 'Community photo updated!' );
        }

        array_unshift( $items, $entry );
        update_option( 'zorafe_community_items', array_values( $items ) );
        do_action( 'litespeed_purge_all' );
        return array( 'type' => 'success', 'text' => 'New Community photo added to homepage!' );
    }

    return null;
}

/**
 * AJAX: Update Order Status ONLY (never touches courier or triggers courier SMS)
 */
function zorafe_ajax_update_order_status() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $order_id   = absint( $_POST['order_id'] ?? 0 );
    $new_status = sanitize_key( $_POST['order_status'] ?? '' );

    $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
    if ( ! $order ) {
        wp_send_json_error( array( 'message' => 'Order not found' ) );
    }

    if ( $new_status && $new_status !== $order->get_status() ) {
        $order->update_status( $new_status, 'Status updated via Zorafe Store Manager.' );
    }

    wp_send_json_success( array(
        'message'      => 'Status updated ✓',
        'status_label' => wc_get_order_status_name( $order->get_status() ),
    ) );
}
add_action( 'wp_ajax_zorafe_update_order_status', 'zorafe_ajax_update_order_status' );

/**
 * AJAX: 2-Step Locked Courier Dispatch (fires SMS only on first dispatch)
 */
function zorafe_ajax_dispatch_courier() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $order_id    = absint( $_POST['order_id'] ?? 0 );
    $courier     = sanitize_text_field( wp_unslash( $_POST['courier_name'] ?? '' ) );
    $tracking_id = sanitize_text_field( wp_unslash( $_POST['tracking_id'] ?? '' ) );
    $is_edit     = sanitize_text_field( wp_unslash( $_POST['is_edit'] ?? '0' ) );

    if ( empty( $courier ) ) {
        wp_send_json_error( array( 'message' => 'Please select a courier first.' ) );
    }

    $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
    if ( ! $order ) {
        wp_send_json_error( array( 'message' => 'Order not found.' ) );
    }

    $order->update_meta_data( '_zorafe_courier', $courier );
    $order->update_meta_data( '_zorafe_tracking_id', $tracking_id );

    if ( in_array( $order->get_status(), array( 'pending', 'on-hold' ), true ) ) {
        $order->update_status( 'processing', 'Dispatched via ' . $courier . ( $tracking_id ? " ({$tracking_id})" : '' ) );
    } else {
        $order->save();
    }

    $sms_sent = false;
    if ( '1' !== $is_edit && ! $order->get_meta( '_zorafe_courier_sms_sent' ) && function_exists( 'zorafe_maybe_send_courier_sms' ) ) {
        $sms_sent = zorafe_maybe_send_courier_sms( $order, $courier, $tracking_id );
        if ( $sms_sent ) {
            $order->update_meta_data( '_zorafe_courier_sms_sent', '1' );
            $order->save();
        }
    }

    wp_send_json_success( array(
        'courier'      => $courier,
        'tracking'     => $tracking_id,
        'status'       => $order->get_status(),
        'status_label' => wc_get_order_status_name( $order->get_status() ),
        'message'      => $sms_sent ? 'Dispatched & SMS Sent ✓' : 'Courier Dispatched ✓',
    ) );
}
add_action( 'wp_ajax_zorafe_dispatch_courier', 'zorafe_ajax_dispatch_courier' );

/**
 * AJAX: Auto-save Order Status / Courier / Tracking ID without page reload (legacy fallback)
 */
function zorafe_ajax_admin_update_order() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $order_id    = absint( $_POST['order_id'] ?? 0 );
    $new_status  = sanitize_key( $_POST['order_status'] ?? '' );
    $courier     = sanitize_text_field( wp_unslash( $_POST['courier_name'] ?? '' ) );
    $tracking_id = sanitize_text_field( wp_unslash( $_POST['tracking_id'] ?? '' ) );

    $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
    if ( ! $order ) {
        wp_send_json_error( array( 'message' => 'Order not found' ) );
    }

    $prev_courier = $order->get_meta( '_zorafe_courier' );
    $order->update_meta_data( '_zorafe_courier', $courier );
    $order->update_meta_data( '_zorafe_tracking_id', $tracking_id );

    if ( $new_status && $new_status !== $order->get_status() ) {
        $order->update_status( $new_status, 'Auto-saved from Zorafe Store Manager.' );
    } else {
        $order->save();
    }

    $sms_sent = false;
    if ( ! empty( $courier ) && $courier !== $prev_courier && ! $order->get_meta( '_zorafe_courier_sms_sent' ) && function_exists( 'zorafe_maybe_send_courier_sms' ) ) {
        $sms_sent = zorafe_maybe_send_courier_sms( $order, $courier, $tracking_id );
        if ( $sms_sent ) {
            $order->update_meta_data( '_zorafe_courier_sms_sent', '1' );
            $order->save();
        }
    }

    wp_send_json_success( array(
        'message' => $sms_sent ? 'Saved & SMS Sent ✓' : 'Saved ✓',
    ) );
}
add_action( 'wp_ajax_zorafe_admin_update_order', 'zorafe_ajax_admin_update_order' );

/**
 * AJAX: 1-Click Send Order to Steadfast Courier API (auto-generates Tracking Code)
 */
function zorafe_ajax_send_to_steadfast() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $order_id = absint( $_POST['order_id'] ?? 0 );
    $order    = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
    if ( ! $order ) {
        wp_send_json_error( array( 'message' => 'Order not found.' ) );
    }

    $api_key    = trim( (string) get_option( 'zorafe_steadfast_api_key', '' ) );
    $secret_key = trim( (string) get_option( 'zorafe_steadfast_secret_key', '' ) );
    $test_mode  = ( '1' === (string) get_option( 'zorafe_courier_test_mode', '0' ) );

    if ( ! $test_mode && ( empty( $api_key ) || empty( $secret_key ) ) ) {
        wp_send_json_error( array( 'message' => 'Add Steadfast API Key & Secret Key (or enable Test Mode) in Settings & Coupons first.' ) );
    }

    $cod_amount = ( 'cod' === $order->get_payment_method() ) ? (float) $order->get_total() : 0;
    $payload    = array(
        'invoice'           => 'ZRF-' . $order->get_id(),
        'recipient_name'    => $order->get_formatted_billing_full_name() ?: 'Customer',
        'recipient_phone'   => $order->get_billing_phone(),
        'recipient_address' => trim( $order->get_billing_address_1() . ', ' . $order->get_billing_state(), ', ' ),
        'cod_amount'        => $cod_amount,
        'note'              => $order->get_customer_note(),
    );

    if ( $test_mode ) {
        $tracking = 'SF-TEST-' . $order->get_id() . '-' . wp_rand( 1000, 9999 );
        $order->add_order_note( '[TEST MODE] Steadfast API payload prepared: ' . wp_json_encode( $payload ) );
        $order->update_meta_data( '_zorafe_courier', 'Steadfast' );
        $order->update_meta_data( '_zorafe_tracking_id', $tracking );
        $order->update_status( 'processing', 'TEST Dispatched to Steadfast. Tracking: ' . $tracking );
        if ( ! $order->get_meta( '_zorafe_courier_sms_sent' ) && function_exists( 'zorafe_maybe_send_courier_sms' ) ) {
            if ( zorafe_maybe_send_courier_sms( $order, 'Steadfast', $tracking ) ) {
                $order->update_meta_data( '_zorafe_courier_sms_sent', '1' );
                $order->save();
            }
        }
        wp_send_json_success( array(
            'courier'      => 'Steadfast',
            'tracking'     => $tracking,
            'status'       => 'processing',
            'status_label' => wc_get_order_status_name( 'processing' ),
            'message'      => "TEST Booked in Steadfast! ID: {$tracking}",
        ) );
    }

    $res = wp_remote_post( 'https://portal.packzy.com/api/v1/create_order', array(
        'timeout' => 20,
        'headers' => array(
            'Api-Key'      => $api_key,
            'Secret-Key'   => $secret_key,
            'Content-Type' => 'application/json',
        ),
        'body' => wp_json_encode( $payload ),
    ) );

    if ( is_wp_error( $res ) ) {
        wp_send_json_error( array( 'message' => $res->get_error_message() ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $res ), true );
    if ( empty( $body['consignment']['tracking_code'] ) ) {
        $err = $body['message'] ?? 'Steadfast API error. Check API keys or phone number.';
        wp_send_json_error( array( 'message' => $err ) );
    }

    $tracking = sanitize_text_field( $body['consignment']['tracking_code'] );
    $order->update_meta_data( '_zorafe_courier', 'Steadfast' );
    $order->update_meta_data( '_zorafe_tracking_id', $tracking );
    $order->update_status( 'processing', 'Dispatched to Steadfast. Tracking: ' . $tracking );

    if ( ! $order->get_meta( '_zorafe_courier_sms_sent' ) && function_exists( 'zorafe_maybe_send_courier_sms' ) ) {
        if ( zorafe_maybe_send_courier_sms( $order, 'Steadfast', $tracking ) ) {
            $order->update_meta_data( '_zorafe_courier_sms_sent', '1' );
            $order->save();
        }
    }

    wp_send_json_success( array(
        'courier'      => 'Steadfast',
        'tracking'     => $tracking,
        'status'       => 'processing',
        'status_label' => wc_get_order_status_name( 'processing' ),
        'message'      => "Booked in Steadfast! ID: {$tracking}",
    ) );
}
add_action( 'wp_ajax_zorafe_send_to_steadfast', 'zorafe_ajax_send_to_steadfast' );

/**
 * Fallback if Zorafe Courier API plugin is not activated yet.
 */
add_action( 'wp_ajax_zorafe_send_to_pathao', function() {
    if ( class_exists( 'Zorafe_Courier_API' ) ) {
        return;
    }
    wp_send_json_error( array( 'message' => 'Activate "Zorafe Courier API (Pathao & Steadfast 1-Click)" in WP Admin -> Plugins first.' ) );
}, 20 );

/**
 * Show Courier & Tracking column inside wp-admin -> WooCommerce -> Orders too
 */
add_filter( 'manage_edit-shop_order_columns', function( $cols ) {
    $cols['zorafe_courier'] = 'Courier';
    return $cols;
} );
add_action( 'manage_shop_order_posts_custom_column', function( $col, $post_id ) {
    if ( 'zorafe_courier' === $col ) {
        $order = wc_get_order( $post_id );
        if ( $order ) {
            $c = $order->get_meta( '_zorafe_courier' );
            $t = $order->get_meta( '_zorafe_tracking_id' );
            echo $c ? '<strong>' . esc_html( $c ) . '</strong>' : '—';
            if ( $t ) {
                echo '<br/><small>' . esc_html( $t ) . '</small>';
            }
        }
    }
}, 10, 2 );

/**
 * AJAX: Delete a Homepage "SHOP BY COLLECTION" item
 */
function zorafe_ajax_delete_collection() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $idx  = isset( $_POST['col_index'] ) ? intval( $_POST['col_index'] ) : -1;
    $cols = function_exists( 'zorafe_get_home_collections' ) ? zorafe_get_home_collections() : array();

    if ( $idx < 0 || ! isset( $cols[ $idx ] ) ) {
        wp_send_json_error( array( 'message' => 'Collection not found.' ) );
    }

    unset( $cols[ $idx ] );
    update_option( 'zorafe_home_collections', array_values( $cols ) );

    wp_send_json_success( array( 'message' => 'Collection removed.' ) );
}
add_action( 'wp_ajax_zorafe_delete_collection', 'zorafe_ajax_delete_collection' );

/**
 * AJAX: Auto-save edits (name, link, optional image) for one Collection card
 */
function zorafe_ajax_update_collection_item() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $idx  = isset( $_POST['col_index'] ) ? intval( $_POST['col_index'] ) : -1;
    $cols = function_exists( 'zorafe_get_home_collections' ) ? zorafe_get_home_collections() : array();

    if ( $idx < 0 || ! isset( $cols[ $idx ] ) ) {
        wp_send_json_error( array( 'message' => 'Collection not found.' ) );
    }

    $title = isset( $_POST['col_title'] ) ? sanitize_text_field( wp_unslash( $_POST['col_title'] ) ) : ( $cols[ $idx ]['title'] ?? '' );
    $link  = isset( $_POST['col_link'] ) ? esc_url_raw( wp_unslash( $_POST['col_link'] ) ) : ( $cols[ $idx ]['link'] ?? '' );
    if ( '' === trim( $title ) ) {
        wp_send_json_error( array( 'message' => 'Collection Name cannot be empty.' ) );
    }
    if ( empty( $link ) ) {
        $link = home_url( '/shop/' );
    }

    $img_url = $cols[ $idx ]['image'] ?? '';
    $att_id  = zorafe_admin_handle_upload( 'col_image' );
    if ( $att_id > 0 ) {
        $uploaded_url = wp_get_attachment_image_url( $att_id, 'large' );
        if ( $uploaded_url ) {
            $img_url = $uploaded_url;
        }
    }

    $cols[ $idx ] = array(
        'title' => $title,
        'link'  => $link,
        'image' => $img_url,
    );
    update_option( 'zorafe_home_collections', array_values( $cols ) );

    wp_send_json_success( array(
        'message' => 'Saved ✓',
        'image'   => $img_url,
    ) );
}
add_action( 'wp_ajax_zorafe_update_collection_item', 'zorafe_ajax_update_collection_item' );

/**
 * AJAX: Auto-save Features Video Active/Hidden toggle and Serial Order
 */
function zorafe_ajax_update_video_control() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $vid = absint( $_POST['video_id'] ?? 0 );
    if ( ! $vid || 'zorafe_video' !== get_post_type( $vid ) ) {
        wp_send_json_error( array( 'message' => 'Video not found.' ) );
    }

    $is_active  = ( isset( $_POST['is_active'] ) && '1' === $_POST['is_active'] ) ? '1' : '0';
    $menu_order = max( 1, absint( $_POST['menu_order'] ?? 1 ) );

    wp_update_post( array(
        'ID'         => $vid,
        'menu_order' => $menu_order,
    ) );
    update_post_meta( $vid, '_zorafe_video_active', $is_active );

    $all_ids      = get_posts( array(
        'post_type'      => 'zorafe_video',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
    ) );
    $active_count = 0;
    foreach ( $all_ids as $id ) {
        if ( '0' !== get_post_meta( $id, '_zorafe_video_active', true ) ) {
            $active_count++;
        }
    }

    wp_send_json_success( array(
        'message'     => 'Saved ✓',
        'activeCount' => $active_count,
    ) );
}
add_action( 'wp_ajax_zorafe_update_video_control', 'zorafe_ajax_update_video_control' );

/**
 * Shared helper: Apply quick price & stock update for a product or its variations.
 *
 * @param array $data Sanitized/unslashed POST payload.
 * @return string|WP_Error Success message or WP_Error.
 */
function zorafe_apply_quick_product_update( $data ) {
    if ( ! function_exists( 'wc_get_product' ) ) {
        return new WP_Error( 'no_wc', 'WooCommerce not active.' );
    }
    $pid       = absint( $data['product_id'] ?? 0 );
    $reg_price = trim( sanitize_text_field( wp_unslash( $data['reg_price'] ?? '' ) ) );
    $sale_pr   = trim( sanitize_text_field( wp_unslash( $data['sale_price'] ?? '' ) ) );
    $prod      = wc_get_product( $pid );
    if ( ! $prod ) {
        return new WP_Error( 'not_found', 'Product not found.' );
    }

    if ( $prod->is_type( 'variable' ) ) {
        $var_stocks = ( isset( $data['var_stock'] ) && is_array( $data['var_stock'] ) ) ? $data['var_stock'] : array();
        $child_ids  = $prod->get_children();
        foreach ( $child_ids as $vid ) {
            $v_obj = wc_get_product( absint( $vid ) );
            if ( ! $v_obj ) {
                continue;
            }
            if ( '' !== $reg_price ) {
                $v_obj->set_regular_price( $reg_price );
            }
            $v_obj->set_sale_price( $sale_pr );
            $eff_reg = '' !== $reg_price ? $reg_price : $v_obj->get_regular_price();
            $v_obj->set_price( '' !== $sale_pr ? $sale_pr : $eff_reg );

            if ( array_key_exists( $vid, $var_stocks ) || array_key_exists( (string) $vid, $var_stocks ) ) {
                $q = max( 0, intval( $var_stocks[ $vid ] ) );
                $v_obj->set_manage_stock( true );
                $v_obj->set_stock_quantity( $q );
                $v_obj->set_stock_status( $q > 0 ? 'instock' : 'outofstock' );
            }
            $v_obj->save();
            wc_delete_product_transients( $vid );
        }
        WC_Product_Variable::sync( $pid );
        $prod->save();
        wc_delete_product_transients( $pid );
    } else {
        $stock = max( 0, intval( $data['simple_stock'] ?? 0 ) );
        if ( '' !== $reg_price ) {
            $prod->set_regular_price( $reg_price );
        }
        $prod->set_sale_price( $sale_pr );
        $eff_reg = '' !== $reg_price ? $reg_price : $prod->get_regular_price();
        $prod->set_price( '' !== $sale_pr ? $sale_pr : $eff_reg );
        $prod->set_manage_stock( true );
        $prod->set_stock_quantity( $stock );
        $prod->set_stock_status( $stock > 0 ? 'instock' : 'outofstock' );
        $prod->save();
        wc_delete_product_transients( $pid );
    }

    wp_cache_delete( $pid, 'posts' );
    wp_cache_delete( $pid, 'post_meta' );

    return 'Product price & stock updated!';
}

/**
 * AJAX: Quick update product price & stock without full page refresh.
 */
function zorafe_ajax_quick_update_product() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $res = zorafe_apply_quick_product_update( $_POST );
    if ( is_wp_error( $res ) ) {
        wp_send_json_error( array( 'message' => $res->get_error_message() ) );
    }
    wp_send_json_success( array( 'message' => $res ) );
}
add_action( 'wp_ajax_zorafe_quick_update_product', 'zorafe_ajax_quick_update_product' );

/**
 * AJAX: Inline switch layout style for an existing Hero Banner
 */
function zorafe_ajax_update_banner_style() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $bid   = absint( $_POST['banner_id'] ?? 0 );
    $style = sanitize_key( wp_unslash( $_POST['banner_style'] ?? 'overlay' ) );
    if ( ! $bid || 'zorafe_banner' !== get_post_type( $bid ) ) {
        wp_send_json_error( array( 'message' => 'Banner not found.' ) );
    }
    if ( ! in_array( $style, array( 'overlay', 'poster', 'split' ), true ) ) {
        $style = 'overlay';
    }
    update_post_meta( $bid, '_zorafe_banner_style', $style );
    wp_send_json_success( array( 'message' => 'Style saved ✓' ) );
}
add_action( 'wp_ajax_zorafe_update_banner_style', 'zorafe_ajax_update_banner_style' );

/**
 * AJAX: Remove / disable Deal of the Day banner from Homepage
 */
function zorafe_ajax_remove_deal_of_day() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    update_option( 'zorafe_deal_enabled', '0' );
    delete_option( 'zorafe_deal_banner_img' );

    wp_send_json_success( array( 'message' => 'Deal of the Day banner removed.' ) );
}
add_action( 'wp_ajax_zorafe_remove_deal_of_day', 'zorafe_ajax_remove_deal_of_day' );

/**
 * AJAX: Remove a "Trusted by Community" Photo
 */
function zorafe_ajax_delete_community_item() {
    nocache_headers();
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $idx   = isset( $_POST['comm_index'] ) ? intval( $_POST['comm_index'] ) : -1;
    $items = function_exists( 'zorafe_get_community_items' ) ? zorafe_get_community_items() : array();

    if ( $idx < 0 || ! isset( $items[ $idx ] ) ) {
        wp_send_json_error( array( 'message' => 'Community photo not found.' ) );
    }

    unset( $items[ $idx ] );
    update_option( 'zorafe_community_items', array_values( $items ) );
    do_action( 'litespeed_purge_all' );

    wp_send_json_success( array( 'message' => 'Community photo removed.' ) );
}
add_action( 'wp_ajax_zorafe_delete_community_item', 'zorafe_ajax_delete_community_item' );

/**
 * AJAX: Add a new WooCommerce Product Category from Store Admin (no page reload)
 */
function zorafe_ajax_admin_add_category() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $name   = sanitize_text_field( wp_unslash( $_POST['cat_name'] ?? '' ) );
    $parent = absint( $_POST['cat_parent'] ?? 0 );

    if ( '' === $name ) {
        wp_send_json_error( array( 'message' => 'Category name is required.' ) );
    }

    $args = array();
    if ( $parent > 0 ) {
        $args['parent'] = $parent;
    }

    $res = wp_insert_term( $name, 'product_cat', $args );
    if ( is_wp_error( $res ) ) {
        wp_send_json_error( array( 'message' => $res->get_error_message() ) );
    }

    $term_id = (int) $res['term_id'];
    if ( ! empty( $_FILES['cat_image']['name'] ) ) {
        $img_id = zorafe_admin_handle_upload( 'cat_image' );
        if ( $img_id ) {
            update_term_meta( $term_id, 'thumbnail_id', $img_id );
        }
    }

    $label = $name;
    if ( $parent > 0 ) {
        $p_term = get_term( $parent, 'product_cat' );
        if ( $p_term && ! is_wp_error( $p_term ) ) {
            $label = $p_term->name . ' → ' . $name;
        }
    }

    wp_send_json_success( array(
        'term_id' => $term_id,
        'name'    => $name,
        'label'   => $label,
        'parent'  => $parent,
        'message' => "Category \"{$name}\" added ✓",
    ) );
}
add_action( 'wp_ajax_zorafe_admin_add_category', 'zorafe_ajax_admin_add_category' );

/**
 * AJAX: Delete checked WooCommerce Product Categories from Store Admin
 */
function zorafe_ajax_admin_delete_categories() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }
    check_ajax_referer( 'zorafe_store_admin_nonce', 'nonce' );

    $raw_ids = isset( $_POST['term_ids'] ) ? wp_unslash( $_POST['term_ids'] ) : '';
    $ids     = is_array( $raw_ids )
        ? array_map( 'absint', $raw_ids )
        : array_filter( array_map( 'absint', explode( ',', (string) $raw_ids ) ) );

    if ( empty( $ids ) ) {
        wp_send_json_error( array( 'message' => 'Tick at least one category to delete.' ) );
    }

    $default_cat_id = (int) get_option( 'default_product_cat', 0 );
    $deleted_ids    = array();

    foreach ( $ids as $tid ) {
        if ( ! $tid || $tid === $default_cat_id ) {
            continue;
        }
        $term = get_term( $tid, 'product_cat' );
        if ( ! $term || is_wp_error( $term ) || 'uncategorized' === $term->slug ) {
            continue;
        }
        $del = wp_delete_term( $tid, 'product_cat' );
        if ( $del && ! is_wp_error( $del ) ) {
            $deleted_ids[] = $tid;
        }
    }

    if ( empty( $deleted_ids ) ) {
        wp_send_json_error( array( 'message' => 'Selected default category cannot be deleted.' ) );
    }

    wp_send_json_success( array(
        'deletedIds' => $deleted_ids,
        'message'    => count( $deleted_ids ) . ' category(s) deleted.',
    ) );
}
add_action( 'wp_ajax_zorafe_admin_delete_categories', 'zorafe_ajax_admin_delete_categories' );

/**
 * Normalize phone numbers for customer deduplication (11-digit BD format where applicable).
 *
 * @param string $raw Raw phone number.
 * @return string
 */
function zorafe_normalize_customer_phone( $raw ) {
    $digits = preg_replace( '/\D+/', '', (string) $raw );
    if ( 0 === strpos( $digits, '880' ) && strlen( $digits ) >= 13 ) {
        $digits = substr( $digits, 2 );
    } elseif ( 0 === strpos( $digits, '1' ) && 10 === strlen( $digits ) ) {
        $digits = '0' . $digits;
    }
    return $digits;
}

/**
 * Build unified Store Admin Customer Directory (Registered, Guest Buyers, Newsletter Subscribers)
 * with order counts, cancelled ratio, lifetime spend, active persistent cart, and wishlist items.
 *
 * @return array{records: array<int, array<string, mixed>>, counts: array<string, int>}
 */
function zorafe_get_admin_customers_directory() {
    $by_user_id = array();
    $phone_map  = array();
    $email_map  = array();
    $guests     = array();
    $blog_id    = get_current_blog_id();

    $subs_opt = get_option( 'zorafe_newsletter_subscribers', array() );
    if ( ! is_array( $subs_opt ) ) {
        $subs_opt = array();
    }
    $matched_sub_emails = array();

    // 1. Registered storefront customers (exclude Store Admins / Managers)
    $wp_users = get_users( array(
        'role__not_in' => array( 'administrator', 'shop_manager' ),
        'orderby'      => 'registered',
        'order'        => 'DESC',
        'number'       => 300,
    ) );

    foreach ( $wp_users as $u ) {
        $uid       = (int) $u->ID;
        $raw_email = strtolower( trim( (string) $u->user_email ) );
        $clean_em  = ( false !== strpos( $raw_email, '@customer.zorafe.' ) ) ? '' : $raw_email;
        $raw_phone = trim( (string) get_user_meta( $uid, 'billing_phone', true ) );
        $norm_ph   = zorafe_normalize_customer_phone( $raw_phone );

        $fname = trim( (string) get_user_meta( $uid, 'billing_first_name', true ) . ' ' . (string) get_user_meta( $uid, 'billing_last_name', true ) );
        if ( '' === $fname ) {
            $fname = trim( (string) $u->display_name ) ?: 'Customer #' . $uid;
        }

        $addr_parts = array_filter( array(
            trim( (string) get_user_meta( $uid, 'billing_address_1', true ) ),
            trim( (string) get_user_meta( $uid, 'billing_state', true ) ),
        ) );

        // Active Persistent Cart items
        $cart_items   = array();
        $cart_details = array();
        $pers_cart    = get_user_meta( $uid, '_woocommerce_persistent_cart_' . $blog_id, true );
        if ( is_array( $pers_cart ) && ! empty( $pers_cart['cart'] ) && is_array( $pers_cart['cart'] ) && function_exists( 'wc_get_product' ) ) {
            foreach ( $pers_cart['cart'] as $c_row ) {
                $c_pid = ! empty( $c_row['variation_id'] ) ? absint( $c_row['variation_id'] ) : absint( $c_row['product_id'] ?? 0 );
                $c_qty = max( 1, absint( $c_row['quantity'] ?? 1 ) );
                $c_obj = $c_pid ? wc_get_product( $c_pid ) : null;
                if ( $c_obj ) {
                    $cart_items[]   = $c_obj->get_name() . ( $c_qty > 1 ? ' ×' . $c_qty : '' );
                    $cart_details[] = array(
                        'name'  => $c_obj->get_name(),
                        'qty'   => $c_qty,
                        'price' => (float) $c_obj->get_price(),
                        'thumb' => wp_get_attachment_image_url( $c_obj->get_image_id(), 'thumbnail' ) ?: ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '' ),
                    );
                }
            }
        }

        // Saved Wishlist items (all items, no 6-item cap)
        $wish_items   = array();
        $wish_details = array();
        $wish_ids     = get_user_meta( $uid, '_zorafe_wishlist', true );
        if ( is_array( $wish_ids ) && ! empty( $wish_ids ) && function_exists( 'wc_get_product' ) ) {
            foreach ( $wish_ids as $wid ) {
                $w_obj = wc_get_product( absint( $wid ) );
                if ( $w_obj ) {
                    $wish_items[]   = $w_obj->get_name();
                    $wish_details[] = array(
                        'name'  => $w_obj->get_name(),
                        'price' => (float) $w_obj->get_price(),
                        'thumb' => wp_get_attachment_image_url( $w_obj->get_image_id(), 'thumbnail' ) ?: ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '' ),
                    );
                }
            }
        }

        $is_sub = ( '' !== $clean_em && isset( $subs_opt[ $clean_em ] ) );
        if ( $is_sub ) {
            $matched_sub_emails[ $clean_em ] = true;
        }

        $reg_ts = $u->user_registered ? strtotime( $u->user_registered ) : 0;

        $by_user_id[ $uid ] = array(
            'key'              => 'u_' . $uid,
            'type'             => 'registered',
            'is_subscriber'    => $is_sub,
            'name'             => $fname,
            'phone'            => $raw_phone,
            'email'            => $clean_em,
            'address'          => implode( ', ', $addr_parts ),
            'orders_total'     => 0,
            'orders_cancelled' => 0,
            'total_spent'      => 0.0,
            'cart_items'       => $cart_items,
            'wish_items'       => $wish_items,
            'cart_details'     => $cart_details,
            'wish_details'     => $wish_details,
            'recent_orders'    => array(),
            'last_ts'          => $reg_ts ?: 0,
            'last_date'        => $reg_ts ? date_i18n( 'd M Y', $reg_ts ) : '—',
        );

        if ( '' !== $norm_ph ) {
            $phone_map[ $norm_ph ] = $uid;
        }
        if ( '' !== $clean_em ) {
            $email_map[ $clean_em ] = $uid;
        }
    }

    // 2. Aggregate WooCommerce Orders (Registered & Guest Buyers)
    $orders = function_exists( 'wc_get_orders' ) ? wc_get_orders( array(
        'type'    => 'shop_order',
        'limit'   => 300,
        'orderby' => 'date',
        'order'   => 'DESC',
    ) ) : array();

    foreach ( $orders as $order ) {
        if ( ! is_a( $order, 'WC_Order' ) || ! method_exists( $order, 'get_billing_phone' ) ) {
            continue;
        }
        $cid       = (int) $order->get_customer_id();
        $o_phone   = trim( (string) $order->get_billing_phone() );
        $norm_ph   = zorafe_normalize_customer_phone( $o_phone );
        $o_email   = strtolower( trim( (string) $order->get_billing_email() ) );
        $clean_em  = ( false !== strpos( $o_email, '@customer.zorafe.' ) ) ? '' : $o_email;
        $o_name    = trim( $order->get_formatted_billing_full_name() ) ?: 'Guest Buyer';
        $o_addr    = implode( ', ', array_filter( array( $order->get_billing_address_1(), $order->get_billing_state() ) ) );
        $st        = $order->get_status();
        $is_cancel = in_array( $st, array( 'cancelled', 'failed', 'refunded' ), true );
        $net_amt   = $is_cancel ? 0.0 : max( 0.0, (float) $order->get_total() - (float) $order->get_total_refunded() );
        $o_ts      = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : 0;

        $item_names = array();
        foreach ( $order->get_items() as $it ) {
            $item_names[] = $it->get_name() . ' ×' . max( 1, (int) $it->get_quantity() );
        }
        $order_summary = array(
            'id'           => $order->get_id(),
            'date'         => $o_ts ? date_i18n( 'd M Y', $o_ts ) : '',
            'status'       => $st,
            'status_label' => wc_get_order_status_name( $st ),
            'total'        => (float) $order->get_total(),
            'payment'      => $order->get_payment_method_title(),
            'courier'      => (string) $order->get_meta( '_zorafe_courier' ),
            'tracking'     => (string) $order->get_meta( '_zorafe_tracking_id' ),
            'items'        => implode( ', ', $item_names ),
        );

        // Match registered user by customer_id, phone, or email
        $target_uid = 0;
        if ( $cid > 0 && isset( $by_user_id[ $cid ] ) ) {
            $target_uid = $cid;
        } elseif ( '' !== $norm_ph && isset( $phone_map[ $norm_ph ] ) ) {
            $target_uid = $phone_map[ $norm_ph ];
        } elseif ( '' !== $clean_em && isset( $email_map[ $clean_em ] ) ) {
            $target_uid = $email_map[ $clean_em ];
        }

        if ( $target_uid > 0 && isset( $by_user_id[ $target_uid ] ) ) {
            $rec =& $by_user_id[ $target_uid ];
            $rec['orders_total']++;
            if ( $is_cancel ) {
                $rec['orders_cancelled']++;
            }
            $rec['total_spent'] += $net_amt;
            if ( '' === $rec['phone'] && '' !== $o_phone ) {
                $rec['phone'] = $o_phone;
            }
            if ( '' === $rec['address'] && '' !== $o_addr ) {
                $rec['address'] = $o_addr;
            }
            if ( $o_ts > $rec['last_ts'] ) {
                $rec['last_ts']   = $o_ts;
                $rec['last_date'] = date_i18n( 'd M Y', $o_ts );
            }
            if ( count( $rec['recent_orders'] ) < 8 ) {
                $rec['recent_orders'][] = $order_summary;
            }
            unset( $rec );
        } else {
            // Skip admin self-test orders if customer_id belongs to an administrator? Keep as Guest only if cid === 0 or non-customer
            $g_key = '' !== $norm_ph ? 'ph_' . $norm_ph : ( '' !== $clean_em ? 'em_' . $clean_em : 'ord_' . $order->get_id() );
            if ( ! isset( $guests[ $g_key ] ) ) {
                $is_sub = ( '' !== $clean_em && isset( $subs_opt[ $clean_em ] ) );
                if ( $is_sub ) {
                    $matched_sub_emails[ $clean_em ] = true;
                }
                $guests[ $g_key ] = array(
                    'key'              => 'g_' . md5( $g_key ),
                    'type'             => 'guest',
                    'is_subscriber'    => $is_sub,
                    'name'             => $o_name,
                    'phone'            => $o_phone,
                    'email'            => $clean_em,
                    'address'          => $o_addr,
                    'orders_total'     => 0,
                    'orders_cancelled' => 0,
                    'total_spent'      => 0.0,
                    'cart_items'       => array(),
                    'wish_items'       => array(),
                    'recent_orders'    => array(),
                    'last_ts'          => $o_ts,
                    'last_date'        => $o_ts ? date_i18n( 'd M Y', $o_ts ) : '—',
                );
            }
            $guests[ $g_key ]['orders_total']++;
            if ( $is_cancel ) {
                $guests[ $g_key ]['orders_cancelled']++;
            }
            $guests[ $g_key ]['total_spent'] += $net_amt;
            if ( $o_ts > $guests[ $g_key ]['last_ts'] ) {
                $guests[ $g_key ]['last_ts']   = $o_ts;
                $guests[ $g_key ]['last_date'] = date_i18n( 'd M Y', $o_ts );
            }
            if ( count( $guests[ $g_key ]['recent_orders'] ) < 8 ) {
                $guests[ $g_key ]['recent_orders'][] = $order_summary;
            }
        }
    }

    // 3. Standalone Newsletter Subscribers (who have not ordered or registered yet)
    $sub_records = array();
    foreach ( $subs_opt as $em_key => $s_info ) {
        $s_email = strtolower( trim( (string) ( $s_info['email'] ?? $em_key ) ) );
        if ( '' === $s_email || isset( $matched_sub_emails[ $s_email ] ) ) {
            continue;
        }
        $s_ts          = ! empty( $s_info['subscribed_at'] ) ? strtotime( (string) $s_info['subscribed_at'] ) : 0;
        $sub_records[] = array(
            'key'              => 's_' . md5( $s_email ),
            'type'             => 'subscriber',
            'is_subscriber'    => true,
            'name'             => 'Newsletter Subscriber',
            'phone'            => '',
            'email'            => $s_email,
            'address'          => '',
            'orders_total'     => 0,
            'orders_cancelled' => 0,
            'total_spent'      => 0.0,
            'cart_items'       => array(),
            'wish_items'       => array(),
            'recent_orders'    => array(),
            'last_ts'          => $s_ts ?: 0,
            'last_date'        => $s_ts ? date_i18n( 'd M Y', $s_ts ) : '—',
        );
    }

    $records = array_merge( array_values( $by_user_id ), array_values( $guests ), $sub_records );
    usort( $records, function( $a, $b ) {
        return (int) $b['last_ts'] - (int) $a['last_ts'];
    } );

    $total_sub_count = count( $sub_records );
    foreach ( $by_user_id as $r ) {
        if ( ! empty( $r['is_subscriber'] ) ) {
            $total_sub_count++;
        }
    }
    foreach ( $guests as $g ) {
        if ( ! empty( $g['is_subscriber'] ) ) {
            $total_sub_count++;
        }
    }

    return array(
        'records' => $records,
        'counts'  => array(
            'all'        => count( $records ),
            'registered' => count( $by_user_id ),
            'guest'      => count( $guests ),
            'subscriber' => $total_sub_count,
        ),
    );
}

/**
 * Escape text safely for PDF 1.4 Type1 Helvetica content streams.
 *
 * @param string $text   Input string.
 * @param int    $max_ch Maximum characters before ellipsis truncation.
 * @return string
 */
function zorafe_pdf_escape_text( $text, $max_ch = 0 ) {
    $str = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
    $str = str_replace( array( "\r", "\n", "\t" ), ' ', $str );
    if ( function_exists( 'iconv' ) ) {
        $conv = @iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', $str );
        if ( false !== $conv ) {
            $str = $conv;
        }
    }
    $str = preg_replace( '/[^\x20-\x7E]/', ' ', $str );
    $str = trim( preg_replace( '/\s+/', ' ', $str ) );
    if ( $max_ch > 3 && strlen( $str ) > $max_ch ) {
        $str = substr( $str, 0, $max_ch - 3 ) . '...';
    }
    return str_replace( array( '\\', '(', ')' ), array( '\\\\', '\\(', '\\)' ), $str );
}

/**
 * Wrap text into clean ASCII-safe lines for multi-line PDF table rows.
 *
 * @param array<int, string>|string $parts     Line segments or string.
 * @param int                       $max_chars Max chars per line.
 * @return array<int, string>
 */
function zorafe_pdf_wrap_lines( $parts, $max_chars ) {
    $segments = is_array( $parts ) ? $parts : array( (string) $parts );
    $lines    = array();
    foreach ( $segments as $seg ) {
        $clean = html_entity_decode( wp_strip_all_tags( (string) $seg ), ENT_QUOTES, 'UTF-8' );
        $clean = str_replace( array( "\r", "\n", "\t" ), ' ', $clean );
        if ( function_exists( 'iconv' ) ) {
            $conv = @iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', $clean );
            if ( false !== $conv ) {
                $clean = $conv;
            }
        }
        $clean = trim( preg_replace( '/\s+/', ' ', preg_replace( '/[^\x20-\x7E]/', ' ', $clean ) ) );
        if ( '' === $clean ) {
            continue;
        }
        $wrapped = wordwrap( $clean, max( 8, $max_chars ), "\n", true );
        foreach ( explode( "\n", $wrapped ) as $ln ) {
            $lines[] = str_replace( array( '\\', '(', ')' ), array( '\\\\', '\\(', '\\)' ), $ln );
        }
    }
    return ! empty( $lines ) ? $lines : array( '-' );
}

/**
 * Build a clean monochrome multi-page A4 Landscape PDF 1.4 file for Customers Directory.
 *
 * @param array $dir Customer directory output from zorafe_get_admin_customers_directory().
 * @return string Binary PDF payload.
 */
function zorafe_build_customers_pdf( $dir ) {
    $records = isset( $dir['records'] ) && is_array( $dir['records'] ) ? $dir['records'] : array();
    $counts  = isset( $dir['counts'] ) && is_array( $dir['counts'] ) ? $dir['counts'] : array();

    $page_w = 842;
    $page_h = 595;
    $left_x = 28;
    $cols   = array(
        array( 'label' => 'Customer', 'w' => 136, 'max' => 24 ),
        array( 'label' => 'Type', 'w' => 64, 'max' => 11 ),
        array( 'label' => 'Phone', 'w' => 84, 'max' => 14 ),
        array( 'label' => 'Email', 'w' => 130, 'max' => 24 ),
        array( 'label' => 'Orders', 'w' => 60, 'max' => 11 ),
        array( 'label' => 'Spent (BDT)', 'w' => 70, 'max' => 12 ),
        array( 'label' => 'Cart / Wishlist Items', 'w' => 174, 'max' => 34 ),
        array( 'label' => 'Last Active', 'w' => 68, 'max' => 12 ),
    );

    $pages   = array();
    $stream  = '';
    $cur_y   = $page_h - 36;
    $page_no = 0;

    $draw_table_header = function( &$buf, &$y ) use ( $left_x, $cols ) {
        $buf .= sprintf( "0.067 0.067 0.067 rg %d %d 786 22 re f\n", $left_x, $y - 22 );
        $buf .= "1 1 1 rg BT /F2 8.5 Tf\n";
        $x    = $left_x + 6;
        foreach ( $cols as $col ) {
            $buf .= sprintf( "1 0 0 1 %d %d Tm (%s) Tj\n", $x, $y - 14, zorafe_pdf_escape_text( $col['label'] ) );
            $x   += $col['w'];
        }
        $buf .= "ET\n";
        $y   -= 22;
    };

    $start_page = function() use ( &$pages, &$stream, &$cur_y, &$page_no, $page_w, $page_h, $left_x, $counts, $draw_table_header ) {
        if ( '' !== $stream ) {
            $pages[] = $stream;
        }
        $page_no++;
        $stream = '';
        $cur_y  = $page_h - 34;

        $stream .= "0.04 0.04 0.04 rg BT /F2 14 Tf\n";
        $stream .= sprintf( "1 0 0 1 %d %d Tm (ZORAFE - CUSTOMERS DIRECTORY) Tj\n", $left_x, $cur_y );
        $stream .= "ET\n";

        $date_txt = 'Generated: ' . current_time( 'd M Y, h:i A' ) . '  |  Page ' . $page_no;
        $stream  .= "0.45 0.45 0.45 rg BT /F1 8.5 Tf\n";
        $stream  .= sprintf( "1 0 0 1 605 %d Tm (%s) Tj\n", $cur_y + 1, zorafe_pdf_escape_text( $date_txt ) );
        $stream  .= "ET\n";

        $cur_y -= 16;
        $sum    = sprintf(
            'All: %d   |   Registered: %d   |   Guest: %d   |   Subscribers: %d',
            (int) ( $counts['all'] ?? 0 ),
            (int) ( $counts['registered'] ?? 0 ),
            (int) ( $counts['guest'] ?? 0 ),
            (int) ( $counts['subscriber'] ?? 0 )
        );
        $stream .= "0.32 0.32 0.32 rg BT /F1 9 Tf\n";
        $stream .= sprintf( "1 0 0 1 %d %d Tm (%s) Tj\n", $left_x, $cur_y, zorafe_pdf_escape_text( $sum ) );
        $stream .= "ET\n";

        $cur_y  -= 12;
        $stream .= sprintf( "0.85 0.85 0.85 RG 0.7 w %d %d m %d %d l S\n", $left_x, $cur_y, $page_w - 28, $cur_y );
        $cur_y  -= 10;

        $draw_table_header( $stream, $cur_y );
    };

    $start_page();

    $line_h = 11;
    foreach ( $records as $idx => $r ) {
        $ord_str = (int) $r['orders_total'] . ( (int) $r['orders_cancelled'] > 0 ? ' (' . (int) $r['orders_cancelled'] . ' cxl)' : '' );
        $spt_str = ( (float) $r['total_spent'] > 0 ) ? 'Tk ' . number_format( (float) $r['total_spent'], 0 ) : '-';

        $cw_lines = array();
        if ( ! empty( $r['cart_items'] ) ) {
            foreach ( $r['cart_items'] as $ci_idx => $ci_name ) {
                $cw_lines[] = ( 0 === $ci_idx ? 'Cart: ' : '  + ' ) . $ci_name;
            }
        }
        if ( ! empty( $r['wish_items'] ) ) {
            foreach ( $r['wish_items'] as $wi_idx => $wi_name ) {
                $cw_lines[] = ( 0 === $wi_idx ? 'Wish: ' : '  + ' ) . $wi_name;
            }
        }

        $cust_parts = array_filter( array(
            $r['name'] ?: '-',
            ! empty( $r['address'] ) ? $r['address'] : '',
        ) );

        $cell_lines = array(
            zorafe_pdf_wrap_lines( $cust_parts, $cols[0]['max'] ),
            zorafe_pdf_wrap_lines( ucfirst( (string) $r['type'] ), $cols[1]['max'] ),
            zorafe_pdf_wrap_lines( $r['phone'] ?: '-', $cols[2]['max'] ),
            zorafe_pdf_wrap_lines( $r['email'] ?: '-', $cols[3]['max'] ),
            zorafe_pdf_wrap_lines( $ord_str, $cols[4]['max'] ),
            zorafe_pdf_wrap_lines( $spt_str, $cols[5]['max'] ),
            zorafe_pdf_wrap_lines( ! empty( $cw_lines ) ? $cw_lines : array( '-' ), $cols[6]['max'] ),
            zorafe_pdf_wrap_lines( $r['last_date'] ?: '-', $cols[7]['max'] ),
        );

        $max_lines = 1;
        foreach ( $cell_lines as $cl ) {
            $max_lines = max( $max_lines, count( $cl ) );
        }
        $row_h = max( 20, ( $max_lines * $line_h ) + 10 );

        if ( $cur_y - $row_h < 34 ) {
            $start_page();
        }

        if ( 1 === ( $idx % 2 ) ) {
            $stream .= sprintf( "0.97 0.97 0.97 rg %d %d 786 %d re f\n", $left_x, $cur_y - $row_h, $row_h );
        }

        $stream .= "0.08 0.08 0.08 rg BT /F1 8 Tf\n";
        $x       = $left_x + 6;
        foreach ( $cols as $c_i => $col ) {
            $y_txt = $cur_y - 13;
            foreach ( $cell_lines[ $c_i ] as $ln ) {
                $stream .= sprintf( "1 0 0 1 %d %d Tm (%s) Tj\n", $x, $y_txt, $ln );
                $y_txt  -= $line_h;
            }
            $x += $col['w'];
        }
        $stream .= "ET\n";

        $cur_y  -= $row_h;
        $stream .= sprintf( "0.90 0.90 0.90 RG 0.4 w %d %d m %d %d l S\n", $left_x, $cur_y, $page_w - 28, $cur_y );
    }

    if ( '' !== $stream ) {
        $pages[] = $stream;
    }

    // Assemble valid PDF 1.4 document with exact byte xref table
    $objs   = array();
    $objs[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $page_obj_start = 5;
    $kids           = array();
    foreach ( $pages as $p_idx => $_ ) {
        $kids[] = ( $page_obj_start + ( $p_idx * 2 ) ) . ' 0 R';
    }
    $objs[] = "2 0 obj\n<< /Type /Pages /Kids [ " . implode( ' ', $kids ) . " ] /Count " . count( $pages ) . " >>\nendobj\n";
    $objs[] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $objs[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

    foreach ( $pages as $p_idx => $content_stream ) {
        $p_num  = $page_obj_start + ( $p_idx * 2 );
        $c_num  = $p_num + 1;
        $objs[] = "{$p_num} 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$page_w} {$page_h}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$c_num} 0 R >>\nendobj\n";
        $objs[] = "{$c_num} 0 obj\n<< /Length " . strlen( $content_stream ) . " >>\nstream\n{$content_stream}endstream\nendobj\n";
    }

    $pdf     = "%PDF-1.4\n";
    $offsets = array( 0 );
    foreach ( $objs as $obj ) {
        $offsets[] = strlen( $pdf );
        $pdf      .= $obj;
    }

    $xref_pos = strlen( $pdf );
    $total    = count( $objs ) + 1;
    $pdf     .= "xref\n0 {$total}\n0000000000 65535 f \n";
    for ( $i = 1; $i < $total; $i++ ) {
        $pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] );
    }
    $pdf .= "trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n{$xref_pos}\n%%EOF";

    return $pdf;
}

/**
 * Download Store Admin Customers Directory as PDF
 */
add_action( 'template_redirect', function() {
    if ( empty( $_GET['zorafe_export_customers'] ) ) {
        return;
    }
    if ( ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die( 'Unauthorized', 403 );
    }
    $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'zorafe_export_customers_csv' ) ) {
        wp_die( 'Invalid export link.', 403 );
    }

    $dir        = zorafe_get_admin_customers_directory();
    $cust_key   = isset( $_GET['customer_key'] ) ? sanitize_key( wp_unslash( $_GET['customer_key'] ) ) : '';
    $file_slug  = 'zorafe-customers-' . gmdate( 'Y-m-d' );
    if ( '' !== $cust_key ) {
        $filtered = array();
        foreach ( $dir['records'] as $rec ) {
            if ( sanitize_key( $rec['key'] ) === $cust_key ) {
                $filtered[] = $rec;
                $file_slug  = 'zorafe-customer-' . sanitize_title( $rec['name'] ) . '-' . gmdate( 'Y-m-d' );
                break;
            }
        }
        $dir['records'] = $filtered;
        $dir['counts']  = array(
            'all'        => count( $filtered ),
            'registered' => ( ! empty( $filtered[0] ) && 'registered' === $filtered[0]['type'] ) ? 1 : 0,
            'guest'      => ( ! empty( $filtered[0] ) && 'guest' === $filtered[0]['type'] ) ? 1 : 0,
            'subscriber' => ( ! empty( $filtered[0] ) && ! empty( $filtered[0]['is_subscriber'] ) ) ? 1 : 0,
        );
    }

    $pdf_binary = zorafe_build_customers_pdf( $dir );

    nocache_headers();
    header( 'Content-Type: application/pdf' );
    header( 'Content-Disposition: attachment; filename="' . $file_slug . '.pdf"' );
    header( 'Content-Length: ' . strlen( $pdf_binary ) );
    echo $pdf_binary; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
}, 5 );

