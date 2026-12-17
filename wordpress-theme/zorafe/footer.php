<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$acct_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$p_saved  = trim( (string) get_theme_mod( 'zorafe_phone', '' ) );
$phone    = ( $p_saved && '+880 1700-000000' !== $p_saved ) ? $p_saved : '+8801815608888';
$e_saved  = trim( (string) get_theme_mod( 'zorafe_email', '' ) );
$email    = ( $e_saved && 'support@zorafe.com.bd' !== $e_saved ) ? $e_saved : 'zorafe82@gmail.com';
$a_saved  = trim( (string) get_theme_mod( 'zorafe_address', '' ) );
$address  = ( $a_saved && ! in_array( $a_saved, array( 'Chattogram, Bangladesh', 'Chittagong, Bangladesh' ), true ) ) ? $a_saved : 'Khulshi Nasirabad Properties, Road No- 9, J Noor Tower, Chattogram';
?>
</main>

<footer class="zorafe-site-footer pb-20 md:pb-0" style="background:#000000; color:#ffffff; border-top:1px solid #1f1f1f;">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-5">
            <!-- Column 1: Top Categories -->
            <div>
                <h3 class="text-[15px] font-bold text-white" style="color:#ffffff;">Top Categories</h3>
                <ul class="mt-4 space-y-2.5 text-[13.5px] tracking-wide uppercase" style="color:#e5e5e5;">
                    <li><a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>" style="color:#e5e5e5;">New Arrivals</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/sneakers/' ) ); ?>" style="color:#e5e5e5;">Sneakers</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/punjabi/' ) ); ?>" style="color:#e5e5e5;">Punjabi</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/t-shirts/' ) ); ?>" style="color:#e5e5e5;">T-Shirts</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/pants/' ) ); ?>" style="color:#e5e5e5;">Pants</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/watches/' ) ); ?>" style="color:#e5e5e5;">Watches</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/perfume/' ) ); ?>" style="color:#e5e5e5;">Perfume</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/product-category/sandals/' ) ); ?>" style="color:#e5e5e5;">Sandals</a></li>
                </ul>
            </div>

            <!-- Column 2: Information -->
            <div>
                <h3 class="text-[15px] font-bold text-white" style="color:#ffffff;">Information</h3>
                <ul class="mt-4 space-y-2.5 text-[13.5px]" style="color:#e5e5e5;">
                    <li><a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>" style="color:#e5e5e5;">About Us</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>" style="color:#e5e5e5;">Contact Us</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/payment-policy/' ) ); ?>" style="color:#e5e5e5;">Payment Policy</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/shipping-policy/' ) ); ?>" style="color:#e5e5e5;">Shipping Policy</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/return-and-exchange-policy/' ) ); ?>" style="color:#e5e5e5;">Returns &amp; Exchanges</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>" style="color:#e5e5e5;">Privacy Policy</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/terms-and-conditions/' ) ); ?>" style="color:#e5e5e5;">Terms and Conditions</a></li>
                </ul>
            </div>

            <!-- Column 3: Useful Links -->
            <div>
                <h3 class="text-[15px] font-bold text-white" style="color:#ffffff;">Useful Links</h3>
                <ul class="mt-4 space-y-2.5 text-[13.5px]" style="color:#e5e5e5;">
                    <li><a href="<?php echo esc_url( home_url( '/faq/' ) ); ?>" style="color:#e5e5e5;">FAQ</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/size-guide/' ) ); ?>" style="color:#e5e5e5;">Size Guide</a></li>
                    <li><a href="<?php echo esc_url( $acct_url ); ?>" style="color:#e5e5e5;">My Account</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" style="color:#e5e5e5;">Wishlist</a></li>
                </ul>
            </div>

            <!-- Column 4: Newsletter Signup -->
            <div>
                <h3 class="text-[15px] font-bold text-white" style="color:#ffffff;">Newsletter Signup</h3>
                <p class="mt-4 text-[13.5px] leading-relaxed" style="color:#e5e5e5;">
                    Subscribe to our newsletter and get exciting offers
                </p>
                <form id="zorafe-newsletter-form" class="mt-4 flex">
                    <input type="email" required placeholder="Enter your email" class="w-full min-w-0 px-2.5 py-2.5 text-[11.5px] focus:outline-none" style="background:#111111; border:1px solid #333333; color:#ffffff;" />
                    <button type="submit" class="shrink-0 px-3 py-2.5 text-[10.5px] font-semibold tracking-wider uppercase transition" style="background:#ffffff; color:#000000; border:1px solid #ffffff;">
                        SUBSCRIBE
                    </button>
                </form>
                <p id="zorafe-newsletter-msg" class="hidden mt-2 text-[11px] font-medium" style="color:#ffffff;">
                    Thank you for subscribing to Zorafe drops.
                </p>
            </div>

            <!-- Column 5: Larger White Brand Logo & Contact -->
            <div class="space-y-4">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Zorafe Home" style="display:inline-flex; align-items:center; gap:14px; text-decoration:none; color:#ffffff; white-space:nowrap;">
                    <svg viewBox="0 0 100 76" fill="none" xmlns="http://www.w3.org/2000/svg" style="height:48px; width:auto; display:block; flex-shrink:0;" aria-hidden="true">
                        <path d="M18 10 H62 V28" stroke="#ffffff" stroke-width="4.2" stroke-linecap="square" stroke-linejoin="miter" />
                        <path d="M18 20 H78 L12 64 V52 H78" stroke="#ffffff" stroke-width="4.2" stroke-linecap="square" stroke-linejoin="miter" />
                        <path d="M75 31 L27 64 H78" stroke="#ffffff" stroke-width="4.2" stroke-linecap="square" stroke-linejoin="miter" />
                    </svg>
                    <span style="font-family:'Cormorant Garamond',Georgia,serif; font-size:40px; font-weight:700; letter-spacing:0.16em; line-height:1; color:#ffffff; text-transform:uppercase;">ZORAFE</span>
                </a>
                <div class="space-y-3 pt-1 text-[13.5px]" style="color:#ffffff;">
                    <div class="flex items-start gap-2.5">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" style="color:#e5e5e5;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span><?php echo esc_html( $address ); ?></span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0" style="color:#e5e5e5;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect width="20" height="16" x="2" y="4" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                        <span><?php echo esc_html( $email ); ?></span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0" style="color:#e5e5e5;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                        </svg>
                        <span><?php echo esc_html( $phone ); ?></span>
                    </div>
                    <?php
                    $f_fb = trim( (string) get_theme_mod( 'zorafe_facebook', '' ) );
                    $f_ig = trim( (string) get_theme_mod( 'zorafe_instagram', '' ) );
                    $f_tt = trim( (string) get_theme_mod( 'zorafe_tiktok', '' ) );
                    $f_fb = ( $f_fb && 'https://facebook.com' !== untrailingslashit( $f_fb ) ) ? $f_fb : 'https://www.facebook.com/share/1ChAqbBqsR/';
                    $f_ig = ( $f_ig && 'https://instagram.com' !== untrailingslashit( $f_ig ) ) ? $f_ig : 'https://www.instagram.com/zorafe_?avpt=aDlqajRwZmZldzI=';
                    $f_tt = ( $f_tt && 'https://tiktok.com' !== untrailingslashit( $f_tt ) ) ? $f_tt : 'https://www.tiktok.com/@zorafe_?_r=1&_t=ZS-9C1kjbxyIDt';
                    ?>
                    <div style="display:flex; align-items:center; gap:10px; padding-top:6px;">
                        <a href="<?php echo esc_url( $f_fb ); ?>" target="_blank" rel="noreferrer" aria-label="Facebook" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:9999px; border:1px solid #333333; background:#111111;">
                            <svg viewBox="0 0 24 24" style="width:18px; height:18px;" aria-hidden="true">
                                <circle cx="12" cy="12" r="12" fill="#1877F2" />
                                <path d="M15.67 15.27l.53-3.46h-3.32V9.56c0-.95.46-1.87 1.95-1.87h1.51V4.74s-1.37-.23-2.68-.23c-2.74 0-4.53 1.66-4.53 4.66v2.64H6.09v3.46h3.04V23.6a12.1 12.1 0 0 0 3.75 0v-8.33h2.79z" fill="#FFFFFF" />
                            </svg>
                        </a>
                        <a href="<?php echo esc_url( $f_ig ); ?>" target="_blank" rel="noreferrer" aria-label="Instagram" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:9999px; border:1px solid #333333; background:#111111;">
                            <svg viewBox="0 0 24 24" style="width:18px; height:18px;" aria-hidden="true">
                                <defs>
                                    <linearGradient id="ig-grad-ft" x1="0%" y1="100%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#FEDA75" />
                                        <stop offset="25%" stop-color="#FA7E1E" />
                                        <stop offset="55%" stop-color="#D62976" />
                                        <stop offset="80%" stop-color="#962FBF" />
                                        <stop offset="100%" stop-color="#4F5BD5" />
                                    </linearGradient>
                                </defs>
                                <rect width="24" height="24" rx="6" fill="url(#ig-grad-ft)" />
                                <rect x="4.5" y="4.5" width="15" height="15" rx="4.2" fill="none" stroke="#FFFFFF" stroke-width="1.75" />
                                <circle cx="12" cy="12" r="3.5" fill="none" stroke="#FFFFFF" stroke-width="1.75" />
                                <circle cx="16.4" cy="7.6" r="1.05" fill="#FFFFFF" />
                            </svg>
                        </a>
                        <a href="<?php echo esc_url( $f_tt ); ?>" target="_blank" rel="noreferrer" aria-label="TikTok" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:9999px; border:1px solid #333333; background:#111111;">
                            <svg viewBox="0 0 24 24" style="width:18px; height:18px;" aria-hidden="true">
                                <rect width="24" height="24" rx="6" fill="#000000" />
                                <path d="M16.6 8.3a4.1 4.1 0 0 1-2.5-2.6V5h-2.5v9.4a2.2 2.2 0 1 1-1.5-2.1V9.7a4.7 4.7 0 1 0 4 4.7V9.9a6.4 6.4 0 0 0 3.3 1V8.4c-.3 0-.5 0-.8-.1z" fill="#25F4EE" transform="translate(-0.6,-0.5)" />
                                <path d="M16.6 8.3a4.1 4.1 0 0 1-2.5-2.6V5h-2.5v9.4a2.2 2.2 0 1 1-1.5-2.1V9.7a4.7 4.7 0 1 0 4 4.7V9.9a6.4 6.4 0 0 0 3.3 1V8.4c-.3 0-.5 0-.8-.1z" fill="#FE2C55" transform="translate(0.6,0.5)" />
                                <path d="M16.6 8.3a4.1 4.1 0 0 1-2.5-2.6V5h-2.5v9.4a2.2 2.2 0 1 1-1.5-2.1V9.7a4.7 4.7 0 1 0 4 4.7V9.9a6.4 6.4 0 0 0 3.3 1V8.4c-.3 0-.5 0-.8-.1z" fill="#FFFFFF" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div style="border-top:1px solid #262626; padding:20px 16px 28px; text-align:center;">
        <p style="margin:0; font-size:17px !important; color:#e5e5e5; letter-spacing:0.04em;">
            &copy; <?php echo esc_html( date( 'Y' ) ); ?>, All Rights Reserved By Qynesis
        </p>
    </div>
</footer>

<?php get_template_part( 'template-parts/cart-drawer' ); ?>
<?php get_template_part( 'template-parts/mobile-bottom-nav' ); ?>
<?php get_template_part( 'template-parts/floating-chat' ); ?>

<!-- Back to Top Button -->
<button type="button" id="zorafe-back-to-top" aria-label="Back to top" class="hidden fixed bottom-[124px] right-3 z-30 h-10 w-10 items-center justify-center border border-neutral-200 bg-white text-neutral-700 shadow-md transition hover:border-black hover:text-black md:bottom-6 md:right-6">
    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
        <line x1="12" y1="19" x2="12" y2="5" />
        <polyline points="5 12 12 5 19 12" />
    </svg>
</button>

<?php wp_footer(); ?>
</body>
</html>

