<?php


if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

nocache_headers();
do_action( 'litespeed_control_set_nocache', 'Zorafe Store Admin' );

$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'orders';
$base = get_permalink();

$notice = function_exists( 'zorafe_process_store_admin_actions' ) ? zorafe_process_store_admin_actions() : null;
if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! empty( $notice ) && is_user_logged_in() ) {
    set_transient( 'zorafe_admin_notice_' . get_current_user_id(), $notice, 60 );
    wp_safe_redirect( add_query_arg( array( 'tab' => $tab, 'za_notice' => '1', 't' => time() ), $base ) );
    exit;
}
if ( empty( $notice ) && isset( $_GET['za_notice'] ) && is_user_logged_in() ) {
    $t_key  = 'zorafe_admin_notice_' . get_current_user_id();
    $saved  = get_transient( $t_key );
    if ( is_array( $saved ) ) {
        $notice = $saved;
        delete_transient( $t_key );
    }
}

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Zorafe Store Manager</title>
    <?php wp_head(); ?>
    <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() . '/assets/css/zorafe-admin.css?ver=' . ZORAFE_VERSION ); ?>" />
</head>
<body class="za-wrap">

<?php if ( ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) ) : ?>
    <style>
        .za-login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: radial-gradient(circle at top, #1a1a1a 0%, #050505 70%);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .za-login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .za-login-hero {
            background: #000000;
            padding: 26px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .za-login-badge {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #d4d4d4;
            border: 1px solid #333333;
            padding: 5px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .za-login-body {
            padding: 30px 32px 26px;
        }
        .za-login-body h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 30px;
            font-weight: 600;
            color: #000000;
            margin: 0 0 6px;
            line-height: 1.15;
        }
        .za-login-sub {
            font-size: 13px;
            color: #525252;
            margin: 0 0 22px;
            line-height: 1.5;
        }
        .za-login-body #loginform p {
            margin: 0 0 16px;
        }
        .za-login-body #loginform label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #262626;
            margin-bottom: 6px;
        }
        .za-login-body #loginform input[type="text"],
        .za-login-body #loginform input[type="password"] {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #d4d4d4;
            border-radius: 8px;
            background: #fafafa;
            font-size: 14px;
            color: #000000;
            box-sizing: border-box;
            transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        }
        .za-login-body #loginform input[type="text"]:focus,
        .za-login-body #loginform input[type="password"]:focus {
            outline: none;
            border-color: #000000;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.08);
        }
        .za-login-body #loginform .login-remember {
            display: flex;
            align-items: center;
            margin: 4px 0 20px;
        }
        .za-login-body #loginform .login-remember label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 12px;
            font-weight: 500;
            text-transform: none;
            letter-spacing: 0;
            color: #525252;
            cursor: pointer;
        }
        .za-login-body #loginform .login-remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #000000;
            cursor: pointer;
        }
        .za-login-body #loginform .login-submit {
            margin: 0;
        }
        .za-login-body #loginform #wp-submit {
            width: 100%;
            height: 46px;
            background: #000000;
            color: #ffffff;
            border: none;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.15s ease;
        }
        .za-login-body #loginform #wp-submit:hover {
            background: #262626;
        }
        .za-login-body #loginform #wp-submit:active {
            transform: scale(0.99);
        }
        .za-login-pass-wrap {
            position: relative;
        }
        .za-login-pass-wrap input {
            padding-right: 46px !important;
        }
        .za-login-eye {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 11px;
            font-weight: 600;
            color: #525252;
            cursor: pointer;
            padding: 4px 6px;
        }
        .za-login-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #efefef;
            font-size: 12px;
        }
        .za-login-footer a {
            color: #000000;
            font-weight: 600;
            text-decoration: none;
        }
        .za-login-footer a:hover {
            text-decoration: underline;
        }
    </style>
    <div class="za-login-page">
        <div class="za-login-card">
            <div class="za-login-hero">
                <div>
                    <?php echo function_exists( 'zorafe_logo_svg' ) ? zorafe_logo_svg( 'dark', 'lg' ) : '<strong style="color:#fff; letter-spacing:0.22em;">ZORAFE</strong>'; ?>
                </div>
                <span class="za-login-badge">Store Portal</span>
            </div>
            <div class="za-login-body">
                <h1>Store Manager Sign In</h1>
                <p class="za-login-sub">Access orders, inventory, courier dispatch, banners, and customer insights.</p>
                <?php
                if ( is_user_logged_in() && ! current_user_can( 'manage_woocommerce' ) ) {
                    echo '<div class="za-notice za-notice-error" style="margin-bottom:16px;">Your current account does not have store management permissions.</div>';
                }
                wp_login_form( array(
                    'redirect'       => $base,
                    'label_username' => 'Username or Email',
                    'label_password' => 'Password',
                    'label_log_in'   => 'Sign In to Store Manager',
                ) );
                ?>
                <div class="za-login-footer">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; Back to Storefront</a>
                    <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" style="color:#737373; font-weight:500;">Forgot password?</a>
                </div>
            </div>
        </div>
    </div>
    <script>
    (function(){
        var pass = document.getElementById('user_pass');
        var user = document.getElementById('user_login');
        if (user) user.placeholder = 'admin@zorafe.com';
        if (pass) {
            pass.placeholder = 'Enter your password';
            var wrap = document.createElement('div');
            wrap.className = 'za-login-pass-wrap';
            pass.parentNode.insertBefore(wrap, pass);
            wrap.appendChild(pass);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'za-login-eye';
            btn.textContent = 'Show';
            btn.onclick = function(){
                var isPwd = pass.type === 'password';
                pass.type = isPwd ? 'text' : 'password';
                btn.textContent = isPwd ? 'Hide' : 'Show';
            };
            wrap.appendChild(btn);
        }
    })();
    </script>
    <?php wp_footer(); ?>
</body>
</html>
<?php
    return;
endif;

$all_orders = function_exists( 'wc_get_orders' ) ? wc_get_orders( array( 'type' => 'shop_order', 'limit' => 50, 'orderby' => 'date', 'order' => 'DESC' ) ) : array();
$pending_cnt = 0;
$total_rev   = 0;
foreach ( $all_orders as $o ) {
    if ( ! is_a( $o, 'WC_Order' ) || ! method_exists( $o, 'get_billing_phone' ) ) {
        continue;
    }
    if ( in_array( $o->get_status(), array( 'pending', 'processing', 'on-hold' ), true ) ) {
        $pending_cnt++;
    }
    if ( ! in_array( $o->get_status(), array( 'cancelled', 'failed', 'refunded' ), true ) ) {
        $total_rev += max( 0, (float) $o->get_total() - (float) $o->get_total_refunded() );
    }
}
$all_products = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 100, 'status' => 'publish' ) ) : array();
$low_stock_cnt = 0;
foreach ( $all_products as $lp ) {
    if ( $lp->is_type( 'variable' ) ) {
        foreach ( $lp->get_children() as $vid ) {
            $vo = wc_get_product( $vid );
            if ( $vo && $vo->managing_stock() && (int) $vo->get_stock_quantity() <= 3 ) {
                $low_stock_cnt++;
                break;
            }
        }
    } elseif ( $lp->managing_stock() && (int) $lp->get_stock_quantity() <= 3 ) {
        $low_stock_cnt++;
    }
}
?>

<header class="za-topbar">
    <div class="za-topbar-inner">
        <div style="display:flex; align-items:center; gap:14px;">
            <a href="<?php echo esc_url( $base ); ?>" style="text-decoration:none;">
                <?php echo function_exists( 'zorafe_logo_svg' ) ? zorafe_logo_svg( 'dark', 'md' ) : '<strong style="color:#fff;">ZORAFE</strong>'; ?>
            </a>
            <span style="font-size:11px; letter-spacing:0.14em; text-transform:uppercase; color:#a3a3a3; border-left:1px solid #404040; padding-left:14px;">
                Store Manager
            </span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" class="za-btn za-btn-outline" style="background:transparent; color:#fff; border-color:#525252;">Visit Storefront &nearr;</a>
            <a href="<?php echo esc_url( admin_url() ); ?>" class="za-btn za-btn-outline" style="background:transparent; color:#fff; border-color:#525252;">WP Admin</a>
            <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="za-btn" style="background:#262626; border-color:#404040;">Logout</a>
        </div>
    </div>
</header>

