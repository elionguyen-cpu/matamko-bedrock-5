<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="primary" class="matamko-main">
    <div class="matamko-content">
        <?php if (have_posts()) : ?>
            <?php while (have_posts()) : ?>
                <?php the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class('matamko-entry'); ?>>
                    <h1 class="matamko-entry-title">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </h1>
                    <div class="matamko-entry-content">
                        <?php the_excerpt(); ?>
                    </div>
                </article>
            <?php endwhile; ?>

            <?php the_posts_pagination(); ?>
        <?php else : ?>
            <article class="matamko-entry">
                <h1 class="matamko-entry-title"><?php esc_html_e('Nothing found', 'matamko'); ?></h1>
                <p><?php esc_html_e('No content is available yet.', 'matamko'); ?></p>
            </article>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
