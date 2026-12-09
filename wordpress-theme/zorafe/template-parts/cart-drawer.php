<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="zorafe-cart-drawer" aria-hidden="true" class="pointer-events-none invisible fixed inset-0 z-50 flex justify-end transition-visibility duration-500">
    <div id="zorafe-cart-backdrop" class="fixed inset-0 bg-black/60 opacity-0 backdrop-blur-[1px] transition-opacity duration-500 ease-out"></div>
    <div id="zorafe-cart-panel" class="relative z-10 flex h-full w-full max-w-[380px] translate-x-full transform flex-col bg-white text-black shadow-2xl transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]">
        <?php get_template_part( 'template-parts/cart-drawer-inner' ); ?>
    </div>
</div>

