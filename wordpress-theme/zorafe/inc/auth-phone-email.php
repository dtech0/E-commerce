<?php
/**
 * Zorafe Custom Auth: Login & Sign Up with Phone Number OR Email + Role-based Redirect (Admin vs Customer)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Normalize Bangladesh phone numbers for consistent matching (e.g. +88017... / 88017... / 017...)
 */
function zorafe_normalize_phone( $phone ) {
    $digits = preg_replace( '/\D+/', '', (string) $phone );
    if ( 0 === strpos( $digits, '8801' ) && strlen( $digits ) === 13 ) {
        $digits = '0' . substr( $digits, 3 );
    }
    return $digits;
}

/**
 * Allow WordPress login using Phone Number (billing_phone) in addition to Email / Username
 */
function zorafe_authenticate_by_phone( $user, $username, $password ) {
    if ( $user instanceof WP_User || empty( $username ) || empty( $password ) ) {
        return $user;
    }

    $raw = trim( (string) $username );
    // If input looks like a phone number (digits / +)
    if ( preg_match( '/^[+\d\s\-]{8,16}$/', $raw ) ) {
        $norm = zorafe_normalize_phone( $raw );
        $candidates = array_unique( array( $raw, $norm, '88' . $norm ) );

        $users = get_users( array(
            'meta_query' => array(
                array(
                    'key'     => 'billing_phone',
                    'value'   => $candidates,
                    'compare' => 'IN',
                ),
            ),
            'number' => 1,
        ) );

        if ( ! empty( $users ) ) {
            $found = $users[0];
            if ( wp_check_password( $password, $found->user_pass, $found->ID ) ) {
                return $found;
            }
        }
    }

    return $user;
}
add_filter( 'authenticate', 'zorafe_authenticate_by_phone', 25, 3 );

/**
 * Process custom Login / Sign Up form submissions on /my-account/
 */
function zorafe_handle_custom_auth_post() {
    if ( ! isset( $_POST['zorafe_auth_action'] ) ) {
        return;
    }
    if ( ! isset( $_POST['zorafe_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zorafe_auth_nonce'] ) ), 'zorafe_auth_nonce_action' ) ) {
        wc_add_notice( 'Security check failed. Please refresh and try again.', 'error' );
        return;
    }

    $action = sanitize_key( wp_unslash( $_POST['zorafe_auth_action'] ) );

    if ( 'login' === $action ) {
        $identifier = sanitize_text_field( wp_unslash( $_POST['auth_identifier'] ?? '' ) );
        $password   = (string) ( $_POST['auth_password'] ?? '' );
        $remember   = ! empty( $_POST['auth_remember'] );

        if ( empty( $identifier ) || empty( $password ) ) {
            wc_add_notice( 'Please enter your Phone/Email and Password.', 'error' );
            return;
        }

        $creds = array(
            'user_login'    => $identifier,
            'user_password' => $password,
            'remember'      => $remember,
        );
        $user = wp_signon( $creds, is_ssl() );
        if ( is_wp_error( $user ) ) {
            wc_add_notice( 'Invalid Phone/Email or Password.', 'error' );
            return;
        }

        // Role-based redirect: Admin/Shop Manager -> /store-admin/, Customer -> /my-account/
        if ( user_can( $user, 'manage_woocommerce' ) ) {
            wp_safe_redirect( home_url( '/store-admin/' ) );
        } else {
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        }
        exit;
    }

    if ( 'signup' === $action ) {
        $full_name  = sanitize_text_field( wp_unslash( $_POST['reg_name'] ?? '' ) );
        $identifier = sanitize_text_field( wp_unslash( $_POST['reg_identifier'] ?? '' ) );
        $password   = (string) ( $_POST['reg_password'] ?? '' );

        if ( empty( $full_name ) || empty( $identifier ) || strlen( $password ) < 6 ) {
            wc_add_notice( 'Enter your Name, Phone or Email, and a Password (min 6 characters).', 'error' );
            return;
        }

        $is_email = is_email( $identifier );
        $phone    = $is_email ? '' : zorafe_normalize_phone( $identifier );

        if ( ! $is_email && ( strlen( $phone ) < 10 || strlen( $phone ) > 15 ) ) {
            wc_add_notice( 'Please enter a valid Email address or Bangladesh Phone number (e.g., 017XXXXXXXX).', 'error' );
            return;
        }

        if ( $is_email ) {
            if ( email_exists( $identifier ) ) {
                wc_add_notice( 'An account with this email already exists. Please Sign In.', 'error' );
                return;
            }
            $username = sanitize_user( current( explode( '@', $identifier ) ) . '_' . wp_rand( 100, 999 ), true );
            $email    = $identifier;
        } else {
            $existing_phone = get_users( array(
                'meta_key'   => 'billing_phone',
                'meta_value' => $phone,
                'number'     => 1,
            ) );
            if ( ! empty( $existing_phone ) || username_exists( $phone ) ) {
                wc_add_notice( 'An account with this phone number already exists. Please Sign In.', 'error' );
                return;
            }
            $username = $phone;
            // WordPress requires an email internally; generate a safe placeholder if user signed up with phone only
            $email = $phone . '@customer.zorafe.local';
        }

        // Always create as WooCommerce 'customer' role (never admin)
        $user_id = wc_create_new_customer( $email, $username, $password, array(
            'first_name'   => $full_name,
            'display_name' => $full_name,
        ) );

        if ( is_wp_error( $user_id ) ) {
            wc_add_notice( $user_id->get_error_message(), 'error' );
            return;
        }

        if ( $phone ) {
            update_user_meta( $user_id, 'billing_phone', $phone );
        }
        update_user_meta( $user_id, 'billing_first_name', $full_name );

        // Log the new customer in immediately
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true );

        wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        exit;
    }
}
add_action( 'template_redirect', 'zorafe_handle_custom_auth_post' );