<main class="za-container">
    <!-- KPI Cards -->
    <div class="za-kpi-grid">
        <div class="za-kpi-card">
            <div class="za-kpi-label">Total Orders</div>
            <div class="za-kpi-val"><?php echo esc_html( count( $all_orders ) ); ?></div>
        </div>
        <div class="za-kpi-card">
            <div class="za-kpi-label">Active / Pending Orders</div>
            <div class="za-kpi-val"><?php echo esc_html( $pending_cnt ); ?></div>
        </div>
        <div class="za-kpi-card">
            <div class="za-kpi-label">Total Revenue</div>
            <div class="za-kpi-val">Tk <?php echo esc_html( number_format( $total_rev, 0 ) ); ?></div>
        </div>
        <div class="za-kpi-card">
            <div class="za-kpi-label">Live Products</div>
            <div class="za-kpi-val"><?php echo esc_html( count( $all_products ) ); ?></div>
        </div>
        <div class="za-kpi-card" style="<?php echo $low_stock_cnt > 0 ? 'border-color:#fecaca; background:#fef2f2;' : ''; ?>">
            <div class="za-kpi-label" style="<?php echo $low_stock_cnt > 0 ? 'color:#dc2626;' : ''; ?>">Low Stock Alerts</div>
            <div class="za-kpi-val" style="<?php echo $low_stock_cnt > 0 ? 'color:#dc2626;' : ''; ?>"><?php echo esc_html( $low_stock_cnt ); ?></div>
        </div>
    </div>

    <?php if ( is_array( $notice ) ) : ?>
        <span hidden data-za-toast-init="<?php echo esc_attr( $notice['text'] ); ?>" data-za-toast-type="<?php echo esc_attr( 'error' === $notice['type'] ? 'error' : 'success' ); ?>"></span>
    <?php endif; ?>
    <div id="za-toast-container" style="position:fixed; top:24px; right:24px; z-index:99999; display:flex; flex-direction:column; gap:10px; max-width:360px; pointer-events:none;"></div>

    <!-- Navigation Tabs -->
    <nav class="za-tabs">
        <?php
        $tabs = array(
            'orders'      => 'Orders & Courier',
            'customers'   => 'Customers',
            'products'    => 'Products & Stock',
            'add-product' => 'Add Product',
            'banners'     => 'Banners',
            'deal'        => 'Deal of the Day',
            'categories'  => 'Categories',
            'videos'      => 'Lookbook',
            'community'   => 'Community',
            'settings'    => 'Settings & Coupons',
        );
        foreach ( $tabs as $t_key => $t_label ) :
            $url = add_query_arg( 'tab', $t_key, $base );
            ?>
            <a href="<?php echo esc_url( $url ); ?>" class="za-tab <?php echo $tab === $t_key ? 'is-active' : ''; ?>">
                <?php echo esc_html( $t_label ); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php
    // =========================================================================
    // TAB 1: ORDERS & COURIER
    // =========================================================================
    if ( 'orders' === $tab ) :
        $status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
        ?>
        <div class="za-card">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px;">
                <h2 style="border:none; margin:0; padding:0;">Orders &amp; Courier Dispatch</h2>
                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                    <?php
                    $statuses = array( 'all' => 'All', 'pending' => 'Pending', 'processing' => 'Processing', 'on-hold' => 'On Hold', 'completed' => 'Completed', 'cancelled' => 'Cancelled' );
                    foreach ( $statuses as $sk => $sl ) :
                        $s_url = add_query_arg( array( 'tab' => 'orders', 'status' => $sk ), $base );
                        ?>
                        <a href="<?php echo esc_url( $s_url ); ?>" class="za-btn <?php echo $status_filter === $sk ? '' : 'za-btn-outline'; ?>" style="padding:6px 12px;">
                            <?php echo esc_html( $sl ); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ( empty( $all_orders ) ) : ?>
                <p style="color:#737373; font-size:13px;">No orders yet. Once customers place orders on Checkout, they will appear here.</p>
            <?php else : ?>
                <div class="za-table-wrap">
                    <table class="za-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer &amp; Delivery</th>
                                <th>Items &amp; Size</th>
                                <th>Total &amp; Payment</th>
                                <th>Status &amp; Courier</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $all_orders as $order ) :
                                if ( ! is_a( $order, 'WC_Order' ) || ! method_exists( $order, 'get_billing_phone' ) ) {
                                    continue;
                                }
                                $st = $order->get_status();
                                if ( 'all' !== $status_filter && $st !== $status_filter ) {
                                    continue;
                                }
                                $courier  = $order->get_meta( '_zorafe_courier' );
                                $tracking = $order->get_meta( '_zorafe_tracking_id' );
                                $phone    = $order->get_billing_phone();
                                $wa_phone = preg_replace( '/\D+/', '', $phone );
                                if ( 0 === strpos( $wa_phone, '01' ) ) {
                                    $wa_phone = '88' . $wa_phone;
                                }
                                $wa_msg = rawurlencode( "Assalamu Alaikum {$order->get_billing_first_name()}, your Zorafe Order #{$order->get_id()} (Tk {$order->get_total()}) is confirmed!" . ( $courier ? " Courier: {$courier}" : '' ) . ( $tracking ? " Tracking: {$tracking}" : '' ) );
                                ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo esc_html( $order->get_id() ); ?></strong><br/>
                                        <small style="color:#737373;"><?php echo esc_html( $order->get_date_created() ? $order->get_date_created()->date( 'd M, h:i A' ) : '' ); ?></small><br/>
                                        <span class="za-badge za-order-status-badge <?php echo 'completed' === $st ? 'za-badge-green' : ( 'cancelled' === $st ? 'za-badge-red' : '' ); ?>" style="margin-top:4px;">
                                            <?php echo esc_html( wc_get_order_status_name( $st ) ); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></strong><br/>
                                        <a href="tel:<?php echo esc_attr( $phone ); ?>" style="color:#000; font-weight:600;"><?php echo esc_html( $phone ); ?></a><br/>
                                        <small style="color:#525252;"><?php echo esc_html( $order->get_billing_address_1() . ', ' . $order->get_billing_state() ); ?></small><br/>
                                        <small style="color:#737373;">Shipping: <?php echo esc_html( $order->get_shipping_method() ); ?></small>
                                    </td>
                                    <td>
                                        <?php foreach ( $order->get_items() as $item ) : ?>
                                            <div style="margin-bottom:4px;">
                                                <strong><?php echo esc_html( $item->get_name() ); ?></strong> &times; <?php echo esc_html( $item->get_quantity() ); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </td>
                                    <td>
                                        <strong>Tk <?php echo esc_html( number_format( (float) $order->get_total(), 0 ) ); ?></strong><br/>
                                        <small style="color:#525252;"><?php echo esc_html( $order->get_payment_method_title() ); ?></small>
                                    </td>
                                    <td class="za-order-courier-cell" style="width:270px; min-width:270px; max-width:270px;">
                                        <div class="za-courier-wrap" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" style="display:flex; flex-direction:column; gap:6px; width:100%;">
                                            <select name="order_status" onchange="zorafeUpdateOrderStatus(<?php echo esc_attr( $order->get_id() ); ?>, this.value, this)" class="za-select" style="min-height:34px; padding:4px 8px;">
                                                <?php foreach ( wc_get_order_statuses() as $ws_key => $ws_label ) :
                                                    $clean_k = str_replace( 'wc-', '', $ws_key );
                                                    ?>
                                                    <option value="<?php echo esc_attr( $clean_k ); ?>" <?php selected( $st, $clean_k ); ?>>
                                                        Status: <?php echo esc_html( $ws_label ); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <!-- Locked Dispatched View -->
                                            <div class="za-dispatch-locked" style="<?php echo empty( $courier ) ? 'display:none;' : ''; ?>">
                                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; min-width:0;">
                                                    <span class="za-dispatch-pill">&#128666; <span class="za-locked-courier-name"><?php echo esc_html( $courier ); ?></span></span>
                                                    <span class="za-tracking-txt" style="font-size:11px; color:#404040;">
                                                        <?php echo $tracking ? 'ID: ' . esc_html( $tracking ) : 'Dispatched'; ?>
                                                    </span>
                                                </div>
                                                <button type="button" class="za-link-btn" onclick="zorafeUnlockCourier(this)">Edit</button>
                                            </div>

                                            <!-- 1-Click API Courier Dispatch View -->
                                            <div class="za-dispatch-box" style="<?php echo ! empty( $courier ) ? 'display:none;' : ''; ?>">
                                                <input type="hidden" class="za-is-edit" value="<?php echo ! empty( $courier ) ? '1' : '0'; ?>" />
                                                <select class="za-select za-courier-select" onchange="zorafeToggleCourierMode(this)" style="min-height:34px; padding:4px 8px;">
                                                    <option value="" disabled hidden <?php selected( empty( $courier ) ); ?>>Select Courier...</option>
                                                    <option value="Steadfast" <?php selected( $courier, 'Steadfast' ); ?>>Steadfast Courier</option>
                                                    <option value="Pathao" <?php selected( $courier, 'Pathao' ); ?>>Pathao Courier</option>
                                                </select>

                                                <?php $is_api_courier = in_array( $courier, array( 'Steadfast', 'Pathao' ), true ); ?>
                                                <div class="za-courier-actions" style="<?php echo $is_api_courier ? 'display:flex; flex-direction:column; gap:6px;' : 'display:none; flex-direction:column; gap:6px;'; ?>">
                                                    <button type="button" onclick="zorafeBookCourierApi(<?php echo esc_attr( $order->get_id() ); ?>, this)" class="za-btn za-api-book-btn" style="width:100%; padding:7px 10px; white-space:nowrap;">
                                                        <?php echo 'Pathao' === $courier ? '1-Click Book Pathao' : '1-Click Book Steadfast'; ?>
                                                    </button>
                                                </div>
                                            </div>

                                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                                <small class="za-save-msg" style="font-size:11px; color:#15803d; min-height:14px;"></small>
                                                <?php if ( $wa_phone ) : ?>
                                                    <a href="https://wa.me/<?php echo esc_attr( $wa_phone ); ?>?text=<?php echo esc_attr( $wa_msg ); ?>" target="_blank" class="za-btn za-btn-whatsapp" style="padding:5px 10px;">WhatsApp</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php
    // =========================================================================
    // TAB 2: CUSTOMERS, GUEST BUYERS & SUBSCRIBERS
    // =========================================================================
    elseif ( 'customers' === $tab ) :
        $cust_dir     = function_exists( 'zorafe_get_admin_customers_directory' )
            ? zorafe_get_admin_customers_directory()
            : array( 'records' => array(), 'counts' => array( 'all' => 0, 'registered' => 0, 'guest' => 0, 'subscriber' => 0 ) );
        $cust_rows    = $cust_dir['records'];
        $cust_counts  = $cust_dir['counts'];
        $view_cust_id = isset( $_GET['customer'] ) ? sanitize_key( wp_unslash( $_GET['customer'] ) ) : '';
        $active_cust  = null;
        if ( '' !== $view_cust_id ) {
            foreach ( $cust_rows as $cr_item ) {
                if ( sanitize_key( $cr_item['key'] ) === $view_cust_id ) {
                    $active_cust = $cr_item;
                    break;
                }
            }
        }

        if ( $active_cust ) :
            $ac_phone    = trim( (string) $active_cust['phone'] );
            $ac_wa       = preg_replace( '/\D+/', '', $ac_phone );
            if ( 0 === strpos( $ac_wa, '01' ) ) {
                $ac_wa = '88' . $ac_wa;
            }
            $ac_cart_list  = ! empty( $active_cust['cart_details'] ) ? $active_cust['cart_details'] : array();
            $ac_wish_list  = ! empty( $active_cust['wish_details'] ) ? $active_cust['wish_details'] : array();
            $ac_orders     = ! empty( $active_cust['recent_orders'] ) ? $active_cust['recent_orders'] : array();
            $ac_type_label = 'Registered';
            if ( 'guest' === $active_cust['type'] ) {
                $ac_type_label = 'Guest Buyer';
            } elseif ( 'subscriber' === $active_cust['type'] ) {
                $ac_type_label = 'Subscriber';
            }
            $back_url   = add_query_arg( 'tab', 'customers', $base );
            ?>
            <!-- Single Customer Detail Page -->
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px;">
                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <a href="<?php echo esc_url( $back_url ); ?>" class="za-btn za-btn-outline" style="padding:7px 12px;">&larr; Customers</a>
                    <div>
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <h2 style="border:none; margin:0; padding:0; font-size:20px;"><?php echo esc_html( $active_cust['name'] ); ?></h2>
                            <span class="za-badge" style="background:#ffffff; color:#111111; border:1px solid #d4d4d4;"><?php echo esc_html( $ac_type_label ); ?></span>
                            <?php if ( (int) $active_cust['orders_total'] >= 2 ) : ?>
                                <span class="za-badge" style="background:#111111; color:#ffffff;">Repeat Buyer</span>
                            <?php endif; ?>
                        </div>
                        <small style="color:#737373;">Last active: <?php echo esc_html( $active_cust['last_date'] ); ?></small>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <?php if ( '' !== $ac_wa ) : ?>
                        <a href="https://wa.me/<?php echo esc_attr( $ac_wa ); ?>" target="_blank" class="za-btn za-btn-whatsapp" style="padding:8px 14px;">WhatsApp</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Customer Summary Metrics -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px; margin-bottom:18px;">
                <div class="za-kpi-card">
                    <div class="za-kpi-label">Total Orders</div>
                    <div class="za-kpi-val">
                        <?php echo esc_html( $active_cust['orders_total'] ); ?>
                        <?php if ( (int) $active_cust['orders_cancelled'] > 0 ) : ?>
                            <small style="font-size:12px; color:#b91c1c; font-weight:600;">(<?php echo esc_html( $active_cust['orders_cancelled'] ); ?> Cancelled)</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="za-kpi-card">
                    <div class="za-kpi-label">Total Spent</div>
                    <div class="za-kpi-val">Tk <?php echo esc_html( number_format( (float) $active_cust['total_spent'], 0 ) ); ?></div>
                </div>
                <div class="za-kpi-card">
                    <div class="za-kpi-label">Active Cart</div>
                    <div class="za-kpi-val"><?php echo esc_html( count( $ac_cart_list ) ); ?></div>
                </div>
                <div class="za-kpi-card">
                    <div class="za-kpi-label">Wishlist Items</div>
                    <div class="za-kpi-val"><?php echo esc_html( count( $ac_wish_list ) ); ?></div>
                </div>
            </div>

            <div class="za-grid-2" style="grid-template-columns:minmax(0, 2fr) minmax(0, 1fr); align-items:start;">
                <!-- Left Column: Orders, Cart & Wishlist -->
                <div style="display:flex; flex-direction:column; gap:18px;">
                    <!-- Order History -->
                    <div class="za-card">
                        <h2>Order History (<?php echo esc_html( count( $ac_orders ) ); ?>)</h2>
                        <?php if ( empty( $ac_orders ) ) : ?>
                            <p style="color:#737373; font-size:13px; margin:0;">No orders placed by this customer yet.</p>
                        <?php else : ?>
                            <div class="za-table-wrap">
                                <table class="za-table">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Date</th>
                                            <th>Products</th>
                                            <th>Courier</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ( $ac_orders as $ro ) : ?>
                                            <tr>
                                                <td><strong>#<?php echo esc_html( $ro['id'] ); ?></strong></td>
                                                <td style="white-space:nowrap; color:#525252;"><?php echo esc_html( $ro['date'] ); ?></td>
                                                <td><?php echo esc_html( $ro['items'] ); ?></td>
                                                <td style="font-size:12px; color:#525252;">
                                                    <?php echo '' !== $ro['courier'] ? esc_html( $ro['courier'] . ( $ro['tracking'] ? ' (' . $ro['tracking'] . ')' : '' ) ) : '&mdash;'; ?>
                                                </td>
                                                <td><strong>Tk <?php echo esc_html( number_format( (float) $ro['total'], 0 ) ); ?></strong></td>
                                                <td>
                                                    <span class="za-badge <?php echo 'completed' === $ro['status'] ? 'za-badge-green' : ( in_array( $ro['status'], array( 'cancelled', 'failed', 'refunded' ), true ) ? 'za-badge-red' : '' ); ?>">
                                                        <?php echo esc_html( $ro['status_label'] ); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Cart Products -->
                    <div class="za-card">
                        <h2>Active Cart Items (<?php echo esc_html( count( $ac_cart_list ) ); ?>)</h2>
                        <?php if ( empty( $ac_cart_list ) ) : ?>
                            <p style="color:#737373; font-size:13px; margin:0;">No items currently in cart.</p>
                        <?php else : ?>
                            <div class="za-cust-prod-grid">
                                <?php foreach ( $ac_cart_list as $cd ) : ?>
                                    <div class="za-cust-prod-item">
                                        <?php if ( ! empty( $cd['thumb'] ) ) : ?>
                                            <img src="<?php echo esc_url( $cd['thumb'] ); ?>" alt="" />
                                        <?php endif; ?>
                                        <div style="min-width:0;">
                                            <strong style="display:block; font-size:12px; line-height:1.35; color:#111111;"><?php echo esc_html( $cd['name'] ); ?></strong>
                                            <small style="display:block; margin-top:3px; color:#525252;">Qty: <?php echo esc_html( $cd['qty'] ); ?> &bull; Tk <?php echo esc_html( number_format( (float) $cd['price'], 0 ) ); ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Wishlist Products -->
                    <div class="za-card">
                        <h2>Wishlist Items (<?php echo esc_html( count( $ac_wish_list ) ); ?>)</h2>
                        <?php if ( empty( $ac_wish_list ) ) : ?>
                            <p style="color:#737373; font-size:13px; margin:0;">No saved wishlist items.</p>
                        <?php else : ?>
                            <div class="za-cust-prod-grid">
                                <?php foreach ( $ac_wish_list as $wd ) : ?>
                                    <div class="za-cust-prod-item">
                                        <?php if ( ! empty( $wd['thumb'] ) ) : ?>
                                            <img src="<?php echo esc_url( $wd['thumb'] ); ?>" alt="" />
                                        <?php endif; ?>
                                        <div style="min-width:0;">
                                            <strong style="display:block; font-size:12px; line-height:1.35; color:#111111;"><?php echo esc_html( $wd['name'] ); ?></strong>
                                            <small style="display:block; margin-top:3px; color:#525252;">Tk <?php echo esc_html( number_format( (float) $wd['price'], 0 ) ); ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Contact Details -->
                <div class="za-card">
                    <h2>Customer Profile</h2>
                    <div style="display:flex; flex-direction:column; gap:12px; font-size:13px;">
                        <div>
                            <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#737373;">Full Name</div>
                            <strong style="color:#111111;"><?php echo esc_html( $active_cust['name'] ); ?></strong>
                        </div>
                        <div>
                            <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#737373;">Phone</div>
                            <?php if ( '' !== $ac_phone ) : ?>
                                <a href="tel:<?php echo esc_attr( $ac_phone ); ?>" style="color:#111111; font-weight:600; text-decoration:none;"><?php echo esc_html( $ac_phone ); ?></a>
                            <?php else : ?>
                                <span style="color:#737373;">&mdash;</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#737373;">Email</div>
                            <span><?php echo '' !== $active_cust['email'] ? esc_html( $active_cust['email'] ) : '&mdash;'; ?></span>
                        </div>
                        <div>
                            <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#737373;">Delivery Address</div>
                            <span><?php echo '' !== $active_cust['address'] ? esc_html( $active_cust['address'] ) : '&mdash;'; ?></span>
                        </div>
                        <div>
                            <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#737373;">Newsletter Subscription</div>
                            <span><?php echo ! empty( $active_cust['is_subscriber'] ) ? 'Subscribed' : 'Not Subscribed'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php
        else :
            ?>
            <div class="za-card" style="width:100%;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                    <h2 style="border:none; margin:0; padding:0;">Customers</h2>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                        <input type="search" placeholder="Search name, phone or email..." oninput="zorafeFilterCustomers(this.value)" class="za-input" style="width:250px; min-height:38px;" />
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
                    <button type="button" onclick="zorafeSetCustomerType('all', this)" class="za-btn za-cust-filter-btn" style="padding:7px 14px;">
                        All (<?php echo esc_html( $cust_counts['all'] ); ?>)
                    </button>
                    <button type="button" onclick="zorafeSetCustomerType('registered', this)" class="za-btn za-btn-outline za-cust-filter-btn" style="padding:7px 14px;">
                        Registered (<?php echo esc_html( $cust_counts['registered'] ); ?>)
                    </button>
                    <button type="button" onclick="zorafeSetCustomerType('guest', this)" class="za-btn za-btn-outline za-cust-filter-btn" style="padding:7px 14px;">
                        Guest (<?php echo esc_html( $cust_counts['guest'] ); ?>)
                    </button>
                    <button type="button" onclick="zorafeSetCustomerType('subscriber', this)" class="za-btn za-btn-outline za-cust-filter-btn" style="padding:7px 14px;">
                        Subscribers (<?php echo esc_html( $cust_counts['subscriber'] ); ?>)
                    </button>
                </div>

                <?php if ( empty( $cust_rows ) ) : ?>
                    <p style="color:#737373; font-size:13px;">No customer or subscriber records yet.</p>
                <?php else : ?>
                    <div class="za-table-wrap">
                        <table class="za-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Type</th>
                                    <th>Orders</th>
                                    <th>Total Spent</th>
                                    <th>Cart / Wishlist</th>
                                    <th>Last Active</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="za-cust-tbody">
                                <?php foreach ( $cust_rows as $cr ) :
                                    $row_key    = sanitize_key( $cr['key'] );
                                    $c_phone    = trim( (string) $cr['phone'] );
                                    $wa_digits  = preg_replace( '/\D+/', '', $c_phone );
                                    if ( 0 === strpos( $wa_digits, '01' ) ) {
                                        $wa_digits = '88' . $wa_digits;
                                    }
                                    $search_blob = strtolower( trim( $cr['name'] . ' ' . $c_phone . ' ' . $cr['email'] . ' ' . $cr['address'] ) );
                                    $type_label  = 'Registered';
                                    if ( 'guest' === $cr['type'] ) {
                                        $type_label = 'Guest';
                                    } elseif ( 'subscriber' === $cr['type'] ) {
                                        $type_label = 'Subscriber';
                                    }
                                    $cart_cnt = ! empty( $cr['cart_details'] ) ? count( $cr['cart_details'] ) : count( $cr['cart_items'] );
                                    $wish_cnt = ! empty( $cr['wish_details'] ) ? count( $cr['wish_details'] ) : count( $cr['wish_items'] );
                                    $view_url = add_query_arg( array( 'tab' => 'customers', 'customer' => $row_key ), $base );
                                    ?>
                                    <tr class="za-cust-row"
                                        data-type="<?php echo esc_attr( $cr['type'] ); ?>"
                                        data-sub="<?php echo ! empty( $cr['is_subscriber'] ) ? '1' : '0'; ?>"
                                        data-search="<?php echo esc_attr( $search_blob ); ?>">
                                        <td>
                                            <a href="<?php echo esc_url( $view_url ); ?>" style="color:#000000; font-weight:700; text-decoration:none;">
                                                <?php echo esc_html( $cr['name'] ); ?>
                                            </a>
                                            <?php if ( '' !== $c_phone ) : ?>
                                                <br/><small style="color:#525252;"><?php echo esc_html( $c_phone ); ?></small>
                                            <?php endif; ?>
                                            <?php if ( '' !== $cr['email'] ) : ?>
                                                <br/><small style="color:#737373;"><?php echo esc_html( $cr['email'] ); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="za-badge" style="background:#f5f5f5; color:#111111; border:1px solid #d4d4d4;">
                                                <?php echo esc_html( $type_label ); ?>
                                            </span>
                                            <?php if ( (int) $cr['orders_total'] >= 2 ) : ?>
                                                <div style="margin-top:4px; font-size:10px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:#111111;">Repeat Buyer</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ( (int) $cr['orders_total'] > 0 ) : ?>
                                                <strong><?php echo esc_html( $cr['orders_total'] ); ?></strong>
                                                <?php if ( (int) $cr['orders_cancelled'] > 0 ) : ?>
                                                    <br/><small style="color:#b91c1c; font-weight:600;"><?php echo esc_html( $cr['orders_cancelled'] ); ?> Cancelled</small>
                                                <?php endif; ?>
                                            <?php else : ?>
                                                <span style="color:#737373;">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ( (float) $cr['total_spent'] > 0 ) : ?>
                                                <strong>Tk <?php echo esc_html( number_format( (float) $cr['total_spent'], 0 ) ); ?></strong>
                                            <?php else : ?>
                                                <span style="color:#737373;">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ( $cart_cnt > 0 || $wish_cnt > 0 ) : ?>
                                                <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                                    <?php if ( $cart_cnt > 0 ) : ?>
                                                        <span class="za-badge" style="background:#f5f5f5; color:#111111; border:1px solid #d4d4d4;">Cart: <?php echo esc_html( $cart_cnt ); ?></span>
                                                    <?php endif; ?>
                                                    <?php if ( $wish_cnt > 0 ) : ?>
                                                        <span class="za-badge" style="background:#f5f5f5; color:#525252; border:1px solid #e5e5e5;">Wishlist: <?php echo esc_html( $wish_cnt ); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else : ?>
                                                <span style="color:#737373;">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="white-space:nowrap; font-size:12px; color:#525252;">
                                            <?php echo esc_html( $cr['last_date'] ); ?>
                                        </td>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                                <a href="<?php echo esc_url( $view_url ); ?>" class="za-btn za-btn-outline" style="padding:5px 11px; font-size:10px;">
                                                    View
                                                </a>
                                                <?php if ( '' !== $wa_digits ) : ?>
                                                    <a href="https://wa.me/<?php echo esc_attr( $wa_digits ); ?>" target="_blank" class="za-btn za-btn-whatsapp" style="padding:5px 10px; font-size:10px;">
                                                        WhatsApp
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php
        endif;

    // =========================================================================
    // TAB 3: ALL PRODUCTS & STOCK (FULL WIDTH)
    // =========================================================================
    elseif ( 'products' === $tab ) :
        ?>
        <div class="za-card" style="width:100%;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                <h2 style="border:none; margin:0; padding:0;">All Products &amp; Stock Management</h2>
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                    <input type="search" placeholder="Search product or SKU..." oninput="zorafeFilterProducts(this.value)" class="za-input" style="width:240px; min-height:38px;" />
                </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
                <button type="button" onclick="zorafeSetProductView('all', this)" class="za-btn za-prod-filter-btn" style="padding:7px 14px;">All Products</button>
                <button type="button" onclick="zorafeSetProductView('low', this)" class="za-btn za-btn-outline za-prod-filter-btn" style="padding:7px 14px;">Low Stock / Out</button>
                <button type="button" onclick="zorafeSetProductView('high', this)" class="za-btn za-btn-outline za-prod-filter-btn" style="padding:7px 14px;">High Sellers &darr;</button>
                <button type="button" onclick="zorafeSetProductView('slow', this)" class="za-btn za-btn-outline za-prod-filter-btn" style="padding:7px 14px;">Low Sellers &uarr;</button>
            </div>

            <?php if ( empty( $all_products ) ) : ?>
                <p style="color:#737373; font-size:13px;">No products found yet.</p>
            <?php else : ?>
                <div class="za-table-wrap">
                    <table class="za-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Sold</th>
                                <th>Regular &amp; Sale Price (Tk)</th>
                                <th>Stock / Size-Wise Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="za-prod-tbody">
                            <?php foreach ( $all_products as $p_idx => $p ) :
                                $pid     = $p->get_id();
                                $form_id = 'za-prod-form-' . $pid;
                                $thumb   = wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' );
                                $is_low  = false;
                                $is_out  = ! $p->is_in_stock();
                                if ( $p->is_type( 'variable' ) ) {
                                    foreach ( $p->get_children() as $vid_chk ) {
                                        $vo_chk = wc_get_product( $vid_chk );
                                        if ( $vo_chk && $vo_chk->managing_stock() && (int) $vo_chk->get_stock_quantity() <= 3 ) {
                                            $is_low = true;
                                            break;
                                        }
                                    }
                                } elseif ( $p->managing_stock() && (int) $p->get_stock_quantity() <= 3 ) {
                                    $is_low = true;
                                }
                                $sold        = (int) $p->get_total_sales();
                                $needs_alert = ( $is_out || $is_low ) ? '1' : '0';
                                $cat_terms   = get_the_terms( $pid, 'product_cat' );
                                $cat_names   = ( $cat_terms && ! is_wp_error( $cat_terms ) ) ? wp_list_pluck( $cat_terms, 'name' ) : array();
                                $search_hay  = strtolower( $p->get_name() . ' ' . $p->get_sku() );
                                ?>
                                <tr class="za-prod-row" data-search="<?php echo esc_attr( $search_hay ); ?>" data-idx="<?php echo esc_attr( $p_idx ); ?>" data-sold="<?php echo esc_attr( $sold ); ?>" data-low="<?php echo esc_attr( $needs_alert ); ?>">
                                    <td style="min-width:220px;">
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <?php if ( $thumb ) : ?>
                                                <img src="<?php echo esc_url( $thumb ); ?>" alt="" style="width:48px; height:48px; object-fit:cover; border:1px solid #e5e5e5; flex-shrink:0;" />
                                            <?php endif; ?>
                                            <div>
                                                <a href="<?php echo esc_url( $p->get_permalink() ); ?>" target="_blank" style="font-weight:600; color:#000; text-decoration:none;">
                                                    <?php echo esc_html( $p->get_name() ); ?> &nearr;
                                                </a><br/>
                                                <small style="color:#737373;">SKU: <?php echo esc_html( $p->get_sku() ); ?></small>
                                                <?php if ( $is_out ) : ?>
                                                    <span class="za-badge za-badge-red" style="margin-left:4px;">Out of Stock</span>
                                                <?php elseif ( $is_low ) : ?>
                                                    <span class="za-badge za-badge-red" style="margin-left:4px;">Low Stock</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color:#525252; font-size:12px;">
                                        <?php echo esc_html( ! empty( $cat_names ) ? implode( ', ', $cat_names ) : '—' ); ?>
                                    </td>
                                    <td>
                                        <strong style="font-size:13px;"><?php echo esc_html( $sold ); ?></strong> <small style="color:#737373;">pcs</small>
                                        <?php if ( $sold >= 3 ) : ?>
                                            <br/><span class="za-badge za-badge-green" style="margin-top:3px;">Best Seller</span>
                                        <?php elseif ( 0 === $sold ) : ?>
                                            <br/><small style="color:#a3a3a3; font-size:10px;">Low seller</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $disp_reg  = $p->get_regular_price();
                                        $disp_sale = $p->get_sale_price();
                                        if ( $p->is_type( 'variable' ) ) {
                                            $v_children = $p->get_children();
                                            if ( ! empty( $v_children ) ) {
                                                $first_v = wc_get_product( $v_children[0] );
                                                if ( $first_v ) {
                                                    $disp_reg  = $first_v->get_regular_price();
                                                    $disp_sale = $first_v->get_sale_price();
                                                }
                                            }
                                        }
                                        ?>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="number" form="<?php echo esc_attr( $form_id ); ?>" name="reg_price" value="<?php echo esc_attr( $disp_reg ); ?>" placeholder="Reg Tk" class="za-input" style="min-height:34px; width:92px; padding:4px 8px;" title="Regular Price" />
                                            <input type="number" form="<?php echo esc_attr( $form_id ); ?>" name="sale_price" value="<?php echo esc_attr( $disp_sale ); ?>" placeholder="Sale Tk" class="za-input" style="min-height:34px; width:92px; padding:4px 8px;" title="Sale Price" />
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ( $p->is_type( 'variable' ) ) : ?>
                                            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                                <?php foreach ( $p->get_children() as $vid ) :
                                                    $v = wc_get_product( $vid );
                                                    if ( ! $v ) continue;
                                                    $attrs = $v->get_variation_attributes();
                                                    $sz    = reset( $attrs );
                                                    ?>
                                                    <label style="font-size:11px; background:#fafafa; border:1px solid #e5e5e5; padding:4px 7px; display:inline-flex; align-items:center; gap:5px;">
                                                        <span style="font-weight:700;"><?php echo esc_html( strtoupper( $sz ) ); ?></span>
                                                        <input type="number" form="<?php echo esc_attr( $form_id ); ?>" min="0" name="var_stock[<?php echo esc_attr( $vid ); ?>]" value="<?php echo esc_attr( (int) $v->get_stock_quantity() ); ?>" style="width:48px; border:1px solid #d4d4d4; padding:2px 4px; font-size:12px; text-align:center;" />
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else : ?>
                                            <label style="font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                                                <span>Stock:</span>
                                                <input type="number" form="<?php echo esc_attr( $form_id ); ?>" min="0" name="simple_stock" value="<?php echo esc_attr( (int) $p->get_stock_quantity() ); ?>" class="za-input" style="min-height:34px; width:82px; padding:4px 8px;" />
                                            </label>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <form id="<?php echo esc_attr( $form_id ); ?>" method="post" onsubmit="return zorafeQuickUpdateProduct(event, this);" style="margin:0;">
                                                <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                                <input type="hidden" name="zorafe_admin_action" value="quick_update_product" />
                                                <input type="hidden" name="product_id" value="<?php echo esc_attr( $pid ); ?>" />
                                                <button type="submit" class="za-btn" style="padding:7px 12px;">Update</button>
                                            </form>
                                            <form method="post" onsubmit="return confirm('Delete this product?');" style="margin:0;">
                                                <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                                <input type="hidden" name="zorafe_admin_action" value="delete_product" />
                                                <input type="hidden" name="product_id" value="<?php echo esc_attr( $pid ); ?>" />
                                                <button type="submit" class="za-btn za-btn-danger" style="padding:7px 10px;">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php
    // =========================================================================
    // TAB 3: ADD NEW PRODUCT (FULL WIDTH 2-COLUMN FORM)
    // =========================================================================
    elseif ( 'add-product' === $tab ) :
        $cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
        ?>
        <div class="za-card" style="width:100%;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; border-bottom:1px solid #efefef; padding-bottom:12px;">
                <h2 style="border:none; margin:0; padding:0;">Add New Product</h2>
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'products', $base ) ); ?>" class="za-btn za-btn-outline">&larr; Back to All Products</a>
            </div>

            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                <input type="hidden" name="zorafe_admin_action" value="add_product" />

                <div class="za-grid-2">
                    <div>
                        <div class="za-field">
                            <label>Product Name *</label>
                            <input type="text" name="prod_name" required class="za-input" placeholder="e.g., Zorafe Shadow Runner Low" />
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                            <div class="za-field">
                                <label>Regular Price (Tk) *</label>
                                <input type="number" name="prod_reg_price" required class="za-input" placeholder="4850" />
                            </div>
                            <div class="za-field">
                                <label>Sale Price (Optional)</label>
                                <input type="number" name="prod_sale_price" class="za-input" placeholder="4250" />
                            </div>
                            <div class="za-field">
                                <label>SKU (Auto if empty)</label>
                                <input type="text" name="prod_sku" class="za-input" placeholder="ZRF-SNK-009" />
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <div class="za-field">
                                <label>Brand (For PLP Filter)</label>
                                <input type="text" name="prod_brand" class="za-input" placeholder="e.g., Zorafe, Air Jordan, Nike, New Balance" />
                            </div>
                            <div class="za-field">
                                <label>Color (For PLP Filter)</label>
                                <input type="text" name="prod_color" class="za-input" placeholder="e.g., Triple Black, Chalk White" />
                            </div>
                        </div>

                        <div class="za-field" id="za-cat-manager-wrap">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                                <label style="margin:0;">Categories</label>
                                <a href="<?php echo esc_url( add_query_arg( 'tab', 'categories', $base ) ); ?>" style="font-size:11px; font-weight:600; color:#525252; text-decoration:underline;">Manage Categories &rarr;</a>
                            </div>

                            <div id="za-prod-cat-list" style="display:flex; flex-wrap:wrap; gap:10px; padding:12px; border:1px solid #e5e5e5; background:#fafafa;">
                                <?php
                                if ( ! is_wp_error( $cats ) ) : foreach ( $cats as $c ) :
                                    $cat_label = $c->name;
                                    if ( $c->parent ) {
                                        $p_term = get_term( (int) $c->parent, 'product_cat' );
                                        if ( $p_term && ! is_wp_error( $p_term ) ) {
                                            $cat_label = $p_term->name . ' → ' . $c->name;
                                        }
                                    }
                                    ?>
                                    <label class="za-cat-item" data-term-id="<?php echo esc_attr( $c->term_id ); ?>" style="display:inline-flex; align-items:center; gap:5px; text-transform:none; font-size:12px; margin:0; cursor:pointer;">
                                        <input type="checkbox" class="za-prod-cat-cb" name="prod_cats[]" value="<?php echo esc_attr( $c->term_id ); ?>" />
                                        <span><?php echo esc_html( $cat_label ); ?></span>
                                    </label>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>

                        <div class="za-field">
                            <label>Description</label>
                            <textarea name="prod_desc" rows="5" class="za-textarea" placeholder="Material, fit, comfort details..."></textarea>
                        </div>
                    </div>

                    <div>
                        <div class="za-field">
                            <label>Stock Mode</label>
                            <div style="display:flex; gap:16px; margin-bottom:10px; font-size:13px;">
                                <label style="display:inline-flex; align-items:center; gap:6px; text-transform:none; cursor:pointer;">
                                    <input type="radio" name="stock_mode" value="sizes" checked onchange="document.getElementById('za-sizes-wrap').style.display='block'; document.getElementById('za-onesize-wrap').style.display='none';" />
                                    Sneaker Sizes (Size-Wise Stock)
                                </label>
                                <label style="display:inline-flex; align-items:center; gap:6px; text-transform:none; cursor:pointer;">
                                    <input type="radio" name="stock_mode" value="simple" onchange="document.getElementById('za-sizes-wrap').style.display='none'; document.getElementById('za-onesize-wrap').style.display='block';" />
                                    One Size (Sneacare / Accessories)
                                </label>
                            </div>

                            <div id="za-sizes-wrap">
                                <div class="za-size-grid">
                                    <?php foreach ( array( '39', '40', '41', '42', '43', '44', '45', '46' ) as $sz ) : ?>
                                        <div class="za-size-box">
                                            <span>Size <?php echo esc_html( $sz ); ?></span>
                                            <input type="number" min="0" name="size_qty[<?php echo esc_attr( $sz ); ?>]" class="za-input" style="min-height:32px; text-align:center;" placeholder="Qty" />
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <small style="color:#737373; display:block; margin-top:5px;">Leave a size blank if you don't sell it. Enter 0 for Out of Stock.</small>
                            </div>

                            <div id="za-onesize-wrap" style="display:none;">
                                <input type="number" min="0" name="one_size_stock" class="za-input" value="15" placeholder="Total Stock Quantity" />
                            </div>
                        </div>

                        <div class="za-field">
                            <label>Main Photo</label>
                            <input type="file" name="prod_image" accept="image/*" class="za-input" />
                        </div>

                        <div class="za-field">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                                <label style="margin:0;">Gallery Photos (Multiple)</label>
                                <button type="button" onclick="document.getElementById('za-gallery-picker').click();" class="za-btn za-btn-outline" style="padding:5px 12px; font-size:10px;">
                                    + Add Photos
                                </button>
                            </div>
                            <input type="file" id="za-gallery-input" name="prod_gallery[]" accept="image/*" multiple style="display:none;" />
                            <input type="file" id="za-gallery-picker" accept="image/*" multiple onchange="zorafeAppendGalleryFiles(this)" style="display:none;" />
                            <div id="za-gallery-file-list" style="display:flex; flex-direction:column; gap:6px; border:1px solid #e5e5e5; background:#fafafa; padding:10px; min-height:46px;">
                                <span id="za-gallery-empty" style="font-size:12px; color:#737373;">No gallery photos selected. Click &ldquo;+ Add Photos&rdquo; to add one or multiple photos.</span>
                            </div>
                        </div>

                        <button type="submit" class="za-btn" style="width:100%; padding:13px 18px;">Publish Product</button>
                    </div>
                </div>
            </form>
        </div>

    <?php
    // =========================================================================
    // TAB 3: HERO BANNERS
    // =========================================================================
    elseif ( 'banners' === $tab ) :
        $banners = get_posts( array(
            'post_type'      => 'zorafe_banner',
            'posts_per_page' => 20,
            'post_status'    => 'publish',
            'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
        ) );
        ?>
        <div class="za-grid-2" style="align-items:start;">
            <!-- Left Column: Simple Non-Tech Friendly Form -->
            <div class="za-card">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:14px;">
                    <h2 id="za-banner-form-heading" style="margin:0; border:none; padding:0;">Add New Hero Banner</h2>
                    <button type="button" id="za-banner-cancel-edit" onclick="zorafeResetBannerForm()" style="display:none; padding:5px 10px; font-size:11px; font-weight:600; border:1px solid #d4d4d4; background:#fff; border-radius:6px; cursor:pointer;">Cancel Edit</button>
                </div>

                <form method="post" enctype="multipart/form-data" id="za-banner-main-form">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="add_banner" />
                    <input type="hidden" name="banner_id" id="za-banner-edit-id" value="0" />
                    <input type="hidden" name="banner_style" id="za-banner-style-select" value="editorial" />
                    <input type="hidden" name="banner_image_fit" id="za-banner-fit-select" value="contain" />

                    <!-- Step 1: Layout Type Cards -->
                    <div class="za-field">
                        <label>1. Choose Banner Style</label>
                        <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:8px;">
                            <button type="button" class="za-layout-card" data-layout="editorial" onclick="zorafePickBannerLayout('editorial')" style="padding:10px 8px; border:2px solid #111; background:#111; color:#fff; border-radius:8px; text-align:left; cursor:pointer;">
                                <div style="font-size:12px; font-weight:700;">Photo + Text</div>
                                <div style="font-size:10px; opacity:0.8; margin-top:2px;">Image with headline &amp; button</div>
                            </button>
                            <button type="button" class="za-layout-card" data-layout="poster" onclick="zorafePickBannerLayout('poster')" style="padding:10px 8px; border:1px solid #d4d4d4; background:#fff; color:#111; border-radius:8px; text-align:left; cursor:pointer;">
                                <div style="font-size:12px; font-weight:700;">Full Poster</div>
                                <div style="font-size:10px; opacity:0.7; margin-top:2px;">Image only</div>
                            </button>
                            <button type="button" class="za-layout-card" data-layout="overlay" onclick="zorafePickBannerLayout('overlay')" style="padding:10px 8px; border:1px solid #d4d4d4; background:#fff; color:#111; border-radius:8px; text-align:left; cursor:pointer;">
                                <div style="font-size:12px; font-weight:700;">Photo Overlay</div>
                                <div style="font-size:10px; opacity:0.7; margin-top:2px;">Centered text over full photo</div>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Upload Photo + Built-In Background Remover -->
                    <div class="za-field">
                        <label>2. Upload Banner Image <span id="za-banner-img-hint" style="font-weight:400; color:#737373;"></span></label>
                        <input type="file" id="za-banner-file-input" name="banner_image" accept="image/*" class="za-input" onchange="zorafeHandleBannerFilePreview(this)" />
                        <div id="za-bg-tools-bar" style="display:none; margin-top:8px; padding:9px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                                <button type="button" id="za-btn-fast-rembg" onclick="zorafeRemoveBgFast(this)" style="padding:6px 12px; font-size:11px; font-weight:700; border-radius:6px; border:1px solid #111; background:#111; color:#fff; cursor:pointer;">&#9889; Remove Photo Background</button>
                                <button type="button" id="za-btn-reset-bg" onclick="zorafeResetBannerOriginalImg()" style="display:none; padding:6px 10px; font-size:11px; font-weight:600; border-radius:6px; border:1px solid #fca5a5; background:#fff; color:#b91c1c; cursor:pointer;">Reset Original</button>
                            </div>
                            <div id="za-bg-tol-wrap" style="display:none; align-items:center; gap:8px; margin-top:7px;">
                                <label style="font-size:10px; font-weight:600; color:#475569; margin:0; white-space:nowrap;">Edge Cleanup:</label>
                                <input type="range" id="za-bg-tol-slider" min="15" max="85" value="38" oninput="zorafeRemoveBgFast(null)" style="flex:1; cursor:pointer;" />
                            </div>
                            <p id="za-bg-status-msg" style="margin:6px 0 0; font-size:11px; color:#475569; line-height:1.4;"></p>
                        </div>
                        <div id="za-poster-extra-fields" style="display:none; margin-top:10px; padding:10px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
                            <div class="za-field" style="margin-bottom:10px;">
                                <label>Mobile Poster Image (Optional)</label>
                                <input type="file" id="za-banner-mobile-file-input" name="banner_mobile_image" accept="image/*" class="za-input" onchange="zorafeHandleBannerMobilePreview(this)" />
                            </div>
                            <div class="za-field" style="margin-bottom:0;">
                                <label>Header Contrast on Poster</label>
                                <select id="za-poster-theme-sync" class="za-select" onchange="document.getElementById('za-banner-theme-select').value=this.value; zorafeUpdateBannerPreview();">
                                    <option value="dark">White Header Text (for Dark Poster)</option>
                                    <option value="light">Black Header Text (for Light Poster)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="za-banner-text-fields">
                        <!-- Step 3: Background Color + Photo Fit -->
                        <div class="za-field" id="za-banner-bg-row">
                            <label>3. Background Color</label>
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <button type="button" onclick="zorafePickBannerPreset('#111111','dark')" style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid #d4d4d4;background:#fff;font-size:11px;font-weight:600;cursor:pointer;"><span style="width:14px;height:14px;border-radius:999px;background:#111111;display:inline-block;"></span>Black</button>
                                <button type="button" onclick="zorafePickBannerPreset('#1e293b','dark')" style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid #d4d4d4;background:#fff;font-size:11px;font-weight:600;cursor:pointer;"><span style="width:14px;height:14px;border-radius:999px;background:#1e293b;display:inline-block;"></span>Navy</button>
                                <button type="button" onclick="zorafePickBannerPreset('#e5e5e5','light')" style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid #d4d4d4;background:#fff;font-size:11px;font-weight:600;cursor:pointer;"><span style="width:14px;height:14px;border-radius:999px;background:#e5e5e5;border:1px solid #bbb;display:inline-block;"></span>Light Grey</button>
                                <button type="button" onclick="zorafePickBannerPreset('#b3b3b3','light')" style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid #d4d4d4;background:#fff;font-size:11px;font-weight:600;cursor:pointer;"><span style="width:14px;height:14px;border-radius:999px;background:#b3b3b3;display:inline-block;"></span>Silver</button>
                                <button type="button" onclick="zorafePickBannerPreset('#ffffff','light')" style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid #d4d4d4;background:#fff;font-size:11px;font-weight:600;cursor:pointer;"><span style="width:14px;height:14px;border-radius:999px;background:#ffffff;border:1px solid #bbb;display:inline-block;"></span>White</button>
                                <input type="color" id="za-banner-bg-input" name="banner_bg_color" value="#111111" title="Custom Color" style="padding:1px; width:34px; height:30px; border:1px solid #d4d4d4; border-radius:6px; cursor:pointer;" oninput="zorafeAutoContrastFromColor(this.value)" />
                            </div>
                        </div>

                        <div class="za-field" id="za-banner-fit-row">
                            <label>Photo Fit Style</label>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                <button type="button" class="za-fit-card" data-fit="contain" onclick="zorafePickBannerFit('contain')" style="padding:8px 10px; border:2px solid #111; background:#111; color:#fff; border-radius:6px; font-size:11px; font-weight:600; cursor:pointer;">Product Cutout (No Crop)</button>
                                <button type="button" class="za-fit-card" data-fit="cover" onclick="zorafePickBannerFit('cover')" style="padding:8px 10px; border:1px solid #d4d4d4; background:#fff; color:#111; border-radius:6px; font-size:11px; font-weight:600; cursor:pointer;">Model / Full-Bleed Photo</button>
                            </div>
                        </div>

                        <!-- Step 4: Main Text & Button -->
                        <div class="za-field">
                            <label>4. Main Headline *</label>
                            <input type="text" id="za-banner-title-input" name="banner_title" required class="za-input" placeholder="Monochrome Culture." oninput="zorafeUpdateBannerPreview()" />
                        </div>
                        <div class="za-field">
                            <label>Button Text</label>
                            <input type="text" id="za-banner-cta-input" name="banner_cta_text" class="za-input" value="SHOP NOW" oninput="zorafeUpdateBannerPreview()" />
                        </div>

                        <!-- Optional Advanced Text -->
                        <details style="margin:10px 0 14px; padding:10px 12px; background:#fafafa; border:1px solid #e5e5e5; border-radius:8px;">
                            <summary style="font-size:12px; font-weight:600; color:#111; cursor:pointer;">+ Extra Options (Subtitle, Top Tag, Watermark, Text Color)</summary>
                            <div style="margin-top:12px;">
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                                    <div class="za-field">
                                        <label>Small Top Label</label>
                                        <input type="text" id="za-banner-eyebrow-input" name="banner_eyebrow" class="za-input" placeholder="NEW DROP 01" oninput="zorafeUpdateBannerPreview()" />
                                    </div>
                                    <div class="za-field">
                                        <label>Watermark (Cutout Mode)</label>
                                        <input type="text" id="za-banner-watermark-input" name="banner_watermark" class="za-input" placeholder="MONO" oninput="zorafeUpdateBannerPreview()" />
                                    </div>
                                </div>
                                <div class="za-field">
                                    <label>Subtitle</label>
                                    <input type="text" id="za-banner-sub-input" name="banner_subtitle" class="za-input" placeholder="LIMITED SNEAKER DROPS FOR BANGLADESH" oninput="zorafeUpdateBannerPreview()" />
                                </div>
                                <div class="za-field">
                                    <label>Text Color Override</label>
                                    <select id="za-banner-theme-select" name="banner_theme" class="za-select" onchange="zorafeUpdateBannerPreview()">
                                        <option value="dark">White Text (for Dark BG)</option>
                                        <option value="light">Black Text (for Light BG)</option>
                                    </select>
                                </div>
                                <div class="za-field" style="margin-bottom:0; margin-top:8px;">
                                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
                                        <input type="checkbox" id="za-banner-blend-input" name="banner_blend_white" value="1" onchange="zorafeUpdateBannerPreview()" />
                                        <span>Auto Remove White Background (for white JPGs on light banners)</span>
                                    </label>
                                </div>
                            </div>
                        </details>
                    </div>

                    <div class="za-field">
                        <label>Button / Banner Click Link</label>
                        <input type="text" id="za-banner-link-input" name="banner_cta_link" class="za-input" value="<?php echo esc_attr( home_url( '/shop/' ) ); ?>" />
                    </div>
                    <button type="submit" id="za-banner-submit-btn" class="za-btn" style="width:100%;">Publish Banner</button>
                </form>
            </div>

            <!-- Right Column: Top-Right Sticky Live Preview + Active Banners -->
            <div style="display:flex; flex-direction:column; gap:16px;">
                <div class="za-card" style="position:sticky; top:20px; z-index:10; margin-bottom:0;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                        <h2 style="margin:0; border:none; padding:0; font-size:15px;">Live Banner Preview</h2>
                        <div style="display:flex; gap:6px;">
                            <button type="button" id="za-pv-btn-desktop" onclick="zorafeSetPreviewMode('desktop')" style="padding:4px 12px; font-size:11px; font-weight:600; border-radius:999px; border:1px solid #111; background:#111; color:#fff; cursor:pointer;">Laptop</button>
                            <button type="button" id="za-pv-btn-mobile" onclick="zorafeSetPreviewMode('mobile')" style="padding:4px 12px; font-size:11px; font-weight:600; border-radius:999px; border:1px solid #d4d4d4; background:#fff; color:#111; cursor:pointer;">Mobile</button>
                        </div>
                    </div>
                    <div style="background:#f4f4f5; padding:12px; border-radius:8px; border:1px solid #e5e5e5;">
                        <div id="za-banner-preview-stage" style="position:relative; width:100%; height:220px; border-radius:6px; overflow:hidden; background:#111111; color:#ffffff; display:flex; align-items:center; justify-content:space-between; padding:18px 22px; box-sizing:border-box; margin:0 auto; transition:all 0.2s ease;">
                            <div id="za-pv-wm" style="position:absolute; right:24px; top:50%; transform:translateY(-50%); font-size:48px; font-weight:800; letter-spacing:0.04em; color:rgba(255,255,255,0.08); pointer-events:none; user-select:none; z-index:1; display:none;">MONO</div>
                            <div id="za-pv-text" style="position:relative; z-index:4; max-width:54%;">
                                <div id="za-pv-eyebrow" style="font-size:9px; font-weight:600; letter-spacing:0.2em; text-transform:uppercase; color:#a3a3a3; margin-bottom:4px;">NEW DROP 01</div>
                                <div id="za-pv-title" style="font-family:Georgia, serif; font-size:24px; font-weight:500; line-height:1; color:#f5f5f5;">Monochrome Culture.</div>
                                <div id="za-pv-sub" style="font-size:9px; letter-spacing:0.14em; text-transform:uppercase; color:#a3a3a3; margin-top:6px;">LIMITED SNEAKER DROPS</div>
                                <span id="za-pv-btn" style="display:inline-block; margin-top:12px; padding:6px 16px; border-radius:999px; font-size:9px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; background:#d4d4d4; color:#111111;">SHOP NOW</span>
                            </div>
                            <div id="za-pv-media" style="position:absolute; top:0; right:0; bottom:0; width:58%; height:100%; overflow:hidden; display:flex; align-items:center; justify-content:center; -webkit-mask-image:linear-gradient(to right, transparent 0%, #000 34%, #000 100%); mask-image:linear-gradient(to right, transparent 0%, #000 34%, #000 100%); z-index:2;">
                                <img id="za-pv-img" src="https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=800&q=80" alt="" style="width:100%; height:100%; object-fit:cover; display:block;" />
                            </div>
                            <div id="za-pv-scrim" style="display:none; position:absolute; left:0; right:0; bottom:0; height:58%; z-index:3; pointer-events:none; background:linear-gradient(to top, rgba(0,0,0,0.82), rgba(0,0,0,0));"></div>
                        </div>
                    </div>
                </div>

                <div class="za-card" style="margin-bottom:0;">
                    <h2 style="margin:0 0 12px 0;">Active Hero Banners</h2>
                    <?php if ( empty( $banners ) ) : ?>
                        <p style="color:#737373;">No banners yet.</p>
                    <?php else : $b_total = count( $banners ); foreach ( $banners as $b_idx => $b ) :
                        $img       = get_the_post_thumbnail_url( $b->ID, 'large' ) ?: '';
                        $b_mob_id  = (int) get_post_meta( $b->ID, '_zorafe_banner_mobile_image_id', true );
                        $b_mob_img = $b_mob_id ? ( wp_get_attachment_image_url( $b_mob_id, 'large' ) ?: '' ) : '';
                        $b_style   = get_post_meta( $b->ID, '_zorafe_banner_style', true ) ?: 'editorial';
                        $b_theme   = get_post_meta( $b->ID, '_zorafe_banner_theme', true ) ?: 'dark';
                        $b_bg      = get_post_meta( $b->ID, '_zorafe_banner_bg_color', true ) ?: '#111111';
                        $b_fit     = get_post_meta( $b->ID, '_zorafe_banner_image_fit', true ) ?: 'contain';
                        $b_blend   = ( '1' === get_post_meta( $b->ID, '_zorafe_banner_blend_white', true ) );
                        $b_eyebrow = get_post_meta( $b->ID, '_zorafe_banner_eyebrow', true ) ?: '';
                        $b_wm      = get_post_meta( $b->ID, '_zorafe_banner_watermark', true ) ?: '';
                        $b_sub     = get_post_meta( $b->ID, '_zorafe_banner_subtitle', true ) ?: '';
                        $b_cta     = get_post_meta( $b->ID, '_zorafe_banner_cta_text', true ) ?: 'SHOP NOW';
                        $b_link    = get_post_meta( $b->ID, '_zorafe_banner_cta_link', true ) ?: home_url( '/shop/' );
                        $b_payload = wp_json_encode( array(
                            'id'          => $b->ID,
                            'title'       => $b->post_title,
                            'style'       => $b_style,
                            'theme'       => $b_theme,
                            'bgColor'     => $b_bg,
                            'imageFit'    => $b_fit,
                            'blendWhite'  => $b_blend,
                            'eyebrow'     => $b_eyebrow,
                            'watermark'   => $b_wm,
                            'subtitle'    => $b_sub,
                            'ctaText'     => $b_cta,
                            'ctaLink'     => $b_link,
                            'image'       => $img,
                            'mobileImage' => $b_mob_img,
                        ) );
                        ?>
                        <div class="za-banner-row" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding:10px 0; border-bottom:1px solid #efefef;">
                            <?php if ( $img ) : ?>
                                <img src="<?php echo esc_url( $img ); ?>" alt="" style="width:88px; height:54px; object-fit:cover; border:1px solid #e5e5e5; border-radius:4px;" />
                            <?php endif; ?>
                            <div style="flex:1; min-width:140px;">
                                <strong style="font-size:13px;"><?php echo esc_html( $b->post_title ); ?></strong>
                                <div style="font-size:11px; color:#737373; margin-top:2px;">
                                    <?php echo esc_html( ucfirst( $b_style ) ); ?> &middot;
                                    <span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:<?php echo esc_attr( $b_bg ); ?>;border:1px solid #ccc;vertical-align:middle;"></span>
                                </div>
                            </div>
                            <div style="display:flex; align-items:center; gap:4px;">
                                <?php if ( $b_idx > 0 ) : ?>
                                <form method="post" style="margin:0;">
                                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                    <input type="hidden" name="zorafe_admin_action" value="move_banner" />
                                    <input type="hidden" name="post_id" value="<?php echo esc_attr( $b->ID ); ?>" />
                                    <input type="hidden" name="direction" value="up" />
                                    <button type="submit" title="Move Up" class="za-btn za-btn-outline" style="padding:4px 8px; font-size:11px;">&uarr;</button>
                                </form>
                                <?php endif; ?>
                                <?php if ( $b_idx < $b_total - 1 ) : ?>
                                <form method="post" style="margin:0;">
                                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                    <input type="hidden" name="zorafe_admin_action" value="move_banner" />
                                    <input type="hidden" name="post_id" value="<?php echo esc_attr( $b->ID ); ?>" />
                                    <input type="hidden" name="direction" value="down" />
                                    <button type="submit" title="Move Down" class="za-btn za-btn-outline" style="padding:4px 8px; font-size:11px;">&darr;</button>
                                </form>
                                <?php endif; ?>
                                <button type="button" onclick='zorafeEditBanner(<?php echo esc_attr( $b_payload ); ?>)' class="za-btn za-btn-outline" style="padding:5px 10px; font-size:11px;">Edit</button>
                                <form method="post" style="margin:0;" onsubmit="return confirm('Remove this banner?');">
                                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                    <input type="hidden" name="zorafe_admin_action" value="delete_post" />
                                    <input type="hidden" name="post_id" value="<?php echo esc_attr( $b->ID ); ?>" />
                                    <button type="submit" class="za-btn za-btn-danger" style="padding:5px 9px; font-size:11px;">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

    <?php
    // =========================================================================
    // TAB 4: DEAL OF THE DAY
    // =========================================================================
    elseif ( 'deal' === $tab ) :
        $deal_enabled   = ( '0' !== get_option( 'zorafe_deal_enabled', '1' ) );
        $cur_deal_style = get_option( 'zorafe_deal_style', 'editorial' );
        $cur_deal_title = get_option( 'zorafe_deal_title', 'A NEW STANDARD OF TIMELESS SNEAKERS' );
        $cur_deal_sub   = get_option( 'zorafe_deal_subtitle', 'Discover curated monochrome silhouettes crafted for everyday street rotation in Bangladesh.' );
        $cur_deal_pid   = (int) get_option( 'zorafe_deal_product_id', 0 );
        $cur_deal_img   = get_option( 'zorafe_deal_banner_img', '' );
        $cur_deal_link  = get_option( 'zorafe_deal_custom_link', '' );
        $cur_deal_end   = get_option( 'zorafe_deal_end_time', '' );
        $deal_prod_obj  = ( $cur_deal_pid && function_exists( 'wc_get_product' ) ) ? wc_get_product( $cur_deal_pid ) : ( ! empty( $all_products ) ? $all_products[0] : null );
        $deal_prod_img  = $deal_prod_obj ? ( wp_get_attachment_image_url( $deal_prod_obj->get_image_id(), 'medium' ) ?: wc_placeholder_img_src() ) : '';
        $deal_prev_img  = ! empty( $cur_deal_img ) ? $cur_deal_img : $deal_prod_img;
        $style_labels   = array(
            'editorial' => 'Type 1: Classic Dark Editorial',
            'poster'    => 'Type 2: Graphic Poster',
            'split'     => 'Type 3: Split Studio',
        );
        ?>
        <div class="za-card" style="width:100%;">
            <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:12px; border-bottom:1px solid #efefef; padding-bottom:14px; margin-bottom:18px;">
                <div>
                    <h2 style="border:none; margin:0 0 4px 0; padding:0;">Deal of the Day Banner</h2>
                    <p style="font-size:12px; color:#525252; margin:0;">
                        Manage the homepage Deal of the Day banner. Click <strong>Edit</strong> or <strong>Remove</strong> below.
                    </p>
                </div>
                <button type="button" class="za-btn" onclick="zorafeOpenDealForm(false)">+ Add Deal Banner</button>
            </div>

            <!-- Collapsible Add / Edit Deal Banner Form -->
            <div id="za-deal-form-wrap" style="display:none; border:1px solid #000000; background:#fafafa; padding:18px; margin-bottom:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <strong id="za-deal-form-heading" style="font-size:13px; letter-spacing:0.08em; text-transform:uppercase;">Edit Deal of the Day</strong>
                    <button type="button" class="za-link-btn" onclick="zorafeCloseDealForm()">Cancel</button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="save_deal_of_day" />

                    <div class="za-grid-2">
                        <div>
                            <div class="za-field">
                                <label>Deal Layout Type</label>
                                <select name="deal_style" id="za-deal-style-select" class="za-select" onchange="zorafeToggleDealStyleFields(this.value)">
                                    <option value="editorial" <?php selected( $cur_deal_style, 'editorial' ); ?>>Type 1: Classic Dark Editorial (Badge + Countdown + Product Card)</option>
                                    <option value="poster" <?php selected( $cur_deal_style, 'poster' ); ?>>Type 2: Full-Color Graphic Poster (Clickable Image Only)</option>
                                    <option value="split" <?php selected( $cur_deal_style, 'split' ); ?>>Type 3: Split Studio Showcase (Light Left Text + Right Image)</option>
                                </select>
                            </div>

                            <div id="za-deal-text-fields" style="<?php echo 'poster' === $cur_deal_style ? 'display:none;' : ''; ?>">
                                <div class="za-field">
                                    <label>Deal Headline</label>
                                    <input type="text" name="deal_title" value="<?php echo esc_attr( $cur_deal_title ); ?>" class="za-input" />
                                </div>
                                <div class="za-field">
                                    <label>Deal Subtitle</label>
                                    <input type="text" name="deal_subtitle" value="<?php echo esc_attr( $cur_deal_sub ); ?>" class="za-input" />
                                </div>
                            </div>

                            <div class="za-field">
                                <label>Countdown End Date &amp; Time (Optional &mdash; blank = midnight auto-reset)</label>
                                <input type="datetime-local" name="deal_end_time" value="<?php echo esc_attr( $cur_deal_end ); ?>" class="za-input" />
                            </div>
                        </div>

                        <div>
                            <div class="za-field">
                                <label>Featured Deal Product (Link + Price + Fallback Photo)</label>
                                <select name="deal_product_id" class="za-select">
                                    <option value="0">Auto (Latest Product)</option>
                                    <?php foreach ( $all_products as $dp ) : ?>
                                        <option value="<?php echo esc_attr( $dp->get_id() ); ?>" <?php selected( $cur_deal_pid, $dp->get_id() ); ?>>
                                            <?php echo esc_html( $dp->get_name() ); ?> (Tk <?php echo esc_html( $dp->get_price() ); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="za-field">
                                <label>Custom Deal Banner / Poster Image (Optional)</label>
                                <?php if ( ! empty( $cur_deal_img ) ) : ?>
                                    <div style="margin-bottom:8px; display:flex; align-items:center; gap:10px;">
                                        <img src="<?php echo esc_url( $cur_deal_img ); ?>" alt="" style="width:96px; height:58px; object-fit:cover; border:1px solid #e5e5e5;" />
                                        <label style="display:inline-flex; align-items:center; gap:6px; text-transform:none; font-size:12px; color:#dc2626; margin:0; cursor:pointer;">
                                            <input type="checkbox" name="clear_deal_banner_img" value="1" />
                                            Remove custom image (use product photo)
                                        </label>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="deal_banner_image" accept="image/*" class="za-input" style="padding:5px;" />
                            </div>

                            <div class="za-field">
                                <label>Custom Target Link (Optional — overrides product URL)</label>
                                <input type="url" name="deal_custom_link" value="<?php echo esc_attr( $cur_deal_link ); ?>" class="za-input" placeholder="https://... (leave blank to link to selected product)" />
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; gap:10px; margin-top:8px;">
                        <button type="submit" class="za-btn">Save Deal Banner</button>
                        <button type="button" class="za-btn za-btn-outline" onclick="zorafeCloseDealForm()">Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Active Deal Banner Preview Card with Edit + Remove Buttons -->
            <div id="za-deal-active-area">
                <?php if ( $deal_enabled ) : ?>
                    <div id="za-active-deal-card" class="za-deal-card" style="border:1px solid #e5e5e5; background:#fafafa; padding:16px;">
                        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; margin-bottom:14px;">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                <span class="za-badge za-badge-green">Active on Homepage</span>
                                <span class="za-badge"><?php echo esc_html( $style_labels[ $cur_deal_style ] ?? 'Type 1' ); ?></span>
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <button type="button" class="za-btn za-btn-outline" style="padding:6px 12px;" onclick="zorafeOpenDealForm(true)">Edit</button>
                                <button type="button" class="za-btn za-btn-danger" style="padding:6px 12px;" onclick="zorafeAskRemoveDealBanner()">Remove</button>
                            </div>
                        </div>

                        <?php if ( 'poster' === $cur_deal_style ) : ?>
                            <div style="position:relative; overflow:hidden; background:#f5f5f5; border:1px solid #e5e5e5; min-height:220px;">
                                <?php if ( $deal_prev_img ) : ?>
                                    <img src="<?php echo esc_url( $deal_prev_img ); ?>" alt="" style="width:100%; height:260px; object-fit:cover; display:block;" />
                                <?php else : ?>
                                    <div style="padding:40px; text-align:center; color:#737373;">Upload a Custom Deal Poster image to preview full-color graphic poster.</div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ( 'split' === $cur_deal_style ) : ?>
                            <div style="background:#f5f4f0; border:1px solid #e5e5e5; color:#000; padding:22px; min-height:240px; display:flex; align-items:center; justify-content:space-between; gap:16px;">
                                <div style="max-width:55%;">
                                    <span style="display:inline-block; background:#e60000; color:#fff; font-size:9px; font-weight:700; letter-spacing:0.16em; padding:3px 8px; text-transform:uppercase;">DEAL OF THE DAY</span>
                                    <h3 style="color:#000; border:none; margin:10px 0 6px; padding:0; font-size:20px; line-height:1.2;"><?php echo esc_html( $cur_deal_title ); ?></h3>
                                    <p style="font-size:11px; color:#525252; margin:0 0 12px; line-height:1.5;"><?php echo esc_html( $cur_deal_sub ); ?></p>
                                    <span style="display:inline-block; background:#000; color:#fff; font-size:10px; font-weight:700; padding:7px 14px; text-transform:uppercase;">Shop Deal</span>
                                </div>
                                <?php if ( $deal_prev_img ) : ?>
                                    <img src="<?php echo esc_url( $deal_prev_img ); ?>" alt="" style="width:42%; height:200px; object-fit:cover; display:block; border:1px solid #e5e5e5;" />
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div style="position:relative; overflow:hidden; background:#000; color:#fff; padding:22px; min-height:260px; display:flex; align-items:center; justify-content:space-between; gap:16px;">
                                <div style="position:relative; z-index:1; max-width:58%;">
                                    <span style="display:inline-block; background:#e60000; color:#fff; font-size:9px; font-weight:700; letter-spacing:0.16em; padding:3px 8px; text-transform:uppercase;">DEAL OF THE DAY</span>
                                    <h3 style="color:#fff; border:none; margin:10px 0 6px; padding:0; font-size:20px; line-height:1.2;"><?php echo esc_html( $cur_deal_title ); ?></h3>
                                    <p style="font-size:11px; color:#d4d4d4; margin:0 0 12px; line-height:1.5;"><?php echo esc_html( $cur_deal_sub ); ?></p>
                                    <span style="display:inline-block; background:#fff; color:#000; font-size:10px; font-weight:700; padding:6px 14px; border-radius:999px; text-transform:uppercase;">Shop Deal</span>
                                </div>
                                <?php if ( $deal_prod_obj ) : ?>
                                    <div style="position:relative; z-index:1; width:130px; flex-shrink:0; background:#eff1f5; color:#000; padding:8px;">
                                        <img src="<?php echo esc_url( $deal_prev_img ); ?>" alt="" style="width:100%; height:120px; object-fit:cover; display:block;" />
                                        <div style="margin-top:6px; font-size:10px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo esc_html( $deal_prod_obj->get_name() ); ?></div>
                                        <div style="font-size:10px; color:#404040;">Tk <?php echo esc_html( $deal_prod_obj->get_price() ); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <div style="border:1px dashed #d4d4d4; background:#fafafa; padding:28px; text-align:center; color:#737373;">
                        Deal of the Day banner is currently removed from the homepage. Click <strong>+ Add Deal Banner</strong> above to set one up.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Remove Deal Banner Confirmation Modal -->
        <div id="za-deal-confirm-modal" class="za-modal-backdrop" style="display:none;" role="dialog" aria-modal="true">
            <div class="za-modal-card">
                <h3 class="za-modal-title">Remove Deal Banner</h3>
                <p class="za-modal-desc">Are you sure you want to remove the Deal of the Day banner from the homepage?</p>
                <p id="za-deal-confirm-err" style="display:none; font-size:12px; color:#dc2626; margin:0 0 12px 0;"></p>
                <div class="za-modal-actions">
                    <button type="button" class="za-btn za-btn-outline" onclick="zorafeCloseRemoveDealModal()">Cancel</button>
                    <button type="button" id="za-deal-confirm-ok" class="za-btn za-btn-danger" onclick="zorafeConfirmRemoveDealBanner()">OK</button>
                </div>
            </div>
        </div>

    <?php
    // =========================================================================
    // TAB 5: CATEGORIES MANAGER (ADD, EDIT, DELETE + COVER PHOTOS)
    // =========================================================================
    elseif ( 'categories' === $tab ) :
        $default_cat_id = (int) get_option( 'default_product_cat', 0 );
        $all_cats       = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'orderby'    => 'menu_order',
            'order'      => 'ASC',
        ) );
        $parent_cats    = array();
        if ( ! is_wp_error( $all_cats ) ) {
            foreach ( $all_cats as $ct ) {
                if ( 0 === (int) $ct->parent && 'uncategorized' !== $ct->slug ) {
                    $parent_cats[] = $ct;
                }
            }
        }
        ?>
        <div class="za-grid-2" style="align-items:start;">
            <!-- Left: Add / Edit Category Form -->
            <div class="za-card">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                    <h2 id="za-cat-form-heading" style="margin:0; border:none; padding:0;">Add New Category</h2>
                    <button type="button" id="za-cat-cancel-edit" onclick="zorafeResetCategoryForm()" style="display:none; padding:5px 10px; font-size:11px; font-weight:600; border:1px solid #d4d4d4; background:#fff; border-radius:6px; cursor:pointer;">Cancel Edit</button>
                </div>
                <p style="font-size:12px; color:#525252; margin-top:0; margin-bottom:14px;">Categories added here appear in the Header Navigation and Homepage Shop by Category grid.</p>

                <form method="post" enctype="multipart/form-data" id="za-cat-main-form">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="save_category" />
                    <input type="hidden" name="cat_id" id="za-cat-edit-id" value="0" />

                    <div class="za-field">
                        <label>Category Name *</label>
                        <input type="text" name="cat_name" id="za-cat-name-input" required class="za-input" placeholder="e.g. Sneakers, Punjabi, Watches" />
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 110px; gap:10px;">
                        <div class="za-field">
                            <label>Menu Placement</label>
                            <select name="cat_parent" id="za-cat-parent-select" class="za-select">
                                <option value="0">Main Header Category</option>
                                <?php foreach ( $parent_cats as $pc ) : ?>
                                    <option value="<?php echo esc_attr( $pc->term_id ); ?>">Inside: <?php echo esc_html( $pc->name ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="za-field">
                            <label>Order</label>
                            <input type="number" name="cat_order" id="za-cat-order-input" value="0" min="0" class="za-input" />
                        </div>
                    </div>

                    <div class="za-field">
                        <label>Category Cover Photo (16:9 Landscape recommended)</label>
                        <div id="za-cat-img-preview-wrap" style="display:none; align-items:center; gap:10px; margin-bottom:8px;">
                            <img id="za-cat-img-preview" src="" alt="" style="width:96px; height:54px; object-fit:cover; border:1px solid #d4d4d4; border-radius:4px;" />
                            <span style="font-size:11px; color:#525252;">Current cover photo (upload new to replace)</span>
                        </div>
                        <input type="file" name="cat_image" id="za-cat-file-input" accept="image/*" class="za-input" onchange="zorafePreviewCategoryImage(this)" />
                    </div>

                    <button type="submit" id="za-cat-submit-btn" class="za-btn" style="width:100%;">Add Category</button>
                </form>
            </div>

            <!-- Right: All Categories List (Edit & Delete) -->
            <div class="za-card">
                <h2>All Store Categories</h2>
                <?php if ( is_wp_error( $all_cats ) || empty( $all_cats ) ) : ?>
                    <p style="color:#737373;">No categories found.</p>
                <?php else : ?>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:12px;">
                        <?php foreach ( $all_cats as $c ) :
                            if ( 'uncategorized' === $c->slug || (int) $c->term_id === $default_cat_id ) {
                                continue;
                            }
                            $t_thumb_id = (int) get_term_meta( $c->term_id, 'thumbnail_id', true );
                            $t_img      = $t_thumb_id ? wp_get_attachment_image_url( $t_thumb_id, 'medium' ) : '';
                            $t_order    = (int) get_term_meta( $c->term_id, 'order', true );
                            $t_parent   = '';
                            if ( $c->parent ) {
                                $pt = get_term( (int) $c->parent, 'product_cat' );
                                if ( $pt && ! is_wp_error( $pt ) ) {
                                    $t_parent = $pt->name . ' → ';
                                }
                            }
                            $c_payload = wp_json_encode( array(
                                'id'     => (int) $c->term_id,
                                'name'   => $c->name,
                                'parent' => (int) $c->parent,
                                'order'  => $t_order,
                                'image'  => $t_img ?: '',
                            ) );
                            ?>
                            <div style="border:1px solid #e5e5e5; border-radius:8px; overflow:hidden; background:#fafafa; display:flex; flex-direction:column; justify-content:space-between;">
                                <div style="height:110px; background:#171717; position:relative; overflow:hidden;">
                                    <?php if ( $t_img ) : ?>
                                        <img src="<?php echo esc_url( $t_img ); ?>" alt="<?php echo esc_attr( $c->name ); ?>" style="width:100%; height:100%; object-fit:cover; display:block;" />
                                    <?php else : ?>
                                        <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#737373; font-size:11px;">No Cover Photo</div>
                                    <?php endif; ?>
                                    <span style="position:absolute; top:8px; left:8px; background:rgba(0,0,0,0.75); color:#fff; font-size:10px; font-weight:700; padding:2px 7px; border-radius:4px;">#<?php echo esc_html( $t_order ); ?></span>
                                </div>
                                <div style="padding:10px 12px;">
                                    <div style="font-size:13px; font-weight:700; color:#111;"><?php echo esc_html( $t_parent . $c->name ); ?></div>
                                    <div style="font-size:11px; color:#737373; margin-top:2px;"><?php echo esc_html( $c->count ); ?> product(s)</div>
                                    <div style="display:flex; gap:6px; margin-top:10px;">
                                        <button type="button" onclick='zorafeEditCategory(<?php echo esc_attr( $c_payload ); ?>)' class="za-btn za-btn-outline" style="flex:1; padding:5px 8px; font-size:11px;">Edit</button>
                                        <form method="post" style="margin:0;" onsubmit="return confirm('Delete category <?php echo esc_attr( $c->name ); ?>? Products inside will remain safe.');">
                                            <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                            <input type="hidden" name="zorafe_admin_action" value="delete_category" />
                                            <input type="hidden" name="cat_id" value="<?php echo esc_attr( $c->term_id ); ?>" />
                                            <button type="submit" class="za-btn za-btn-danger" style="padding:5px 10px; font-size:11px;">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php
    // =========================================================================
    // TAB 6: FEATURES VIDEOS (WATCH & SHOP)
    // =========================================================================
    elseif ( 'videos' === $tab ) :
        $videos = get_posts( array(
            'post_type'      => 'zorafe_video',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
        ) );
        $active_vid_count = 0;
        foreach ( $videos as $vv ) {
            if ( '0' !== get_post_meta( $vv->ID, '_zorafe_video_active', true ) ) {
                $active_vid_count++;
            }
        }
        ?>
        <div class="za-grid-2">
            <div class="za-card">
                <h2>Add Lookbook Model (Shop the Look)</h2>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="add_video" />

                    <div class="za-field">
                        <label>Look Heading *</label>
                        <input type="text" name="video_title" required class="za-input" placeholder="THE ART OF WINTER" />
                    </div>
                    <div class="za-field">
                        <label>Collection / Drop Eyebrow</label>
                        <input type="text" name="video_drop" class="za-input" value="ZORAFE · COLLECTION" />
                    </div>
                    <div class="za-field">
                        <label>Short Editorial Subtitle</label>
                        <input type="text" name="video_subtitle" class="za-input" placeholder="Crisp outerwear layers built for Dhaka streets." />
                    </div>
                    <div class="za-field">
                        <label>Full-Body Model Photo * (PNG Cutout or Studio Photo)</label>
                        <input type="file" id="za-lb-file-input" name="video_cover" accept="image/*" class="za-input" onchange="zorafeHandleLookbookFilePreview(this)" />
                        <div id="za-lb-preview-box" style="display:none; margin-top:8px; padding:10px; background:#f3f3f1; border:1px solid #e5e5e5; border-radius:6px; text-align:center;">
                            <img id="za-lb-preview-img" src="" alt="" style="max-height:180px; width:auto; margin:0 auto; display:block;" />
                            <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:6px; margin-top:8px;">
                                <button type="button" id="za-lb-btn-rembg" onclick="zorafeRemoveLookbookBg(this)" style="padding:6px 12px; font-size:11px; font-weight:700; border-radius:6px; border:1px solid #111; background:#111; color:#fff; cursor:pointer;">&#9889; Remove Photo Background</button>
                                <button type="button" id="za-lb-btn-reset" onclick="zorafeResetLookbookImg()" style="display:none; padding:6px 10px; font-size:11px; font-weight:600; border-radius:6px; border:1px solid #fca5a5; background:#fff; color:#b91c1c; cursor:pointer;">Reset</button>
                            </div>
                            <div id="za-lb-tol-wrap" style="display:none; align-items:center; gap:8px; margin-top:8px;">
                                <label style="font-size:10px; font-weight:600; color:#475569; margin:0; white-space:nowrap;">Edge Cleanup:</label>
                                <input type="range" id="za-lb-tol-slider" min="8" max="60" value="22" oninput="zorafeRemoveLookbookBg(null)" style="flex:1; cursor:pointer;" />
                            </div>
                            <p id="za-lb-bg-msg" style="margin:6px 0 0; font-size:11px; color:#475569;"></p>
                        </div>
                    </div>
                    <div class="za-field" data-za-video-limit-wrap>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label style="margin:0;">Select 4 Outfit Products (2&times;2 Grid &amp; SHOP THIS Drawer)</label>
                            <span class="za-vid-limit-counter" style="font-size:11px; font-weight:700; color:#525252;">0 / 4 selected</span>
                        </div>
                        <div style="max-height:170px; overflow-y:auto; border:1px solid #e5e5e5; padding:10px; background:#fafafa;">
                            <?php foreach ( $all_products as $p ) : ?>
                                <label style="display:flex; align-items:center; gap:6px; text-transform:none; font-size:12px; margin-bottom:6px; cursor:pointer;">
                                    <input type="checkbox" class="za-vid-prod-cb" name="video_products[]" value="<?php echo esc_attr( $p->get_id() ); ?>" />
                                    <?php echo esc_html( $p->get_name() ); ?> (Tk <?php echo esc_html( $p->get_price() ); ?>)
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <small class="za-vid-limit-msg" style="display:none; color:#dc2626; font-weight:600; margin-top:4px;">Maximum 4 products can be selected per look.</small>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; align-items:end; margin-bottom:14px;">
                        <div class="za-field" style="margin:0;">
                            <label>Serial Order (#)</label>
                            <input type="number" name="video_order" min="1" value="1" class="za-input" />
                        </div>
                        <label style="display:inline-flex; align-items:center; gap:8px; height:40px; padding:0 12px; border:1px solid #e5e5e5; background:#fafafa; font-size:12px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="video_active" value="1" checked />
                            <span>Show on Homepage</span>
                        </label>
                    </div>
                    <button type="submit" class="za-btn" style="width:100%;">Publish Lookbook Model &amp; Products</button>
                </form>
            </div>

            <div class="za-card">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; border-bottom:1px solid #efefef; padding-bottom:10px; margin-bottom:14px;">
                    <h2 style="border:none; margin:0; padding:0;">Published Lookbook Models</h2>
                    <span id="za-video-active-badge" class="za-badge za-badge-green">
                        <?php echo esc_html( $active_vid_count ); ?> Active on Homepage
                    </span>
                </div>
                <?php if ( empty( $videos ) ) : ?>
                    <p style="color:#737373;">No lookbook models yet.</p>
                <?php else : ?>
                    <div id="za-video-list">
                        <?php foreach ( $videos as $v_idx => $v ) :
                            $img       = get_the_post_thumbnail_url( $v->ID, 'medium' ) ?: get_the_post_thumbnail_url( $v->ID, 'thumbnail' );
                            $links     = (array) get_post_meta( $v->ID, '_zorafe_video_products', true );
                            $is_active = ( '0' !== get_post_meta( $v->ID, '_zorafe_video_active', true ) );
                            $ord_val   = max( 1, (int) $v->menu_order ?: ( $v_idx + 1 ) );
                            ?>
                            <div class="za-video-row <?php echo $is_active ? '' : 'is-hidden-home'; ?>" data-video-id="<?php echo esc_attr( $v->ID ); ?>" data-order="<?php echo esc_attr( $ord_val ); ?>" style="flex-wrap:wrap;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:3px;">
                                    <span style="font-size:9px; font-weight:700; text-transform:uppercase; color:#737373;">Serial</span>
                                    <input type="number" min="1" value="<?php echo esc_attr( $ord_val ); ?>" onchange="zorafeSaveVideoControl(this)" class="za-input za-vid-order-inp" style="width:58px; min-height:34px; padding:4px 6px; text-align:center; font-weight:700;" />
                                </div>
                                <?php if ( $img ) : ?>
                                    <img src="<?php echo esc_url( $img ); ?>" alt="" style="width:54px; height:76px; object-fit:contain; background:#f3f3f1; border:1px solid #e5e5e5; flex-shrink:0;" />
                                <?php endif; ?>
                                <div style="flex:1; min-width:0;">
                                    <small style="color:#737373;"><?php echo esc_html( get_post_meta( $v->ID, '_zorafe_video_drop', true ) ); ?></small><br/>
                                    <strong><?php echo esc_html( $v->post_title ); ?></strong><br/>
                                    <small style="color:#525252;"><?php echo esc_html( count( array_filter( $links ) ) ); ?> linked outfit products</small>
                                    <span class="za-save-msg" style="margin-left:8px; font-size:11px; font-weight:600;"></span>
                                </div>
                                <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                                    <label class="za-switch" title="Show on Homepage">
                                        <input type="checkbox" class="za-vid-active-inp" onchange="zorafeSaveVideoControl(this)" <?php checked( $is_active ); ?> />
                                        <span class="za-switch-slider"></span>
                                    </label>
                                    <span class="za-vid-status-txt" style="font-size:11px; font-weight:700; min-width:44px; color:<?php echo $is_active ? '#15803d' : '#737373'; ?>;">
                                        <?php echo $is_active ? 'Live' : 'Hidden'; ?>
                                    </span>
                                </div>
                                <button type="button" onclick="zorafeToggleVideoProductsEdit(<?php echo esc_attr( $v->ID ); ?>)" class="za-btn za-btn-outline" style="padding:6px 10px; font-size:10px; flex-shrink:0;">Edit Products</button>
                                <form method="post" onsubmit="return confirm('Delete this lookbook model?');" style="flex-shrink:0;">
                                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                    <input type="hidden" name="zorafe_admin_action" value="delete_post" />
                                    <input type="hidden" name="post_id" value="<?php echo esc_attr( $v->ID ); ?>" />
                                    <button type="submit" class="za-btn za-btn-danger" style="padding:6px 10px;">Delete</button>
                                </form>

                                <div id="za-vid-prod-panel-<?php echo esc_attr( $v->ID ); ?>" data-za-video-limit-wrap style="display:none; flex:1 0 100%; margin-top:10px; padding-top:10px; border-top:1px solid #ececec;">
                                    <form method="post">
                                        <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                                        <input type="hidden" name="zorafe_admin_action" value="update_video_products" />
                                        <input type="hidden" name="video_id" value="<?php echo esc_attr( $v->ID ); ?>" />
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                            <p style="font-size:11px; font-weight:700; margin:0; text-transform:uppercase; color:#525252;">Select up to 4 products for this look:</p>
                                            <span class="za-vid-limit-counter" style="font-size:11px; font-weight:700; color:#525252;">0 / 4 selected</span>
                                        </div>
                                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:6px; max-height:150px; overflow-y:auto; padding:8px; border:1px solid #e5e5e5; background:#fafafa; margin-bottom:6px;">
                                            <?php
                                            $linked_int = array_map( 'intval', $links );
                                            foreach ( $all_products as $p ) :
                                                $checked = in_array( (int) $p->get_id(), $linked_int, true );
                                                ?>
                                                <label style="display:flex; align-items:center; gap:6px; font-size:11px; cursor:pointer; text-transform:none;">
                                                    <input type="checkbox" class="za-vid-prod-cb" name="video_products[]" value="<?php echo esc_attr( $p->get_id() ); ?>" <?php checked( $checked ); ?> />
                                                    <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo esc_html( $p->get_name() ); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <small class="za-vid-limit-msg" style="display:none; color:#dc2626; font-weight:600; margin-bottom:8px;">Maximum 4 products can be selected per look.</small>
                                        <button type="submit" class="za-btn" style="padding:7px 14px; font-size:10px;">Save Products</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php
    // =========================================================================
    // TAB 6: COUPONS, SHIPPING & STORE SETTINGS
    // =========================================================================
    elseif ( 'settings' === $tab ) :
        $coupons = get_posts( array( 'post_type' => 'shop_coupon', 'posts_per_page' => 20, 'post_status' => 'publish' ) );
        $zones   = class_exists( 'WC_Shipping_Zones' ) ? WC_Shipping_Zones::get_zones() : array();
        ?>
        <div class="za-grid-2">
            <!-- Coupons -->
            <div class="za-card">
                <h2>Discount Coupons</h2>
                <form method="post" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:18px;">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="add_coupon" />
                    <input type="text" name="coupon_code" required placeholder="Code (e.g., EID20)" class="za-input" style="flex:1; min-width:120px;" />
                    <select name="discount_type" class="za-select" style="width:130px;">
                        <option value="percent">% Percent</option>
                        <option value="fixed_cart">Tk Fixed</option>
                    </select>
                    <input type="number" name="coupon_amount" required placeholder="Amount" class="za-input" style="width:90px;" />
                    <button type="submit" class="za-btn">Add</button>
                </form>

                <?php foreach ( $coupons as $cp ) :
                    $c_obj = new WC_Coupon( $cp->ID );
                    ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #efefef;">
                        <div>
                            <strong><code><?php echo esc_html( strtoupper( $c_obj->get_code() ) ); ?></code></strong>
                            <small style="color:#525252; margin-left:8px;">
                                <?php echo esc_html( $c_obj->get_amount() ); ?><?php echo 'percent' === $c_obj->get_discount_type() ? '%' : ' Tk'; ?> off
                            </small>
                        </div>
                        <form method="post">
                            <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                            <input type="hidden" name="zorafe_admin_action" value="delete_coupon" />
                            <input type="hidden" name="coupon_id" value="<?php echo esc_attr( $cp->ID ); ?>" />
                            <button type="submit" class="za-btn za-btn-danger" style="padding:4px 8px;">Delete</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Store Settings, Outlets & Shipping Rates -->
            <div class="za-card">
                <h2>Store Settings, Outlets &amp; Shipping</h2>
                <form method="post">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="save_store_settings" />

                    <?php foreach ( $zones as $z ) :
                        $z_obj = WC_Shipping_Zones::get_zone( (int) $z['zone_id'] );
                        if ( ! $z_obj ) continue;
                        foreach ( $z_obj->get_shipping_methods() as $inst_id => $method ) :
                            if ( 'flat_rate' !== $method->id ) continue;
                            ?>
                            <div class="za-field">
                                <label>Shipping Fee: <?php echo esc_html( $method->title ); ?> (Tk)</label>
                                <input type="number" name="shipping_cost[<?php echo esc_attr( $inst_id ); ?>]" value="<?php echo esc_attr( $method->cost ); ?>" class="za-input" />
                            </div>
                        <?php endforeach;
                    endforeach; ?>

                    <div class="za-field">
                        <label>Why Zorafe Trust Bar (Comma-separated)</label>
                        <input type="text" name="zorafe_why_marquee" value="<?php echo esc_attr( get_theme_mod( 'zorafe_why_marquee', 'CASH ON DELIVERY, DELIVERY ALL OVER BANGLADESH, WORLDWIDE SHIPPING, EASY EXCHANGE, NEW DROPS EVERY WEEK' ) ); ?>" class="za-input" />
                    </div>
                    <div class="za-field">
                        <label>Outlet Branches (Comma-separated &mdash; Outlets Page)</label>
                        <input type="text" name="zorafe_outlets_list" value="<?php echo esc_attr( get_theme_mod( 'zorafe_outlets_list', 'Chattogram Flagship Branch' ) ); ?>" class="za-input" />
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>Support Phone</label>
                            <input type="text" name="zorafe_phone" value="<?php echo esc_attr( get_theme_mod( 'zorafe_phone', '+8801815608888' ) ); ?>" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Support Email</label>
                            <input type="email" name="zorafe_email" value="<?php echo esc_attr( get_theme_mod( 'zorafe_email', 'zorafe82@gmail.com' ) ); ?>" class="za-input" />
                        </div>
                    </div>
                    <div class="za-field">
                        <label>Store Address</label>
                        <input type="text" name="zorafe_address" value="<?php echo esc_attr( get_theme_mod( 'zorafe_address', 'Khulshi Nasirabad Properties, Road No- 9, J Noor Tower, Chattogram' ) ); ?>" class="za-input" />
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>WhatsApp (with 880)</label>
                            <input type="text" name="zorafe_whatsapp" value="<?php echo esc_attr( get_theme_mod( 'zorafe_whatsapp', '8801815608888' ) ); ?>" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Messenger URL</label>
                            <input type="url" name="zorafe_messenger" value="<?php echo esc_attr( get_theme_mod( 'zorafe_messenger', 'https://www.facebook.com/share/1ChAqbBqsR/' ) ); ?>" class="za-input" />
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>Facebook Page URL</label>
                            <input type="url" name="zorafe_facebook" value="<?php echo esc_attr( get_theme_mod( 'zorafe_facebook', 'https://www.facebook.com/share/1ChAqbBqsR/' ) ); ?>" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Instagram URL</label>
                            <input type="url" name="zorafe_instagram" value="<?php echo esc_attr( get_theme_mod( 'zorafe_instagram', 'https://www.instagram.com/zorafe_?avpt=aDlqajRwZmZldzI=' ) ); ?>" class="za-input" />
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>TikTok URL</label>
                            <input type="url" name="zorafe_tiktok" value="<?php echo esc_attr( get_theme_mod( 'zorafe_tiktok', 'https://www.tiktok.com/@zorafe_?_r=1&_t=ZS-9C1kjbxyIDt' ) ); ?>" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Facebook Pixel ID</label>
                            <input type="text" name="zorafe_fb_pixel" value="<?php echo esc_attr( get_theme_mod( 'zorafe_fb_pixel', '' ) ); ?>" class="za-input" />
                        </div>
                    </div>
                    <div class="za-field">
                        <label>Google Analytics (GA4) ID</label>
                        <input type="text" name="zorafe_ga4_id" value="<?php echo esc_attr( get_theme_mod( 'zorafe_ga4_id', '' ) ); ?>" class="za-input" />
                    </div>

                    <hr style="border:none; border-top:1px solid #e5e5e5; margin:18px 0;" />
                    <h3 style="font-size:18px; border:none; margin:0 0 10px; padding:0;">Auto SMS Gateway (Order &amp; Courier SMS)</h3>
                    <div class="za-field">
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; font-size:13px;">
                            <input type="checkbox" name="zorafe_sms_enabled" value="1" <?php checked( get_option( 'zorafe_sms_enabled', '0' ), '1' ); ?> />
                            Enable Automatic SMS on New Order &amp; Courier Dispatch
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>SMS Provider</label>
                            <?php $sms_prov = get_option( 'zorafe_sms_provider', 'bulksmsbd' ); ?>
                            <select name="zorafe_sms_provider" class="za-select">
                                <option value="bulksmsbd" <?php selected( $sms_prov, 'bulksmsbd' ); ?>>BulkSMSBD</option>
                                <option value="greenweb" <?php selected( $sms_prov, 'greenweb' ); ?>>GreenWeb BD</option>
                                <option value="sslwireless" <?php selected( $sms_prov, 'sslwireless' ); ?>>SSL Wireless</option>
                            </select>
                        </div>
                        <div class="za-field">
                            <label>API Key / Token</label>
                            <input type="text" name="zorafe_sms_api_key" value="<?php echo esc_attr( get_option( 'zorafe_sms_api_key', '' ) ); ?>" placeholder="Paste SMS API Key" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Sender ID / SID</label>
                            <input type="text" name="zorafe_sms_sender_id" value="<?php echo esc_attr( get_option( 'zorafe_sms_sender_id', 'ZORAFE' ) ); ?>" placeholder="ZORAFE" class="za-input" />
                        </div>
                    </div>

                    <hr style="border:none; border-top:1px solid #e5e5e5; margin:18px 0;" />
                    <h3 style="font-size:18px; border:none; margin:0 0 10px; padding:0;">Steadfast &amp; Pathao Courier API (1-Click Auto Tracking)</h3>
                    <div class="za-field" style="background:#fafafa; border:1px solid #e5e5e5; padding:10px 12px; margin-bottom:14px;">
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; font-size:12px; font-weight:600; margin:0;">
                            <input type="checkbox" name="zorafe_courier_test_mode" value="1" <?php checked( get_option( 'zorafe_courier_test_mode', '0' ), '1' ); ?> />
                            Test / Simulation Mode (Book Pathao &amp; Steadfast)
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>Steadfast API Key</label>
                            <input type="text" name="zorafe_steadfast_api_key" value="<?php echo esc_attr( get_option( 'zorafe_steadfast_api_key', '' ) ); ?>" placeholder="From Steadfast Merchant Panel" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Steadfast Secret Key</label>
                            <input type="text" name="zorafe_steadfast_secret_key" value="<?php echo esc_attr( get_option( 'zorafe_steadfast_secret_key', '' ) ); ?>" placeholder="From Steadfast Merchant Panel" class="za-input" />
                        </div>
                    </div>

                    <hr style="border:none; border-top:1px solid #e5e5e5; margin:18px 0;" />
                    <h3 style="font-size:18px; border:none; margin:0 0 10px; padding:0;">Pathao Courier Merchant API (1-Click Auto Tracking)</h3>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>Environment</label>
                            <select id="za-pathao-env" name="zorafe_pathao_env" class="za-select">
                                <option value="live" <?php selected( get_option( 'zorafe_pathao_env', 'live' ), 'live' ); ?>>Live Production</option>
                                <option value="sandbox" <?php selected( get_option( 'zorafe_pathao_env', 'live' ), 'sandbox' ); ?>>Sandbox Testing</option>
                            </select>
                        </div>
                        <div class="za-field">
                            <label>Pickup Store ID</label>
                            <div style="display:flex; gap:6px;">
                                <input id="za-pathao-store-id" type="text" name="zorafe_pathao_store_id" value="<?php echo esc_attr( get_option( 'zorafe_pathao_store_id', '' ) ); ?>" placeholder="Auto or Fetch" class="za-input" style="flex:1; min-width:0;" />
                                <button type="button" onclick="zorafeFetchPathaoStores(this)" class="za-btn za-btn-outline" style="white-space:nowrap; padding:0 10px;">Fetch Stores</button>
                            </div>
                        </div>
                        <div class="za-field">
                            <label>Pathao Client ID</label>
                            <input id="za-pathao-client-id" type="text" name="zorafe_pathao_client_id" value="<?php echo esc_attr( get_option( 'zorafe_pathao_client_id', '' ) ); ?>" placeholder="From Pathao Developer Portal" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Pathao Client Secret</label>
                            <input id="za-pathao-client-secret" type="text" name="zorafe_pathao_client_secret" value="<?php echo esc_attr( get_option( 'zorafe_pathao_client_secret', '' ) ); ?>" placeholder="From Pathao Developer Portal" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Merchant Email (Username)</label>
                            <input id="za-pathao-username" type="text" name="zorafe_pathao_username" value="<?php echo esc_attr( get_option( 'zorafe_pathao_username', '' ) ); ?>" placeholder="merchant@email.com" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Merchant Password</label>
                            <input id="za-pathao-password" type="password" name="zorafe_pathao_password" value="<?php echo esc_attr( get_option( 'zorafe_pathao_password', '' ) ); ?>" placeholder="Merchant account password" class="za-input" />
                        </div>
                    </div>
                    <p id="za-pathao-fetch-msg" style="margin:0 0 12px; font-size:11px; font-weight:600;"></p>
                    <button type="submit" class="za-btn" style="width:100%;">Save All Settings</button>
                </form>
            </div>
        </div>

    <?php
    // =========================================================================
    // TAB 8: TRUSTED BY COMMUNITY (FANS & CELEBRITIES)
    // =========================================================================
    elseif ( 'community' === $tab ) :
        $comm_items = function_exists( 'zorafe_get_community_items' ) ? zorafe_get_community_items() : array();
        ?>
        <div class="za-card">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; border-bottom:1px solid #e5e5e5; padding-bottom:14px; margin-bottom:18px;">
                <div>
                    <h2 style="border:none; margin:0; padding:0;">Trusted by Community (Fans &amp; Celebrities)</h2>
                    <small style="color:#737373;">Add photos of celebrities, creators, and Zorafe fans featured at the bottom of the homepage.</small>
                </div>
                <button type="button" class="za-btn" onclick="zorafeOpenAddCommunityForm()">+ Add Photo</button>
            </div>

            <!-- Add / Edit Community Photo Form -->
            <div id="za-comm-form-wrap" style="display:none; border:1px solid #000000; background:#fafafa; padding:18px; margin-bottom:22px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <h3 id="za-comm-form-heading" style="margin:0; font-size:18px;">Add Community Photo</h3>
                    <button type="button" onclick="zorafeToggleCommunityForm(false)" style="background:none; border:none; font-size:18px; cursor:pointer;">&times;</button>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="save_community_item" />
                    <input type="hidden" name="edit_comm_index" id="za-edit-comm-index" value="-1" />

                    <div class="za-grid-3" style="gap:12px;">
                        <div class="za-field" style="margin:0;">
                            <label>Person Name / Handle (Optional)</label>
                            <input type="text" id="za-comm-name" name="comm_name" placeholder="e.g., Tahsan Khan or @rafi.kicks" class="za-input" />
                        </div>

                        <div class="za-field" style="margin:0;">
                            <label>Badge / Tag (Optional)</label>
                            <select id="za-comm-role" name="comm_role" class="za-select">
                                <option value="Celebrity">Celebrity</option>
                                <option value="Fan">Fan</option>
                                <option value="Creator">Creator</option>
                                <option value="Artist">Artist</option>
                                <option value="Athlete">Athlete</option>
                                <option value="Instagram">Instagram</option>
                                <option value="Facebook">Facebook</option>
                                <option value="TikTok">TikTok</option>
                                <option value="">No Badge (Photo Only)</option>
                            </select>
                        </div>

                        <div class="za-field" style="margin:0;">
                            <label>Caption / Story (Shown on Click)</label>
                            <input type="text" id="za-comm-caption" name="comm_caption" placeholder="e.g., Monochrome street rotation #ZorafeBD" class="za-input" />
                        </div>
                    </div>

                    <div class="za-field" style="margin-top:12px;">
                        <label>Portrait Photo (3:4) *</label>
                        <div id="za-edit-comm-img-wrap" style="display:none; align-items:center; gap:8px; margin-bottom:6px;">
                            <img id="za-edit-comm-img-preview" src="" alt="" style="width:42px; height:52px; object-fit:cover; border:1px solid #d4d4d4;" />
                            <span style="font-size:11px; color:#525252;">Current photo (upload to replace)</span>
                        </div>
                        <input type="file" id="za-comm-img" name="comm_img" accept="image/*" class="za-input" style="padding:5px;" />
                    </div>

                    <div style="display:flex; gap:10px; margin-top:16px;">
                        <button type="submit" id="za-comm-submit-btn" class="za-btn">Save Photo</button>
                        <button type="button" class="za-btn za-btn-outline" onclick="zorafeToggleCommunityForm(false)">Cancel</button>
                    </div>
                </form>
            </div>

            <div id="za-comm-grid" class="za-grid-3">
                <?php if ( empty( $comm_items ) ) : ?>
                    <p id="za-comm-empty" style="color:#737373; grid-column:1/-1;">No community photos added yet. Click <strong>+ Add Photo</strong> above to upload fan or celebrity pictures.</p>
                <?php else : ?>
                    <?php foreach ( $comm_items as $ci => $cm ) :
                        $cm_name    = $cm['name'] ?? '';
                        $cm_role    = $cm['role'] ?? '';
                        $cm_caption = $cm['caption'] ?? '';
                        $cm_img     = ! empty( $cm['image'] ) ? $cm['image'] : ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '' );
                        ?>
                        <div class="za-comm-card" data-comm-index="<?php echo esc_attr( $ci ); ?>" data-comm-name="<?php echo esc_attr( $cm_name ); ?>" data-comm-role="<?php echo esc_attr( $cm_role ); ?>" data-comm-caption="<?php echo esc_attr( $cm_caption ); ?>" data-comm-image="<?php echo esc_attr( $cm['image'] ?? '' ); ?>" style="border:1px solid #e5e5e5; background:#fafafa; padding:14px; display:flex; flex-direction:column; gap:10px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <span class="za-badge za-comm-badge">#<?php echo esc_html( str_pad( (string) ( $ci + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
                                    <?php if ( '' !== trim( (string) $cm_role ) ) : ?>
                                        <span class="za-badge" style="background:#000; color:#fff; border-color:#000;"><?php echo esc_html( $cm_role ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <button type="button" class="za-btn za-btn-outline" style="padding:5px 10px;" onclick="zorafeEditCommunity(this)">Edit</button>
                                    <button type="button" class="za-btn za-btn-danger" style="padding:5px 10px;" onclick="zorafeAskRemoveCommunity(this)">Remove</button>
                                </div>
                            </div>

                            <?php if ( $cm_img ) : ?>
                                <img src="<?php echo esc_url( $cm_img ); ?>" alt="<?php echo esc_attr( $cm_name ?: 'Community photo' ); ?>" style="width:100%; height:200px; object-fit:cover; border:1px solid #e5e5e5; display:block;" />
                            <?php endif; ?>

                            <div>
                                <strong style="display:block; font-size:14px; color:#000000;"><?php echo esc_html( $cm_name ?: 'Community Member' ); ?></strong>
                                <?php if ( '' !== trim( (string) $cm_caption ) ) : ?>
                                    <span style="display:block; margin-top:3px; font-size:12px; color:#404040;"><?php echo esc_html( $cm_caption ); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Remove Community Photo Confirmation Modal -->
        <div id="za-comm-confirm-modal" class="za-modal-backdrop" style="display:none;" role="dialog" aria-modal="true">
            <div class="za-modal-card">
                <h3 class="za-modal-title">Remove Community Photo</h3>
                <p class="za-modal-desc">
                    Are you sure you want to remove <strong id="za-comm-confirm-name">this photo</strong>?
                </p>
                <p id="za-comm-confirm-err" style="display:none; font-size:12px; color:#dc2626; margin:0 0 12px 0;"></p>
                <div class="za-modal-actions">
                    <button type="button" class="za-btn za-btn-outline" onclick="zorafeCloseRemoveCommModal()">Cancel</button>
                    <button type="button" id="za-comm-confirm-ok" class="za-btn za-btn-danger" onclick="zorafeConfirmRemoveCommunity()">OK</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
const ZORAFE_ADMIN_AJAX = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
const ZORAFE_ADMIN_NONCE = <?php echo wp_json_encode( wp_create_nonce( 'zorafe_store_admin_nonce' ) ); ?>;

function zorafeSetMsg(wrap, text, isError) {
    const msgEl = wrap ? wrap.querySelector('.za-save-msg') : null;
    if (msgEl) {
        msgEl.style.color = isError ? '#dc2626' : '#15803d';
        msgEl.textContent = text;
    }
    if (text && !/^(Saving|Updating|Booking|Fetching|Deleting)\.\.\./i.test(text) && typeof zorafeShowToast === 'function') {
        zorafeShowToast(text, isError ? 'error' : 'success');
    }
}

function zorafeUpdateStatusBadge(wrap, statusKey, statusLabel) {
    const row = wrap ? wrap.closest('tr') : null;
    const badge = row ? row.querySelector('.za-order-status-badge') : null;
    if (!badge || !statusLabel) return;
    badge.textContent = statusLabel;
    badge.classList.remove('za-badge-green', 'za-badge-red');
    if (statusKey === 'completed') badge.classList.add('za-badge-green');
    else if (statusKey === 'cancelled') badge.classList.add('za-badge-red');
}

function zorafeLockCourierUI(wrap, courier, tracking, statusKey, statusLabel) {
    const lockedBox = wrap.querySelector('.za-dispatch-locked');
    const dispatchBox = wrap.querySelector('.za-dispatch-box');
    const nameEl = wrap.querySelector('.za-locked-courier-name');
    const trackEl = wrap.querySelector('.za-tracking-txt');
    const isEditInput = wrap.querySelector('.za-is-edit');
    const statusSel = wrap.querySelector('select[name="order_status"]');

    if (nameEl) nameEl.textContent = courier;
    if (trackEl) trackEl.textContent = tracking ? ('ID: ' + tracking) : 'Dispatched';
    if (isEditInput) isEditInput.value = '1';
    if (lockedBox) lockedBox.style.display = 'flex';
    if (dispatchBox) dispatchBox.style.display = 'none';
    if (statusSel && statusKey) {
        statusSel.value = statusKey;
        zorafeUpdateStatusBadge(wrap, statusKey, statusLabel);
    }
}

async function zorafeUpdateOrderStatus(orderId, statusVal, selectEl) {
    const wrap = selectEl.closest('.za-courier-wrap');
    zorafeSetMsg(wrap, 'Updating status...', false);
    const fd = new FormData();
    fd.set('action', 'zorafe_update_order_status');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('order_id', String(orderId));
    fd.set('order_status', statusVal);
    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json.success && json.data) {
            zorafeSetMsg(wrap, json.data.message || 'Status updated ✓', false);
            zorafeUpdateStatusBadge(wrap, statusVal, json.data.status_label);
        } else {
            zorafeSetMsg(wrap, (json.data && json.data.message) || 'Failed', true);
        }
    } catch (e) {
        zorafeSetMsg(wrap, 'Network error', true);
    }
}

