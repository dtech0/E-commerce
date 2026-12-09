<?php
get_header();
?>
<div class="bg-white text-black min-h-[70vh]">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <?php if ( have_posts() ) : ?>
            <div class="space-y-8">
                <?php while ( have_posts() ) : the_post(); ?>
                    <article class="border-b border-neutral-200 pb-6">
                        <h2 class="font-display text-2xl font-semibold">
                            <a href="<?php the_permalink(); ?>" class="hover:underline"><?php the_title(); ?></a>
                        </h2>
                        <div class="mt-3 text-sm text-neutral-600">
                            <?php the_excerpt(); ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <p class="text-sm text-neutral-500">No content found.</p>
        <?php endif; ?>
    </div>
</div>
<?php
get_footer();