/**
 * Return clean display phone and real email for a customer (hiding placeholder @customer.zorafe.local).
 *
 * @param WP_User|null $user
 * @return array{phone: string, email: string}
 */
function zorafe_get_customer_contact_summary( $user = null ) {
    if ( ! $user instanceof WP_User ) {
        $user = wp_get_current_user();
    }
    if ( ! $user || ! $user->ID ) {
        return array( 'phone' => '', 'email' => '' );
    }

    $phone = trim( (string) get_user_meta( $user->ID, 'billing_phone', true ) );
    $email = trim( (string) $user->user_email );
    if ( false !== strpos( $email, '@customer.zorafe.local' ) ) {
        $email = '';
    }

    return array(
        'phone' => $phone,
        'email' => $email,
    );
}

/**
 * Suppress WordPress "using a temporary password" notice on My Account pages.
 */
add_action( 'wp', function() {
    if ( is_user_logged_in() && function_exists( 'is_account_page' ) && is_account_page() ) {
        $uid = get_current_user_id();
        if ( $uid && get_user_option( 'default_password_nag', $uid ) ) {
            delete_user_meta( $uid, 'default_password_nag' );
            update_user_option( $uid, 'default_password_nag', false, true );
        }
    }
} );

/**
 * Streamline My Account menu items to ONLY: Orders, Addresses, and Log Out.
 */
add_filter( 'woocommerce_account_menu_items', function( $items ) {
    return array(
        'dashboard'       => 'Orders',
        'edit-address'    => 'Addresses',
        'customer-logout' => 'Log Out',
    );
}, 30 );

/**
 * Keep 'Orders' (dashboard) highlighted when viewing orders list or single order details.
 */
add_filter( 'woocommerce_account_menu_item_classes', function( $classes, $endpoint ) {
    if ( 'dashboard' === $endpoint && function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'orders' ) || is_wc_endpoint_url( 'view-order' ) ) ) {
        if ( ! in_array( 'is-active', $classes, true ) ) {
            $classes[] = 'is-active';
        }
    }
    return $classes;
}, 10, 2 );