function zorafeToggleCourierMode(selectEl) {
    const box = selectEl.closest('.za-dispatch-box');
    const actions = box.querySelector('.za-courier-actions');
    const apiBtn = box.querySelector('.za-api-book-btn');
    const val = selectEl.value;
    if (!val) {
        if (actions) actions.style.display = 'none';
        return;
    }
    if (actions) {
        actions.style.display = 'flex';
        actions.style.flexDirection = 'column';
        actions.style.gap = '6px';
    }
    if (apiBtn) {
        apiBtn.textContent = (val === 'Pathao') ? '1-Click Book Pathao' : '1-Click Book Steadfast';
    }
}

function zorafeUnlockCourier(btn) {
    if (!confirm('Change courier or tracking ID? (No duplicate SMS will be sent.)')) {
        return;
    }
    const wrap = btn.closest('.za-courier-wrap');
    const lockedBox = wrap.querySelector('.za-dispatch-locked');
    const dispatchBox = wrap.querySelector('.za-dispatch-box');
    const isEditInput = wrap.querySelector('.za-is-edit');
    if (isEditInput) isEditInput.value = '1';
    if (lockedBox) lockedBox.style.display = 'none';
    if (dispatchBox) dispatchBox.style.display = 'flex';
}

async function zorafeConfirmDispatch(orderId, btn) {
    const wrap = btn.closest('.za-courier-wrap');
    const courier = wrap.querySelector('.za-courier-select').value;
    const tracking = wrap.querySelector('.za-tracking-input').value.trim();
    const isEdit = wrap.querySelector('.za-is-edit').value;
    if (!courier) {
        zorafeSetMsg(wrap, 'Select a courier first.', true);
        return;
    }
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Saving...';
    const fd = new FormData();
    fd.set('action', 'zorafe_dispatch_courier');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('order_id', String(orderId));
    fd.set('courier_name', courier);
    fd.set('tracking_id', tracking);
    fd.set('is_edit', isEdit);
    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json.success && json.data) {
            zorafeLockCourierUI(wrap, json.data.courier, json.data.tracking, json.data.status, json.data.status_label);
            zorafeSetMsg(wrap, json.data.message, false);
        } else {
            zorafeSetMsg(wrap, (json.data && json.data.message) || 'Failed', true);
        }
    } catch (e) {
        zorafeSetMsg(wrap, 'Network error', true);
    }
    btn.disabled = false;
    btn.textContent = orig;
}

