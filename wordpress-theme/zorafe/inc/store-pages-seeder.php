<?php
/**
 * Auto-seed and populate Zorafe Footer Information & Policy Pages.
 *
 * Ensures all 9 footer pages exist, are published, and contain structured
 * Zorafe Bangladesh + SSLCommerz compliant copy without overwriting user edits.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Default title and HTML content for all 9 footer info & policy pages.
 *
 * @return array<string, array{title: string, content: string}>
 */
function zorafe_get_default_store_pages() {
    $phone    = esc_html( get_theme_mod( 'zorafe_phone', '+880 1700-000000' ) );
    $email    = esc_html( get_theme_mod( 'zorafe_email', 'support@zorafe.com.bd' ) );
    $address  = esc_html( get_theme_mod( 'zorafe_address', 'Dhanmondi / Banani, Dhaka, Bangladesh' ) );
    $whatsapp = esc_html( preg_replace( '/[^0-9]/', '', (string) get_theme_mod( 'zorafe_whatsapp', '8801700000000' ) ) );
    $outlets  = esc_html( get_theme_mod( 'zorafe_outlets_list', 'Bashundhara City Branch, Jamuna Future Park Branch, Dhanmondi Branch, Banani Branch, Uttara Branch, Chattogram Branch, Sylhet Branch' ) );

    return array(
        'about-us' => array(
            'title'   => 'About Us',
            'content' => <<<HTML
<h2>Bangladesh's Trusted Destination for Authentic &amp; Premium Footwear</h2>
<p><strong>Zorafe</strong> was founded with a clear promise: bringing verified, high-grade sneakers, running shoes, and everyday luxury footwear to sneaker enthusiasts across Bangladesh with transparent pricing and dependable nationwide delivery.</p>

<h3>What Sets Us Apart</h3>
<ul>
  <li><strong>Strict Quality Verification:</strong> Every pair undergoes multi-point inspection for stitching, sole durability, insole comfort, and packaging accuracy before dispatch.</li>
  <li><strong>Nationwide Fast Delivery:</strong> Dedicated Inside Dhaka (24–48 hours) and Outside Dhaka (2–5 business days) courier coverage across all 64 districts.</li>
  <li><strong>Flexible &amp; Secure Payments:</strong> Pay via Cash on Delivery, bKash, Nagad, Rocket, or VISA / Mastercard / SSLCommerz.</li>
  <li><strong>Dedicated Customer Support:</strong> Hassle-free 7-day size exchange support backed by our retail outlets and online support team.</li>
</ul>

<h3>Our Flagship Address</h3>
<p>{$address}</p>
<p><strong>Showroom Network:</strong> {$outlets}</p>
HTML
        ),
        'contact-us' => array(
            'title'   => 'Contact Us',
            'content' => <<<HTML
<h2>Get in Touch with Zorafe</h2>
<p>Have a question about sizing, order tracking, exchange requests, or wholesale inquiries? Our customer care team is available every day from <strong>10:00 AM to 10:00 PM</strong>.</p>

<h3>Customer Support Channels</h3>
<ul>
  <li><strong>Hotline / Phone:</strong> {$phone}</li>
  <li><strong>WhatsApp Support:</strong> +{$whatsapp}</li>
  <li><strong>Support Email:</strong> {$email}</li>
  <li><strong>Head Office &amp; Flagship:</strong> {$address}</li>
</ul>

<h3>Retail Outlets</h3>
<p>{$outlets}</p>

<h3>Response Time</h3>
<p>WhatsApp and hotline queries are typically answered within 30 minutes during business hours. Email inquiries receive a response within 24 hours.</p>
HTML
        ),
        'faq' => array(
            'title'   => 'Frequently Asked Questions',
            'content' => <<<HTML
<h2>Frequently Asked Questions (FAQ)</h2>

<h3>1. How long does delivery take?</h3>
<p>Orders inside Dhaka Metro are delivered within <strong>24 to 48 hours</strong>. Orders outside Dhaka are delivered within <strong>2 to 5 business days</strong> via our courier partners (Steadfast / Pathao / RedX).</p>

<h3>2. What are the delivery charges?</h3>
<p><strong>Inside Dhaka:</strong> ৳70 flat rate.<br /><strong>Outside Dhaka:</strong> ৳130 flat rate (advance delivery fee may apply on select COD orders outside Dhaka).</p>

<h3>3. Can I check the product before paying the rider?</h3>
<p>Yes. You may inspect the outer box, model, color, and size upon delivery in front of the rider. If the size does not fit or an item is damaged, you can notify us immediately for a replacement.</p>

<h3>4. What if my ordered size does not fit?</h3>
<p>You can request a <strong>size exchange within 7 days</strong> of delivery provided the shoes remain unworn, clean, and inside the original box with all tags intact.</p>

<h3>5. Which payment methods do you accept?</h3>
<p>We accept Cash on Delivery (COD), bKash, Nagad, Rocket, Upay, and VISA / Mastercard / DBBL Nexus via SSLCommerz.</p>

<h3>6. How do I track my order?</h3>
<p>Once your parcel is handed over to the courier, you will receive an SMS notification with your Order ID and tracking reference. You can also check live status in <strong>My Account &rarr; Orders</strong>.</p>
HTML
        ),
        'size-guide' => array(
            'title'   => 'Size Guide',
            'content' => <<<HTML
<h2>Sneaker &amp; Footwear Size Chart</h2>
<p>Use the chart below to convert between <strong>EU, UK, US</strong> sizes and exact foot length in <strong>Centimeters (CM)</strong>. If you have wide feet or fall between two sizes, we recommend selecting one EU size up.</p>

<table>
  <thead>
    <tr>
      <th>EU Size</th>
      <th>UK Size</th>
      <th>US Men's</th>
      <th>US Women's</th>
      <th>Foot Length (CM)</th>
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

<h3>How to Measure Your Foot Correctly</h3>
<ul>
  <li>Place a blank sheet of paper flat against a wall and stand with your heel lightly touching the wall.</li>
  <li>Mark the tip of your longest toe on the paper and measure the distance in centimeters.</li>
  <li>Measure in the afternoon or evening when feet are naturally at their largest, wearing typical socks.</li>
</ul>
HTML
        ),
        'payment-policy' => array(
            'title'   => 'Payment Policy',
            'content' => <<<HTML
<h2>Accepted Payment Methods &amp; Security</h2>
<p>Zorafe supports multiple secure, convenient payment methods for customers across Bangladesh. All online transactions are encrypted via SSL/TLS and processed through certified payment gateways.</p>

<h3>Supported Payment Options</h3>
<ul>
  <li><strong>Cash on Delivery (COD):</strong> Pay in cash directly to the delivery rider upon receiving your parcel anywhere in Bangladesh.</li>
  <li><strong>Mobile Financial Services (MFS):</strong> Instant payments via <strong>bKash</strong>, <strong>Nagad</strong>, <strong>Rocket</strong>, and <strong>Upay</strong>.</li>
  <li><strong>Cards &amp; Internet Banking (SSLCommerz):</strong> Pay safely using VISA, Mastercard, American Express, DBBL Nexus, and major Bangladeshi bank net-banking portals.</li>
</ul>

<h3>Order Verification &amp; Advance Confirmation</h3>
<p>For high-value orders or Outside Dhaka Cash-on-Delivery orders, our team may send a confirmation SMS/call or request the delivery charge in advance to prevent fake/unclaimed shipments.</p>

<h3>Transaction Issues</h3>
<p>If your account is debited during a failed online checkout, please contact us at <strong>{$email}</strong> or <strong>{$phone}</strong> with your transaction ID. Verified duplicate/failed charges are reversed within 5–7 business days.</p>
HTML
        ),
        'shipping-policy' => array(
            'title'   => 'Shipping Policy',
            'content' => <<<HTML
<h2>Nationwide Shipping &amp; Delivery Timeline</h2>
<p>We partner with trusted Bangladeshi courier networks including <strong>Steadfast, Pathao Courier, and RedX</strong> to ensure your footwear arrives safely and on schedule.</p>

<h3>Delivery Zones &amp; Charges</h3>
<ul>
  <li><strong>Inside Dhaka Metro:</strong> ৳70 — Estimated delivery within <strong>24–48 hours</strong>.</li>
  <li><strong>Outside Dhaka (All 64 Districts):</strong> ৳130 — Estimated delivery within <strong>2–5 business days</strong>.</li>
</ul>

<h3>Order Dispatch &amp; Cut-Off</h3>
<p>Confirmed orders placed before <strong>4:00 PM BST</strong> are processed and dispatched the same working day (Saturday–Thursday). Orders placed after 4:00 PM or on public holidays dispatch on the next working day.</p>

<h3>Order Tracking &amp; Delivery Attempts</h3>
<p>Courier riders make up to 2 delivery attempts and call the recipient phone number prior to arrival. Please ensure your shipping phone number is active and reachable. For urgent delivery updates, reach us at <strong>{$phone}</strong>.</p>
HTML
        ),
        'return-and-exchange-policy' => array(
            'title'   => 'Return & Exchange Policy',
            'content' => <<<HTML
<h2>7-Day Easy Return &amp; Size Exchange Policy</h2>
<p>Your satisfaction matters. If your pair does not fit as expected, or if you received a defective or incorrect item, Zorafe offers a straightforward <strong>7-day return &amp; exchange</strong> process from the date of delivery.</p>

<h3>Eligibility Conditions</h3>
<ul>
  <li>Item must be unused, unworn outdoors, free of dirt/scuffs, and in exact original condition.</li>
  <li>Original shoe box, dust bag/paper, laces, and brand tags must remain intact.</li>
  <li>Exchange or return request must be raised within <strong>7 days</strong> of parcel receipt.</li>
</ul>

<h3>Return Shipping Costs</h3>
<ul>
  <li><strong>Wrong Item / Manufacturing Defect:</strong> Zorafe covers 100% of pickup and redelivery charges.</li>
  <li><strong>Size Change / Customer Preference:</strong> Standard courier charges apply for pickup and resending the replacement pair.</li>
</ul>

<h3>Refund Timeline</h3>
<p>Once a returned parcel passes warehouse inspection (within 24 hours of receipt), refunds are processed within <strong>5–7 working days</strong> to your original bKash, Nagad, card, or bank account.</p>

<h3>How to Request an Exchange or Return</h3>
<p>Contact us on WhatsApp at <strong>+{$whatsapp}</strong>, call <strong>{$phone}</strong>, or email <strong>{$email}</strong> with your Order ID and clear photos of the shoe sole and box.</p>
HTML
        ),
        'privacy-policy' => array(
            'title'   => 'Privacy Policy',
            'content' => <<<HTML
<h2>Privacy Policy</h2>
<p><strong>Zorafe</strong> respects your privacy and is committed to protecting the personal data you share when browsing our website, creating an account, or placing an order.</p>

<h3>1. Information We Collect</h3>
<ul>
  <li><strong>Contact &amp; Delivery Details:</strong> Full name, mobile phone number, email address, district/thana, and street shipping address.</li>
  <li><strong>Order &amp; Account Records:</strong> Order history, wishlist items, and customer support correspondence.</li>
  <li><strong>Technical Data:</strong> Browser type, session cookies for cart preservation, and device security logs.</li>
</ul>

<h3>2. How We Use Your Information</h3>
<ul>
  <li>To process, confirm, dispatch, and deliver your orders accurately.</li>
  <li>To share necessary recipient phone and address details strictly with our courier and SMS/payment partners.</li>
  <li>To provide order updates, exchange support, and fraud prevention.</li>
</ul>

<h3>3. Payment Security</h3>
<p>We never store your full debit/credit card numbers or mobile banking PINs on Zorafe servers. Online card and MFS payments are processed directly through encrypted, PCI-compliant gateways such as SSLCommerz.</p>

<h3>4. Data Deletion &amp; Contact</h3>
<p>You may request access to, correction of, or deletion of your account data at any time by emailing <strong>{$email}</strong> or calling <strong>{$phone}</strong>.</p>
HTML
        ),
        'terms-and-conditions' => array(
            'title'   => 'Terms & Conditions',
            'content' => <<<HTML
<h2>Terms &amp; Conditions</h2>
<p>By accessing <strong>Zorafe</strong> or placing an order through our store, you agree to the terms and conditions outlined below.</p>

<h3>1. Product Descriptions &amp; Availability</h3>
<p>All product photos, specifications, prices (in Bangladeshi Taka — BDT ৳), and available sizes are displayed as accurately as possible. Live inventory is tracked per size; if a size sells out before checkout completion, it will automatically be removed from checkout.</p>

<h3>2. Order Confirmation &amp; Cancellation</h3>
<p>An order is confirmed once verified by our system or customer support team. Zorafe reserves the right to cancel orders suspected of fraudulent details, invalid phone numbers, or stock unavailability, with any advance payment refunded in full.</p>

<h3>3. Pricing &amp; Promotions</h3>
<p>Prices and promotional coupon codes (such as first-order or seasonal offers) are subject to change without prior notice and cannot be applied retroactively to previously dispatched orders.</p>

<h3>4. Intellectual Property</h3>
<p>All Zorafe logos, store photography, layout assets, and written copy on this website belong to Zorafe and may not be reproduced commercially without written permission.</p>

<h3>5. Governing Law &amp; Dispute Resolution</h3>
<p>These terms are governed by the laws of the People's Republic of Bangladesh. For complaints or disputes, please contact <strong>{$email}</strong> or visit <strong>{$address}</strong>.</p>
HTML
        ),
    );
}