/**
 * Make Log Out endpoint log the user out immediately in 1 click and return to /my-account/.
 */
add_filter( 'woocommerce_get_endpoint_url', function( $url, $endpoint ) {
    if ( 'customer-logout' === $endpoint && function_exists( 'wc_get_page_permalink' ) ) {
        return wp_logout_url( wc_get_page_permalink( 'myaccount' ) );
    }
    return $url;
}, 10, 2 );

/**
 * Render clean logged-in Profile Header (Avatar, Name, Phone/Email only — no duplicate action buttons).
 */
add_action( 'woocommerce_before_account_navigation', function() {
    $user = wp_get_current_user();
    if ( ! $user || ! $user->ID ) {
        return;
    }

    $name     = trim( (string) $user->display_name );
    if ( '' === $name ) {
        $name = $user->user_login;
    }
    $initial  = strtoupper( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 ) );
    $contact  = zorafe_get_customer_contact_summary( $user );
    $meta_str = implode( ' • ', array_filter( array( $contact['phone'], $contact['email'] ) ) );
    ?>
    <div class="zorafe-acc-topbar">
        <div class="zorafe-acc-profile">
            <div class="zorafe-acc-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></div>
            <div>
                <div class="zorafe-acc-greeting">Welcome back, <?php echo esc_html( $name ); ?></div>
                <?php if ( '' !== $meta_str ) : ?>
                    <div class="zorafe-acc-contact"><?php echo esc_html( $meta_str ); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
} );

/**
 * Bangladesh district code => readable name map from WooCommerce.
 *
 * @return array<string, string>
 */
function zorafe_get_bd_districts_map() {
    if ( function_exists( 'WC' ) && WC()->countries ) {
        $states = WC()->countries->get_states( 'BD' );
        if ( is_array( $states ) && ! empty( $states ) ) {
            return $states;
        }
    }
    return array( 'BD-13' => 'Dhaka' );
}

/**
 * Sync the selected saved address to WooCommerce billing_* & shipping_* meta + WC()->customer.
 *
 * @param int   $user_id
 * @param array $addr
 */
function zorafe_sync_selected_address_to_wc( $user_id, $addr ) {
    if ( ! $user_id || ! is_array( $addr ) ) {
        return;
    }
    $districts  = zorafe_get_bd_districts_map();
    $state_code = isset( $addr['state'] ) ? sanitize_text_field( $addr['state'] ) : 'BD-13';
    $city_name  = isset( $districts[ $state_code ] ) ? $districts[ $state_code ] : '';
    $name       = isset( $addr['name'] ) ? sanitize_text_field( $addr['name'] ) : '';
    $phone      = isset( $addr['phone'] ) ? sanitize_text_field( $addr['phone'] ) : '';
    $address_1  = isset( $addr['address_1'] ) ? sanitize_text_field( $addr['address_1'] ) : '';

    $fields = array(
        'first_name' => $name,
        'country'    => 'BD',
        'state'      => $state_code,
        'city'       => $city_name,
        'address_1'  => $address_1,
    );

    foreach ( $fields as $key => $val ) {
        update_user_meta( $user_id, 'billing_' . $key, $val );
        update_user_meta( $user_id, 'shipping_' . $key, $val );
    }
    if ( '' !== $phone ) {
        update_user_meta( $user_id, 'billing_phone', $phone );
    }

    if ( function_exists( 'WC' ) && WC()->customer && (int) WC()->customer->get_id() === (int) $user_id ) {
        WC()->customer->set_billing_first_name( $name );
        WC()->customer->set_shipping_first_name( $name );
        WC()->customer->set_billing_country( 'BD' );
        WC()->customer->set_shipping_country( 'BD' );
        WC()->customer->set_billing_state( $state_code );
        WC()->customer->set_shipping_state( $state_code );
        WC()->customer->set_billing_city( $city_name );
        WC()->customer->set_shipping_city( $city_name );
        WC()->customer->set_billing_address_1( $address_1 );
        WC()->customer->set_shipping_address_1( $address_1 );
        if ( '' !== $phone ) {
            WC()->customer->set_billing_phone( $phone );
        }
        WC()->customer->save();
    }
}