async function zorafeBookCourierApi(orderId, btn) {
    const wrap = btn.closest('.za-courier-wrap');
    const courier = wrap ? (wrap.querySelector('.za-courier-select')?.value || 'Steadfast') : 'Steadfast';
    const action = (courier === 'Pathao') ? 'zorafe_send_to_pathao' : 'zorafe_send_to_steadfast';
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Booking ' + courier + '...';
    const fd = new FormData();
    fd.set('action', action);
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('order_id', String(orderId));
    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json.success && json.data) {
            const tInp = wrap.querySelector('.za-tracking-input');
            if (tInp && json.data.tracking) tInp.value = json.data.tracking;
            zorafeLockCourierUI(wrap, json.data.courier || courier, json.data.tracking, json.data.status, json.data.status_label);
            zorafeSetMsg(wrap, json.data.message, false);
        } else {
            zorafeSetMsg(wrap, (json.data && json.data.message) || 'Failed', true);
        }
    } catch (e) {
        zorafeSetMsg(wrap, 'Network error', true);
    }
    btn.disabled = false;
    btn.textContent = origText;
}

async function zorafeFetchPathaoStores(btn) {
    const msgEl = document.getElementById('za-pathao-fetch-msg');
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Testing...';
    if (msgEl) { msgEl.style.color = '#525252'; msgEl.textContent = 'Connecting to Pathao Merchant API...'; }

    const fd = new FormData();
    fd.set('action', 'zorafe_fetch_pathao_stores');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('env', document.getElementById('za-pathao-env')?.value || 'live');
    fd.set('client_id', document.getElementById('za-pathao-client-id')?.value || '');
    fd.set('client_secret', document.getElementById('za-pathao-client-secret')?.value || '');
    fd.set('username', document.getElementById('za-pathao-username')?.value || '');
    fd.set('password', document.getElementById('za-pathao-password')?.value || '');

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json.success && json.data && json.data.stores && json.data.stores.length) {
            const sidInput = document.getElementById('za-pathao-store-id');
            if (sidInput && !sidInput.value) {
                sidInput.value = String(json.data.stores[0].store_id);
            }
            if (msgEl) {
                msgEl.style.color = '#15803d';
                msgEl.textContent = json.data.message + ' [' + json.data.stores.map(s => s.store_name + ': #' + s.store_id).join(', ') + ']';
            }
        } else {
            if (msgEl) {
                msgEl.style.color = '#b91c1c';
                msgEl.textContent = (json.data && json.data.message) || 'Could not fetch Pathao stores. Make sure Zorafe Courier API plugin is active.';
            }
        }
    } catch (e) {
        if (msgEl) { msgEl.style.color = '#b91c1c'; msgEl.textContent = 'Network error'; }
    }
    btn.disabled = false;
    btn.textContent = orig;
}

