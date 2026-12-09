<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$wa_saved  = trim( (string) get_theme_mod( 'zorafe_whatsapp', '' ) );
$whatsapp  = ( $wa_saved && '8801700000000' !== preg_replace( '/\D+/', '', $wa_saved ) ) ? $wa_saved : '01815-608888';
$wa_digits = preg_replace( '/\D+/', '', $whatsapp );
if ( 0 === strpos( $wa_digits, '01' ) ) {
    $wa_digits = '88' . $wa_digits;
}

$fb_saved = trim( (string) get_theme_mod( 'zorafe_facebook', '' ) );
$fb_page  = ( $fb_saved && 'https://facebook.com' !== untrailingslashit( $fb_saved ) ) ? $fb_saved : 'https://www.facebook.com/share/1ChAqbBqsR/';
$ms_saved = trim( (string) get_theme_mod( 'zorafe_messenger', '' ) );
$fb_chat  = ( $ms_saved && 'https://m.me/zorafebd' !== untrailingslashit( $ms_saved ) ) ? $ms_saved : $fb_page;
?>
<div class="zorafe-fab-wrap">
    <div id="zorafe-chat-popover" class="zorafe-fab-card hidden" aria-label="Direct chat links">
        <p class="zorafe-fab-title">Need Help?</p>
        <div class="zorafe-fab-icons-row">
            <a href="https://wa.me/<?php echo esc_attr( $wa_digits ); ?>" target="_blank" rel="noreferrer" aria-label="WhatsApp" class="zorafe-fab-icon is-whatsapp">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.7.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.4-2.3-1.4-.8-.7-1.4-1.6-1.6-1.9-.2-.3 0-.4.1-.6.1-.1.3-.3.4-.5.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12.05 2a9.9 9.9 0 0 0-8.44 15.07L2.2 22l5.06-1.33A9.9 9.9 0 1 0 12.05 2zm0 18.14a8.2 8.2 0 0 1-4.18-1.15l-.3-.18-3.11.82.83-3.03-.2-.31a8.23 8.23 0 1 1 6.96 3.85z" fill="#FFFFFF" />
                </svg>
            </a>

            <a href="<?php echo esc_url( $fb_chat ); ?>" target="_blank" rel="noreferrer" aria-label="Facebook" class="zorafe-fab-icon is-facebook">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M15.12 13.4l.45-2.9h-2.78V8.62c0-.8.39-1.57 1.64-1.57h1.27V4.58S14.55 4.38 13.45 4.38c-2.3 0-3.8 1.39-3.8 3.91v2.21H7.1v2.9h2.55v7.02a10.2 10.2 0 0 0 3.14 0V13.4h2.33z" fill="#FFFFFF" />
                </svg>
            </a>
        </div>
    </div>

    <button type="button" id="zorafe-chat-toggle" aria-label="Chat with us" aria-expanded="false" class="zorafe-fab-trigger">
        <svg class="zorafe-fab-ico-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
        </svg>
        <svg class="zorafe-fab-ico-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
        </svg>
    </button>
</div>