/**
 * Create missing footer pages, populate blank/default-WP pages, and trash sample-page.
 */
function zorafe_ensure_store_info_pages() {
    if ( get_option( 'zorafe_store_pages_seeded_v1' ) ) {
        return;
    }

    $pages   = zorafe_get_default_store_pages();
    $changed = false;

    foreach ( $pages as $slug => $data ) {
        $existing = get_page_by_path( $slug, OBJECT, 'page' );

        if ( $existing ) {
            $raw_text     = trim( wp_strip_all_tags( (string) $existing->post_content ) );
            $is_wp_stub   = ( false !== stripos( $raw_text, 'Suggested text:' ) ) && ( strlen( $raw_text ) < 2500 );
            $needs_fill   = ( '' === $raw_text ) || $is_wp_stub;
            $needs_status = ( 'publish' !== $existing->post_status );

            if ( $needs_fill || $needs_status ) {
                $update = array(
                    'ID'          => $existing->ID,
                    'post_status' => 'publish',
                );
                if ( $needs_fill ) {
                    $update['post_content'] = $data['content'];
                }
                if ( '' === trim( (string) $existing->post_title ) ) {
                    $update['post_title'] = $data['title'];
                }
                wp_update_post( $update );
                $changed = true;
            }
        } else {
            wp_insert_post(
                array(
                    'post_title'   => $data['title'],
                    'post_name'    => $slug,
                    'post_content' => $data['content'],
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                )
            );
            $changed = true;
        }
    }

    // Trash default WordPress sample-page if present and published.
    $sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
    if ( $sample && 'trash' !== $sample->post_status ) {
        wp_trash_post( $sample->ID );
        $changed = true;
    }

    update_option( 'zorafe_store_pages_seeded_v1', 1 );

    if ( $changed ) {
        flush_rewrite_rules( false );
    }
}
add_action( 'init', 'zorafe_ensure_store_info_pages', 28 );