/**
 * Retrieve saved addresses for a user (auto-migrating existing WC billing/shipping address once).
 *
 * @param int $user_id
 * @return array<int, array<string, mixed>>
 */
function zorafe_get_user_saved_addresses( $user_id ) {
    if ( ! $user_id ) {
        return array();
    }
    $districts = zorafe_get_bd_districts_map();
    $saved     = get_user_meta( $user_id, '_zorafe_saved_addresses', true );

    if ( ! is_array( $saved ) ) {
        $saved    = array();
        $b_addr1  = trim( (string) get_user_meta( $user_id, 'billing_address_1', true ) );
        $b_city   = trim( (string) get_user_meta( $user_id, 'billing_city', true ) );
        $b_state  = trim( (string) get_user_meta( $user_id, 'billing_state', true ) );
        $b_name   = trim( (string) get_user_meta( $user_id, 'billing_first_name', true ) );
        $b_phone  = trim( (string) get_user_meta( $user_id, 'billing_phone', true ) );

        $line = '' !== $b_addr1 ? $b_addr1 : $b_city;
        if ( '' !== $line || '' !== $b_state ) {
            if ( '' === $b_state ) {
                $b_state = 'BD-13';
            }
            $saved[] = array(
                'id'        => 'addr_' . wp_generate_password( 8, false, false ),
                'label'     => 'Saved Address',
                'name'      => $b_name,
                'phone'     => $b_phone,
                'state'     => $b_state,
                'address_1' => '' !== $b_addr1 ? $b_addr1 : $b_city,
                'selected'  => true,
            );
            update_user_meta( $user_id, '_zorafe_saved_addresses', $saved );
        }
    }

    $normalized = array();
    foreach ( $saved as $item ) {
        if ( ! is_array( $item ) || empty( $item['id'] ) ) {
            continue;
        }
        $st = isset( $item['state'] ) ? (string) $item['state'] : 'BD-13';
        $normalized[] = array(
            'id'         => (string) $item['id'],
            'label'      => ! empty( $item['label'] ) ? (string) $item['label'] : 'Home',
            'name'       => isset( $item['name'] ) ? (string) $item['name'] : '',
            'phone'      => isset( $item['phone'] ) ? (string) $item['phone'] : '',
            'state'      => $st,
            'state_name' => isset( $districts[ $st ] ) ? (string) $districts[ $st ] : $st,
            'address_1'  => isset( $item['address_1'] ) ? (string) $item['address_1'] : '',
            'selected'   => ! empty( $item['selected'] ),
        );
    }

    return $normalized;
}

/**
 * AJAX: Save (create or update) a customer address and set it Selected.
 */
