<?php
/**
 * ZORAFE Store Information & Policy Pages Seeder and Versioned Sync.
 *
 * Ensures all 9 footer information & policy pages exist, are published,
 * and stay free of WordPress boilerplate ("Suggested text:") or local URLs.
 *
 * @package Zorafe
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
    $raw_phone    = trim( (string) get_theme_mod( 'zorafe_phone', '' ) );
    $raw_email    = trim( (string) get_theme_mod( 'zorafe_email', '' ) );
    $raw_address  = trim( (string) get_theme_mod( 'zorafe_address', '' ) );
    $raw_whatsapp = preg_replace( '/[^0-9]/', '', (string) get_theme_mod( 'zorafe_whatsapp', '' ) );

    $phone    = esc_html( ( $raw_phone && ! in_array( $raw_phone, array( '+880 1700-000000', '01815-608888' ), true ) ) ? $raw_phone : '+8801815608888' );
    $email    = esc_html( ( $raw_email && 'support@zorafe.com.bd' !== $raw_email ) ? $raw_email : 'zorafe82@gmail.com' );
    $address  = esc_html( ( $raw_address && ! in_array( $raw_address, array( 'Chattogram, Bangladesh', 'Chittagong, Bangladesh' ), true ) ) ? $raw_address : 'Khulshi Nasirabad Properties, Road No- 9, J Noor Tower, Chattogram' );
    $whatsapp = esc_html( ( $raw_whatsapp && '8801700000000' !== $raw_whatsapp ) ? $raw_whatsapp : '8801815608888' );

    return array(
        'about-us' => array(
            'title'   => 'About Us',
            'content' => <<<HTML
<p>At <strong>ZORAFE</strong>, we are more than a fashion brand &mdash; we represent individuality, confidence, and timeless style. Blending contemporary fashion with everyday elegance, we bring together premium footwear, apparel, and accessories for those who appreciate quality and distinctive style. From stylish sneakers and running shoes to sophisticated clothing and everyday essentials, every collection is carefully selected to complement your lifestyle and express your personality.</p>

<p>With a vision to redefine fashion and lifestyle shopping in Bangladesh, <strong>ZORAFE</strong> is building a destination for fashion-conscious individuals who value comfort, quality, and elegance. Our collections bring together modern trends and timeless designs, making style accessible for every occasion.</p>

<p>Driven by a passion for fashion and a commitment to quality, <strong>ZORAFE</strong> is where individuality meets elegance. Discover your style, express your confidence, and make every step count.</p>

<p style="margin-top:24px; padding-top:16px; border-top:1px solid #e5e5e5; font-weight:600; letter-spacing:0.06em; color:#111111;">Headquartered in Bangladesh &nbsp;|&nbsp; Explore the world of ZORAFE.</p>
HTML
        ),
        'contact-us' => array(
            'title'   => 'Contact Us',
            'content' => <<<HTML
<h2>Get in Touch with ZORAFE</h2>
<p>Have a question about sizing, order tracking, exchange requests, or wholesale inquiries? Our customer care team is available <strong>Every Day, 10:00 AM – 8:00 PM</strong>.</p>

<h3>Customer Support Channels</h3>
<ul>
  <li><strong>Store Warehouse Address:</strong> {$address}</li>
  <li><strong>Phone Support:</strong> {$phone}</li>
  <li><strong>Email Us:</strong> {$email}</li>
  <li><strong>Opening Hours:</strong> Every Day, 10:00 AM – 8:00 PM</li>
</ul>
HTML
        ),
        'faq' => array(
            'title'   => 'Frequently Asked Questions',
            'content' => <<<HTML
<h2>Frequently Asked Questions (FAQ)</h2>

<h3>1. How long does delivery take?</h3>
<p>Orders inside Dhaka Metro are delivered within <strong>24 to 48 hours</strong>. Orders outside Dhaka are delivered within <strong>2 to 5 business days</strong> via our courier partners (Steadfast and Pathao Courier).</p>

<h3>2. What are the delivery charges?</h3>
<p><strong>Inside Dhaka:</strong> ৳70 flat rate.<br /><strong>Outside Dhaka:</strong> ৳130 flat rate (advance delivery fee may apply on select Cash on Delivery orders outside Dhaka).</p>

<h3>3. Can I check the product before paying the rider?</h3>
<p>Yes. You may inspect the outer package, product, color, and size upon delivery in front of the delivery rider. If the size does not fit or an item is damaged, please notify our support team immediately for an exchange.</p>

<h3>4. What if my ordered size does not fit?</h3>
<p>You can request a <strong>size exchange within 7 days</strong> of delivery provided the item remains unused, clean, and in its original packaging with all brand tags intact.</p>

<h3>5. Which payment methods do you accept?</h3>
<p>We accept Cash on Delivery (COD), bKash, Nagad, Rocket, Upay, and VISA / Mastercard / DBBL Nexus via SSLCommerz.</p>

<h3>6. How do I track my order?</h3>
<p>Once your parcel is handed over to the courier, you will receive an SMS notification with your Order ID and tracking reference. You can also check live order status in <strong>My Account &rarr; Orders</strong>.</p>
HTML
        ),
        'size-guide' => array(
            'title'   => 'Size Guide',
            'content' => <<<HTML
<h2>Footwear Size Conversion Chart</h2>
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

<h3>How to Measure Your Foot</h3>
<ul>
  <li>Place a blank sheet of paper flat against a wall and stand with your heel lightly touching the wall.</li>
  <li>Mark the tip of your longest toe on the paper and measure the distance in centimeters.</li>
  <li>Measure in the afternoon or evening wearing typical socks for the most accurate fit.</li>
</ul>
HTML
        ),
        'payment-policy' => array(
            'title'   => 'Payment Policy',
            'content' => <<<HTML
<h2>Accepted Payment Methods &amp; Security</h2>
<p><strong>ZORAFE</strong> supports multiple secure and convenient payment methods for customers across Bangladesh. All online transactions are protected by SSL/TLS encryption and processed through certified payment gateways.</p>

<h3>Supported Payment Options</h3>
<ul>
  <li><strong>Cash on Delivery (COD):</strong> Pay in cash directly to the delivery rider upon receiving your parcel anywhere in Bangladesh.</li>
  <li><strong>Mobile Financial Services (MFS):</strong> Instant payments via <strong>bKash</strong>, <strong>Nagad</strong>, <strong>Rocket</strong>, and <strong>Upay</strong>.</li>
  <li><strong>Cards &amp; Internet Banking (SSLCommerz):</strong> Pay safely using VISA, Mastercard, American Express, DBBL Nexus, and major Bangladeshi bank net-banking portals.</li>
</ul>

<h3>Order Verification &amp; Advance Confirmation</h3>
<p>For high-value orders or Outside Dhaka Cash-on-Delivery orders, our team may place a brief confirmation call/SMS or request the delivery charge in advance to prevent unclaimed shipments.</p>

<h3>Transaction Issues</h3>
<p>If your account is debited during a failed online checkout, please contact us at <strong>{$email}</strong> or <strong>{$phone}</strong> with your transaction ID. Verified duplicate or failed charges are reversed within 5–7 business days.</p>
HTML
        ),
        'shipping-policy' => array(
            'title'   => 'Shipping Policy',
            'content' => <<<HTML
<h2>Nationwide Shipping &amp; Delivery Timeline</h2>
<p>We partner with trusted Bangladeshi courier networks including <strong>Steadfast and Pathao Courier</strong> to ensure your footwear, apparel, and accessories arrive safely and on schedule.</p>

<h3>Delivery Zones &amp; Charges</h3>
<ul>
  <li><strong>Inside Dhaka Metro:</strong> ৳70 &mdash; Estimated delivery within <strong>24–48 hours</strong>.</li>
  <li><strong>Outside Dhaka (All 64 Districts):</strong> ৳130 &mdash; Estimated delivery within <strong>2–5 business days</strong>.</li>
</ul>

<h3>Order Dispatch &amp; Cut-Off</h3>
<p>Confirmed orders placed before <strong>4:00 PM BST</strong> are packed and dispatched on the same working day (Saturday–Thursday). Orders placed after 4:00 PM or on public holidays are dispatched on the next working day.</p>

<h3>Order Tracking &amp; Delivery Attempts</h3>
<p>Courier riders make up to 2 delivery attempts and call the recipient phone number prior to arrival. Please ensure your shipping phone number is active and reachable. For urgent delivery assistance, reach us at <strong>{$phone}</strong>.</p>
HTML
        ),
        'return-and-exchange-policy' => array(
            'title'   => 'Return & Exchange Policy',
            'content' => <<<HTML
<h2>7-Day Easy Return &amp; Exchange Policy</h2>
<p>Your satisfaction matters to us. If an item does not fit as expected, or if you receive a defective or incorrect product, <strong>ZORAFE</strong> offers a straightforward <strong>7-day return &amp; exchange</strong> window from the date of delivery.</p>

<h3>Eligibility Conditions</h3>
<ul>
  <li>Items must be unused, unworn outdoors, unwashed, and in their exact original condition.</li>
  <li>Original packaging, shoe box, dust bag, and attached brand tags must remain intact.</li>
  <li>Perfumes and sealed accessories must remain unopened in their original seal unless defective upon arrival.</li>
  <li>Return or exchange requests must be submitted within <strong>7 days</strong> of receiving the parcel.</li>
</ul>

<h3>Return Shipping Costs</h3>
<ul>
  <li><strong>Wrong Item / Manufacturing Defect:</strong> ZORAFE covers 100% of pickup and redelivery charges.</li>
  <li><strong>Size Change / Customer Preference:</strong> Standard courier charges apply for pickup and dispatching the replacement item.</li>
</ul>

<h3>Refund Timeline</h3>
<p>Once a returned item passes quality inspection at our warehouse (within 24 hours of receipt), approved refunds are issued within <strong>5–7 working days</strong> via your original payment method (bKash, Nagad, card, or bank transfer).</p>

<h3>How to Request an Exchange or Return</h3>
<p>Message us on WhatsApp at <strong>+{$whatsapp}</strong>, call <strong>{$phone}</strong>, or email <strong>{$email}</strong> with your Order ID and clear photos of the product and packaging.</p>
HTML
        ),
        'privacy-policy' => array(
            'title'   => 'Privacy Policy',
            'content' => <<<HTML
<h2>Privacy Policy</h2>
<p><strong>ZORAFE</strong> values the trust you place in us when shopping on our website. This Privacy Policy explains what personal information we collect, how we use and safeguard it, and your rights as a customer in Bangladesh.</p>

<h3>1. Information We Collect</h3>
<p>When you browse our store, register an account, subscribe to updates, or place an order, we collect only the information necessary to fulfill your request and improve your shopping experience:</p>
<ul>
  <li><strong>Identity &amp; Contact Information:</strong> Your full name, mobile phone number, and email address.</li>
  <li><strong>Shipping &amp; Billing Address:</strong> Delivery street address, area/thana, city/district, and order delivery notes.</li>
  <li><strong>Order &amp; Support History:</strong> Products purchased, selected sizes, payment status, return/exchange requests, and messages sent to our customer care team.</li>
  <li><strong>Device &amp; Browsing Data:</strong> IP address, browser type, device category, and essential cookies used to maintain your shopping bag, wishlist, and sign-in session.</li>
</ul>

<h3>2. How We Use Your Information</h3>
<ul>
  <li>To confirm, pack, dispatch, and deliver your orders accurately across Bangladesh.</li>
  <li>To send transactional order confirmations, courier tracking updates, and delivery notifications via SMS, phone, or email.</li>
  <li>To process size exchanges, returns, refunds, and customer service inquiries.</li>
  <li>To prevent fraudulent transactions, duplicate orders, and unauthorized account access.</li>
  <li>To send promotional updates or new drop announcements only when you explicitly subscribe to our newsletter (you may opt out at any time).</li>
</ul>

<h3>3. Information Sharing &amp; Third-Party Partners</h3>
<p>We <strong>never sell, rent, or trade</strong> your personal information to third-party marketers. Relevant order details are shared strictly on a need-to-know basis with verified operational partners:</p>
<ul>
  <li><strong>Logistics &amp; Courier Partners:</strong> Recipient name, delivery address, and phone number are shared with our delivery partners (such as Steadfast and Pathao Courier) solely to complete parcel delivery.</li>
  <li><strong>Payment Gateways:</strong> Online card and mobile banking payments are processed through licensed, encrypted payment processors (such as SSLCommerz, bKash, and Nagad).</li>
  <li><strong>Legal Compliance:</strong> Information may be disclosed only when required under applicable laws of the People&rsquo;s Republic of Bangladesh.</li>
</ul>

<h3>4. Payment &amp; Data Security</h3>
<p>Our website uses industry-standard SSL/TLS encryption across checkout and account pages. <strong>ZORAFE does not store your debit/credit card numbers, CVV codes, or mobile banking PINs</strong> on our servers; all payment credentials are handled directly by PCI-DSS compliant payment gateways.</p>

<h3>5. Cookies &amp; Session Storage</h3>
<p>We use essential first-party cookies to keep items in your shopping cart, remember your saved wishlist, and maintain secure customer login sessions. You can clear or disable cookies through your browser settings at any time, though cart and account sign-in features require essential cookies to function properly.</p>

<h3>6. Data Retention &amp; Your Rights</h3>
<p>Order records are retained as needed for warranty, exchange, accounting, and tax compliance. You have the right to review, update, or request deletion of your personal account details at any time by signing into <strong>My Account</strong> or contacting our support team.</p>

<h3>7. Contact Our Privacy &amp; Support Team</h3>
<p>If you have any questions regarding this Privacy Policy or wish to submit a data request, please reach out to us:</p>
<ul>
  <li><strong>Address:</strong> {$address}</li>
  <li><strong>Phone Support:</strong> {$phone}</li>
  <li><strong>Email Us:</strong> {$email}</li>
</ul>
HTML
        ),
        'terms-and-conditions' => array(
            'title'   => 'Terms & Conditions',
            'content' => <<<HTML
<h2>Terms &amp; Conditions</h2>
<p>By accessing <strong>ZORAFE</strong> or placing an order through our store, you agree to the terms and conditions outlined below.</p>

<h3>1. Product Descriptions &amp; Availability</h3>
<p>All product photographs, specifications, prices (in Bangladeshi Taka &mdash; BDT ৳), and available sizes are presented as accurately as possible. Live inventory is tracked per item and size; if an item sells out before checkout completion, our team will notify you immediately.</p>

<h3>2. Order Confirmation &amp; Cancellation</h3>
<p>An order is confirmed once verified by our system or customer support team. ZORAFE reserves the right to cancel orders containing unverifiable contact details or stock discrepancies, with any advance payment refunded in full.</p>

<h3>3. Pricing &amp; Promotions</h3>
<p>Product prices and promotional coupon codes are subject to change without prior notice and cannot be applied retroactively to previously confirmed orders.</p>

<h3>4. Intellectual Property</h3>
<p>All ZORAFE brand marks, logos, product photography, visual layouts, and written content on this website are the property of ZORAFE and may not be reproduced commercially without prior written consent.</p>

<h3>5. Governing Law &amp; Dispute Resolution</h3>
<p>These terms are governed by the laws of the People&rsquo;s Republic of Bangladesh. For any complaints, inquiries, or dispute resolution, please contact us:</p>
<ul>
  <li><strong>Address:</strong> {$address}</li>
  <li><strong>Phone Support:</strong> {$phone}</li>
  <li><strong>Email Us:</strong> {$email}</li>
</ul>
HTML
        ),
    );
}

/**
 * Unified, idempotent store pages & contact settings sync (replaces legacy duplicate init callbacks).
 */
