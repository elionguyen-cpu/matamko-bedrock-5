<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

function matamko_register_header_builder(): void
{
    register_post_type('theme_header', matamko_builder_post_type_args('Header', 'Headers'));
}
add_action('init', 'matamko_register_header_builder');

function matamko_header_meta_boxes(): void
{
    add_meta_box(
        'matamko_header_status',
        esc_html__('Header Status', 'matamko'),
        'matamko_render_header_meta_box',
        'theme_header',
        'side',
        'high',
    );
}
add_action('add_meta_boxes_theme_header', 'matamko_header_meta_boxes');

function matamko_render_header_meta_box(WP_Post $post): void
{
    wp_nonce_field('matamko_save_header_meta', 'matamko_header_nonce');
    $is_active = get_post_meta($post->ID, '_matamko_is_active', true) === '1';
    ?>
    <p>
        <label>
            <input type="checkbox" name="matamko_is_active" value="1" <?php checked($is_active); ?>>
            <?php esc_html_e('Set as active header', 'matamko'); ?>
        </label>
    </p>
    <?php if ($is_active) : ?>
        <p><strong><?php esc_html_e('This header is active.', 'matamko'); ?></strong></p>
    <?php endif; ?>
    <?php
}

function matamko_save_header_meta(int $post_id): void
{
    if (! matamko_can_save_builder_meta($post_id, 'matamko_header_nonce', 'matamko_save_header_meta')) {
        return;
    }

    $is_active = isset($_POST['matamko_is_active']) ? '1' : '0';
    update_post_meta($post_id, '_matamko_is_active', $is_active);

    if ($is_active === '1') {
        matamko_deactivate_other_builder_posts('theme_header', $post_id);
    }
}
add_action('save_post_theme_header', 'matamko_save_header_meta');

function matamko_render_header(): void
{
    if (matamko_is_elementor_editing_builder_post('theme_header')) {
        return;
    }

    $header = matamko_get_active_builder_post('theme_header');

    if ($header instanceof WP_Post && matamko_render_elementor_content($header->ID)) {
        return;
    }

    matamko_render_default_header();
}

function matamko_render_default_header(): void
{
    $brand = get_bloginfo('name');
    ?>
    <header class="matamko-site-header">
        <div class="matamko-wrap matamko-header-inner">
            <a class="matamko-brand" href="<?php echo esc_url(home_url('/')); ?>">
                <?php echo esc_html($brand); ?>
            </a>
            <nav aria-label="<?php esc_attr_e('Primary navigation', 'matamko'); ?>">
                <?php
                wp_nav_menu(
                    [
                        'theme_location' => 'primary',
                        'container' => false,
                        'menu_class' => 'matamko-nav',
                        'fallback_cb' => false,
                    ],
                );
    ?>
            </nav>
        </div>
    </header>
    <?php
}
