<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$layout_id = isset($GLOBALS['matamko_active_layout_id']) ? (int) $GLOBALS['matamko_active_layout_id'] : 0;

get_header();
?>
<main id="primary" class="matamko-main matamko-layout-builder">
    <?php
    if ($layout_id > 0 && ! matamko_render_elementor_content($layout_id)) {
        ?>
        <div class="matamko-content">
            <p><?php esc_html_e('The active layout requires Elementor to render.', 'matamko'); ?></p>
        </div>
        <?php
    }
?>
</main>
<?php
get_footer();