function zorafe_ajax_save_user_address() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Please sign in first.' ) );
    }

    $user_id   = get_current_user_id();
    $addr_id   = isset( $_POST['address_id'] ) ? sanitize_text_field( wp_unslash( $_POST['address_id'] ) ) : '';
    $label     = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : 'Home';
    $name      = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
    $phone     = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $state     = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : 'BD-13';
    $address_1 = isset( $_POST['address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['address_1'] ) ) : '';

    if ( '' === trim( $label ) ) {
        $label = 'Home';
    }
    if ( '' === trim( $name ) || '' === trim( $phone ) || '' === trim( $address_1 ) ) {
        wp_send_json_error( array( 'message' => 'Please enter Full Name, Mobile Number, and Delivery Address.' ) );
    }

    $saved   = zorafe_get_user_saved_addresses( $user_id );
    $updated = array();
    $found   = false;
    $active  = array();

    foreach ( $saved as $item ) {
        unset( $item['state_name'] );
        if ( '' !== $addr_id && $item['id'] === $addr_id ) {
            $item['label']     = $label;
            $item['name']      = $name;
            $item['phone']     = $phone;
            $item['state']     = $state;
            $item['address_1'] = $address_1;
            $item['selected']  = true;
            $found             = true;
            $active            = $item;
        } else {
            $item['selected'] = false;
        }
        $updated[] = $item;
    }

    if ( ! $found ) {
        $active = array(
            'id'        => 'addr_' . wp_generate_password( 8, false, false ),
            'label'     => $label,
            'name'      => $name,
            'phone'     => $phone,
            'state'     => $state,
            'address_1' => $address_1,
            'selected'  => true,
        );
        array_unshift( $updated, $active );
    }

    update_user_meta( $user_id, '_zorafe_saved_addresses', $updated );
    zorafe_sync_selected_address_to_wc( $user_id, $active );

    wp_send_json_success( array(
        'addresses' => zorafe_get_user_saved_addresses( $user_id ),
    ) );
}
add_action( 'wp_ajax_zorafe_save_user_address', 'zorafe_ajax_save_user_address' );

/**
 * AJAX: Select one saved address as the active delivery address.
 */
function zorafe_ajax_select_user_address() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Please sign in first.' ) );
    }

    $user_id = get_current_user_id();
    $addr_id = isset( $_POST['address_id'] ) ? sanitize_text_field( wp_unslash( $_POST['address_id'] ) ) : '';
    $saved   = zorafe_get_user_saved_addresses( $user_id );
    $updated = array();
    $active  = null;

    foreach ( $saved as $item ) {
        unset( $item['state_name'] );
        $is_match         = ( $item['id'] === $addr_id );
        $item['selected'] = $is_match;
        if ( $is_match ) {
            $active = $item;
        }
        $updated[] = $item;
    }

    if ( ! $active ) {
        wp_send_json_error( array( 'message' => 'Address not found.' ) );
    }

    update_user_meta( $user_id, '_zorafe_saved_addresses', $updated );
    zorafe_sync_selected_address_to_wc( $user_id, $active );

    wp_send_json_success( array(
        'addresses' => zorafe_get_user_saved_addresses( $user_id ),
    ) );
}
add_action( 'wp_ajax_zorafe_select_user_address', 'zorafe_ajax_select_user_address' );

/**
 * AJAX: Delete a saved address and promote next available address if needed.
 */
function zorafe_ajax_delete_user_address() {
    check_ajax_referer( 'zorafe_ajax_nonce', 'nonce' );
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Please sign in first.' ) );
    }

    $user_id      = get_current_user_id();
    $addr_id      = isset( $_POST['address_id'] ) ? sanitize_text_field( wp_unslash( $_POST['address_id'] ) ) : '';
    $saved        = zorafe_get_user_saved_addresses( $user_id );
    $remaining    = array();
    $has_selected = false;

    foreach ( $saved as $item ) {
        if ( $item['id'] === $addr_id ) {
            continue;
        }
        unset( $item['state_name'] );
        if ( ! empty( $item['selected'] ) ) {
            $has_selected = true;
        }
        $remaining[] = $item;
    }

    if ( ! empty( $remaining ) && ! $has_selected ) {
        $remaining[0]['selected'] = true;
        zorafe_sync_selected_address_to_wc( $user_id, $remaining[0] );
    } elseif ( empty( $remaining ) ) {
        delete_user_meta( $user_id, 'billing_address_1' );
        delete_user_meta( $user_id, 'shipping_address_1' );
    }

    update_user_meta( $user_id, '_zorafe_saved_addresses', $remaining );

    wp_send_json_success( array(
        'addresses' => zorafe_get_user_saved_addresses( $user_id ),
    ) );
}
add_action( 'wp_ajax_zorafe_delete_user_address', 'zorafe_ajax_delete_user_address' );