let zorafeProdMode = 'all';
let zorafeProdQuery = '';

function zorafeApplyProductView() {
    const tbody = document.getElementById('za-prod-tbody');
    if (!tbody) return;
    const rows = Array.from(tbody.querySelectorAll('.za-prod-row'));

    rows.sort((a, b) => {
        if (zorafeProdMode === 'high') {
            return parseInt(b.getAttribute('data-sold') || '0', 10) - parseInt(a.getAttribute('data-sold') || '0', 10);
        }
        if (zorafeProdMode === 'slow') {
            return parseInt(a.getAttribute('data-sold') || '0', 10) - parseInt(b.getAttribute('data-sold') || '0', 10);
        }
        return parseInt(a.getAttribute('data-idx') || '0', 10) - parseInt(b.getAttribute('data-idx') || '0', 10);
    });

    rows.forEach((row) => {
        tbody.appendChild(row);
        const hay = row.getAttribute('data-search') || '';
        const isLow = row.getAttribute('data-low') === '1';
        const matchesSearch = !zorafeProdQuery || hay.includes(zorafeProdQuery);
        const matchesMode = (zorafeProdMode !== 'low') || isLow;
        row.style.display = (matchesSearch && matchesMode) ? '' : 'none';
    });
}

function zorafeFilterProducts(q) {
    zorafeProdQuery = (q || '').trim().toLowerCase();
    zorafeApplyProductView();
}

