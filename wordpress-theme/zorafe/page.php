<?php
get_header();

$is_wc_app_page   = function_exists( 'is_account_page' ) && ( is_account_page() || is_cart() || is_checkout() );
$is_my_account     = function_exists( 'is_account_page' ) && is_account_page();
$is_checkout_form  = function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url();
$wrap_class        = $is_checkout_form
    ? 'mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8'
    : 'mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8';
$content_class     = $is_wc_app_page
    ? 'zorafe-wc-app-content max-w-none'
    : 'zorafe-page-content max-w-none text-sm leading-relaxed text-neutral-700';
?>
<div class="bg-white text-black min-h-[70vh]">
    <div class="<?php echo esc_attr( $wrap_class ); ?>">
        <?php while ( have_posts() ) : the_post(); ?>
            <?php if ( ! $is_my_account && ! $is_checkout_form ) : ?>
                <div class="border-b border-neutral-200 pb-5 mb-8">
                    <h1 class="font-display text-3xl font-semibold sm:text-4xl"><?php the_title(); ?></h1>
                </div>
            <?php endif; ?>
            <div class="<?php echo esc_attr( $content_class ); ?>">
                <?php the_content(); ?>
            </div>
        <?php endwhile; ?>
    </div>
</div>
<?php
get_footer();