function zorafe_sync_store_info_pages() {
    if ( wp_doing_ajax() || wp_doing_cron() ) {
        return;
    }

    $target_ver = '2.9.49';
    if ( $target_ver === get_option( 'zorafe_store_pages_ver' ) ) {
        return;
    }
    update_option( 'zorafe_store_pages_ver', $target_ver, true );
    update_option( 'zorafe_store_pages_seeded_v1', 1, true );

    // Normalize legacy placeholder contact mods if never customized by admin.
    $cur_email = trim( (string) get_theme_mod( 'zorafe_email', '' ) );
    if ( '' === $cur_email || 'support@zorafe.com.bd' === $cur_email ) {
        set_theme_mod( 'zorafe_email', 'zorafe82@gmail.com' );
    }
    $cur_phone = trim( (string) get_theme_mod( 'zorafe_phone', '' ) );
    if ( '' === $cur_phone || in_array( $cur_phone, array( '+880 1700-000000', '01815-608888' ), true ) ) {
        set_theme_mod( 'zorafe_phone', '+8801815608888' );
    }
    $cur_addr = trim( (string) get_theme_mod( 'zorafe_address', '' ) );
    if ( '' === $cur_addr || in_array( $cur_addr, array( 'Chattogram, Bangladesh', 'Chittagong, Bangladesh' ), true ) ) {
        set_theme_mod( 'zorafe_address', 'Khulshi Nasirabad Properties, Road No- 9, J Noor Tower, Chattogram' );
    }
    $cur_wa = preg_replace( '/[^0-9]/', '', (string) get_theme_mod( 'zorafe_whatsapp', '' ) );
    if ( '' === $cur_wa || '8801700000000' === $cur_wa ) {
        set_theme_mod( 'zorafe_whatsapp', '8801815608888' );
    }

    $pages   = zorafe_get_default_store_pages();
    $changed = false;

    foreach ( $pages as $slug => $data ) {
        $existing = get_page_by_path( $slug, OBJECT, 'page' );
        if ( $existing ) {
            wp_update_post( array(
                'ID'           => $existing->ID,
                'post_title'   => $data['title'],
                'post_content' => $data['content'],
                'post_status'  => 'publish',
            ) );
            $changed = true;
        } else {
            wp_insert_post( array(
                'post_title'   => $data['title'],
                'post_name'    => $slug,
                'post_content' => $data['content'],
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ) );
            $changed = true;
        }
    }

    $sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
    if ( $sample && 'trash' !== $sample->post_status ) {
        wp_trash_post( $sample->ID );
        $changed = true;
    }

    if ( $changed ) {
        flush_rewrite_rules( false );
    }
}
add_action( 'init', 'zorafe_sync_store_info_pages', 28 );