function zorafeSetProductView(mode, btn) {
    zorafeProdMode = mode;
    document.querySelectorAll('.za-prod-filter-btn').forEach((b) => {
        b.classList.toggle('za-btn-outline', b !== btn);
    });
    zorafeApplyProductView();
}

let zorafePendingColCard = null;

function zorafeToggleAddCollectionForm(open) {
    const box = document.getElementById('za-add-col-form');
    if (!box) return;
    const show = (typeof open === 'boolean') ? open : (box.style.display === 'none');
    box.style.display = show ? 'block' : 'none';
}

function zorafeOpenAddCollectionForm() {
    const idxInp = document.getElementById('za-edit-col-index');
    const heading = document.getElementById('za-col-form-heading');
    const submitBtn = document.getElementById('za-col-submit-btn');
    const titleInp = document.getElementById('za-new-col-title');
    const linkInp = document.getElementById('za-new-col-link');
    const catSel = document.getElementById('za-new-col-cat-pick');
    const fileInp = document.getElementById('za-new-col-img');
    const imgWrap = document.getElementById('za-edit-col-img-wrap');

    if (idxInp) idxInp.value = '-1';
    if (heading) heading.textContent = 'Add New Collection';
    if (submitBtn) submitBtn.textContent = 'Save Collection';
    if (titleInp) titleInp.value = '';
    if (linkInp) linkInp.value = '';
    if (catSel) catSel.value = '';
    if (fileInp) fileInp.value = '';
    if (imgWrap) imgWrap.style.display = 'none';

    zorafeToggleAddCollectionForm(true);
    if (titleInp) titleInp.focus();
}

function zorafeEditCollection(btn) {
    const card = btn ? btn.closest('.za-col-card') : null;
    if (!card) return;
    const idxInp = document.getElementById('za-edit-col-index');
    const heading = document.getElementById('za-col-form-heading');
    const submitBtn = document.getElementById('za-col-submit-btn');
    const titleInp = document.getElementById('za-new-col-title');
    const linkInp = document.getElementById('za-new-col-link');
    const catSel = document.getElementById('za-new-col-cat-pick');
    const fileInp = document.getElementById('za-new-col-img');
    const imgWrap = document.getElementById('za-edit-col-img-wrap');
    const imgPrev = document.getElementById('za-edit-col-img-preview');

    const colIdx = card.getAttribute('data-col-index') || '0';
    const colTitle = card.getAttribute('data-col-title') || '';
    const colLink = card.getAttribute('data-col-link') || '';
    const colImg = card.getAttribute('data-col-image') || '';

    if (idxInp) idxInp.value = colIdx;
    if (heading) heading.textContent = 'Edit Collection';
    if (submitBtn) submitBtn.textContent = 'Update Collection';
    if (titleInp) titleInp.value = colTitle;
    if (linkInp) linkInp.value = colLink;
    if (catSel) catSel.value = '';
    if (fileInp) fileInp.value = '';
    if (imgWrap && imgPrev) {
        if (colImg) {
            imgPrev.src = colImg;
            imgWrap.style.display = 'flex';
        } else {
            imgWrap.style.display = 'none';
        }
    }

    zorafeToggleAddCollectionForm(true);
    const box = document.getElementById('za-add-col-form');
    if (box) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (titleInp) titleInp.focus();
}

function zorafeAskRemoveCollection(btn) {
    const card = btn ? btn.closest('.za-col-card') : null;
    const modal = document.getElementById('za-col-confirm-modal');
    const nameEl = document.getElementById('za-col-confirm-name');
    const errEl = document.getElementById('za-col-confirm-err');
    if (!card || !modal) return;
    zorafePendingColCard = card;
    const title = card.getAttribute('data-col-title') || 'this collection';
    if (nameEl) nameEl.textContent = '"' + title + '"';
    if (errEl) {
        errEl.style.display = 'none';
        errEl.textContent = '';
    }
    modal.style.display = 'flex';
}

function zorafeCloseRemoveColModal() {
    const modal = document.getElementById('za-col-confirm-modal');
    if (modal) modal.style.display = 'none';
    zorafePendingColCard = null;
}

async function zorafeConfirmRemoveCollection() {
    if (!zorafePendingColCard) return;
    const okBtn = document.getElementById('za-col-confirm-ok');
    const errEl = document.getElementById('za-col-confirm-err');
    const idx = zorafePendingColCard.getAttribute('data-col-index');
    if (okBtn) {
        okBtn.disabled = true;
        okBtn.textContent = 'Removing...';
    }
    const fd = new FormData();
    fd.set('action', 'zorafe_delete_collection');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('col_index', String(idx));

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success) {
            zorafePendingColCard.remove();
            zorafeCloseRemoveColModal();
            zorafeToggleAddCollectionForm(false);
            const grid = document.getElementById('za-col-grid');
            if (grid) {
                const cards = Array.from(grid.querySelectorAll('.za-col-card'));
                cards.forEach((c, i) => {
                    c.setAttribute('data-col-index', String(i));
                    const b = c.querySelector('.za-col-badge');
                    if (b) b.textContent = '#' + String(i + 1).padStart(2, '0');
                });
                if (cards.length === 0) {
                    grid.innerHTML = '<p id="za-col-empty" style="color:#737373; grid-column:1/-1;">No collections added yet. Click <strong>+ Add Collection</strong> above to create one.</p>';
                }
            }
        } else if (errEl) {
            errEl.textContent = (json && json.data && json.data.message) ? json.data.message : 'Could not remove collection.';
            errEl.style.display = 'block';
        }
    } catch (e) {
        if (errEl) {
            errEl.textContent = 'Network error while removing collection.';
            errEl.style.display = 'block';
        }
    }

    if (okBtn) {
        okBtn.disabled = false;
        okBtn.textContent = 'OK';
    }
}

async function zorafeSaveVideoControl(el) {
    const row = el ? el.closest('.za-video-row') : null;
    if (!row) return;
    const vid = row.getAttribute('data-video-id');
    const orderInp = row.querySelector('.za-vid-order-inp');
    const activeInp = row.querySelector('.za-vid-active-inp');
    const statusTxt = row.querySelector('.za-vid-status-txt');
    const activeBadge = document.getElementById('za-video-active-badge');
    const listWrap = document.getElementById('za-video-list');

    const orderVal = Math.max(1, parseInt((orderInp && orderInp.value) ? orderInp.value : '1', 10) || 1);
    if (orderInp) orderInp.value = String(orderVal);
    row.setAttribute('data-order', String(orderVal));
    const isActive = activeInp ? activeInp.checked : true;

    row.classList.toggle('is-hidden-home', !isActive);
    if (statusTxt) {
        statusTxt.textContent = isActive ? 'Live' : 'Hidden';
        statusTxt.style.color = isActive ? '#15803d' : '#737373';
    }

    if (listWrap) {
        const allRows = Array.from(listWrap.querySelectorAll('.za-video-row'));
        allRows.sort((a, b) => (parseInt(a.getAttribute('data-order') || '1', 10) - parseInt(b.getAttribute('data-order') || '1', 10)));
        allRows.forEach((r) => listWrap.appendChild(r));
    }

    zorafeSetMsg(row, 'Saving...', false);
    const fd = new FormData();
    fd.set('action', 'zorafe_update_video_control');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('video_id', String(vid));
    fd.set('menu_order', String(orderVal));
    fd.set('is_active', isActive ? '1' : '0');

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success && json.data) {
            zorafeSetMsg(row, json.data.message || 'Saved ✓', false);
            if (activeBadge && typeof json.data.activeCount === 'number') {
                activeBadge.textContent = json.data.activeCount + ' Active on Homepage';
            }
        } else {
            zorafeSetMsg(row, (json && json.data && json.data.message) ? json.data.message : 'Save failed', true);
        }
    } catch (e) {
        zorafeSetMsg(row, 'Network error', true);
    }
}

function zorafeToggleVideoProductsEdit(vid) {
    const panel = document.getElementById('za-vid-prod-panel-' + String(vid));
    if (!panel) return;
    panel.style.display = (panel.style.display === 'none' || !panel.style.display) ? 'block' : 'none';
}

let zorafeLbOriginalFile = null;
function zorafeHandleLookbookFilePreview(input) {
    if (!input || !input.files || !input.files[0]) return;
    zorafeLbOriginalFile = input.files[0];
    const box = document.getElementById('za-lb-preview-box');
    const img = document.getElementById('za-lb-preview-img');
    const msg = document.getElementById('za-lb-bg-msg');
    const resetBtn = document.getElementById('za-lb-btn-reset');
    const tolWrap = document.getElementById('za-lb-tol-wrap');
    if (img) img.src = URL.createObjectURL(zorafeLbOriginalFile);
    if (box) box.style.display = 'block';
    if (resetBtn) resetBtn.style.display = 'none';
    if (tolWrap) tolWrap.style.display = 'none';
    if (msg) {
        msg.textContent = 'Model photo loaded. Click "Remove Photo Background" for a transparent cutout.';
        msg.style.color = '#475569';
    }
}

async function zorafeRemoveLookbookBg(btn) {
    if (!zorafeLbOriginalFile) return;
    const origTxt = btn ? btn.textContent : '';
    const msg = document.getElementById('za-lb-bg-msg');
    const imgEl = document.getElementById('za-lb-preview-img');
    try {
        if (btn) { btn.disabled = true; btn.textContent = 'Removing BG...'; }
        const url = URL.createObjectURL(zorafeLbOriginalFile);
        const img = await new Promise((resolve, reject) => {
            const i = new Image();
            i.onload = () => resolve(i);
            i.onerror = reject;
            i.src = url;
        });
        URL.revokeObjectURL(url);
        const maxDim = 960;
        let w = img.naturalWidth || img.width;
        let h = img.naturalHeight || img.height;
        if (w > maxDim || h > maxDim) {
            const sc = maxDim / Math.max(w, h);
            w = Math.round(w * sc);
            h = Math.round(h * sc);
        }
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        const imgData = ctx.getImageData(0, 0, w, h);
        const d = imgData.data;
        const sample = (x, y) => { const idx = (y * w + x) * 4; return [d[idx], d[idx + 1], d[idx + 2]]; };
        const corners = [sample(2, 2), sample(w - 3, 2), sample(2, h - 3), sample(w - 3, h - 3)];
        const bgR = Math.round(corners.reduce((a, c) => a + c[0], 0) / 4);
        const bgG = Math.round(corners.reduce((a, c) => a + c[1], 0) / 4);
        const bgB = Math.round(corners.reduce((a, c) => a + c[2], 0) / 4);
        const tol = parseInt(document.getElementById('za-lb-tol-slider')?.value || '22', 10) || 22;
        const visited = new Uint8Array(w * h);
        const isBg = new Uint8Array(w * h);
        const queue = new Int32Array(w * h);
        let head = 0, tail = 0;
        const push = (idx) => { if (!visited[idx]) { visited[idx] = 1; queue[tail++] = idx; } };
        for (let x = 0; x < w; x++) { push(x); push((h - 1) * w + x); }
        for (let y = 0; y < h; y++) { push(y * w); push(y * w + (w - 1)); }
        while (head < tail) {
            const idx = queue[head++];
            const p = idx * 4;
            if (Math.abs(d[p] - bgR) <= tol && Math.abs(d[p + 1] - bgG) <= tol && Math.abs(d[p + 2] - bgB) <= tol) {
                isBg[idx] = 1;
                const x = idx % w;
                const y = (idx - x) / w;
                if (x > 0) push(idx - 1);
                if (x + 1 < w) push(idx + 1);
                if (y > 0) push(idx - w);
                if (y + 1 < h) push(idx + w);
            }
        }
        let minX = w, minY = h, maxX = 0, maxY = 0;
        for (let idx = 0; idx < w * h; idx++) {
            const p = idx * 4;
            if (isBg[idx]) {
                d[p + 3] = 0;
            } else if (d[p + 3] > 20) {
                const x = idx % w;
                const y = (idx - x) / w;
                if (x < minX) minX = x;
                if (x > maxX) maxX = x;
                if (y < minY) minY = y;
                if (y > maxY) maxY = y;
            }
        }
        ctx.putImageData(imgData, 0, 0);
        let out = canvas;
        if (maxX > minX && maxY > minY) {
            const cx = Math.max(0, minX - 4);
            const cy = Math.max(0, minY - 6);
            const cw = Math.min(w - cx, (maxX - minX) + 8);
            const ch = Math.min(h - cy, (maxY - minY) + 6);
            out = document.createElement('canvas');
            out.width = cw;
            out.height = ch;
            out.getContext('2d').drawImage(canvas, cx, cy, cw, ch, 0, 0, cw, ch);
        }
        const blob = await new Promise((resolve) => out.toBlob(resolve, 'image/png'));
        const fileInput = document.getElementById('za-lb-file-input');
        const pngFile = new File([blob], (zorafeLbOriginalFile.name || 'lookbook').replace(/\.[^.]+$/, '') + '-cutout.png', { type: 'image/png' });
        if (fileInput && typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(pngFile);
            fileInput.files = dt.files;
        }
        if (imgEl) imgEl.src = URL.createObjectURL(pngFile);
        const resetBtn = document.getElementById('za-lb-btn-reset');
        const tolWrap = document.getElementById('za-lb-tol-wrap');
        if (resetBtn) resetBtn.style.display = 'inline-block';
        if (tolWrap) tolWrap.style.display = 'flex';
        if (msg) { msg.textContent = 'Background removed cleanly!'; msg.style.color = '#15803d'; }
    } catch (err) {
        if (msg) { msg.textContent = 'Could not auto-remove background.'; msg.style.color = '#b91c1c'; }
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = origTxt; }
    }
}

function zorafeResetLookbookImg() {
    const fileInput = document.getElementById('za-lb-file-input');
    const imgEl = document.getElementById('za-lb-preview-img');
    const resetBtn = document.getElementById('za-lb-btn-reset');
    const tolWrap = document.getElementById('za-lb-tol-wrap');
    const msg = document.getElementById('za-lb-bg-msg');
    if (zorafeLbOriginalFile && fileInput && typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(zorafeLbOriginalFile);
        fileInput.files = dt.files;
        if (imgEl) imgEl.src = URL.createObjectURL(zorafeLbOriginalFile);
    }
    if (resetBtn) resetBtn.style.display = 'none';
    if (tolWrap) tolWrap.style.display = 'none';
    if (msg) { msg.textContent = 'Original image restored.'; msg.style.color = '#475569'; }
}

(function zorafeInitVideoProductLimits() {
    const maxAllowed = 4;
    document.querySelectorAll('[data-za-video-limit-wrap]').forEach(function (wrap) {
        const boxes = Array.from(wrap.querySelectorAll('.za-vid-prod-cb'));
        const counter = wrap.querySelector('.za-vid-limit-counter');
        const msg = wrap.querySelector('.za-vid-limit-msg');
        function sync(showWarn) {
            const checkedCount = boxes.filter(function (b) { return b.checked; }).length;
            if (counter) {
                counter.textContent = checkedCount + ' / ' + maxAllowed + ' selected';
                counter.style.color = checkedCount >= maxAllowed ? '#b91c1c' : '#525252';
            }
            boxes.forEach(function (b) {
                b.disabled = (!b.checked && checkedCount >= maxAllowed);
                if (b.parentElement) {
                    b.parentElement.style.opacity = b.disabled ? '0.5' : '1';
                }
            });
            if (msg) {
                msg.style.display = (showWarn || checkedCount >= maxAllowed) ? 'block' : 'none';
            }
        }
        boxes.forEach(function (b) {
            b.addEventListener('change', function () {
                const checkedCount = boxes.filter(function (x) { return x.checked; }).length;
                if (checkedCount > maxAllowed) {
                    b.checked = false;
                    sync(true);
                    return;
                }
                sync(false);
            });
        });
        sync(false);
    });
})();

