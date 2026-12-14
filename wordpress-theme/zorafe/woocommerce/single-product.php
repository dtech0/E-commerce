<?php
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
    the_post();
    global $product;

    $main_img_id = $product->get_image_id();
    $gallery_ids = $product->get_gallery_image_ids();
    $all_img_ids = $main_img_id ? array_merge( array( $main_img_id ), $gallery_ids ) : $gallery_ids;
    $video_url   = get_post_meta( $product->get_id(), '_zorafe_product_video_url', true );
    $rating_avg  = number_format( (float) ( $product->get_average_rating() ?: 5.0 ), 1 );
    $review_cnt  = $product->get_review_count();
    $related_ids = wc_get_related_products( $product->get_id(), 4 );

    // Build size options (supports BOTH Variable Products with per-size stock AND Simple Products)
    $size_options = array();
    $is_variable  = $product->is_type( 'variable' );

    if ( $is_variable ) {
        $child_ids = $product->get_children();
        foreach ( $child_ids as $var_id ) {
            $var_obj = wc_get_product( $var_id );
            if ( ! $var_obj || ! $var_obj->is_type( 'variation' ) ) {
                continue;
            }
            $attrs      = $var_obj->get_variation_attributes();
            $size_label = '';
            $attr_key   = '';
            foreach ( $attrs as $k => $v ) {
                if ( stripos( $k, 'size' ) !== false ) {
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
                'price_fmt'    => zorafe_format_price( $v_price ),
                'regular_fmt'  => $var_obj->is_on_sale() && $var_obj->get_regular_price() ? zorafe_format_price( $var_obj->get_regular_price() ) : '',
            );
        }
    }

    if ( empty( $size_options ) ) {
        $sizes_attr = $product->get_attribute( 'pa_size' ) ?: $product->get_attribute( 'Size' ) ?: $product->get_attribute( 'size' );
        $sizes_raw  = $sizes_attr ? array_values( array_filter( array_map( 'trim', preg_split( '/[|,]/', $sizes_attr ) ) ) ) : array( '40', '41', '42', '43', '44' );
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
                'price_fmt'    => zorafe_format_price( $product->get_price() ),
                'regular_fmt'  => $product->is_on_sale() && $product->get_regular_price() ? zorafe_format_price( $product->get_regular_price() ) : '',
            );
        }
    }

    // Pick first in-stock size as default active
    $active_idx = 0;
    foreach ( $size_options as $idx => $opt ) {
        if ( $opt['in_stock'] ) {
            $active_idx = $idx;
            break;
        }
    }
    $active_opt = $size_options[ $active_idx ];
    $in_stock   = $active_opt['in_stock'];
    $stock_qty  = $active_opt['stock_qty'];
    $bar_pct    = ! $in_stock ? 0 : min( 100, max( 12, round( ( $stock_qty / 20 ) * 100 ) ) );

    // Product primary category for breadcrumb
    $terms = get_the_terms( $product->get_id(), 'product_cat' );
    $primary_cat = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
    ?>

    <!-- Top Breadcrumb Bar -->
    <div class="border-b border-neutral-200 bg-[#f7f7f7]">
        <div class="mx-auto flex max-w-7xl items-center gap-1.5 px-4 py-3 text-xs text-neutral-500 sm:px-6 lg:px-8">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-black">Home</a>
            <span>&rsaquo;</span>
            <?php if ( $primary_cat ) : ?>
                <a href="<?php echo esc_url( get_term_link( $primary_cat ) ); ?>" class="uppercase hover:text-black"><?php echo esc_html( $primary_cat->name ); ?></a>
                <span>&rsaquo;</span>
            <?php endif; ?>
            <span class="truncate text-black"><?php the_title(); ?></span>
        </div>
    </div>

    <div class="bg-white text-black">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                <!-- Left Column (7 cols): Lotto-Style Vertical Thumbnail Rail + Main Image + Fullscreen Lightbox -->
                <?php
                $gallery_entries = array();
                foreach ( $all_img_ids as $aid ) {
                    $thumb_u = wp_get_attachment_image_url( $aid, 'woocommerce_thumbnail' );
                    $full_u  = wp_get_attachment_image_url( $aid, 'full' );
                    if ( $thumb_u && $full_u ) {
                        $gallery_entries[] = array(
                            'thumb' => $thumb_u,
                            'full'  => $full_u,
                        );
                    }
                }
                if ( empty( $gallery_entries ) ) {
                    $ph = wc_placeholder_img_src();
                    $gallery_entries[] = array( 'thumb' => $ph, 'full' => $ph );
                }
                ?>
                <div class="zorafe-pdp-gallery-col lg:col-span-7">
                    <div class="zorafe-lotto-gallery">
                        <?php if ( count( $gallery_entries ) > 1 || ! empty( $video_url ) ) : ?>
                            <div class="zorafe-lotto-thumb-rail">
                                <button type="button" class="zorafe-lotto-scroll-btn" data-lotto-scroll="up" aria-label="Scroll thumbnails up">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 15 12 9 6 15"/></svg>
                                </button>
                                <div id="zorafe-lotto-thumbs" class="zorafe-lotto-thumbs" aria-label="Product gallery thumbnails">
                                    <?php foreach ( $gallery_entries as $idx => $g_ent ) : ?>
                                        <button type="button" data-zorafe-gallery-thumb="<?php echo esc_url( $g_ent['full'] ); ?>" data-gallery-idx="<?php echo esc_attr( $idx ); ?>" class="zorafe-lotto-thumb <?php echo 0 === $idx ? 'is-active' : ''; ?>" aria-label="View product image <?php echo esc_attr( $idx + 1 ); ?>">
                                            <img src="<?php echo esc_url( $g_ent['thumb'] ); ?>" alt="" />
                                        </button>
                                    <?php endforeach; ?>
                                    <?php if ( ! empty( $video_url ) ) : ?>
                                        <button type="button" data-zorafe-gallery-video="<?php echo esc_url( $video_url ); ?>" class="zorafe-lotto-thumb zorafe-lotto-video-thumb" aria-label="Play product video">
                                            <span>&#9654; Video</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="zorafe-lotto-scroll-btn" data-lotto-scroll="down" aria-label="Scroll thumbnails down">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                            </div>
                        <?php endif; ?>

                        <div class="zorafe-lotto-main-stage">
                            <img id="zorafe-main-product-img" src="<?php echo esc_url( $gallery_entries[0]['full'] ); ?>" alt="<?php the_title_attribute(); ?>" class="zorafe-lotto-main-img" title="Click to zoom &amp; view gallery" />
                            <div id="zorafe-main-product-video" class="hidden w-full bg-black" style="aspect-ratio:16/9;"></div>

                            <?php if ( count( $gallery_entries ) > 1 ) : ?>
                                <button type="button" id="zorafe-pdp-prev" class="zorafe-lotto-arrow is-prev" aria-label="Previous image">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                                </button>
                                <button type="button" id="zorafe-pdp-next" class="zorafe-lotto-arrow is-next" aria-label="Next image">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Lotto-Style Fullscreen Gallery Lightbox -->
                    <div id="zorafe-pdp-lightbox" class="zorafe-lb" role="dialog" aria-modal="true" aria-label="Product image lightbox">
                        <div class="zorafe-lb-main">
                            <div class="zorafe-lb-progress-track" aria-hidden="true">
                                <div id="zorafe-lb-progress" class="zorafe-lb-progress-bar"></div>
                            </div>
                            <div class="zorafe-lb-topbar">
                                <span id="zorafe-lb-counter" class="zorafe-lb-counter">1 / <?php echo esc_html( count( $gallery_entries ) ); ?></span>
                                <div class="zorafe-lb-tools">
                                    <button type="button" id="zorafe-lb-zoom" class="zorafe-lb-tool-btn" aria-label="Toggle zoom" title="Zoom">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                                    </button>
                                    <button type="button" id="zorafe-lb-share" class="zorafe-lb-tool-btn" aria-label="Share product link" title="Share">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg>
                                    </button>
                                    <button type="button" id="zorafe-lb-play" class="zorafe-lb-tool-btn" aria-label="Play slideshow" title="Slideshow">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><polygon points="6,4 20,12 6,20"/></svg>
                                    </button>
                                    <button type="button" id="zorafe-lb-fs" class="zorafe-lb-tool-btn" aria-label="Toggle fullscreen" title="Fullscreen">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                                    </button>
                                    <button type="button" id="zorafe-lb-thumbs-toggle" class="zorafe-lb-tool-btn" aria-label="Toggle thumbnail grid" title="Thumbnails">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                                    </button>
                                    <button type="button" id="zorafe-lb-close" class="zorafe-lb-tool-btn" aria-label="Close lightbox" title="Close">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="zorafe-lb-stage">
                                <?php if ( count( $gallery_entries ) > 1 ) : ?>
                                    <button type="button" id="zorafe-lb-prev" class="zorafe-lb-nav is-prev" aria-label="Previous image">&larr;</button>
                                <?php endif; ?>
                                <div class="zorafe-lb-img-wrap">
                                    <img id="zorafe-lb-img" src="<?php echo esc_url( $gallery_entries[0]['full'] ); ?>" alt="<?php the_title_attribute(); ?>" />
                                </div>
                                <?php if ( count( $gallery_entries ) > 1 ) : ?>
                                    <button type="button" id="zorafe-lb-next" class="zorafe-lb-nav is-next" aria-label="Next image">&rarr;</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <aside id="zorafe-lb-sidebar" class="zorafe-lb-sidebar">
                            <div class="zorafe-lb-grid">
                                <?php foreach ( $gallery_entries as $idx => $g_ent ) : ?>
                                    <button type="button" data-lb-idx="<?php echo esc_attr( $idx ); ?>" class="zorafe-lb-thumb <?php echo 0 === $idx ? 'is-active' : ''; ?>" aria-label="Lightbox image <?php echo esc_attr( $idx + 1 ); ?>">
                                        <img src="<?php echo esc_url( $g_ent['thumb'] ); ?>" alt="" />
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </aside>
                    </div>
                </div>

                <!-- Right Column (5 cols): Splayd Product Details Stack -->
                <div class="lg:col-span-5 space-y-5">
                    <?php if ( $product->get_sku() ) : ?>
                        <div class="flex items-center justify-end text-xs">
                            <span class="font-mono text-[11px] text-neutral-500">SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
                        </div>
                    <?php endif; ?>

                    <div>
                        <h1 class="font-display text-2xl font-semibold tracking-tight text-black sm:text-3xl"><?php the_title(); ?></h1>
                        <a href="#reviews" id="zorafe-pdp-top-review-link" class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-neutral-600 hover:text-black">
                            <span class="text-black">★★★★★</span>
                            <span id="zorafe-pdp-top-avg" class="font-semibold text-black"><?php echo esc_html( $rating_avg ); ?></span>
                            <span id="zorafe-pdp-top-cnt" class="underline underline-offset-4">(<?php echo esc_html( $review_cnt ); ?> reviews)</span>
                        </a>
                        <div class="mt-2 flex items-baseline gap-2.5">
                            <span id="zorafe-pdp-price" class="text-xl font-medium text-neutral-800"><?php echo esc_html( $active_opt['price_fmt'] ); ?></span>
                            <span id="zorafe-pdp-regular-price" class="text-sm text-neutral-400 line-through <?php echo empty( $active_opt['regular_fmt'] ) ? 'hidden' : ''; ?>"><?php echo esc_html( $active_opt['regular_fmt'] ); ?></span>
                        </div>
                    </div>

                    <!-- Size Selector (Size-Wise Stock) + Size Guide -->
                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-[11px] font-semibold tracking-wider text-neutral-700 uppercase">
                                Shoe Size: <span id="zorafe-selected-size" class="font-bold text-black"><?php echo esc_html( $active_opt['label'] ); ?></span>
                            </p>
                            <button type="button" id="zorafe-size-guide-open" class="zorafe-sg-trigger">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z" />
                                    <path d="m14.5 12.5 2-2" />
                                    <path d="m11.5 9.5 2-2" />
                                    <path d="m8.5 6.5 2-2" />
                                    <path d="m17.5 15.5 2-2" />
                                </svg>
                                <span>Size Guide</span>
                            </button>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            <?php foreach ( $size_options as $s_idx => $opt ) :
                                $is_active  = ( $s_idx === $active_idx );
                                $disabled   = ! $opt['in_stock'];
                                $size_shape = ( strlen( (string) $opt['label'] ) <= 3 ) ? 'w-9' : 'px-3.5';
                                $btn_cls    = $disabled
                                    ? 'border-neutral-200 bg-neutral-100 text-neutral-400 line-through cursor-not-allowed opacity-60'
                                    : ( $is_active
                                        ? 'border-black bg-black text-white'
                                        : 'border-neutral-300 bg-white text-neutral-700 hover:border-black' );
                                ?>
                                <button
                                    type="button"
                                    <?php disabled( $disabled ); ?>
                                    data-zorafe-size-btn="<?php echo esc_attr( $opt['label'] ); ?>"
                                    data-raw-size="<?php echo esc_attr( $opt['raw_value'] ); ?>"
                                    data-attr-key="<?php echo esc_attr( $opt['attr_key'] ); ?>"
                                    data-variation-id="<?php echo esc_attr( $opt['variation_id'] ); ?>"
                                    data-stock="<?php echo esc_attr( $opt['stock_qty'] ); ?>"
                                    data-in-stock="<?php echo $opt['in_stock'] ? '1' : '0'; ?>"
                                    data-price="<?php echo esc_attr( $opt['price_fmt'] ); ?>"
                                    data-regular-price="<?php echo esc_attr( $opt['regular_fmt'] ); ?>"
                                    class="flex h-9 <?php echo esc_attr( $size_shape ); ?> items-center justify-center rounded-full border text-xs font-medium transition <?php echo esc_attr( $btn_cls ); ?>"
                                    title="<?php echo $disabled ? 'Out of stock' : esc_attr( $opt['stock_qty'] . ' left in stock' ); ?>"
                                >
                                    <?php echo esc_html( $opt['label'] ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Quantity + ADD TO CART + BUY IT NOW -->
                    <div class="space-y-2.5 pt-1">
                        <div class="flex items-stretch gap-3">
                            <div class="flex h-11 w-32 shrink-0 items-center justify-between border border-neutral-300 bg-white">
                                <button type="button" id="zorafe-pdp-qty-minus" class="flex h-full w-9 items-center justify-center text-neutral-700 hover:bg-neutral-100">-</button>
                                <span id="zorafe-pdp-qty-val" class="text-xs font-semibold">1</span>
                                <button type="button" id="zorafe-pdp-qty-plus" data-max="<?php echo esc_attr( max( 1, $stock_qty ) ); ?>" class="flex h-full w-9 items-center justify-center text-neutral-700 hover:bg-neutral-100">+</button>
                            </div>
                            <button
                                type="button"
                                id="zorafe-pdp-add-to-cart"
                                data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
                                data-variation-id="<?php echo esc_attr( $active_opt['variation_id'] ); ?>"
                                data-size="<?php echo esc_attr( $active_opt['raw_value'] ); ?>"
                                data-attr-key="<?php echo esc_attr( $active_opt['attr_key'] ); ?>"
                                <?php disabled( ! $in_stock ); ?>
                                class="flex h-11 flex-1 items-center justify-center bg-black text-xs font-semibold tracking-[0.18em] text-white uppercase transition hover:bg-neutral-800 disabled:bg-neutral-300"
                            >
                                <?php echo $in_stock ? 'ADD TO CART' : 'OUT OF STOCK'; ?>
                            </button>
                        </div>
                        <button
                            type="button"
                            id="zorafe-pdp-buy-now"
                            data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
                            data-variation-id="<?php echo esc_attr( $active_opt['variation_id'] ); ?>"
                            data-size="<?php echo esc_attr( $active_opt['raw_value'] ); ?>"
                            data-attr-key="<?php echo esc_attr( $active_opt['attr_key'] ); ?>"
                            <?php disabled( ! $in_stock ); ?>
                            class="flex h-11 w-full items-center justify-center bg-[#141414] text-xs font-semibold tracking-[0.18em] text-white uppercase transition hover:bg-neutral-800 disabled:bg-neutral-300"
                        >
                            BUY IT NOW
                        </button>
                        <?php $pdp_in_wish = function_exists( 'zorafe_get_wishlist_ids' ) && in_array( (int) $product->get_id(), zorafe_get_wishlist_ids(), true ); ?>
                        <button type="button" data-zorafe-wishlist-btn="<?php echo esc_attr( $product->get_id() ); ?>" data-zorafe-wishlist-pdp="1" class="zorafe-wish-pdp-btn <?php echo $pdp_in_wish ? 'is-wishlisted' : ''; ?>">
                            <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                            </svg>
                            <span data-wish-text><?php echo $pdp_in_wish ? 'SAVED IN WISHLIST' : 'ADD TO WISHLIST'; ?></span>
                        </button>
                    </div>

                    <!-- Urgency Stock Bar (Dynamic per Size) -->
                    <div class="space-y-2 pt-1">
                        <p id="zorafe-stock-text" class="text-[11px] font-semibold tracking-wider uppercase <?php echo ( ! $in_stock || $stock_qty <= 3 ) ? 'text-[#e60000]' : 'text-neutral-800'; ?>">
                            <?php
                            if ( ! $in_stock ) {
                                echo 'CURRENTLY OUT OF STOCK.';
                            } elseif ( $stock_qty <= 5 ) {
                                echo 'HURRY! ONLY ' . esc_html( $stock_qty ) . ' LEFT IN STOCK.';
                            } else {
                                echo 'IN STOCK — ' . esc_html( $stock_qty ) . ' AVAILABLE TO ORDER.';
                            }
                            ?>
                        </p>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-neutral-200">
                            <div id="zorafe-stock-bar" class="h-full rounded-full transition-all duration-300 <?php echo ( ! $in_stock || $stock_qty <= 3 ) ? 'bg-[#e60000]' : 'bg-black'; ?>" style="width: <?php echo esc_attr( $bar_pct ); ?>%"></div>
                        </div>
                        <p class="flex items-center gap-1.5 pt-1 text-xs text-neutral-600">
                            <span>👁</span>
                            <span><strong><?php echo esc_html( 14 + ( $product->get_id() % 23 ) ); ?> People</strong> viewing this right now</span>
                        </p>
                    </div>

                    <!-- Payment & Delivery Logos Strip (Matches Reference Screenshot) -->
                    <div class="zorafe-pdp-pay-strip">
                        <img
                            src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/pdp-payment-strip.png?ver=' . ZORAFE_VERSION ); ?>"
                            alt="VISA, Mastercard, SSLCommerz, Cash on Delivery, Fast Delivery, bKash, Nagad, Taptap Send"
                            class="zorafe-pdp-pay-img"
                        />
                    </div>

                    <!-- Accordions (Collapsed '+' Square Right Button Matching Screenshot) -->
                    <div class="zorafe-pdp-accordions">
                        <div class="zorafe-pdp-acc-item">
                            <button type="button" data-zorafe-accordion="desc" aria-expanded="false" class="zorafe-pdp-acc-btn">
                                <span class="zorafe-pdp-acc-title">Description</span>
                                <span class="zorafe-pdp-acc-icon" data-acc-icon>+</span>
                            </button>
                            <div id="zorafe-acc-desc" class="zorafe-pdp-acc-body hidden">
                                <?php the_content(); ?>
                            </div>
                        </div>
                        <div class="zorafe-pdp-acc-item">
                            <button type="button" data-zorafe-accordion="info" aria-expanded="false" class="zorafe-pdp-acc-btn">
                                <span class="zorafe-pdp-acc-title">Additional Information</span>
                                <span class="zorafe-pdp-acc-icon" data-acc-icon>+</span>
                            </button>
                            <div id="zorafe-acc-info" class="zorafe-pdp-acc-body hidden">
                                <?php
                                $pdp_brand = get_post_meta( $product->get_id(), '_zorafe_brand', true ) ?: $product->get_attribute( 'Brand' );
                                $pdp_color = get_post_meta( $product->get_id(), '_zorafe_color', true ) ?: $product->get_attribute( 'Color' );
                                ?>
                                <?php if ( $pdp_brand ) : ?>
                                    <p><strong>Brand:</strong> <?php echo esc_html( $pdp_brand ); ?></p>
                                <?php endif; ?>
                                <?php if ( $pdp_color ) : ?>
                                    <p><strong>Color:</strong> <?php echo esc_html( $pdp_color ); ?></p>
                                <?php endif; ?>
                                <p><strong>Inside Dhaka:</strong> Tk 70.00 (24&ndash;48 hours)</p>
                                <p><strong>Outside Dhaka:</strong> Tk 130.00 (2&ndash;4 business days)</p>
                                <p><strong>Exchange:</strong> 7-day easy size exchange.</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3-Column Trust Row (Matches Reference Screenshot) -->
                    <div class="zorafe-pdp-trust-row">
                        <div class="zorafe-pdp-trust-item">
                            <svg class="zorafe-pdp-trust-svg" viewBox="0 0 48 36" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="6" width="26" height="19" rx="1.5" />
                                <path d="M29 12h9l6 6v7h-15V12z" />
                                <circle cx="13" cy="28" r="3.5" fill="#ffffff" />
                                <circle cx="37" cy="28" r="3.5" fill="#ffffff" />
                                <text x="16" y="18" text-anchor="middle" fill="currentColor" stroke="none" font-size="7.5" font-weight="800" font-family="sans-serif">FREE</text>
                            </svg>
                            <span>Shipping Worldwide</span>
                        </div>
                        <div class="zorafe-pdp-trust-item">
                            <svg class="zorafe-pdp-trust-svg" viewBox="0 0 48 36" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="20 5 13 11 20 17" />
                                <path d="M14 11h14a8.5 8.5 0 0 1 0 17h-3" />
                                <line x1="20" y1="28" x2="20.01" y2="28" stroke-width="2.4" />
                                <line x1="15" y1="28" x2="15.01" y2="28" stroke-width="2.4" />
                                <line x1="10" y1="28" x2="10.01" y2="28" stroke-width="2.4" />
                            </svg>
                            <span>Easy Returns</span>
                        </div>
                        <div class="zorafe-pdp-trust-item">
                            <svg class="zorafe-pdp-trust-svg" viewBox="0 0 48 36" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="6" width="30" height="20" rx="2.5" />
                                <line x1="4" y1="12" x2="34" y2="12" />
                                <line x1="8" y1="18" x2="16" y2="18" />
                                <path d="M36 15l7 2.5v5.5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9v-5.5L36 15z" fill="#ffffff" />
                                <path d="M36 15l7 2.5v5.5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9v-5.5L36 15z" />
                            </svg>
                            <span>Secure Checkout</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Splayd-Style Customer Reviews (1 Review per User + Edit & Delete + Rating -> Text Box) -->
            <?php
            $approved_reviews = get_comments( array(
                'post_id' => $product->get_id(),
                'status'  => 'approve',
                'orderby' => 'comment_date_gmt',
                'order'   => 'DESC',
            ) );
            $cur_uid       = get_current_user_id();
            $guest_tok     = ( 0 === $cur_uid && function_exists( 'zorafe_get_review_guest_token' ) ) ? zorafe_get_review_guest_token( false ) : '';
            $star_counts   = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
            $parsed_revs   = array();
            $rating_sum    = 0;
            $rating_num    = 0;
            $my_review     = null;

            foreach ( $approved_reviews as $cm ) {
                $r_val = (int) get_comment_meta( $cm->comment_ID, 'rating', true );
                if ( $r_val < 1 || $r_val > 5 ) {
                    $r_val = 5;
                }
                $star_counts[ $r_val ]++;
                $rating_sum += $r_val;
                $rating_num++;

                $is_mine = false;
                if ( $cur_uid > 0 && (int) $cm->user_id === $cur_uid ) {
                    $is_mine = true;
                } elseif ( 0 === $cur_uid && 0 === (int) $cm->user_id && '' !== $guest_tok ) {
                    $saved_tok = (string) get_comment_meta( $cm->comment_ID, '_zorafe_review_token', true );
                    if ( '' !== $saved_tok && hash_equals( $guest_tok, $saved_tok ) ) {
                        $is_mine = true;
                    }
                }

                $entry = array(
                    'id'       => (int) $cm->comment_ID,
                    'author'   => $cm->comment_author,
                    'rating'   => $r_val,
                    'comment'  => $cm->comment_content,
                    'date'     => mysql2date( 'M j, Y', $cm->comment_date ),
                    'verified' => (bool) get_comment_meta( $cm->comment_ID, 'verified', true ),
                    'is_mine'  => $is_mine,
                );
                if ( $is_mine && null === $my_review ) {
                    $my_review = $entry;
                }
                $parsed_revs[] = $entry;
            }
            $total_rev_display = count( $parsed_revs );
            $avg_rev_display   = $rating_num > 0 ? number_format( $rating_sum / $rating_num, 1 ) : '5.0';
            ?>
            <section id="reviews" class="zorafe-rev-sec">
                <div class="text-center mb-8">
                    <h2 class="text-xl font-bold tracking-wide text-black uppercase sm:text-2xl">CUSTOMER REVIEWS</h2>
                    <div class="mx-auto my-2.5 h-[2px] w-10 bg-black"></div>
                </div>

                <div class="zorafe-rev-layout">
                    <!-- Left Summary & Review Action Button -->
                    <div class="zorafe-rev-summary">
                        <div class="zorafe-rev-summary-top">
                            <span id="zorafe-rev-avg" class="font-display zorafe-rev-avg-num"><?php echo esc_html( $avg_rev_display ); ?></span>
                            <div>
                                <div class="zorafe-rev-stars-row" aria-label="Average rating">
                                    <span>&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                                </div>
                                <p id="zorafe-rev-summary-count" class="zorafe-rev-subcount">
                                    Based on <?php echo esc_html( $total_rev_display ); ?> <?php echo 1 === $total_rev_display ? 'review' : 'reviews'; ?>
                                </p>
                            </div>
                        </div>

                        <div class="zorafe-rev-bars">
                            <?php foreach ( array( 5, 4, 3, 2, 1 ) as $st ) :
                                $cnt = $star_counts[ $st ];
                                $pct = $total_rev_display > 0 ? round( ( $cnt / $total_rev_display ) * 100 ) : 0;
                                ?>
                                <div class="zorafe-rev-bar-row">
                                    <span class="zorafe-rev-bar-lbl"><?php echo esc_html( $st ); ?>&#9733;</span>
                                    <div class="zorafe-rev-bar-track">
                                        <div class="zorafe-rev-bar-fill" data-star-bar="<?php echo esc_attr( $st ); ?>" style="width:<?php echo esc_attr( $pct ); ?>%;"></div>
                                    </div>
                                    <span class="zorafe-rev-bar-cnt" data-star-count="<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $cnt ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button type="button" id="zorafe-write-review-btn" class="zorafe-rev-cta-btn">
                            <?php echo $my_review ? 'Edit Your Review' : 'Write a Review'; ?>
                        </button>
                    </div>

                    <!-- Right Progressive Review Form + Reviews List -->
                    <div class="zorafe-rev-main">
                        <div id="zorafe-rev-notice" class="zorafe-rev-notice" style="display:none;"></div>

                        <!-- Collapsible 2-Step Review Form (Add OR Edit Own Review) -->
                        <div id="zorafe-review-box" class="zorafe-rev-form-box" style="display:none;">
                            <div class="zorafe-rev-form-head">
                                <h3 id="zorafe-rev-form-heading">Share Your Experience</h3>
                                <button type="button" id="zorafe-rev-close-btn" class="zorafe-rev-close-x" aria-label="Close review form">&times;</button>
                            </div>

                            <!-- Step 1: Select Rating First -->
                            <div id="zorafe-rev-step-rating" class="zorafe-rev-step-rating">
                                <label class="zorafe-rev-field-lbl">1. Select Your Rating *</label>
                                <div class="zorafe-rev-star-picker" role="radiogroup" aria-label="Rate this product">
                                    <?php for ( $s = 1; $s <= 5; $s++ ) : ?>
                                        <button
                                            type="button"
                                            class="zorafe-rev-star-btn"
                                            data-star="<?php echo esc_attr( $s ); ?>"
                                            aria-label="Rate <?php echo esc_attr( $s ); ?> star<?php echo $s > 1 ? 's' : ''; ?>"
                                        >&#9733;</button>
                                    <?php endfor; ?>
                                    <span id="zorafe-rev-rating-label" class="zorafe-rev-rating-label">Tap a star to write your review</span>
                                </div>
                            </div>

                            <!-- Step 2: Review Comment Box ONLY (Revealed ONLY after clicking a star rating) -->
                            <form id="zorafe-rev-step-form" class="zorafe-rev-step-form" style="display:none;">
                                <input type="hidden" id="zorafe-rev-rating-val" value="0" />
                                <input type="hidden" id="zorafe-rev-edit-id" value="0" />

                                <div>
                                    <label class="zorafe-rev-field-lbl" for="zorafe-rev-comment">Your Review *</label>
                                    <textarea
                                        id="zorafe-rev-comment"
                                        required
                                        rows="4"
                                        placeholder="Write your review here..."
                                        class="zorafe-rev-textarea"
                                    ></textarea>
                                </div>

                                <div id="zorafe-rev-err" class="zorafe-rev-err" style="display:none;"></div>

                                <div class="zorafe-rev-actions">
                                    <button type="submit" id="zorafe-rev-submit" class="zorafe-rev-submit-btn">Submit Review</button>
                                    <button type="button" id="zorafe-rev-cancel" class="zorafe-rev-cancel-btn">Cancel</button>
                                </div>
                            </form>
                        </div>

                        <!-- Approved Reviews Feed -->
                        <div id="zorafe-reviews-list" class="zorafe-rev-list">
                            <?php if ( empty( $parsed_revs ) ) : ?>
                                <div id="zorafe-rev-empty" class="zorafe-rev-empty">
                                    No customer reviews yet. Click <strong>Write a Review</strong> to share your feedback!
                                </div>
                            <?php else : ?>
                                <?php foreach ( $parsed_revs as $rv ) : ?>
                                    <article class="zorafe-rev-card" data-review-id="<?php echo esc_attr( $rv['id'] ); ?>">
                                        <div class="zorafe-rev-card-top">
                                            <div class="zorafe-rev-card-meta">
                                                <span class="zorafe-rev-card-stars" aria-label="<?php echo esc_attr( $rv['rating'] ); ?> out of 5 stars">
                                                    <?php echo esc_html( str_repeat( '★', $rv['rating'] ) . str_repeat( '☆', 5 - $rv['rating'] ) ); ?>
                                                </span>
                                                <?php if ( $rv['verified'] ) : ?>
                                                    <span class="zorafe-rev-verified">Verified Buyer</span>
                                                <?php endif; ?>
                                                <?php if ( $rv['is_mine'] ) : ?>
                                                    <span class="zorafe-rev-mine-badge">Your Review</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="zorafe-rev-card-right">
                                                <span class="zorafe-rev-card-date"><?php echo esc_html( $rv['date'] ); ?></span>
                                                <?php if ( $rv['is_mine'] ) : ?>
                                                    <button type="button" class="zorafe-rev-owner-btn" data-rev-edit="<?php echo esc_attr( $rv['id'] ); ?>">Edit</button>
                                                    <button type="button" class="zorafe-rev-owner-btn is-danger" data-rev-delete="<?php echo esc_attr( $rv['id'] ); ?>">Delete</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <p class="zorafe-rev-card-text"><?php echo esc_html( $rv['comment'] ); ?></p>
                                        <p class="zorafe-rev-card-author">&mdash; <?php echo esc_html( $rv['author'] ); ?></p>
                                        <?php if ( $rv['is_mine'] ) : ?>
                                            <div class="zorafe-rev-del-confirm" data-rev-confirm="<?php echo esc_attr( $rv['id'] ); ?>" style="display:none;">
                                                <span>Delete this review?</span>
                                                <button type="button" class="zorafe-rev-owner-btn is-danger" data-rev-confirm-yes="<?php echo esc_attr( $rv['id'] ); ?>">Confirm Delete</button>
                                                <button type="button" class="zorafe-rev-owner-btn" data-rev-confirm-no="<?php echo esc_attr( $rv['id'] ); ?>">Cancel</button>
                                            </div>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <script>
            (function () {
                var AJAX_URL = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
                var REV_NONCE = <?php echo wp_json_encode( wp_create_nonce( 'zorafe_review_nonce' ) ); ?>;
                var PROD_ID = <?php echo (int) $product->get_id(); ?>;
                var myReview = <?php echo $my_review ? wp_json_encode( array(
                    'id'      => (int) $my_review['id'],
                    'rating'  => (int) $my_review['rating'],
                    'comment' => (string) $my_review['comment'],
                ) ) : 'null'; ?>;

                var writeBtn = document.getElementById('zorafe-write-review-btn');
                var closeBtn = document.getElementById('zorafe-rev-close-btn');
                var cancelBtn = document.getElementById('zorafe-rev-cancel');
                var box = document.getElementById('zorafe-review-box');
                var formHeading = document.getElementById('zorafe-rev-form-heading');
                var stepForm = document.getElementById('zorafe-rev-step-form');
                var starBtns = Array.prototype.slice.call(document.querySelectorAll('.zorafe-rev-star-btn'));
                var ratingValInp = document.getElementById('zorafe-rev-rating-val');
                var editIdInp = document.getElementById('zorafe-rev-edit-id');
                var ratingLabel = document.getElementById('zorafe-rev-rating-label');
                var commentInp = document.getElementById('zorafe-rev-comment');
                var submitBtn = document.getElementById('zorafe-rev-submit');
                var errEl = document.getElementById('zorafe-rev-err');
                var noticeEl = document.getElementById('zorafe-rev-notice');
                var listEl = document.getElementById('zorafe-reviews-list');

                var RATING_LABELS = {
                    1: '1 / 5 — Poor',
                    2: '2 / 5 — Fair',
                    3: '3 / 5 — Good',
                    4: '4 / 5 — Very Good',
                    5: '5 / 5 — Excellent'
                };
                var selectedRating = 0;

                function paintStars(count) {
                    starBtns.forEach(function (btn) {
                        var s = parseInt(btn.getAttribute('data-star') || '0', 10);
                        btn.classList.toggle('is-filled', s <= count);
                    });
                }

                function refreshWriteBtnLabel(isOpen) {
                    if (!writeBtn) return;
                    if (isOpen) {
                        writeBtn.textContent = 'Cancel Review';
                    } else {
                        writeBtn.textContent = myReview ? 'Edit Your Review' : 'Write a Review';
                    }
                }

                function openCreateBox() {
                    if (!box) return;
                    selectedRating = 0;
                    if (editIdInp) editIdInp.value = '0';
                    if (ratingValInp) ratingValInp.value = '0';
                    if (formHeading) formHeading.textContent = 'Share Your Experience';
                    if (submitBtn) submitBtn.textContent = 'Submit Review';
                    if (commentInp) commentInp.value = '';
                    if (stepForm) stepForm.style.display = 'none';
                    if (ratingLabel) ratingLabel.textContent = 'Tap a star to write your review';
                    if (errEl) errEl.style.display = 'none';
                    if (noticeEl) noticeEl.style.display = 'none';
                    paintStars(0);
                    box.style.display = 'block';
                    refreshWriteBtnLabel(true);
                }

                function openEditBox() {
                    if (!box || !myReview) return;
                    selectedRating = Math.max(1, Math.min(5, parseInt(myReview.rating || '5', 10)));
                    if (editIdInp) editIdInp.value = String(myReview.id);
                    if (ratingValInp) ratingValInp.value = String(selectedRating);
                    if (formHeading) formHeading.textContent = 'Edit Your Review';
                    if (submitBtn) submitBtn.textContent = 'Update Review';
                    if (commentInp) commentInp.value = myReview.comment || '';
                    if (ratingLabel) ratingLabel.textContent = RATING_LABELS[selectedRating] || (selectedRating + ' / 5');
                    if (errEl) errEl.style.display = 'none';
                    if (noticeEl) noticeEl.style.display = 'none';
                    paintStars(selectedRating);
                    if (stepForm) stepForm.style.display = 'flex';
                    box.style.display = 'block';
                    refreshWriteBtnLabel(true);
                    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    if (commentInp) commentInp.focus();
                }

                function closeBox() {
                    if (!box) return;
                    box.style.display = 'none';
                    selectedRating = 0;
                    if (editIdInp) editIdInp.value = '0';
                    if (ratingValInp) ratingValInp.value = '0';
                    if (stepForm) stepForm.style.display = 'none';
                    if (ratingLabel) ratingLabel.textContent = 'Tap a star to write your review';
                    if (errEl) errEl.style.display = 'none';
                    paintStars(0);
                    refreshWriteBtnLabel(false);
                }

                if (writeBtn) {
                    writeBtn.addEventListener('click', function () {
                        if (box && box.style.display !== 'none') {
                            closeBox();
                        } else if (myReview) {
                            openEditBox();
                        } else {
                            openCreateBox();
                        }
                    });
                }
                if (closeBtn) closeBtn.addEventListener('click', closeBox);
                if (cancelBtn) cancelBtn.addEventListener('click', closeBox);

                starBtns.forEach(function (btn) {
                    var s = parseInt(btn.getAttribute('data-star') || '0', 10);
                    btn.addEventListener('mouseenter', function () { paintStars(s); });
                    btn.addEventListener('mouseleave', function () { paintStars(selectedRating); });
                    btn.addEventListener('click', function () {
                        selectedRating = s;
                        if (ratingValInp) ratingValInp.value = String(s);
                        paintStars(s);
                        if (ratingLabel) ratingLabel.textContent = RATING_LABELS[s] || (s + ' / 5');
                        if (stepForm) {
                            stepForm.style.display = 'flex';
                            if (commentInp) commentInp.focus();
                        }
                    });
                });

                function updateStatsUI(stats) {
                    if (!stats) return;
                    var sumAvg = document.getElementById('zorafe-rev-avg');
                    var sumCnt = document.getElementById('zorafe-rev-summary-count');
                    var topAvg = document.getElementById('zorafe-pdp-top-avg');
                    var topCnt = document.getElementById('zorafe-pdp-top-cnt');
                    var rCnt = parseInt(stats.review_count || '0', 10);
                    var cntText = rCnt === 1 ? '1 review' : (rCnt + ' reviews');

                    if (sumAvg && stats.avg_rating) sumAvg.textContent = stats.avg_rating;
                    if (sumCnt) sumCnt.textContent = 'Based on ' + cntText;
                    if (topAvg && stats.avg_rating) topAvg.textContent = stats.avg_rating;
                    if (topCnt) topCnt.textContent = '(' + cntText + ')';

                    if (stats.star_counts) {
                        [5, 4, 3, 2, 1].forEach(function (st) {
                            var sc = parseInt(stats.star_counts[st] || stats.star_counts[String(st)] || '0', 10);
                            var pct = rCnt > 0 ? Math.round((sc / rCnt) * 100) : 0;
                            var bar = document.querySelector('[data-star-bar="' + st + '"]');
                            var cntEl = document.querySelector('[data-star-count="' + st + '"]');
                            if (bar) bar.style.width = pct + '%';
                            if (cntEl) cntEl.textContent = String(sc);
                        });
                    }
                }

                function starsText(rating) {
                    var r = Math.max(1, Math.min(5, parseInt(rating || '5', 10)));
                    return '★★★★★'.slice(0, r) + '☆☆☆☆☆'.slice(0, 5 - r);
                }

                function buildReviewCard(rv) {
                    var art = document.createElement('article');
                    art.className = 'zorafe-rev-card';
                    art.setAttribute('data-review-id', String(rv.id));

                    var top = document.createElement('div');
                    top.className = 'zorafe-rev-card-top';

                    var meta = document.createElement('div');
                    meta.className = 'zorafe-rev-card-meta';

                    var starsSpan = document.createElement('span');
                    starsSpan.className = 'zorafe-rev-card-stars';
                    starsSpan.textContent = starsText(rv.rating);
                    meta.appendChild(starsSpan);

                    if (rv.verified) {
                        var ver = document.createElement('span');
                        ver.className = 'zorafe-rev-verified';
                        ver.textContent = 'Verified Buyer';
                        meta.appendChild(ver);
                    }
                    if (rv.is_mine) {
                        var mine = document.createElement('span');
                        mine.className = 'zorafe-rev-mine-badge';
                        mine.textContent = 'Your Review';
                        meta.appendChild(mine);
                    }

                    var rightWrap = document.createElement('div');
                    rightWrap.className = 'zorafe-rev-card-right';

                    var dateSpan = document.createElement('span');
                    dateSpan.className = 'zorafe-rev-card-date';
                    dateSpan.textContent = rv.date || 'Just now';
                    rightWrap.appendChild(dateSpan);

                    if (rv.is_mine) {
                        var eBtn = document.createElement('button');
                        eBtn.type = 'button';
                        eBtn.className = 'zorafe-rev-owner-btn';
                        eBtn.setAttribute('data-rev-edit', String(rv.id));
                        eBtn.textContent = 'Edit';
                        rightWrap.appendChild(eBtn);

                        var dBtn = document.createElement('button');
                        dBtn.type = 'button';
                        dBtn.className = 'zorafe-rev-owner-btn is-danger';
                        dBtn.setAttribute('data-rev-delete', String(rv.id));
                        dBtn.textContent = 'Delete';
                        rightWrap.appendChild(dBtn);
                    }

                    top.appendChild(meta);
                    top.appendChild(rightWrap);
                    art.appendChild(top);

                    var txt = document.createElement('p');
                    txt.className = 'zorafe-rev-card-text';
                    txt.textContent = rv.comment || '';
                    art.appendChild(txt);

                    var auth = document.createElement('p');
                    auth.className = 'zorafe-rev-card-author';
                    auth.textContent = '— ' + (rv.author || 'Customer');
                    art.appendChild(auth);

                    if (rv.is_mine) {
                        var conf = document.createElement('div');
                        conf.className = 'zorafe-rev-del-confirm';
                        conf.setAttribute('data-rev-confirm', String(rv.id));
                        conf.style.display = 'none';
                        conf.innerHTML = '<span>Delete this review?</span>' +
                            '<button type="button" class="zorafe-rev-owner-btn is-danger" data-rev-confirm-yes="' + rv.id + '">Confirm Delete</button>' +
                            '<button type="button" class="zorafe-rev-owner-btn" data-rev-confirm-no="' + rv.id + '">Cancel</button>';
                        art.appendChild(conf);
                    }

                    return art;
                }

                if (listEl) {
                    listEl.addEventListener('click', async function (e) {
                        var target = e.target;
                        if (!target || !target.getAttribute) return;

                        if (target.hasAttribute('data-rev-edit')) {
                            openEditBox();
                            return;
                        }
                        if (target.hasAttribute('data-rev-delete')) {
                            var rid = target.getAttribute('data-rev-delete');
                            var cBox = listEl.querySelector('[data-rev-confirm="' + rid + '"]');
                            if (cBox) cBox.style.display = 'flex';
                            return;
                        }
                        if (target.hasAttribute('data-rev-confirm-no')) {
                            var nid = target.getAttribute('data-rev-confirm-no');
                            var nBox = listEl.querySelector('[data-rev-confirm="' + nid + '"]');
                            if (nBox) nBox.style.display = 'none';
                            return;
                        }
                        if (target.hasAttribute('data-rev-confirm-yes')) {
                            var delId = target.getAttribute('data-rev-confirm-yes');
                            target.disabled = true;
                            target.textContent = 'Deleting...';

                            var fd = new FormData();
                            fd.set('action', 'zorafe_delete_product_review');
                            fd.set('nonce', REV_NONCE);
                            fd.set('review_id', String(delId));

                            try {
                                var res = await fetch(AJAX_URL, { method: 'POST', body: fd });
                                var json = await res.json();
                                if (json && json.success) {
                                    var card = listEl.querySelector('.zorafe-rev-card[data-review-id="' + delId + '"]');
                                    if (card) card.remove();
                                    myReview = null;
                                    closeBox();
                                    updateStatsUI(json.data ? json.data.stats : null);

                                    if (!listEl.querySelector('.zorafe-rev-card')) {
                                        var emp = document.createElement('div');
                                        emp.id = 'zorafe-rev-empty';
                                        emp.className = 'zorafe-rev-empty';
                                        emp.innerHTML = 'No customer reviews yet. Click <strong>Write a Review</strong> to share your feedback!';
                                        listEl.appendChild(emp);
                                    }
                                    if (noticeEl) {
                                        noticeEl.textContent = (json.data && json.data.message) ? json.data.message : 'Your review has been deleted.';
                                        noticeEl.style.display = 'block';
                                    }
                                } else {
                                    target.disabled = false;
                                    target.textContent = 'Confirm Delete';
                                }
                            } catch (err) {
                                target.disabled = false;
                                target.textContent = 'Confirm Delete';
                            }
                        }
                    });
                }

                if (stepForm) {
                    stepForm.addEventListener('submit', async function (e) {
                        e.preventDefault();
                        if (errEl) {
                            errEl.style.display = 'none';
                            errEl.textContent = '';
                        }
                        if (selectedRating < 1) {
                            if (errEl) {
                                errEl.textContent = 'Please select a star rating first.';
                                errEl.style.display = 'block';
                            }
                            return;
                        }

                        var editId = parseInt(editIdInp ? editIdInp.value : '0', 10) || 0;
                        var isEdit = editId > 0;
                        var origTxt = submitBtn ? submitBtn.textContent : (isEdit ? 'Update Review' : 'Submit Review');
                        if (submitBtn) {
                            submitBtn.disabled = true;
                            submitBtn.textContent = isEdit ? 'Updating...' : 'Submitting...';
                        }

                        var fd = new FormData();
                        fd.set('action', isEdit ? 'zorafe_edit_product_review' : 'zorafe_submit_product_review');
                        fd.set('nonce', REV_NONCE);
                        if (isEdit) {
                            fd.set('review_id', String(editId));
                        } else {
                            fd.set('product_id', String(PROD_ID));
                        }
                        fd.set('rating', String(selectedRating));
                        fd.set('comment', commentInp ? commentInp.value.trim() : '');

                        try {
                            var res = await fetch(AJAX_URL, { method: 'POST', body: fd });
                            var json = await res.json();
                            if (json && json.success && json.data && json.data.review) {
                                var rv = json.data.review;
                                myReview = {
                                    id: parseInt(rv.id, 10),
                                    rating: parseInt(rv.rating, 10),
                                    comment: rv.comment || ''
                                };

                                if (isEdit && listEl) {
                                    var existingCard = listEl.querySelector('.zorafe-rev-card[data-review-id="' + rv.id + '"]');
                                    if (existingCard) {
                                        var stEl = existingCard.querySelector('.zorafe-rev-card-stars');
                                        var txEl = existingCard.querySelector('.zorafe-rev-card-text');
                                        if (stEl) stEl.textContent = starsText(rv.rating);
                                        if (txEl) txEl.textContent = rv.comment || '';
                                    }
                                } else if (listEl) {
                                    var emptyEl = document.getElementById('zorafe-rev-empty');
                                    if (emptyEl) emptyEl.remove();
                                    listEl.insertBefore(buildReviewCard(rv), listEl.firstChild);
                                }

                                updateStatsUI(json.data.stats);
                                closeBox();
                                if (noticeEl) {
                                    noticeEl.textContent = json.data.message || (isEdit ? 'Your review has been updated!' : 'Thank you! Your review has been published.');
                                    noticeEl.style.display = 'block';
                                }
                            } else if (errEl) {
                                errEl.textContent = (json && json.data && json.data.message) ? json.data.message : 'Could not save review.';
                                errEl.style.display = 'block';
                            }
                        } catch (err) {
                            if (errEl) {
                                errEl.textContent = 'Network error. Please try again.';
                                errEl.style.display = 'block';
                            }
                        }

                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = origTxt;
                        }
                    });
                }
            })();
            </script>

            <!-- Related Products -->
            <?php if ( ! empty( $related_ids ) ) : ?>
                <section class="mt-16 border-t border-neutral-200 pt-12">
                    <div class="text-center">
                        <h2 class="text-xl font-bold tracking-wide text-black uppercase sm:text-2xl">RELATED PRODUCTS</h2>
                        <div class="mx-auto my-2.5 h-[2px] w-10 bg-black"></div>
                    </div>
                    <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4">
                        <?php
                        foreach ( $related_ids as $rid ) {
                            $rp = wc_get_product( $rid );
                            if ( $rp ) {
                                set_query_var( 'zorafe_product', $rp );
                                get_template_part( 'woocommerce/content-product' );
                            }
                        }
                        ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sneaker Size Guide Popup Modal -->
    <div id="zorafe-size-guide-modal" class="zorafe-sg-modal" aria-hidden="true">
        <div id="zorafe-sg-backdrop" class="zorafe-sg-backdrop"></div>
        <div class="zorafe-sg-dialog" role="dialog" aria-modal="true" aria-label="Sneaker Size Guide">
            <div class="zorafe-sg-head">
                <h3>Sneaker Size Guide</h3>
                <button type="button" id="zorafe-sg-close" class="zorafe-sg-close" aria-label="Close size guide">&times;</button>
            </div>
            <p class="zorafe-sg-note">If you have wide feet or fall between two sizes, we recommend selecting one EU size up.</p>
            <div class="zorafe-sg-table-wrap">
                <table class="zorafe-sg-table">
                    <thead>
                        <tr>
                            <th>EU</th>
                            <th>UK</th>
                            <th>US Men&apos;s</th>
                            <th>US Women&apos;s</th>
                            <th>Foot Length</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>36</td><td>3.5</td><td>4.5</td><td>6.0</td><td>23.0 cm</td></tr>
                        <tr><td>37</td><td>4.0</td><td>5.0</td><td>6.5</td><td>23.5 cm</td></tr>
                        <tr><td>38</td><td>5.0</td><td>5.5</td><td>7.0</td><td>24.0 cm</td></tr>
                        <tr><td>39</td><td>5.5</td><td>6.5</td><td>8.0</td><td>24.5 cm</td></tr>
                        <tr><td>40</td><td>6.0</td><td>7.0</td><td>8.5</td><td>25.0 cm</td></tr>
                        <tr><td>41</td><td>7.0</td><td>8.0</td><td>9.5</td><td>26.0 cm</td></tr>
                        <tr><td>42</td><td>7.5</td><td>8.5</td><td>10.0</td><td>26.5 cm</td></tr>
                        <tr><td>43</td><td>8.5</td><td>9.5</td><td>11.0</td><td>27.5 cm</td></tr>
                        <tr><td>44</td><td>9.0</td><td>10.0</td><td>11.5</td><td>28.0 cm</td></tr>
                        <tr><td>45</td><td>10.0</td><td>11.0</td><td>12.5</td><td>29.0 cm</td></tr>
                        <tr><td>46</td><td>11.0</td><td>12.0</td><td>13.5</td><td>30.0 cm</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var openBtn = document.getElementById('zorafe-size-guide-open');
        var modal = document.getElementById('zorafe-size-guide-modal');
        var closeBtn = document.getElementById('zorafe-sg-close');
        var backdrop = document.getElementById('zorafe-sg-backdrop');
        if (!openBtn || !modal) return;

        function setOpen(show) {
            modal.classList.toggle('is-open', show);
            modal.setAttribute('aria-hidden', show ? 'false' : 'true');
            document.body.style.overflow = show ? 'hidden' : '';
        }

        openBtn.addEventListener('click', function () { setOpen(true); });
        if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
        if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                setOpen(false);
            }
        });
    })();
    </script>
<?php
endwhile;
get_footer();
