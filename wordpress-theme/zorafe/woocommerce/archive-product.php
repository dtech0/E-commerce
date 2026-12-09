<?php
defined( 'ABSPATH' ) || exit;
get_header();

$plp_items  = array();
$brand_map  = array();
$size_map   = array();
$color_map  = array();
$max_found  = 0;

if ( woocommerce_product_loop() ) {
    while ( have_posts() ) {
        the_post();
        global $product;
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            continue;
        }
        $meta = function_exists( 'zorafe_get_product_filter_meta' )
            ? zorafe_get_product_filter_meta( $product )
            : array(
                'id'     => (int) $product->get_id(),
                'price'  => (float) $product->get_price(),
                'brand'  => 'Zorafe',
                'sizes'  => array( 'One Size' ),
                'colors' => array( 'Monochrome' ),
                'sales'  => (int) $product->get_total_sales(),
                'date'   => (int) get_post_time( 'U', true, $product->get_id() ),
            );

        if ( '' !== $meta['brand'] ) {
            $brand_map[ $meta['brand'] ] = true;
        }
        foreach ( $meta['sizes'] as $sz ) {
            if ( '' !== $sz ) {
                $size_map[ $sz ] = true;
            }
        }
        foreach ( $meta['colors'] as $cl ) {
            if ( '' !== $cl ) {
                $color_map[ $cl ] = true;
            }
        }
        if ( $meta['price'] > $max_found ) {
            $max_found = $meta['price'];
        }

        ob_start();
        set_query_var( 'zorafe_product', $product );
        get_template_part( 'woocommerce/content-product' );
        $card_html = ob_get_clean();

        $plp_items[] = array(
            'meta' => $meta,
            'html' => $card_html,
        );
    }
}

$all_brands = array_keys( $brand_map );
sort( $all_brands, SORT_NATURAL | SORT_FLAG_CASE );

$all_sizes = array_keys( $size_map );
usort( $all_sizes, function( $a, $b ) {
    $a_num = is_numeric( $a );
    $b_num = is_numeric( $b );
    if ( $a_num && $b_num ) {
        return (float) $a <=> (float) $b;
    }
    if ( $a_num && ! $b_num ) {
        return -1;
    }
    if ( ! $a_num && $b_num ) {
        return 1;
    }
    return strnatcasecmp( $a, $b );
} );

$all_colors = array_keys( $color_map );
sort( $all_colors, SORT_NATURAL | SORT_FLAG_CASE );

$catalog_max_price = max( 5000, (int) ( ceil( max( $max_found, 1 ) / 500 ) * 500 ) );
$raw_orderby       = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'date';
$initial_sort      = 'newest';
if ( 'popularity' === $raw_orderby ) {
    $initial_sort = 'best-selling';
} elseif ( 'price' === $raw_orderby ) {
    $initial_sort = 'price-asc';
} elseif ( 'price-desc' === $raw_orderby ) {
    $initial_sort = 'price-desc';
}

$total_products = count( $plp_items );
$initial_show   = min( 8, $total_products );