function zorafeShowToast(message, type) {
    const container = document.getElementById('za-toast-container');
    if (!container || !message) return;
    const isErr = (type === 'error');
    const toast = document.createElement('div');
    toast.style.cssText = 'pointer-events:auto; display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 16px; border-radius:8px; font-size:12px; font-weight:600; color:#ffffff; box-shadow:0 12px 30px rgba(0,0,0,0.22); transition:opacity 0.25s ease, transform 0.25s ease; transform:translateY(-8px); opacity:0; background:' + (isErr ? '#dc2626' : '#111111') + '; border:1px solid ' + (isErr ? '#b91c1c' : '#262626') + ';';

    const left = document.createElement('span');
    left.textContent = (isErr ? '✕ ' : '✓ ') + message;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.textContent = '×';
    closeBtn.style.cssText = 'background:none; border:none; color:#ffffff; font-size:16px; line-height:1; cursor:pointer; padding:0 2px; opacity:0.75;';
    closeBtn.onclick = function () { toast.remove(); };

    toast.appendChild(left);
    toast.appendChild(closeBtn);
    container.appendChild(toast);

    requestAnimationFrame(function () {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    });
    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-8px)';
        setTimeout(function () { toast.remove(); }, 260);
    }, 3500);
}

(function zorafeInitNoticeToast() {
    const noticeEl = document.querySelector('[data-za-toast-init]');
    if (noticeEl) {
        zorafeShowToast(noticeEl.getAttribute('data-za-toast-init'), noticeEl.getAttribute('data-za-toast-type'));
    }
})();

async function zorafeQuickUpdateProduct(ev, formEl) {
    if (ev) ev.preventDefault();
    if (!formEl) return false;
    const btn = formEl.querySelector('button[type="submit"]');
    const origText = btn ? btn.textContent : 'Update';
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Saving...';
    }
    const fd = new FormData(formEl);
    const row = formEl.closest('tr.za-prod-row');
    if (row) {
        row.querySelectorAll('input[name], select[name]').forEach(function (inp) {
            if (inp.name && inp.name !== 'zorafe_admin_nonce' && inp.name !== '_wp_http_referer') {
                fd.set(inp.name, inp.value);
            }
        });
    }
    fd.set('action', 'zorafe_quick_update_product');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success) {
            zorafeShowToast((json.data && json.data.message) ? json.data.message : 'Product price & stock updated!', 'success');
        } else {
            zorafeShowToast((json && json.data && json.data.message) ? json.data.message : 'Update failed.', 'error');
        }
    } catch (e) {
        zorafeShowToast('Network error while updating.', 'error');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = origText;
        }
    }
    return false;
}

function zorafePickBannerLayout(styleVal) {
    const sel = document.getElementById('za-banner-style-select');
    if (sel) sel.value = styleVal;
    document.querySelectorAll('.za-layout-card').forEach((btn) => {
        const active = (btn.getAttribute('data-layout') === styleVal);
        btn.style.background = active ? '#111' : '#fff';
        btn.style.color = active ? '#fff' : '#111';
        btn.style.border = active ? '2px solid #111' : '1px solid #d4d4d4';
    });
    zorafeToggleBannerStyleFields(styleVal);
}

function zorafePickBannerFit(fitVal) {
    const sel = document.getElementById('za-banner-fit-select');
    if (sel) sel.value = fitVal;
    document.querySelectorAll('.za-fit-card').forEach((btn) => {
        const active = (btn.getAttribute('data-fit') === fitVal);
        btn.style.background = active ? '#111' : '#fff';
        btn.style.color = active ? '#fff' : '#111';
        btn.style.border = active ? '2px solid #111' : '1px solid #d4d4d4';
    });
    zorafeUpdateBannerPreview();
}

function zorafeAutoContrastFromColor(hex) {
    const clean = (hex || '#111111').replace('#', '');
    let theme = 'dark';
    if (clean.length === 6) {
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b);
        theme = (lum > 145) ? 'light' : 'dark';
    }
    const themeSel = document.getElementById('za-banner-theme-select');
    if (themeSel) themeSel.value = theme;
    zorafeUpdateBannerPreview();
}

function zorafeToggleBannerStyleFields(styleVal) {
    const wrap = document.getElementById('za-banner-text-fields');
    const titleInp = document.getElementById('za-banner-title-input');
    const bgRow = document.getElementById('za-banner-bg-row');
    const fitRow = document.getElementById('za-banner-fit-row');
    const posterExtra = document.getElementById('za-poster-extra-fields');
    const bgToolsBar = document.getElementById('za-bg-tools-bar');
    const isPoster = (styleVal === 'poster');
    const isOverlay = (styleVal === 'overlay');
    if (wrap) wrap.style.display = isPoster ? 'none' : 'block';
    if (posterExtra) posterExtra.style.display = isPoster ? 'block' : 'none';
    if (bgToolsBar && isPoster) bgToolsBar.style.display = 'none';
    if (bgRow) bgRow.style.display = isOverlay ? 'none' : 'block';
    if (fitRow) fitRow.style.display = isOverlay ? 'none' : 'block';
    if (titleInp) titleInp.required = !isPoster;
    zorafeUpdateBannerPreview();
}

function zorafeEditBanner(data) {
    if (!data) return;
    document.getElementById('za-banner-edit-id').value = String(data.id || 0);
    document.getElementById('za-banner-form-heading').textContent = 'Edit Banner #' + data.id;
    document.getElementById('za-banner-cancel-edit').style.display = 'inline-block';
    document.getElementById('za-banner-submit-btn').textContent = 'Save Banner Changes';
    document.getElementById('za-banner-img-hint').textContent = '(Leave empty to keep current photo)';

    document.getElementById('za-banner-title-input').value = data.title || '';
    document.getElementById('za-banner-sub-input').value = data.subtitle || '';
    document.getElementById('za-banner-eyebrow-input').value = data.eyebrow || '';
    document.getElementById('za-banner-watermark-input').value = data.watermark || '';
    document.getElementById('za-banner-cta-input').value = data.ctaText || 'SHOP NOW';
    document.getElementById('za-banner-link-input').value = data.ctaLink || '';
    document.getElementById('za-banner-bg-input').value = data.bgColor || '#111111';
    document.getElementById('za-banner-theme-select').value = data.theme || 'dark';
    const posterThemeSync = document.getElementById('za-poster-theme-sync');
    if (posterThemeSync) posterThemeSync.value = data.theme || 'dark';
    const blendInp = document.getElementById('za-banner-blend-input');
    if (blendInp) blendInp.checked = !!data.blendWhite;
    if (data.image) zorafeBannerPreviewImgUrl = data.image;
    zorafeBannerMobilePreviewImgUrl = data.mobileImage || '';
    zorafeBannerOriginalFile = null;
    zorafeBannerOriginalUrl = data.image || '';
    const bgToolsBar = document.getElementById('za-bg-tools-bar');
    const resetBgBtn = document.getElementById('za-btn-reset-bg');
    if (bgToolsBar) bgToolsBar.style.display = (data.image && data.style !== 'poster') ? 'block' : 'none';
    if (resetBgBtn) resetBgBtn.style.display = 'none';

    zorafePickBannerLayout(data.style || 'editorial');
    zorafePickBannerFit(data.imageFit || 'contain');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function zorafeResetBannerForm() {
    document.getElementById('za-banner-main-form').reset();
    document.getElementById('za-banner-edit-id').value = '0';
    document.getElementById('za-banner-form-heading').textContent = 'Add New Hero Banner';
    document.getElementById('za-banner-cancel-edit').style.display = 'none';
    document.getElementById('za-banner-submit-btn').textContent = 'Publish Banner';
    document.getElementById('za-banner-img-hint').textContent = '(Preview updates automatically)';
    zorafeBannerOriginalFile = null;
    zorafeBannerOriginalUrl = '';
    zorafeBannerMobilePreviewImgUrl = '';
    const bgToolsBar = document.getElementById('za-bg-tools-bar');
    const resetBgBtn = document.getElementById('za-btn-reset-bg');
    if (bgToolsBar) bgToolsBar.style.display = 'none';
    if (resetBgBtn) resetBgBtn.style.display = 'none';
    zorafeBannerPreviewImgUrl = 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=800&q=80';
    zorafePickBannerLayout('editorial');
    zorafePickBannerFit('contain');
    zorafePickBannerPreset('#111111', 'dark');
}

let zorafeBannerPreviewMode = 'desktop';
let zorafeBannerPreviewImgUrl = 'https://images.unsplash.com/photo-1600269452121-4f2416e55c28?auto=format&fit=crop&w=800&q=80';
let zorafeBannerMobilePreviewImgUrl = '';

function zorafePickBannerPreset(hex, themeVal) {
    const bgInp = document.getElementById('za-banner-bg-input');
    const themeSel = document.getElementById('za-banner-theme-select');
    if (bgInp) bgInp.value = hex;
    if (themeSel) themeSel.value = themeVal;
    zorafeUpdateBannerPreview();
}

function zorafeSetPreviewMode(mode) {
    zorafeBannerPreviewMode = (mode === 'mobile') ? 'mobile' : 'desktop';
    const bDesk = document.getElementById('za-pv-btn-desktop');
    const bMob = document.getElementById('za-pv-btn-mobile');
    if (bDesk && bMob) {
        const isMob = zorafeBannerPreviewMode === 'mobile';
        bDesk.style.background = isMob ? '#fff' : '#111';
        bDesk.style.color = isMob ? '#111' : '#fff';
        bDesk.style.borderColor = isMob ? '#d4d4d4' : '#111';
        bMob.style.background = isMob ? '#111' : '#fff';
        bMob.style.color = isMob ? '#fff' : '#111';
        bMob.style.borderColor = isMob ? '#111' : '#d4d4d4';
    }
    zorafeUpdateBannerPreview();
}

let zorafeBannerOriginalFile = null;
let zorafeBannerOriginalUrl = '';

function zorafeSetBgStatus(msg, isErr) {
    const el = document.getElementById('za-bg-status-msg');
    if (!el) return;
    el.textContent = msg;
    el.style.color = isErr ? '#b91c1c' : '#15803d';
}

function zorafeApplyProcessedBlobToInput(blob, filename) {
    const fileInput = document.getElementById('za-banner-file-input');
    const cleanName = (filename || 'banner-cutout').replace(/\.[^.]+$/, '') + '-cutout.png';
    const pngFile = new File([blob], cleanName, { type: 'image/png' });
    if (fileInput && typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(pngFile);
        fileInput.files = dt.files;
    }
    zorafeBannerPreviewImgUrl = URL.createObjectURL(pngFile);
    const resetBtn = document.getElementById('za-btn-reset-bg');
    if (resetBtn) resetBtn.style.display = 'inline-block';
    zorafePickBannerFit('contain');
}

function zorafeResetBannerOriginalImg() {
    const fileInput = document.getElementById('za-banner-file-input');
    if (zorafeBannerOriginalFile && fileInput && typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(zorafeBannerOriginalFile);
        fileInput.files = dt.files;
        zorafeBannerPreviewImgUrl = URL.createObjectURL(zorafeBannerOriginalFile);
    } else if (zorafeBannerOriginalUrl) {
        zorafeBannerPreviewImgUrl = zorafeBannerOriginalUrl;
    }
    const resetBtn = document.getElementById('za-btn-reset-bg');
    const tolWrap = document.getElementById('za-bg-tol-wrap');
    if (resetBtn) resetBtn.style.display = 'none';
    if (tolWrap) tolWrap.style.display = 'none';
    zorafeSetBgStatus('Restored original image.', false);
    zorafeUpdateBannerPreview();
}

function zorafeHandleBannerMobilePreview(input) {
    if (input && input.files && input.files[0]) {
        zorafeBannerMobilePreviewImgUrl = URL.createObjectURL(input.files[0]);
        zorafeUpdateBannerPreview();
    }
}

function zorafeHandleBannerFilePreview(input) {
    if (input && input.files && input.files[0]) {
        zorafeBannerOriginalFile = input.files[0];
        zorafeBannerOriginalUrl = URL.createObjectURL(input.files[0]);
        zorafeBannerPreviewImgUrl = zorafeBannerOriginalUrl;
        const styleVal = (document.getElementById('za-banner-style-select')?.value) || 'editorial';
        const bar = document.getElementById('za-bg-tools-bar');
        const resetBtn = document.getElementById('za-btn-reset-bg');
        const tolWrap = document.getElementById('za-bg-tol-wrap');
        if (bar) bar.style.display = (styleVal === 'poster') ? 'none' : 'block';
        if (resetBtn) resetBtn.style.display = 'none';
        if (tolWrap) tolWrap.style.display = 'none';
        zorafeSetBgStatus('Photo loaded! Click "Remove Photo Background" to make white/solid backgrounds transparent.', false);
        zorafeUpdateBannerPreview();
    }
}

async function zorafeGetSourceBlobForRembg() {
    if (zorafeBannerOriginalFile) return zorafeBannerOriginalFile;
    if (zorafeBannerPreviewImgUrl) {
        const res = await fetch(zorafeBannerPreviewImgUrl);
        return await res.blob();
    }
    return null;
}

async function zorafeRemoveBgFast(btn) {
    const origText = btn ? btn.textContent : '';
    try {
        if (btn) { btn.disabled = true; btn.textContent = 'Removing BG...'; }
        zorafeSetBgStatus('Removing solid studio background...', false);
        const srcBlob = await zorafeGetSourceBlobForRembg();
        if (!srcBlob) {
            zorafeSetBgStatus('Please upload an image first.', true);
            return;
        }
        const imgUrl = URL.createObjectURL(srcBlob);
        const img = await new Promise((resolve, reject) => {
            const i = new Image();
            i.crossOrigin = 'anonymous';
            i.onload = () => resolve(i);
            i.onerror = reject;
            i.src = imgUrl;
        });
        URL.revokeObjectURL(imgUrl);

        const maxDim = 1100;
        let w = img.naturalWidth || img.width;
        let h = img.naturalHeight || img.height;
        if (w > maxDim || h > maxDim) {
            const scale = maxDim / Math.max(w, h);
            w = Math.round(w * scale);
            h = Math.round(h * scale);
        }
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        const imgData = ctx.getImageData(0, 0, w, h);
        const d = imgData.data;

        const sample = (x, y) => {
            const i = (y * w + x) * 4;
            return [d[i], d[i + 1], d[i + 2]];
        };
        const corners = [sample(2, 2), sample(w - 3, 2), sample(2, h - 3), sample(w - 3, h - 3)];
        const bgR = Math.round(corners.reduce((a, c) => a + c[0], 0) / 4);
        const bgG = Math.round(corners.reduce((a, c) => a + c[1], 0) / 4);
        const bgB = Math.round(corners.reduce((a, c) => a + c[2], 0) / 4);

        const tol = parseInt(document.getElementById('za-bg-tol-slider')?.value || '38', 10) || 38;
        const visited = new Uint8Array(w * h);
        const isBgMask = new Uint8Array(w * h);
        const queue = new Int32Array(w * h);
        let head = 0, tail = 0;

        const push = (idx) => {
            if (!visited[idx]) {
                visited[idx] = 1;
                queue[tail++] = idx;
            }
        };
        for (let x = 0; x < w; x++) {
            push(x);
            push((h - 1) * w + x);
        }
        for (let y = 0; y < h; y++) {
            push(y * w);
            push(y * w + (w - 1));
        }

        while (head < tail) {
            const idx = queue[head++];
            const p = idx * 4;
            if (Math.abs(d[p] - bgR) <= tol && Math.abs(d[p + 1] - bgG) <= tol && Math.abs(d[p + 2] - bgB) <= tol) {
                isBgMask[idx] = 1;
                const x = idx % w;
                const y = (idx - x) / w;
                if (x > 0) push(idx - 1);
                if (x + 1 < w) push(idx + 1);
                if (y > 0) push(idx - w);
                if (y + 1 < h) push(idx + w);
            }
        }

        let minX = w, minY = h, maxX = 0, maxY = 0;
        for (let idx = 0; idx < w * h; idx++) {
            const p = idx * 4;
            if (isBgMask[idx]) {
                d[p + 3] = 0;
            } else {
                const x = idx % w;
                const y = (idx - x) / w;
                let bgNeighbors = 0;
                if (x > 0 && isBgMask[idx - 1]) bgNeighbors++;
                if (x + 1 < w && isBgMask[idx + 1]) bgNeighbors++;
                if (y > 0 && isBgMask[idx - w]) bgNeighbors++;
                if (y + 1 < h && isBgMask[idx + w]) bgNeighbors++;
                if (bgNeighbors > 0) {
                    const diff = (Math.abs(d[p] - bgR) + Math.abs(d[p + 1] - bgG) + Math.abs(d[p + 2] - bgB)) / 3;
                    if (diff < tol + 24) {
                        d[p + 3] = Math.min(d[p + 3], Math.round((diff / (tol + 24)) * 200));
                    }
                }
                if (d[p + 3] > 20) {
                    if (x < minX) minX = x;
                    if (x > maxX) maxX = x;
                    if (y < minY) minY = y;
                    if (y > maxY) maxY = y;
                }
            }
        }
        ctx.putImageData(imgData, 0, 0);

        let outCanvas = canvas;
        if (maxX > minX && maxY > minY) {
            const pad = 6;
            const cx = Math.max(0, minX - pad);
            const cy = Math.max(0, minY - pad);
            const cw = Math.min(w - cx, (maxX - minX) + pad * 2);
            const ch = Math.min(h - cy, (maxY - minY) + pad * 2);
            outCanvas = document.createElement('canvas');
            outCanvas.width = cw;
            outCanvas.height = ch;
            outCanvas.getContext('2d').drawImage(canvas, cx, cy, cw, ch, 0, 0, cw, ch);
        }

        const pngBlob = await new Promise((resolve) => outCanvas.toBlob(resolve, 'image/png'));
        zorafeApplyProcessedBlobToInput(pngBlob, zorafeBannerOriginalFile ? zorafeBannerOriginalFile.name : 'banner.png');
        const tolWrap = document.getElementById('za-bg-tol-wrap');
        if (tolWrap) tolWrap.style.display = 'flex';
        zorafeSetBgStatus('Background removed instantly! Adjust "Edge Cleanup" slider if any edge remains.', false);
    } catch (err) {
        console.error(err);
        zorafeSetBgStatus('Could not remove background automatically. Try uploading a PNG.', true);
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = origText; }
    }
}

if (document.getElementById('za-banner-preview-stage')) {
    document.addEventListener('DOMContentLoaded', zorafeUpdateBannerPreview);
}

function zorafeUpdateBannerPreview() {
    const stage = document.getElementById('za-banner-preview-stage');
    if (!stage) return;
    const styleVal = (document.getElementById('za-banner-style-select')?.value) || 'editorial';
    const themeVal = (document.getElementById('za-banner-theme-select')?.value) || 'dark';
    const bgVal = (document.getElementById('za-banner-bg-input')?.value) || '#111111';
    const fitVal = (document.getElementById('za-banner-fit-select')?.value) || 'cover';
    const eyebrowVal = (document.getElementById('za-banner-eyebrow-input')?.value) || 'NEW DROP 01';
    const wmVal = (document.getElementById('za-banner-watermark-input')?.value) || 'MONO';
    const titleVal = (document.getElementById('za-banner-title-input')?.value) || 'Monochrome Culture.';
    const subVal = (document.getElementById('za-banner-sub-input')?.value) || 'LIMITED SNEAKER DROPS';
    const ctaVal = (document.getElementById('za-banner-cta-input')?.value) || 'SHOP NOW';

    const isLight = (themeVal === 'light');
    const isMob = (zorafeBannerPreviewMode === 'mobile');
    const isPoster = (styleVal === 'poster');
    const isOverlay = (styleVal === 'overlay');
    const isCover = (fitVal === 'cover') || isPoster || isOverlay;
    const blendWhite = !!(document.getElementById('za-banner-blend-input')?.checked);

    const textBox = document.getElementById('za-pv-text');
    const mediaBox = document.getElementById('za-pv-media');
    const imgEl = document.getElementById('za-pv-img');
    const wmEl = document.getElementById('za-pv-wm');
    const ebEl = document.getElementById('za-pv-eyebrow');
    const tiEl = document.getElementById('za-pv-title');
    const suEl = document.getElementById('za-pv-sub');
    const btnEl = document.getElementById('za-pv-btn');
    const scrimEl = document.getElementById('za-pv-scrim');

    stage.style.background = isOverlay ? '#000000' : bgVal;
    stage.style.width = isMob ? '210px' : '100%';
    stage.style.height = isMob ? '265px' : '220px';
    stage.style.alignItems = (isMob && !isOverlay) ? 'flex-end' : 'center';
    stage.style.justifyContent = (isMob || isOverlay) ? 'center' : 'space-between';
    stage.style.padding = isMob ? '16px 14px 20px' : '18px 22px';

    if (imgEl) {
        const useMobPoster = (isPoster && isMob && zorafeBannerMobilePreviewImgUrl);
        imgEl.src = useMobPoster ? zorafeBannerMobilePreviewImgUrl : zorafeBannerPreviewImgUrl;
        imgEl.style.objectFit = isPoster ? (useMobPoster ? 'cover' : 'contain') : (isCover ? 'cover' : 'contain');
        imgEl.style.opacity = isOverlay ? '0.6' : '1';
        imgEl.style.mixBlendMode = (!isCover && blendWhite) ? 'multiply' : 'normal';
        imgEl.style.webkitMaskImage = 'none';
        imgEl.style.maskImage = 'none';
    }
    if (wmEl) {
        wmEl.textContent = wmVal;
        wmEl.style.display = isCover ? 'none' : 'block';
        wmEl.style.color = isLight ? 'rgba(0,0,0,0.08)' : 'rgba(255,255,255,0.08)';
    }
    if (mediaBox) {
        if (isMob || isPoster || isOverlay) {
            mediaBox.style.position = 'absolute';
            mediaBox.style.inset = '0';
            mediaBox.style.left = '0';
            mediaBox.style.width = '100%';
            mediaBox.style.height = '100%';
            mediaBox.style.borderRadius = '0';
            mediaBox.style.webkitMaskImage = 'none';
            mediaBox.style.maskImage = 'none';
            mediaBox.style.padding = (isMob && !isCover) ? '22px 14px 72px' : '0';
        } else if (isCover) {
            mediaBox.style.position = 'absolute';
            mediaBox.style.top = '0';
            mediaBox.style.right = '0';
            mediaBox.style.bottom = '0';
            mediaBox.style.left = 'auto';
            mediaBox.style.width = '58%';
            mediaBox.style.height = '100%';
            mediaBox.style.borderRadius = '0';
            mediaBox.style.webkitMaskImage = 'linear-gradient(to right, transparent 0%, #000 34%, #000 100%)';
            mediaBox.style.maskImage = 'linear-gradient(to right, transparent 0%, #000 34%, #000 100%)';
            mediaBox.style.padding = '0';
        } else {
            mediaBox.style.position = 'relative';
            mediaBox.style.inset = 'auto';
            mediaBox.style.width = '44%';
            mediaBox.style.height = '100%';
            mediaBox.style.borderRadius = '0';
            mediaBox.style.webkitMaskImage = 'none';
            mediaBox.style.maskImage = 'none';
            mediaBox.style.padding = '0';
        }
    }
    if (scrimEl) {
        scrimEl.style.display = (isMob && !isPoster) ? 'block' : 'none';
        scrimEl.style.background = (isLight && !isOverlay)
            ? 'linear-gradient(to top, rgba(229,229,229,0.92), rgba(229,229,229,0))'
            : 'linear-gradient(to top, rgba(0,0,0,0.82), rgba(0,0,0,0))';
    }
    if (textBox) {
        textBox.style.display = isPoster ? 'none' : 'block';
        textBox.style.maxWidth = (isMob || isOverlay) ? '100%' : '54%';
        textBox.style.textAlign = (isMob || isOverlay) ? 'center' : 'left';
    }
    if (ebEl) {
        ebEl.textContent = eyebrowVal;
        ebEl.style.color = (isLight && !isOverlay) ? '#525252' : '#a3a3a3';
    }
    if (tiEl) {
        tiEl.textContent = titleVal;
        tiEl.style.fontSize = isMob ? '20px' : '24px';
        tiEl.style.color = (isLight && !isOverlay) ? '#0a0a0a' : '#f5f5f5';
    }
    if (suEl) {
        suEl.textContent = subVal;
        suEl.style.display = isMob ? 'none' : 'block';
        suEl.style.color = (isLight && !isOverlay) ? '#404040' : '#a3a3a3';
    }
    if (btnEl) {
        btnEl.textContent = ctaVal;
        btnEl.style.borderRadius = (isCover && !isOverlay) ? '0' : '999px';
        btnEl.style.background = (isLight && !isOverlay) ? '#111111' : '#ffffff';
        btnEl.style.color = (isLight && !isOverlay) ? '#ffffff' : '#000000';
    }
}

