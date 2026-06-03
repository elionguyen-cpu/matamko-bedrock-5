<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="primary" class="matamko-main">
    <div class="matamko-content">
        <?php while (have_posts()) : ?>
            <?php the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('matamko-entry'); ?>>
                <h1 class="matamko-entry-title"><?php the_title(); ?></h1>
                <div class="matamko-entry-content">
                    <?php the_content(); ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</main>
<?php
get_footer();
