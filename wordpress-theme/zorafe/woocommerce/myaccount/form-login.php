<?php
/**
 * Zorafe Custom My Account Login / Sign Up Form (Phone OR Email)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

do_action( 'woocommerce_before_customer_login_form' );

$active_tab      = ( isset( $_POST['zorafe_auth_action'] ) && 'signup' === $_POST['zorafe_auth_action'] ) ? 'signup' : 'login';
$auth_identifier = isset( $_POST['auth_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['auth_identifier'] ) ) : '';
$reg_name        = isset( $_POST['reg_name'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_name'] ) ) : '';
$reg_identifier  = isset( $_POST['reg_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_identifier'] ) ) : '';
?>

<div class="zorafe-auth-shell">
    <div class="zorafe-auth-header">
        <span class="zorafe-auth-eyebrow">My Account</span>
        <h1 class="zorafe-auth-title">Welcome to Zorafe</h1>
        <p class="zorafe-auth-subtitle">Sign in or create an account with your phone number or email.</p>
    </div>

    <div class="zorafe-auth-card">
        <!-- Tab Switcher: Sign In vs Create Account -->
        <div class="zorafe-auth-tabs" role="tablist">
            <button type="button" id="zorafe-auth-tab-login" onclick="zorafeSwitchAuthTab('login')" class="zorafe-auth-tab <?php echo 'login' === $active_tab ? 'is-active' : ''; ?>">
                Sign In
            </button>
            <button type="button" id="zorafe-auth-tab-signup" onclick="zorafeSwitchAuthTab('signup')" class="zorafe-auth-tab <?php echo 'signup' === $active_tab ? 'is-active' : ''; ?>">
                Create Account
            </button>
        </div>

        <!-- SIGN IN FORM -->
        <form id="zorafe-auth-panel-login" method="post" class="zorafe-auth-form <?php echo 'login' === $active_tab ? '' : 'is-hidden'; ?>">
            <?php wp_nonce_field( 'zorafe_auth_nonce_action', 'zorafe_auth_nonce' ); ?>
            <input type="hidden" name="zorafe_auth_action" value="login" />

            <div class="zorafe-auth-field">
                <label for="auth_identifier">Phone Number or Email *</label>
                <input type="text" id="auth_identifier" name="auth_identifier" value="<?php echo esc_attr( $auth_identifier ); ?>" autocomplete="username" required placeholder="017XXXXXXXX or you@example.com" />
            </div>

            <div class="zorafe-auth-field">
                <label for="auth_password">Password *</label>
                <div class="zorafe-pwd-wrap">
                    <input type="password" id="auth_password" name="auth_password" autocomplete="current-password" required placeholder="Enter your password" />
                    <button type="button" class="zorafe-pwd-toggle" onclick="zorafeTogglePwd('auth_password', this)" aria-label="Show password">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="zorafe-auth-meta">
                <label class="zorafe-auth-remember">
                    <input type="checkbox" name="auth_remember" value="1" checked />
                    <span>Remember me</span>
                </label>
                <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="zorafe-auth-forgot">
                    Forgot password?
                </a>
            </div>

            <button type="submit" class="zorafe-auth-submit">
                Sign In
            </button>

            <p class="zorafe-auth-switch-hint">
                Don&apos;t have an account?
                <button type="button" onclick="zorafeSwitchAuthTab('signup')">Create Account</button>
            </p>
        </form>

        <!-- SIGN UP FORM -->
        <form id="zorafe-auth-panel-signup" method="post" class="zorafe-auth-form <?php echo 'signup' === $active_tab ? '' : 'is-hidden'; ?>">
            <?php wp_nonce_field( 'zorafe_auth_nonce_action', 'zorafe_auth_nonce' ); ?>
            <input type="hidden" name="zorafe_auth_action" value="signup" />

            <div class="zorafe-auth-field">
                <label for="reg_name">Full Name *</label>
                <input type="text" id="reg_name" name="reg_name" value="<?php echo esc_attr( $reg_name ); ?>" autocomplete="name" required placeholder="Enter your full name" />
            </div>

            <div class="zorafe-auth-field">
                <label for="reg_identifier">Phone Number or Email *</label>
                <input type="text" id="reg_identifier" name="reg_identifier" value="<?php echo esc_attr( $reg_identifier ); ?>" autocomplete="username" required placeholder="017XXXXXXXX or you@example.com" />
            </div>

            <div class="zorafe-auth-field">
                <label for="reg_password">Password (min 6 characters) *</label>
                <div class="zorafe-pwd-wrap">
                    <input type="password" id="reg_password" name="reg_password" autocomplete="new-password" required minlength="6" placeholder="Create a password" />
                    <button type="button" class="zorafe-pwd-toggle" onclick="zorafeTogglePwd('reg_password', this)" aria-label="Show password">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="zorafe-auth-submit">
                Create Account
            </button>

            <p class="zorafe-auth-switch-hint">
                Already have an account?
                <button type="button" onclick="zorafeSwitchAuthTab('login')">Sign In</button>
            </p>
        </form>
    </div>
</div>

<script>
function zorafeSwitchAuthTab(mode) {
    var loginTab = document.getElementById('zorafe-auth-tab-login');
    var signupTab = document.getElementById('zorafe-auth-tab-signup');
    var loginPanel = document.getElementById('zorafe-auth-panel-login');
    var signupPanel = document.getElementById('zorafe-auth-panel-signup');
    if (!loginTab || !signupTab || !loginPanel || !signupPanel) return;

    var isLogin = (mode === 'login');
    loginPanel.classList.toggle('is-hidden', !isLogin);
    signupPanel.classList.toggle('is-hidden', isLogin);
    loginTab.classList.toggle('is-active', isLogin);
    signupTab.classList.toggle('is-active', !isLogin);
}

function zorafeTogglePwd(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.classList.toggle('is-visible', isHidden);
    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
}
</script>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
