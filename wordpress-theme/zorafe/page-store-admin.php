<?php


if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$notice = function_exists( 'zorafe_process_store_admin_actions' ) ? zorafe_process_store_admin_actions() : null;
$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'orders';
$base   = get_permalink();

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
            'collections' => 'Collections',
            'videos'      => 'Features Videos',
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
            $ac_pdf_url = wp_nonce_url(
                add_query_arg( array( 'tab' => 'customers', 'zorafe_export_customers' => '1', 'customer_key' => $active_cust['key'] ), $base ),
                'zorafe_export_customers_csv'
            );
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
                    <a href="<?php echo esc_url( $ac_pdf_url ); ?>" class="za-btn za-btn-outline" style="padding:8px 14px;">Export PDF</a>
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
            $export_url = wp_nonce_url(
                add_query_arg( array( 'tab' => 'customers', 'zorafe_export_customers' => '1' ), $base ),
                'zorafe_export_customers_csv'
            );
            ?>
            <div class="za-card" style="width:100%;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                    <h2 style="border:none; margin:0; padding:0;">Customers</h2>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                        <input type="search" placeholder="Search name, phone or email..." oninput="zorafeFilterCustomers(this.value)" class="za-input" style="width:250px; min-height:38px;" />
                        <a href="<?php echo esc_url( $export_url ); ?>" class="za-btn za-btn-outline" style="padding:8px 14px;">Export PDF</a>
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
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <button type="button" onclick="zorafeToggleCatAddBox()" class="za-btn za-btn-outline" style="padding:4px 10px; font-size:10px;">+ Add Category</button>
                                    <button type="button" id="za-cat-del-toggle-btn" onclick="zorafeToggleCatDeleteMode()" class="za-btn za-btn-outline" style="padding:4px 10px; font-size:10px; color:#b91c1c; border-color:#fecaca;">Delete</button>
                                </div>
                            </div>

                            <!-- Inline Add Category Panel -->
                            <div id="za-cat-add-box" style="display:none; border:1px solid #000000; background:#ffffff; padding:12px; margin-bottom:8px;">
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:10px;">
                                    <div>
                                        <label for="za-new-cat-name" style="display:block; font-size:10px; margin-bottom:4px; color:#525252;">Category Name *</label>
                                        <input type="text" id="za-new-cat-name" class="za-input" placeholder="e.g. Loafers" style="min-height:36px; padding:6px 10px;" />
                                    </div>
                                    <div>
                                        <label for="za-new-cat-parent" style="display:block; font-size:10px; margin-bottom:4px; color:#525252;">Menu Placement</label>
                                        <select id="za-new-cat-parent" class="za-select" style="min-height:36px; padding:6px 10px;">
                                            <option value="0">Main Header Category</option>
                                            <?php if ( ! is_wp_error( $cats ) ) : foreach ( $cats as $pc ) : ?>
                                                <option value="<?php echo esc_attr( $pc->term_id ); ?>">Inside: <?php echo esc_html( $pc->name ); ?></option>
                                            <?php endforeach; endif; ?>
                                        </select>
                                    </div>
                                </div>
                                <div style="display:flex; justify-content:flex-end; gap:6px;">
                                    <button type="button" onclick="zorafeAjaxAddCategory(this)" class="za-btn" style="padding:6px 12px; font-size:10px;">Save Category</button>
                                    <button type="button" onclick="zorafeToggleCatAddBox(false)" class="za-btn za-btn-outline" style="padding:6px 10px; font-size:10px;">Cancel</button>
                                </div>
                            </div>

                            <!-- Inline Delete Categories Bar -->
                            <div id="za-cat-delete-bar" style="display:none; align-items:center; justify-content:flex-end; gap:6px; margin-bottom:8px;">
                                <button type="button" onclick="zorafeAjaxDeleteCategories(this)" class="za-btn za-btn-danger" style="padding:5px 12px; font-size:10px;">Delete</button>
                                <button type="button" onclick="zorafeToggleCatDeleteMode(false)" class="za-btn za-btn-outline" style="padding:5px 10px; font-size:10px;">Cancel</button>
                            </div>

                            <p id="za-cat-action-msg" style="display:none; margin:0 0 6px; font-size:11px; font-weight:600;"></p>

                            <div id="za-prod-cat-list" style="display:flex; flex-wrap:wrap; gap:10px; padding:12px; border:1px solid #e5e5e5; background:#fafafa;">
                                <?php
                                $default_cat_id = (int) get_option( 'default_product_cat', 0 );
                                if ( ! is_wp_error( $cats ) ) : foreach ( $cats as $c ) :
                                    $cat_label  = $c->name;
                                    $is_default = ( (int) $c->term_id === $default_cat_id || 'uncategorized' === $c->slug );
                                    if ( $c->parent ) {
                                        $p_term = get_term( (int) $c->parent, 'product_cat' );
                                        if ( $p_term && ! is_wp_error( $p_term ) ) {
                                            $cat_label = $p_term->name . ' → ' . $c->name;
                                        }
                                    }
                                    ?>
                                    <label class="za-cat-item" data-term-id="<?php echo esc_attr( $c->term_id ); ?>" data-default="<?php echo $is_default ? '1' : '0'; ?>" style="display:inline-flex; align-items:center; gap:5px; text-transform:none; font-size:12px; margin:0; cursor:pointer;">
                                        <input type="checkbox" class="za-prod-cat-cb" name="prod_cats[]" value="<?php echo esc_attr( $c->term_id ); ?>" />
                                        <?php if ( ! $is_default ) : ?>
                                            <input type="checkbox" class="za-del-cat-cb" value="<?php echo esc_attr( $c->term_id ); ?>" style="display:none; accent-color:#dc2626;" />
                                        <?php endif; ?>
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
        $banners = get_posts( array( 'post_type' => 'zorafe_banner', 'posts_per_page' => 20, 'post_status' => 'publish' ) );
        ?>
        <div class="za-grid-2">
            <div class="za-card">
                <h2>Add Homepage Hero Slider Banner</h2>
                <p style="font-size:12px; color:#525252; margin-top:-6px; margin-bottom:14px;">Choose from 3 banner formats below. Every banner appears in the homepage Hero Slider.</p>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="add_banner" />

                    <div class="za-field">
                        <label>Banner Layout Type</label>
                        <select name="banner_style" id="za-banner-style-select" class="za-select" onchange="zorafeToggleBannerStyleFields(this.value)">
                            <option value="overlay">Type 1: Classic Text Overlay</option>
                            <option value="poster">Type 2: Full-Color Graphic Poster (Image Only)</option>
                            <option value="split">Type 3: Split Layout (Left Text + Right Image)</option>
                        </select>
                    </div>

                    <div id="za-banner-text-fields">
                        <div class="za-field">
                            <label>Headline *</label>
                            <input type="text" id="za-banner-title-input" name="banner_title" required class="za-input" placeholder="MONOCHROME CULTURE" />
                        </div>
                        <div class="za-field">
                            <label>Subtitle</label>
                            <input type="text" name="banner_subtitle" class="za-input" placeholder="LIMITED SNEAKER DROPS FOR DHAKA STREETS" />
                        </div>
                        <div class="za-field">
                            <label>Button Text</label>
                            <input type="text" name="banner_cta_text" class="za-input" value="SHOP NOW" />
                        </div>
                    </div>

                    <div class="za-field">
                        <label>Target Link (Click URL / Button Link)</label>
                        <input type="text" name="banner_cta_link" class="za-input" value="<?php echo esc_attr( home_url( '/shop/' ) ); ?>" />
                    </div>
                    <div class="za-field">
                        <label>Banner Image (Wide 1600x800 recommended)</label>
                        <input type="file" name="banner_image" accept="image/*" class="za-input" />
                    </div>
                    <button type="submit" class="za-btn" style="width:100%;">Add Banner</button>
                </form>
            </div>

            <div class="za-card">
                <h2>Active Hero Banners</h2>
                <?php if ( empty( $banners ) ) : ?>
                    <p style="color:#737373;">No banners yet.</p>
                <?php else : foreach ( $banners as $b ) :
                    $img     = get_the_post_thumbnail_url( $b->ID, 'medium' );
                    $b_style = get_post_meta( $b->ID, '_zorafe_banner_style', true ) ?: 'overlay';
                    ?>
                    <div class="za-banner-row" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center; padding:12px 0; border-bottom:1px solid #efefef;">
                        <?php if ( $img ) : ?>
                            <img src="<?php echo esc_url( $img ); ?>" alt="" style="width:110px; height:62px; object-fit:cover; border:1px solid #e5e5e5;" />
                        <?php endif; ?>
                        <div style="flex:1; min-width:160px;">
                            <strong><?php echo esc_html( $b->post_title ); ?></strong><br/>
                            <small style="color:#525252;"><?php echo esc_html( get_post_meta( $b->ID, '_zorafe_banner_subtitle', true ) ); ?></small>
                            <div style="display:flex; align-items:center; gap:8px; margin-top:6px;">
                                <select class="za-select" onchange="zorafeUpdateBannerStyle(<?php echo esc_attr( $b->ID ); ?>, this)" style="min-height:30px; padding:4px 8px; font-size:11px; max-width:210px;">
                                    <option value="overlay" <?php selected( $b_style, 'overlay' ); ?>>Type 1: Overlay</option>
                                    <option value="poster" <?php selected( $b_style, 'poster' ); ?>>Type 2: Poster</option>
                                    <option value="split" <?php selected( $b_style, 'split' ); ?>>Type 3: Split</option>
                                </select>
                                <span class="za-save-msg" style="font-size:11px; font-weight:600;"></span>
                            </div>
                        </div>
                        <form method="post" onsubmit="return confirm('Remove this banner?');">
                            <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                            <input type="hidden" name="zorafe_admin_action" value="delete_post" />
                            <input type="hidden" name="post_id" value="<?php echo esc_attr( $b->ID ); ?>" />
                            <button type="submit" class="za-btn za-btn-danger" style="padding:6px 10px;">Delete</button>
                        </form>
                    </div>
                <?php endforeach; endif; ?>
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
    // TAB 5: SHOP BY COLLECTION MANAGER
    // =========================================================================
    elseif ( 'collections' === $tab ) :
        $cols     = function_exists( 'zorafe_get_home_collections' ) ? zorafe_get_home_collections() : array();
        $cat_list = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
        ?>
        <div class="za-card" style="width:100%;">
            <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:12px; border-bottom:1px solid #efefef; padding-bottom:14px; margin-bottom:18px;">
                <div>
                    <h2 style="border:none; margin:0 0 4px 0; padding:0;">SHOP BY COLLECTION (Homepage Cards)</h2>
                    <p style="font-size:12px; color:#525252; margin:0;">
                        Manage portrait collection cards shown on the Homepage. Click <strong>Edit</strong> or <strong>Remove</strong> on any card.
                    </p>
                </div>
                <button type="button" id="za-open-add-col-btn" class="za-btn" onclick="zorafeOpenAddCollectionForm()">+ Add Collection</button>
            </div>

            <!-- Collapsible Add / Edit Collection Form (First item above cards) -->
            <div id="za-add-col-form" style="display:none; border:1px solid #000000; background:#fafafa; padding:18px; margin-bottom:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <strong id="za-col-form-heading" style="font-size:13px; letter-spacing:0.08em; text-transform:uppercase;">Add New Collection</strong>
                    <button type="button" class="za-link-btn" onclick="zorafeToggleAddCollectionForm(false)">Cancel</button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="add_collection" />
                    <input type="hidden" id="za-edit-col-index" name="edit_col_index" value="-1" />

                    <div class="za-grid-3">
                        <div class="za-field" style="margin:0;">
                            <label>Collection Name *</label>
                            <input type="text" id="za-new-col-title" name="new_col_title" required placeholder="e.g., YEEZY SLIDES" class="za-input" />
                        </div>

                        <div class="za-field" style="margin:0;">
                            <label>Target Link (URL or Pick Category)</label>
                            <input type="text" id="za-new-col-link" name="new_col_link" placeholder="https://... or /product-category/..." class="za-input" style="margin-bottom:5px;" />
                            <select id="za-new-col-cat-pick" class="za-select" onchange="if(this.value) this.previousElementSibling.value=this.value;" style="min-height:34px; font-size:11px;">
                                <option value="">Quick pick category / brand...</option>
                                <?php if ( ! is_wp_error( $cat_list ) ) : foreach ( $cat_list as $cl ) : ?>
                                    <option value="<?php echo esc_attr( get_term_link( $cl ) ); ?>">Category: <?php echo esc_html( $cl->name ); ?></option>
                                <?php endforeach; endif; ?>
                            </select>
                        </div>

                        <div class="za-field" style="margin:0;">
                            <label>Collection Image (Portrait 3:4)</label>
                            <div id="za-edit-col-img-wrap" style="display:none; align-items:center; gap:8px; margin-bottom:6px;">
                                <img id="za-edit-col-img-preview" src="" alt="" style="width:42px; height:52px; object-fit:cover; border:1px solid #d4d4d4;" />
                                <span style="font-size:11px; color:#525252;">Current image (upload to replace)</span>
                            </div>
                            <input type="file" id="za-new-col-img" name="new_col_img" accept="image/*" class="za-input" style="padding:5px;" />
                        </div>
                    </div>

                    <div style="display:flex; gap:10px; margin-top:16px;">
                        <button type="submit" id="za-col-submit-btn" class="za-btn">Save Collection</button>
                        <button type="button" class="za-btn za-btn-outline" onclick="zorafeToggleAddCollectionForm(false)">Cancel</button>
                    </div>
                </form>
            </div>

            <div id="za-col-grid" class="za-grid-3">
                <?php if ( empty( $cols ) ) : ?>
                    <p id="za-col-empty" style="color:#737373; grid-column:1/-1;">No collections added yet. Click <strong>+ Add Collection</strong> above to create one.</p>
                <?php else : ?>
                    <?php foreach ( $cols as $i => $c ) :
                        $c_title = $c['title'] ?? '';
                        $c_link  = $c['link'] ?? '';
                        $c_img   = ! empty( $c['image'] ) ? $c['image'] : ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '' );
                        ?>
                        <div class="za-col-card" data-col-index="<?php echo esc_attr( $i ); ?>" data-col-title="<?php echo esc_attr( $c_title ); ?>" data-col-link="<?php echo esc_attr( $c_link ); ?>" data-col-image="<?php echo esc_attr( $c['image'] ?? '' ); ?>" style="border:1px solid #e5e5e5; background:#fafafa; padding:14px; display:flex; flex-direction:column; gap:10px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <span class="za-badge za-col-badge">#<?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <button type="button" class="za-btn za-btn-outline" style="padding:5px 10px;" onclick="zorafeEditCollection(this)">Edit</button>
                                    <button type="button" class="za-btn za-btn-danger" style="padding:5px 10px;" onclick="zorafeAskRemoveCollection(this)">Remove</button>
                                </div>
                            </div>

                            <?php if ( $c_img ) : ?>
                                <img class="za-col-preview" src="<?php echo esc_url( $c_img ); ?>" alt="<?php echo esc_attr( $c_title ); ?>" style="width:100%; height:170px; object-fit:cover; border:1px solid #e5e5e5; display:block;" />
                            <?php endif; ?>

                            <div>
                                <strong style="display:block; font-size:14px; color:#000000;"><?php echo esc_html( $c_title ); ?></strong>
                                <span style="display:block; margin-top:3px; font-size:11px; color:#737373; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo esc_attr( $c_link ); ?>">
                                    <?php echo esc_html( $c_link ); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Remove Collection Confirmation Modal -->
        <div id="za-col-confirm-modal" class="za-modal-backdrop" style="display:none;" role="dialog" aria-modal="true">
            <div class="za-modal-card">
                <h3 class="za-modal-title">Remove Collection</h3>
                <p class="za-modal-desc">
                    Are you sure you want to remove <strong id="za-col-confirm-name">this collection</strong>?
                </p>
                <p id="za-col-confirm-err" style="display:none; font-size:12px; color:#dc2626; margin:0 0 12px 0;"></p>
                <div class="za-modal-actions">
                    <button type="button" class="za-btn za-btn-outline" onclick="zorafeCloseRemoveColModal()">Cancel</button>
                    <button type="button" id="za-col-confirm-ok" class="za-btn za-btn-danger" onclick="zorafeConfirmRemoveCollection()">OK</button>
                </div>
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
                <h2>Add Features Video (Watch &amp; Shop / SHOP THIS)</h2>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'zorafe_store_admin_nonce', 'zorafe_admin_nonce' ); ?>
                    <input type="hidden" name="zorafe_admin_action" value="add_video" />

                    <div class="za-field">
                        <label>Video Title *</label>
                        <input type="text" name="video_title" required class="za-input" placeholder="Shadow Runner On-Feet Lookbook" />
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>Drop Label</label>
                            <input type="text" name="video_drop" class="za-input" value="ZORAFE — DROP 01" />
                        </div>
                        <div class="za-field">
                            <label>Duration Badge</label>
                            <input type="text" name="video_duration" class="za-input" value="0:45" />
                        </div>
                    </div>
                    <div class="za-field">
                        <label>Subtitle</label>
                        <input type="text" name="video_subtitle" class="za-input" placeholder="Crisp monochrome street styling." />
                    </div>
                    <div class="za-field">
                        <label>Video URL (YouTube / Shorts / MP4 Link) *</label>
                        <input type="url" name="video_url" required class="za-input" placeholder="https://www.youtube.com/watch?v=... or .mp4" />
                    </div>
                    <div class="za-field">
                        <label>Cover Thumbnail Image</label>
                        <input type="file" name="video_cover" accept="image/*" class="za-input" />
                    </div>
                    <div class="za-field" data-za-video-limit-wrap>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label style="margin:0;">Select up to 4 Related Products (2&times;2 Grid &amp; SHOP THIS Sidebar)</label>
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
                        <small class="za-vid-limit-msg" style="display:none; color:#dc2626; font-weight:600; margin-top:4px;">Maximum 4 products can be selected per video.</small>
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
                    <button type="submit" class="za-btn" style="width:100%;">Publish Video &amp; Products</button>
                </form>
            </div>

            <div class="za-card">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; border-bottom:1px solid #efefef; padding-bottom:10px; margin-bottom:14px;">
                    <h2 style="border:none; margin:0; padding:0;">Published Watch &amp; Shop Videos</h2>
                    <span id="za-video-active-badge" class="za-badge za-badge-green">
                        <?php echo esc_html( $active_vid_count ); ?> Active on Homepage
                    </span>
                </div>
                <?php if ( empty( $videos ) ) : ?>
                    <p style="color:#737373;">No videos yet.</p>
                <?php else : ?>
                    <div id="za-video-list">
                        <?php foreach ( $videos as $v_idx => $v ) :
                            $img       = get_the_post_thumbnail_url( $v->ID, 'thumbnail' );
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
                                    <img src="<?php echo esc_url( $img ); ?>" alt="" style="width:54px; height:72px; object-fit:cover; border:1px solid #e5e5e5; flex-shrink:0;" />
                                <?php endif; ?>
                                <div style="flex:1; min-width:0;">
                                    <small style="color:#737373;"><?php echo esc_html( get_post_meta( $v->ID, '_zorafe_video_drop', true ) ); ?></small><br/>
                                    <strong><?php echo esc_html( $v->post_title ); ?></strong><br/>
                                    <small style="color:#525252;"><?php echo esc_html( count( array_filter( $links ) ) ); ?> linked products (SHOP THIS)</small>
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
                                <form method="post" onsubmit="return confirm('Delete this video?');" style="flex-shrink:0;">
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
                                            <p style="font-size:11px; font-weight:700; margin:0; text-transform:uppercase; color:#525252;">Select up to 4 products for &ldquo;SHOP THIS&rdquo;:</p>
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
                                        <small class="za-vid-limit-msg" style="display:none; color:#dc2626; font-weight:600; margin-bottom:8px;">Maximum 4 products can be selected per video.</small>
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
                        <label>Outlets Marquee Branches (Comma-separated)</label>
                        <input type="text" name="zorafe_outlets_list" value="<?php echo esc_attr( get_theme_mod( 'zorafe_outlets_list', 'Bashundhara City Branch, Jamuna Future Park Branch, Dhanmondi Branch, Banani Branch, Uttara Branch, Chattogram Branch, Sylhet Branch' ) ); ?>" class="za-input" />
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="za-field">
                            <label>Support Phone</label>
                            <input type="text" name="zorafe_phone" value="<?php echo esc_attr( get_theme_mod( 'zorafe_phone', '01815-608888' ) ); ?>" class="za-input" />
                        </div>
                        <div class="za-field">
                            <label>Support Email</label>
                            <input type="email" name="zorafe_email" value="<?php echo esc_attr( get_theme_mod( 'zorafe_email', 'support@zorafe.com.bd' ) ); ?>" class="za-input" />
                        </div>
                    </div>
                    <div class="za-field">
                        <label>Store Address</label>
                        <input type="text" name="zorafe_address" value="<?php echo esc_attr( get_theme_mod( 'zorafe_address', 'Dhanmondi / Banani, Dhaka, Bangladesh' ) ); ?>" class="za-input" />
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

function zorafeToggleBannerStyleFields(styleVal) {
    const wrap = document.getElementById('za-banner-text-fields');
    const titleInp = document.getElementById('za-banner-title-input');
    const isPoster = (styleVal === 'poster');
    if (wrap) wrap.style.display = isPoster ? 'none' : 'block';
    if (titleInp) titleInp.required = !isPoster;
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
    const listWrap = document.getElementById('za-prod-cat-list');
    if (zorafeCatDeleteMode) {
        zorafeToggleCatAddBox(false);
    }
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