$render_filter_panel = function( $scope ) use ( $all_brands, $all_sizes, $all_colors, $catalog_max_price ) {
    ?>
    <div class="zorafe-plp-panel" data-plp-panel="<?php echo esc_attr( $scope ); ?>">
        <div class="zorafe-plp-panel-head">
            <h2 class="zorafe-plp-panel-title">Filters</h2>
            <button type="button" class="zorafe-plp-reset-link" data-plp-reset>Reset</button>
        </div>

        <!-- Price Range -->
        <div class="zorafe-plp-group">
            <div class="zorafe-plp-price-head">
                <span>Max Price</span>
                <strong data-plp-price-label><?php echo esc_html( zorafe_format_price( $catalog_max_price ) ); ?></strong>
            </div>
            <input
                type="range"
                min="0"
                max="<?php echo esc_attr( $catalog_max_price ); ?>"
                step="250"
                value="<?php echo esc_attr( $catalog_max_price ); ?>"
                data-plp-max-price
                aria-label="Maximum Price"
                class="zorafe-plp-range"
            />
            <div class="zorafe-plp-price-bounds">
                <span>Tk 0</span>
                <span><?php echo esc_html( zorafe_format_price( $catalog_max_price ) ); ?></span>
            </div>
        </div>

        <!-- Brand -->
        <div class="zorafe-plp-group">
            <h3 class="zorafe-plp-group-title">Brand</h3>
            <div class="zorafe-plp-pills">
                <button type="button" class="zorafe-plp-pill is-active" data-plp-brand="ALL">ALL</button>
                <?php foreach ( $all_brands as $br ) : ?>
                    <button type="button" class="zorafe-plp-pill" data-plp-brand="<?php echo esc_attr( $br ); ?>">
                        <?php echo esc_html( $br ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Size -->
        <div class="zorafe-plp-group">
            <h3 class="zorafe-plp-group-title">Size</h3>
            <div class="zorafe-plp-pills">
                <button type="button" class="zorafe-plp-pill is-active" data-plp-size="ALL">ALL</button>
                <?php foreach ( $all_sizes as $sz ) : ?>
                    <button type="button" class="zorafe-plp-pill" data-plp-size="<?php echo esc_attr( $sz ); ?>">
                        <?php echo esc_html( $sz ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Color -->
        <div class="zorafe-plp-group">
            <h3 class="zorafe-plp-group-title">Color</h3>
            <div class="zorafe-plp-pills">
                <button type="button" class="zorafe-plp-pill is-active" data-plp-color="ALL">ALL</button>
                <?php foreach ( $all_colors as $cl ) : ?>
                    <button type="button" class="zorafe-plp-pill" data-plp-color="<?php echo esc_attr( $cl ); ?>">
                        <?php echo esc_html( $cl ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
};
?>
<div class="bg-white text-black min-h-screen">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Header & Sorting Toolbar -->
        <div class="zorafe-plp-header">
            <div>
                <p class="text-[10px] font-semibold tracking-[0.22em] text-neutral-500 uppercase">Zorafe Catalog</p>
                <h1 class="font-display mt-1 text-3xl font-semibold sm:text-4xl">
                    <?php woocommerce_page_title(); ?>
                </h1>
                <p id="zorafe-plp-count" class="mt-1 text-xs text-neutral-500">
                    Showing <?php echo esc_html( $initial_show ); ?> of <?php echo esc_html( $total_products ); ?> products
                </p>
            </div>

            <div class="zorafe-plp-toolbar">
                <button type="button" id="zorafe-plp-open-drawer" class="zorafe-plp-filter-trigger">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" y1="21" x2="4" y2="14"></line>
                        <line x1="4" y1="10" x2="4" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12" y2="3"></line>
                        <line x1="20" y1="21" x2="20" y2="16"></line>
                        <line x1="20" y1="12" x2="20" y2="3"></line>
                        <line x1="1" y1="14" x2="7" y2="14"></line>
                        <line x1="9" y1="8" x2="15" y2="8"></line>
                        <line x1="17" y1="16" x2="23" y2="16"></line>
                    </svg>
                    <span>Filters</span>
                    <span id="zorafe-plp-active-count" class="zorafe-plp-filter-badge" style="display:none;">0</span>
                </button>

                <select id="zorafe-plp-sort" class="zorafe-plp-sort-select" aria-label="Sort products">
                    <option value="newest" <?php selected( $initial_sort, 'newest' ); ?>>Sort: Newest</option>
                    <option value="best-selling" <?php selected( $initial_sort, 'best-selling' ); ?>>Sort: Best Selling</option>
                    <option value="price-asc" <?php selected( $initial_sort, 'price-asc' ); ?>>Price: Low to High</option>
                    <option value="price-desc" <?php selected( $initial_sort, 'price-desc' ); ?>>Price: High to Low</option>
                </select>
            </div>
        </div>

        <?php
        if ( function_exists( 'is_product_category' ) && is_product_category() ) :
            $queried = get_queried_object();
            if ( $queried && isset( $queried->term_id ) ) :
                $root_cat_id = $queried->parent ? (int) $queried->parent : (int) $queried->term_id;
                $root_term   = get_term( $root_cat_id, 'product_cat' );
                $sub_cats    = get_terms( array(
                    'taxonomy'   => 'product_cat',
                    'parent'     => $root_cat_id,
                    'hide_empty' => false,
                ) );
                if ( $root_term && ! is_wp_error( $root_term ) && ! is_wp_error( $sub_cats ) && ! empty( $sub_cats ) ) :
                    ?>
                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <a href="<?php echo esc_url( get_term_link( $root_term ) ); ?>" class="rounded-full border px-4 py-1.5 text-[11px] font-semibold tracking-wider uppercase transition <?php echo ( (int) $queried->term_id === $root_cat_id ) ? 'border-black bg-black text-white' : 'border-neutral-300 bg-white text-neutral-700 hover:border-black'; ?>">
                            All <?php echo esc_html( $root_term->name ); ?>
                        </a>
                        <?php foreach ( $sub_cats as $sc ) : ?>
                            <a href="<?php echo esc_url( get_term_link( $sc ) ); ?>" class="rounded-full border px-4 py-1.5 text-[11px] font-semibold tracking-wider uppercase transition <?php echo ( (int) $queried->term_id === (int) $sc->term_id ) ? 'border-black bg-black text-white' : 'border-neutral-300 bg-white text-neutral-700 hover:border-black'; ?>">
                                <?php echo esc_html( $sc->name ); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php
                endif;
            endif;
        endif;
        ?>

        <!-- Active Filter Chips Bar -->
        <div id="zorafe-plp-chips" class="zorafe-plp-chips" style="display:none;"></div>

        <!-- Main Layout: Sidebar + Product Grid -->
        <?php if ( ! empty( $plp_items ) ) : ?>
            <div class="zorafe-plp-layout">
                <!-- Desktop Filter Sidebar -->
                <aside class="zorafe-plp-sidebar">
                    <?php $render_filter_panel( 'desktop' ); ?>
                </aside>

                <!-- Catalog Grid + Load More -->
                <div class="zorafe-plp-main">
                    <div id="zorafe-plp-grid" class="zorafe-plp-grid">
                        <?php foreach ( $plp_items as $idx => $entry ) :
                            $m = $entry['meta'];
                            ?>
                            <div
                                class="zorafe-plp-item"
                                data-id="<?php echo esc_attr( $m['id'] ); ?>"
                                data-price="<?php echo esc_attr( $m['price'] ); ?>"
                                data-brand="<?php echo esc_attr( $m['brand'] ); ?>"
                                data-sizes="<?php echo esc_attr( wp_json_encode( array_values( $m['sizes'] ) ) ); ?>"
                                data-colors="<?php echo esc_attr( wp_json_encode( array_values( $m['colors'] ) ) ); ?>"
                                data-sales="<?php echo esc_attr( $m['sales'] ); ?>"
                                data-date="<?php echo esc_attr( $m['date'] ); ?>"
                                <?php echo $idx >= $initial_show ? 'style="display:none;"' : ''; ?>
                            >
                                <?php echo $entry['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="zorafe-plp-empty" class="zorafe-plp-empty" style="display:none;">
                        <p class="zorafe-plp-empty-text">No products match your selected filters.</p>
                        <button type="button" class="zorafe-plp-empty-btn" data-plp-reset>Clear Filters</button>
                    </div>

                    <div id="zorafe-plp-load-more-wrap" class="zorafe-plp-load-more-wrap" <?php echo $total_products <= $initial_show ? 'style="display:none;"' : ''; ?>>
                        <p id="zorafe-plp-load-status" class="zorafe-plp-load-status">
                            Showing <?php echo esc_html( $initial_show ); ?> of <?php echo esc_html( $total_products ); ?> products
                        </p>
                        <button type="button" id="zorafe-plp-load-more" class="zorafe-plp-load-more-btn">
                            Load More
                        </button>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <div class="mt-8 rounded-md bg-[#f7f7f7] p-12 text-center">
                <p class="text-sm font-medium text-neutral-700">No products found.</p>
                <a href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ) ); ?>" class="mt-4 inline-block rounded-full bg-black px-7 py-2.5 text-xs font-semibold tracking-wider text-white uppercase">
                    Browse All Products
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Mobile Filter Slide-Over Drawer -->
<div id="zorafe-plp-drawer" class="zorafe-plp-drawer-wrap" aria-hidden="true">
    <div id="zorafe-plp-drawer-backdrop" class="zorafe-plp-drawer-backdrop"></div>
    <div class="zorafe-plp-drawer" role="dialog" aria-modal="true" aria-label="Filter Products">
        <div class="zorafe-plp-drawer-head">
            <span>Filter Products</span>
            <button type="button" id="zorafe-plp-close-drawer" class="zorafe-plp-drawer-close" aria-label="Close filters">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="zorafe-plp-drawer-body">
            <?php $render_filter_panel( 'mobile' ); ?>
        </div>
        <div class="zorafe-plp-drawer-foot">
            <button type="button" id="zorafe-plp-drawer-done" class="zorafe-plp-drawer-apply">
                View <?php echo esc_html( $total_products ); ?> Products
            </button>
        </div>
    </div>
</div>

<?php if ( ! empty( $plp_items ) ) : ?>
<script>
(function () {
    var CATALOG_MAX = <?php echo (int) $catalog_max_price; ?>;
    var INITIAL_SORT = <?php echo wp_json_encode( $initial_sort ); ?>;
    var BATCH_SIZE = 8;

    var grid = document.getElementById('zorafe-plp-grid');
    if (!grid) return;

    var allCards = Array.prototype.slice.call(grid.querySelectorAll('.zorafe-plp-item'));
    var countEl = document.getElementById('zorafe-plp-count');
    var loadWrap = document.getElementById('zorafe-plp-load-more-wrap');
    var loadStatus = document.getElementById('zorafe-plp-load-status');
    var loadMoreBtn = document.getElementById('zorafe-plp-load-more');
    var emptyEl = document.getElementById('zorafe-plp-empty');
    var chipsEl = document.getElementById('zorafe-plp-chips');
    var sortSelect = document.getElementById('zorafe-plp-sort');
    var activeBadge = document.getElementById('zorafe-plp-active-count');
    var drawerWrap = document.getElementById('zorafe-plp-drawer');
    var openDrawerBtn = document.getElementById('zorafe-plp-open-drawer');
    var closeDrawerBtn = document.getElementById('zorafe-plp-close-drawer');
    var drawerBackdrop = document.getElementById('zorafe-plp-drawer-backdrop');
    var drawerDoneBtn = document.getElementById('zorafe-plp-drawer-done');

    var state = {
        brand: 'ALL',
        size: 'ALL',
        color: 'ALL',
        maxPrice: CATALOG_MAX,
        sortBy: INITIAL_SORT || 'newest',
        visibleCount: BATCH_SIZE
    };

    function formatBDT(amount) {
        var num = Number(amount) || 0;
        return 'Tk ' + num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function parseList(raw) {
        try {
            var parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function setDrawerOpen(isOpen) {
        if (!drawerWrap) return;
        if (isOpen) {
            drawerWrap.classList.add('is-open');
            drawerWrap.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        } else {
            drawerWrap.classList.remove('is-open');
            drawerWrap.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }
    }

    function syncFilterControls() {
        var sliders = document.querySelectorAll('[data-plp-max-price]');
        sliders.forEach(function (sl) {
            sl.value = String(state.maxPrice);
        });
        var labels = document.querySelectorAll('[data-plp-price-label]');
        labels.forEach(function (lb) {
            lb.textContent = formatBDT(state.maxPrice);
        });

        document.querySelectorAll('[data-plp-brand]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-plp-brand') === state.brand);
        });
        document.querySelectorAll('[data-plp-size]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-plp-size') === state.size);
        });
        document.querySelectorAll('[data-plp-color]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-plp-color') === state.color);
        });

        if (sortSelect) {
            sortSelect.value = state.sortBy;
        }
    }

    function renderChips() {
        if (!chipsEl) return;
        chipsEl.innerHTML = '';
        var activeCount = 0;

        function addChip(label, onClear) {
            activeCount++;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'zorafe-plp-chip';
            btn.innerHTML = '<span>' + label + '</span><span aria-hidden="true">&times;</span>';
            btn.addEventListener('click', onClear);
            chipsEl.appendChild(btn);
        }

        if (state.brand !== 'ALL') {
            addChip('Brand: ' + state.brand, function () {
                state.brand = 'ALL';
                applyPlpState(true);
            });
        }
        if (state.size !== 'ALL') {
            addChip('Size: ' + state.size, function () {
                state.size = 'ALL';
                applyPlpState(true);
            });
        }
        if (state.color !== 'ALL') {
            addChip('Color: ' + state.color, function () {
                state.color = 'ALL';
                applyPlpState(true);
            });
        }
        if (state.maxPrice < CATALOG_MAX) {
            addChip('Under ' + formatBDT(state.maxPrice), function () {
                state.maxPrice = CATALOG_MAX;
                applyPlpState(true);
            });
        }

        if (activeCount > 0) {
            var clearAll = document.createElement('button');
            clearAll.type = 'button';
            clearAll.className = 'zorafe-plp-clear-all';
            clearAll.textContent = 'Clear All';
            clearAll.addEventListener('click', resetFilters);
            chipsEl.appendChild(clearAll);
            chipsEl.style.display = 'flex';
        } else {
            chipsEl.style.display = 'none';
        }

        if (activeBadge) {
            if (activeCount > 0) {
                activeBadge.textContent = String(activeCount);
                activeBadge.style.display = 'inline-flex';
            } else {
                activeBadge.style.display = 'none';
            }
        }
    }

    function applyPlpState(resetBatch) {
        if (resetBatch) {
            state.visibleCount = BATCH_SIZE;
        }

        syncFilterControls();
        renderChips();

        var matching = [];
        var nonMatching = [];

        allCards.forEach(function (card) {
            var price = parseFloat(card.getAttribute('data-price') || '0');
            var brand = card.getAttribute('data-brand') || '';
            var sizes = parseList(card.getAttribute('data-sizes'));
            var colors = parseList(card.getAttribute('data-colors'));

            var passBrand = (state.brand === 'ALL' || brand === state.brand);
            var passSize = (state.size === 'ALL' || sizes.indexOf(state.size) !== -1);
            var passColor = (state.color === 'ALL' || colors.indexOf(state.color) !== -1);
            var passPrice = (price <= state.maxPrice);

            if (passBrand && passSize && passColor && passPrice) {
                matching.push(card);
            } else {
                nonMatching.push(card);
            }
        });

        matching.sort(function (a, b) {
            var pa = parseFloat(a.getAttribute('data-price') || '0');
            var pb = parseFloat(b.getAttribute('data-price') || '0');
            var sa = parseInt(a.getAttribute('data-sales') || '0', 10);
            var sb = parseInt(b.getAttribute('data-sales') || '0', 10);
            var da = parseInt(a.getAttribute('data-date') || '0', 10);
            var db = parseInt(b.getAttribute('data-date') || '0', 10);

            if (state.sortBy === 'price-asc') {
                return pa - pb;
            }
            if (state.sortBy === 'price-desc') {
                return pb - pa;
            }
            if (state.sortBy === 'best-selling') {
                if (sb !== sa) return sb - sa;
                return db - da;
            }
            return db - da;
        });

        var frag = document.createDocumentFragment();
        var shownCount = 0;

        matching.forEach(function (card, idx) {
            if (idx < state.visibleCount) {
                card.style.display = '';
                shownCount++;
            } else {
                card.style.display = 'none';
            }
            frag.appendChild(card);
        });

        nonMatching.forEach(function (card) {
            card.style.display = 'none';
            frag.appendChild(card);
        });

        grid.appendChild(frag);

        var totalMatch = matching.length;
        var summaryText = 'Showing ' + shownCount + ' of ' + totalMatch + ' products';
        if (countEl) {
            countEl.textContent = summaryText;
        }
        if (loadStatus) {
            loadStatus.textContent = summaryText;
        }
        if (drawerDoneBtn) {
            drawerDoneBtn.textContent = 'View ' + totalMatch + ' Product' + (totalMatch === 1 ? '' : 's');
        }

        if (emptyEl) {
            emptyEl.style.display = totalMatch === 0 ? 'block' : 'none';
        }
        grid.style.display = totalMatch === 0 ? 'none' : '';

        if (loadWrap) {
            if (totalMatch > 0 && state.visibleCount < totalMatch) {
                loadWrap.style.display = 'flex';
            } else {
                loadWrap.style.display = 'none';
            }
        }
    }

    function resetFilters() {
        state.brand = 'ALL';
        state.size = 'ALL';
        state.color = 'ALL';
        state.maxPrice = CATALOG_MAX;
        applyPlpState(true);
    }

    document.querySelectorAll('[data-plp-max-price]').forEach(function (slider) {
        slider.addEventListener('input', function () {
            state.maxPrice = parseInt(slider.value || String(CATALOG_MAX), 10);
            applyPlpState(true);
        });
    });

    document.querySelectorAll('[data-plp-brand]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.brand = btn.getAttribute('data-plp-brand') || 'ALL';
            applyPlpState(true);
        });
    });

    document.querySelectorAll('[data-plp-size]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.size = btn.getAttribute('data-plp-size') || 'ALL';
            applyPlpState(true);
        });
    });

    document.querySelectorAll('[data-plp-color]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.color = btn.getAttribute('data-plp-color') || 'ALL';
            applyPlpState(true);
        });
    });

    document.querySelectorAll('[data-plp-reset]').forEach(function (btn) {
        btn.addEventListener('click', resetFilters);
    });

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            state.sortBy = sortSelect.value || 'newest';
            applyPlpState(false);
        });
    }

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function () {
            state.visibleCount += BATCH_SIZE;
            applyPlpState(false);
        });
    }

    if (openDrawerBtn) {
        openDrawerBtn.addEventListener('click', function () {
            setDrawerOpen(true);
        });
    }
    if (closeDrawerBtn) {
        closeDrawerBtn.addEventListener('click', function () {
            setDrawerOpen(false);
        });
    }
    if (drawerBackdrop) {
        drawerBackdrop.addEventListener('click', function () {
            setDrawerOpen(false);
        });
    }
    if (drawerDoneBtn) {
        drawerDoneBtn.addEventListener('click', function () {
            setDrawerOpen(false);
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawerWrap && drawerWrap.classList.contains('is-open')) {
            setDrawerOpen(false);
        }
    });

    applyPlpState(true);
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
