<?php
/**
 * Template Name: Zorafe Contact Us
 *
 * Splayd-style Full-Bleed Flagship Contact Us Page for /contact-us/
 *
 * @package Zorafe
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$raw_phone   = trim( (string) get_theme_mod( 'zorafe_phone', '' ) );
$raw_email   = trim( (string) get_theme_mod( 'zorafe_email', '' ) );
$raw_address = trim( (string) get_theme_mod( 'zorafe_address', '' ) );

$phone   = ( $raw_phone && ! in_array( $raw_phone, array( '+880 1700-000000', '01815-608888' ), true ) ) ? $raw_phone : '+8801815608888';
$email   = ( $raw_email && 'support@zorafe.com.bd' !== $raw_email ) ? $raw_email : 'zorafe82@gmail.com';
$address = ( $raw_address && ! in_array( $raw_address, array( 'Chattogram, Bangladesh', 'Chittagong, Bangladesh' ), true ) )
    ? $raw_address
    : 'Khulshi Nasirabad Properties, Road No- 9, J Noor Tower, Chattogram';
$hours   = 'Every Day, 10:00 AM – 8:00 PM';

$tel_href   = 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
$hero_img   = get_template_directory_uri() . '/assets/images/contact-flagship-hero.jpg';
$maps_query = rawurlencode( $address );
$maps_embed = 'https://maps.google.com/maps?q=' . $maps_query . '&t=&z=16&ie=UTF8&iwloc=&output=embed';
$maps_link  = 'https://www.google.com/maps/search/?api=1&query=' . $maps_query;
?>

<div class="zorafe-contact-page bg-white text-black">
    <!-- 1. Full-Bleed Architectural Flagship Hero + Floating Contact Card -->
    <section class="zorafe-contact-hero">
        <img src="<?php echo esc_url( $hero_img ); ?>" alt="ZORAFE Flagship Store" class="zorafe-contact-hero-bg" fetchpriority="high" decoding="async" />
        <div class="zorafe-contact-hero-scrim" aria-hidden="true"></div>

        <div class="zorafe-contact-hero-inner">
            <div class="zorafe-contact-hero-copy">
                <h1 class="zorafe-contact-hero-title">Get in touch</h1>
                <p class="zorafe-contact-hero-sub">We&rsquo;d love to hear from you!</p>
            </div>

            <div class="zorafe-contact-form-card">
                <h2 class="zorafe-contact-card-title">Contact us</h2>
                <p class="zorafe-contact-card-sub">We&rsquo;d love to hear from you!</p>

                <form id="zorafe-contact-form" class="zorafe-contact-form" novalidate>
                    <div class="zorafe-cf-field">
                        <label for="zorafe-cf-name">Name</label>
                        <input type="text" id="zorafe-cf-name" name="name" required placeholder="Your full name" autocomplete="name" />
                    </div>

                    <div class="zorafe-cf-field">
                        <label for="zorafe-cf-email">Your email</label>
                        <input type="email" id="zorafe-cf-email" name="email" required placeholder="Your email address" autocomplete="email" />
                    </div>

                    <div class="zorafe-cf-field">
                        <label for="zorafe-cf-message">Your messages</label>
                        <textarea id="zorafe-cf-message" name="message" rows="4" required placeholder="Your messages here"></textarea>
                    </div>

                    <button type="submit" id="zorafe-cf-submit" class="zorafe-cf-submit-btn">Submit</button>
                    <div id="zorafe-cf-feedback" class="zorafe-cf-feedback" role="status" aria-live="polite"></div>
                </form>
            </div>
        </div>
    </section>

    <!-- 2. Find Our Flagship Store + Live Google Map + Contact Information -->
    <section class="zorafe-contact-loc-sec">
        <div class="zorafe-contact-loc-head">
            <h2 class="zorafe-contact-loc-title">Find Our Flagship Store</h2>
            <p class="zorafe-contact-loc-sub">Visit us in person to explore our latest collections and experience ZORAFE craftsmanship firsthand.</p>
        </div>

        <div class="zorafe-contact-split">
            <!-- Left: Interactive Google Map + Open Today Floating Pill -->
            <div class="zorafe-contact-map-box">
                <iframe
                    title="ZORAFE Store Warehouse Location Map"
                    src="<?php echo esc_url( $maps_embed ); ?>"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                    class="zorafe-contact-map-iframe"></iframe>
                <div class="zorafe-contact-map-pill">
                    <span class="zorafe-contact-map-dot" aria-hidden="true"></span>
                    <span>ZORAFE Store &amp; Warehouse &mdash; Open Today</span>
                </div>
            </div>

            <!-- Right: Contact Information Details + Directions CTA -->
            <div class="zorafe-contact-info-box">
                <div>
                    <span class="zorafe-contact-visit-badge">VISIT OUR STORE</span>
                    <h3 class="zorafe-contact-info-heading">CONTACT INFORMATION</h3>
                    <p class="zorafe-contact-info-desc">
                        We love to hear from you on our customer service, merchandise, website or any topics you want to share with us. Your comments and suggestions will be appreciated.
                    </p>

                    <div class="zorafe-contact-info-list">
                        <!-- Row 1: Store Warehouse Address -->
                        <div class="zorafe-contact-info-row">
                            <span class="zorafe-contact-icon-box" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                            </span>
                            <div class="zorafe-contact-row-text">
                                <span class="zorafe-contact-row-label">STORE WAREHOUSE ADDRESS</span>
                                <span class="zorafe-contact-row-val"><?php echo esc_html( $address ); ?></span>
                            </div>
                        </div>

                        <!-- Row 2: Phone Support -->
                        <div class="zorafe-contact-info-row">
                            <span class="zorafe-contact-icon-box" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </span>
                            <div class="zorafe-contact-row-text">
                                <span class="zorafe-contact-row-label">PHONE SUPPORT</span>
                                <a href="<?php echo esc_url( $tel_href ); ?>" class="zorafe-contact-row-val zorafe-contact-link"><?php echo esc_html( $phone ); ?></a>
                            </div>
                        </div>

                        <!-- Row 3: Email Us -->
                        <div class="zorafe-contact-info-row">
                            <span class="zorafe-contact-icon-box" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                </svg>
                            </span>
                            <div class="zorafe-contact-row-text">
                                <span class="zorafe-contact-row-label">EMAIL US</span>
                                <a href="<?php echo esc_url( 'mailto:' . $email ); ?>" class="zorafe-contact-row-val zorafe-contact-link"><?php echo esc_html( $email ); ?></a>
                            </div>
                        </div>

                        <!-- Row 4: Opening Hours -->
                        <div class="zorafe-contact-info-row">
                            <span class="zorafe-contact-icon-box" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                            </span>
                            <div class="zorafe-contact-row-text">
                                <span class="zorafe-contact-row-label">OPENING HOURS</span>
                                <span class="zorafe-contact-row-val"><?php echo esc_html( $hours ); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <a href="<?php echo esc_url( $maps_link ); ?>" target="_blank" rel="noopener noreferrer" class="zorafe-contact-dir-btn">
                    <span>Get Directions on Google Maps</span>
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="7" y1="17" x2="17" y2="7"></line>
                        <polyline points="7 7 17 7 17 17"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </section>
</div>

<?php
get_footer();

