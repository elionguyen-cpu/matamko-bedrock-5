<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

function matamko_register_footer_builder(): void
{
    register_post_type('theme_footer', matamko_builder_post_type_args('Footer', 'Footers'));
}
add_action('init', 'matamko_register_footer_builder');

function matamko_footer_meta_boxes(): void
{
    add_meta_box(
        'matamko_footer_status',
        esc_html__('Footer Status', 'matamko'),
        'matamko_render_footer_meta_box',
        'theme_footer',
        'side',
        'high',
    );
}
add_action('add_meta_boxes_theme_footer', 'matamko_footer_meta_boxes');

function matamko_render_footer_meta_box(WP_Post $post): void
{
    wp_nonce_field('matamko_save_footer_meta', 'matamko_footer_nonce');
    $is_active = get_post_meta($post->ID, '_matamko_is_active', true) === '1';
    ?>
    <p>
        <label>
            <input type="checkbox" name="matamko_is_active" value="1" <?php checked($is_active); ?>>
            <?php esc_html_e('Set as active footer', 'matamko'); ?>
        </label>
    </p>
    <?php if ($is_active) : ?>
        <p><strong><?php esc_html_e('This footer is active.', 'matamko'); ?></strong></p>
    <?php endif; ?>
    <?php
}

function matamko_save_footer_meta(int $post_id): void
{
    if (! matamko_can_save_builder_meta($post_id, 'matamko_footer_nonce', 'matamko_save_footer_meta')) {
        return;
    }

    $is_active = isset($_POST['matamko_is_active']) ? '1' : '0';
    update_post_meta($post_id, '_matamko_is_active', $is_active);

    if ($is_active === '1') {
        matamko_deactivate_other_builder_posts('theme_footer', $post_id);
    }
}
add_action('save_post_theme_footer', 'matamko_save_footer_meta');

function matamko_render_footer(): void
{
    if (matamko_is_elementor_editing_builder_post('theme_footer')) {
        return;
    }

    $footer = matamko_get_active_builder_post('theme_footer');

    if ($footer instanceof WP_Post && matamko_render_elementor_content($footer->ID)) {
        return;
    }

    matamko_render_default_footer();
}

function matamko_render_default_footer(): void
{
    $copyright = sprintf(esc_html__('Copyright %s Matamko. All rights reserved.', 'matamko'), date_i18n('Y'));
    ?>
    <footer class="matamko-site-footer">
        <div class="matamko-wrap matamko-footer-inner">
            <div><?php echo esc_html($copyright); ?></div>
            <?php
            wp_nav_menu(
                [
                    'theme_location' => 'footer',
                    'container' => 'nav',
                    'container_aria_label' => esc_attr__('Footer navigation', 'matamko'),
                    'menu_class' => 'matamko-nav',
                    'fallback_cb' => false,
                ],
            );
    ?>
        </div>
    </footer>
    <?php
}