async function zorafeUpdateBannerStyle(bannerId, selectEl) {
    const row = selectEl ? selectEl.closest('.za-banner-row') : null;
    zorafeSetMsg(row, 'Saving...', false);
    const fd = new FormData();
    fd.set('action', 'zorafe_update_banner_style');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('banner_id', String(bannerId));
    fd.set('banner_style', selectEl.value);
    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        zorafeSetMsg(row, (json && json.data && json.data.message) ? json.data.message : 'Saved ✓', !(json && json.success));
    } catch (e) {
        zorafeSetMsg(row, 'Network error', true);
    }
}

function zorafeToggleDealStyleFields(styleVal) {
    const wrap = document.getElementById('za-deal-text-fields');
    if (wrap) wrap.style.display = (styleVal === 'poster') ? 'none' : 'block';
}

function zorafeOpenDealForm(isEdit) {
    const wrap = document.getElementById('za-deal-form-wrap');
    const heading = document.getElementById('za-deal-form-heading');
    if (heading) heading.textContent = isEdit ? 'Edit Deal of the Day' : 'Add Deal Banner';
    if (wrap) {
        wrap.style.display = 'block';
        wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function zorafeCloseDealForm() {
    const wrap = document.getElementById('za-deal-form-wrap');
    if (wrap) wrap.style.display = 'none';
}

function zorafeAskRemoveDealBanner() {
    const modal = document.getElementById('za-deal-confirm-modal');
    const errEl = document.getElementById('za-deal-confirm-err');
    if (errEl) {
        errEl.style.display = 'none';
        errEl.textContent = '';
    }
    if (modal) modal.style.display = 'flex';
}

function zorafeCloseRemoveDealModal() {
    const modal = document.getElementById('za-deal-confirm-modal');
    if (modal) modal.style.display = 'none';
}

async function zorafeConfirmRemoveDealBanner() {
    const okBtn = document.getElementById('za-deal-confirm-ok');
    const errEl = document.getElementById('za-deal-confirm-err');
    if (okBtn) {
        okBtn.disabled = true;
        okBtn.textContent = 'Removing...';
    }
    const fd = new FormData();
    fd.set('action', 'zorafe_remove_deal_of_day');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success) {
            zorafeCloseRemoveDealModal();
            zorafeCloseDealForm();
            const area = document.getElementById('za-deal-active-area');
            if (area) {
                area.innerHTML = '<div style="border:1px dashed #d4d4d4; background:#fafafa; padding:28px; text-align:center; color:#737373;">Deal of the Day banner is currently removed from the homepage. Click <strong>+ Add Deal Banner</strong> above to set one up.</div>';
            }
        } else if (errEl) {
            errEl.textContent = (json && json.data && json.data.message) ? json.data.message : 'Could not remove banner.';
            errEl.style.display = 'block';
        }
    } catch (e) {
        if (errEl) {
            errEl.textContent = 'Network error while removing banner.';
            errEl.style.display = 'block';
        }
    }

    if (okBtn) {
        okBtn.disabled = false;
        okBtn.textContent = 'OK';
    }
}

let zorafePendingCommCard = null;

function zorafeToggleCommunityForm(open) {
    const box = document.getElementById('za-comm-form-wrap');
    if (!box) return;
    const show = (typeof open === 'boolean') ? open : (box.style.display === 'none');
    box.style.display = show ? 'block' : 'none';
}

function zorafeOpenAddCommunityForm() {
    const idxInp = document.getElementById('za-edit-comm-index');
    const heading = document.getElementById('za-comm-form-heading');
    const submitBtn = document.getElementById('za-comm-submit-btn');
    const nameInp = document.getElementById('za-comm-name');
    const roleSel = document.getElementById('za-comm-role');
    const capInp = document.getElementById('za-comm-caption');
    const fileInp = document.getElementById('za-comm-img');
    const imgWrap = document.getElementById('za-edit-comm-img-wrap');

    if (idxInp) idxInp.value = '-1';
    if (heading) heading.textContent = 'Add Community Photo';
    if (submitBtn) submitBtn.textContent = 'Save Photo';
    if (nameInp) nameInp.value = '';
    if (roleSel) roleSel.value = 'Celebrity';
    if (capInp) capInp.value = '';
    if (fileInp) {
        fileInp.value = '';
        fileInp.required = true;
    }
    if (imgWrap) imgWrap.style.display = 'none';

    zorafeToggleCommunityForm(true);
    if (nameInp) nameInp.focus();
}

function zorafeEditCommunity(btn) {
    const card = btn ? btn.closest('.za-comm-card') : null;
    if (!card) return;
    const idxInp = document.getElementById('za-edit-comm-index');
    const heading = document.getElementById('za-comm-form-heading');
    const submitBtn = document.getElementById('za-comm-submit-btn');
    const nameInp = document.getElementById('za-comm-name');
    const roleSel = document.getElementById('za-comm-role');
    const capInp = document.getElementById('za-comm-caption');
    const fileInp = document.getElementById('za-comm-img');
    const imgWrap = document.getElementById('za-edit-comm-img-wrap');
    const imgPrev = document.getElementById('za-edit-comm-img-preview');

    const idx = card.getAttribute('data-comm-index') || '0';
    const name = card.getAttribute('data-comm-name') || '';
    const role = card.getAttribute('data-comm-role') || '';
    const cap = card.getAttribute('data-comm-caption') || '';
    const img = card.getAttribute('data-comm-image') || '';

    if (idxInp) idxInp.value = idx;
    if (heading) heading.textContent = 'Edit Community Photo';
    if (submitBtn) submitBtn.textContent = 'Update Photo';
    if (nameInp) nameInp.value = name;
    if (roleSel) roleSel.value = role;
    if (capInp) capInp.value = cap;
    if (fileInp) {
        fileInp.value = '';
        fileInp.required = false;
    }
    if (imgWrap && imgPrev) {
        if (img) {
            imgPrev.src = img;
            imgWrap.style.display = 'flex';
        } else {
            imgWrap.style.display = 'none';
        }
    }

    zorafeToggleCommunityForm(true);
    const box = document.getElementById('za-comm-form-wrap');
    if (box) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (nameInp) nameInp.focus();
}

function zorafeAskRemoveCommunity(btn) {
    const card = btn ? btn.closest('.za-comm-card') : null;
    const modal = document.getElementById('za-comm-confirm-modal');
    const nameEl = document.getElementById('za-comm-confirm-name');
    const errEl = document.getElementById('za-comm-confirm-err');
    if (!card || !modal) return;
    zorafePendingCommCard = card;
    const title = card.getAttribute('data-comm-name') || 'this community photo';
    if (nameEl) nameEl.textContent = '"' + title + '"';
    if (errEl) {
        errEl.style.display = 'none';
        errEl.textContent = '';
    }
    modal.style.display = 'flex';
}

function zorafeCloseRemoveCommModal() {
    const modal = document.getElementById('za-comm-confirm-modal');
    if (modal) modal.style.display = 'none';
    zorafePendingCommCard = null;
}

async function zorafeConfirmRemoveCommunity() {
    if (!zorafePendingCommCard) return;
    const okBtn = document.getElementById('za-comm-confirm-ok');
    const errEl = document.getElementById('za-comm-confirm-err');
    const idx = zorafePendingCommCard.getAttribute('data-comm-index');
    if (okBtn) {
        okBtn.disabled = true;
        okBtn.textContent = 'Removing...';
    }
    const fd = new FormData();
    fd.set('action', 'zorafe_delete_community_item');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('comm_index', String(idx));

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success) {
            zorafePendingCommCard.remove();
            zorafeCloseRemoveCommModal();
            zorafeToggleCommunityForm(false);
            const grid = document.getElementById('za-comm-grid');
            if (grid) {
                const cards = Array.from(grid.querySelectorAll('.za-comm-card'));
                cards.forEach((c, i) => {
                    c.setAttribute('data-comm-index', String(i));
                    const b = c.querySelector('.za-comm-badge');
                    if (b) b.textContent = '#' + String(i + 1).padStart(2, '0');
                });
                if (cards.length === 0) {
                    grid.innerHTML = '<p id="za-comm-empty" style="color:#737373; grid-column:1/-1;">No community photos added yet. Click <strong>+ Add Photo</strong> above to upload fan or celebrity pictures.</p>';
                }
            }
        } else if (errEl) {
            errEl.textContent = (json && json.data && json.data.message) ? json.data.message : 'Could not remove photo.';
            errEl.style.display = 'block';
        }
    } catch (e) {
        if (errEl) {
            errEl.textContent = 'Network error while removing photo.';
            errEl.style.display = 'block';
        }
    }

    if (okBtn) {
        okBtn.disabled = false;
        okBtn.textContent = 'OK';
    }
}

function zorafeEditCategory(data) {
    if (!data) return;
    document.getElementById('za-cat-edit-id').value = String(data.id || 0);
    document.getElementById('za-cat-form-heading').textContent = 'Edit Category: ' + (data.name || '');
    document.getElementById('za-cat-cancel-edit').style.display = 'inline-block';
    document.getElementById('za-cat-submit-btn').textContent = 'Save Changes';
    document.getElementById('za-cat-name-input').value = data.name || '';
    document.getElementById('za-cat-parent-select').value = String(data.parent || 0);
    document.getElementById('za-cat-order-input').value = String(data.order || 0);
    const wrap = document.getElementById('za-cat-img-preview-wrap');
    const img = document.getElementById('za-cat-img-preview');
    if (data.image && wrap && img) {
        img.src = data.image;
        wrap.style.display = 'flex';
    } else if (wrap) {
        wrap.style.display = 'none';
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function zorafeResetCategoryForm() {
    const form = document.getElementById('za-cat-main-form');
    if (form) form.reset();
    document.getElementById('za-cat-edit-id').value = '0';
    document.getElementById('za-cat-form-heading').textContent = 'Add New Category';
    document.getElementById('za-cat-cancel-edit').style.display = 'none';
    document.getElementById('za-cat-submit-btn').textContent = 'Add Category';
    const wrap = document.getElementById('za-cat-img-preview-wrap');
    if (wrap) wrap.style.display = 'none';
}

function zorafePreviewCategoryImage(input) {
    const wrap = document.getElementById('za-cat-img-preview-wrap');
    const img = document.getElementById('za-cat-img-preview');
    if (input && input.files && input.files[0] && wrap && img) {
        img.src = URL.createObjectURL(input.files[0]);
        wrap.style.display = 'flex';
    }
}

let zorafeCatDeleteMode = false;

function zorafeShowCatMsg(text, isErr) {
    const el = document.getElementById('za-cat-action-msg');
    if (!el) return;
    el.textContent = text;
    el.style.color = isErr ? '#b91c1c' : '#15803d';
    el.style.display = text ? 'block' : 'none';
}

function zorafeToggleCatAddBox(forceOpen) {
    const box = document.getElementById('za-cat-add-box');
    if (!box) return;
    const open = (typeof forceOpen === 'boolean') ? forceOpen : (box.style.display === 'none' || !box.style.display);
    box.style.display = open ? 'block' : 'none';
    if (open) {
        zorafeToggleCatDeleteMode(false);
        const inp = document.getElementById('za-new-cat-name');
        if (inp) inp.focus();
    }
}

function zorafeToggleCatDeleteMode(forceMode) {
    zorafeCatDeleteMode = (typeof forceMode === 'boolean') ? forceMode : !zorafeCatDeleteMode;
    const delBar = document.getElementById('za-cat-delete-bar');
    const topActions = document.getElementById('za-cat-top-actions');
    const listWrap = document.getElementById('za-prod-cat-list');
    if (zorafeCatDeleteMode) {
        zorafeToggleCatAddBox(false);
    }
    if (topActions) topActions.style.display = zorafeCatDeleteMode ? 'none' : 'flex';
    if (delBar) delBar.style.display = zorafeCatDeleteMode ? 'flex' : 'none';
    if (listWrap) {
        listWrap.style.borderColor = '#e5e5e5';
        listWrap.querySelectorAll('.za-prod-cat-cb').forEach((cb) => {
            cb.style.display = zorafeCatDeleteMode ? 'none' : 'inline-block';
        });
        listWrap.querySelectorAll('.za-del-cat-cb').forEach((cb) => {
            cb.style.display = zorafeCatDeleteMode ? 'inline-block' : 'none';
            if (!zorafeCatDeleteMode) cb.checked = false;
        });
    }
}

async function zorafeAjaxAddCategory(btn) {
    const nameInp = document.getElementById('za-new-cat-name');
    const parentSel = document.getElementById('za-new-cat-parent');
    const imgInp = document.getElementById('za-new-cat-image');
    const listWrap = document.getElementById('za-prod-cat-list');
    const name = nameInp ? nameInp.value.trim() : '';

    if (!name) {
        zorafeShowCatMsg('Enter a category name first.', true);
        return;
    }

    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Saving...';
    zorafeShowCatMsg('', false);

    const fd = new FormData();
    fd.set('action', 'zorafe_admin_add_category');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('cat_name', name);
    fd.set('cat_parent', parentSel ? parentSel.value : '0');
    if (imgInp && imgInp.files && imgInp.files[0]) {
        fd.set('cat_image', imgInp.files[0]);
    }

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success && json.data) {
            const d = json.data;
            if (listWrap) {
                const lbl = document.createElement('label');
                lbl.className = 'za-cat-item';
                lbl.setAttribute('data-term-id', String(d.term_id));
                lbl.setAttribute('data-default', '0');
                lbl.style.cssText = 'display:inline-flex; align-items:center; gap:5px; text-transform:none; font-size:12px; margin:0; cursor:pointer;';

                const prodCb = document.createElement('input');
                prodCb.type = 'checkbox';
                prodCb.className = 'za-prod-cat-cb';
                prodCb.name = 'prod_cats[]';
                prodCb.value = String(d.term_id);
                prodCb.checked = true;

                const delCb = document.createElement('input');
                delCb.type = 'checkbox';
                delCb.className = 'za-del-cat-cb';
                delCb.value = String(d.term_id);
                delCb.style.cssText = 'display:none; accent-color:#dc2626;';

                const txt = document.createElement('span');
                txt.textContent = d.label || d.name;

                lbl.appendChild(prodCb);
                lbl.appendChild(delCb);
                lbl.appendChild(txt);
                listWrap.appendChild(lbl);
            }
            if (parentSel) {
                const opt = document.createElement('option');
                opt.value = String(d.term_id);
                opt.textContent = 'Inside: ' + d.name;
                parentSel.appendChild(opt);
            }
            if (nameInp) nameInp.value = '';
            zorafeToggleCatAddBox(false);
            zorafeShowCatMsg(d.message || 'Category added ✓', false);
        } else {
            zorafeShowCatMsg((json && json.data && json.data.message) ? json.data.message : 'Could not add category.', true);
        }
    } catch (e) {
        zorafeShowCatMsg('Network error.', true);
    }

    btn.disabled = false;
    btn.textContent = orig;
}

async function zorafeAjaxDeleteCategories(btn) {
    const listWrap = document.getElementById('za-prod-cat-list');
    const parentSel = document.getElementById('za-new-cat-parent');
    if (!listWrap) return;

    const checked = Array.from(listWrap.querySelectorAll('.za-del-cat-cb:checked')).map((cb) => cb.value);
    if (!checked.length) {
        zorafeShowCatMsg('Please tick at least one category to delete.', true);
        return;
    }
    if (!confirm('Delete ' + checked.length + ' selected category(s)? Products inside them will remain safe.')) {
        return;
    }

    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Deleting...';

    const fd = new FormData();
    fd.set('action', 'zorafe_admin_delete_categories');
    fd.set('nonce', ZORAFE_ADMIN_NONCE);
    fd.set('term_ids', checked.join(','));

    try {
        const res = await fetch(ZORAFE_ADMIN_AJAX, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success && json.data) {
            const removed = (json.data.deletedIds || []).map(String);
            removed.forEach((tid) => {
                const item = listWrap.querySelector('.za-cat-item[data-term-id="' + tid + '"]');
                if (item) item.remove();
                if (parentSel) {
                    const opt = parentSel.querySelector('option[value="' + tid + '"]');
                    if (opt) opt.remove();
                }
            });
            zorafeToggleCatDeleteMode(false);
            zorafeShowCatMsg(json.data.message || 'Deleted.', false);
        } else {
            zorafeShowCatMsg((json && json.data && json.data.message) ? json.data.message : 'Delete failed.', true);
        }
    } catch (e) {
        zorafeShowCatMsg('Network error.', true);
    }

    btn.disabled = false;
    btn.textContent = orig;
}

let zorafeGalleryFiles = [];

function zorafeSyncGalleryInput() {
    const input = document.getElementById('za-gallery-input');
    const listWrap = document.getElementById('za-gallery-file-list');
    if (!input || !listWrap) return;

    const dt = new DataTransfer();
    zorafeGalleryFiles.forEach((file) => dt.items.add(file));
    input.files = dt.files;

    listWrap.innerHTML = '';
    if (zorafeGalleryFiles.length === 0) {
        listWrap.innerHTML = '<span id="za-gallery-empty" style="font-size:12px; color:#737373;">No gallery photos selected. Click &ldquo;+ Add Photos&rdquo; to add one or multiple photos.</span>';
        return;
    }

    zorafeGalleryFiles.forEach((file, idx) => {
        const row = document.createElement('div');
        row.style.cssText = 'display:flex; align-items:center; justify-content:space-between; gap:10px; background:#ffffff; border:1px solid #e5e5e5; padding:6px 10px;';

        const left = document.createElement('div');
        left.style.cssText = 'display:flex; align-items:center; gap:8px; min-width:0; flex:1;';

        const img = document.createElement('img');
        img.style.cssText = 'width:34px; height:34px; object-fit:cover; border:1px solid #e5e5e5; flex-shrink:0;';
        const reader = new FileReader();
        reader.onload = function(ev) {
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);

        const nameSpan = document.createElement('span');
        nameSpan.textContent = file.name;
        nameSpan.title = file.name;
        nameSpan.style.cssText = 'font-size:12px; color:#111111; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;';

        left.appendChild(img);
        left.appendChild(nameSpan);

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.setAttribute('aria-label', 'Remove ' + file.name);
        delBtn.textContent = '×';
        delBtn.style.cssText = 'border:none; background:transparent; color:#dc2626; font-size:18px; line-height:1; font-weight:700; padding:2px 6px; cursor:pointer; flex-shrink:0;';
        delBtn.onclick = function() {
            zorafeRemoveGalleryFile(idx);
        };

        row.appendChild(left);
        row.appendChild(delBtn);
        listWrap.appendChild(row);
    });
}

function zorafeAppendGalleryFiles(pickerEl) {
    if (!pickerEl || !pickerEl.files || !pickerEl.files.length) return;
    Array.from(pickerEl.files).forEach((f) => {
        const exists = zorafeGalleryFiles.some((ex) => ex.name === f.name && ex.size === f.size && ex.lastModified === f.lastModified);
        if (!exists) {
            zorafeGalleryFiles.push(f);
        }
    });
    pickerEl.value = '';
    zorafeSyncGalleryInput();
}

function zorafeRemoveGalleryFile(index) {
    zorafeGalleryFiles.splice(index, 1);
    zorafeSyncGalleryInput();
}

let zorafeCustTypeFilter = 'all';
let zorafeCustSearchQuery = '';

function zorafeApplyCustomerFilter() {
    const tbody = document.getElementById('za-cust-tbody');
    if (!tbody) return;
    tbody.querySelectorAll('.za-cust-row').forEach((row) => {
        const rType = row.getAttribute('data-type') || '';
        const isSub = row.getAttribute('data-sub') === '1';
        const blob = row.getAttribute('data-search') || '';
        const key = row.getAttribute('data-key') || '';

        let matchType = true;
        if (zorafeCustTypeFilter === 'registered') matchType = (rType === 'registered');
        else if (zorafeCustTypeFilter === 'guest') matchType = (rType === 'guest');
        else if (zorafeCustTypeFilter === 'subscriber') matchType = (rType === 'subscriber' || isSub);

        const matchQuery = !zorafeCustSearchQuery || blob.indexOf(zorafeCustSearchQuery) !== -1;
        const visible = matchType && matchQuery;

        row.style.display = visible ? '' : 'none';
        if (!visible && key) {
            const det = document.getElementById('za-cust-detail-' + key);
            if (det) det.style.display = 'none';
        }
    });
}

function zorafeSetCustomerType(typeVal, btn) {
    zorafeCustTypeFilter = typeVal;
    document.querySelectorAll('.za-cust-filter-btn').forEach((b) => {
        b.classList.toggle('za-btn-outline', b !== btn);
    });
    zorafeApplyCustomerFilter();
}

function zorafeFilterCustomers(q) {
    zorafeCustSearchQuery = String(q || '').trim().toLowerCase();
    zorafeApplyCustomerFilter();
}

function zorafeToggleCustomerOrders(key, btn) {
    const det = document.getElementById('za-cust-detail-' + key);
    if (!det) return;
    const opening = det.style.display === 'none' || !det.style.display;
    det.style.display = opening ? 'table-row' : 'none';
    if (btn) {
        btn.textContent = opening ? 'Close' : 'View';
    }
}
</script>

<?php wp_footer(); ?>
</body>
</html>

