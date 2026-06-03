<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

function matamko_register_layout_builder(): void
{
    register_post_type('theme_layout', matamko_builder_post_type_args('Layout', 'Layouts'));
}
add_action('init', 'matamko_register_layout_builder');

function matamko_layout_meta_boxes(): void
{
    add_meta_box(
        'matamko_layout_rules',
        esc_html__('Layout Rules', 'matamko'),
        'matamko_render_layout_meta_box',
        'theme_layout',
        'normal',
        'high',
    );
}
add_action('add_meta_boxes_theme_layout', 'matamko_layout_meta_boxes');

function matamko_layout_location_types(): array
{
    return [
        'home' => esc_html__('Front Page', 'matamko'),
        'blog' => esc_html__('Blog', 'matamko'),
        'single_post' => esc_html__('Single Post', 'matamko'),
        'single_cpt' => esc_html__('Single Custom Post Type', 'matamko'),
        'category' => esc_html__('Category', 'matamko'),
        'taxonomy' => esc_html__('Taxonomy Term', 'matamko'),
        'archive' => esc_html__('Archive', 'matamko'),
        'search' => esc_html__('Search', 'matamko'),
        '404' => esc_html__('404', 'matamko'),
        'woocommerce_shop' => esc_html__('WooCommerce Shop', 'matamko'),
        'woocommerce_product' => esc_html__('WooCommerce Product', 'matamko'),
        'woocommerce_product_category' => esc_html__('WooCommerce Product Category', 'matamko'),
        'woocommerce_product_tag' => esc_html__('WooCommerce Product Tag', 'matamko'),
        'woocommerce_cart' => esc_html__('WooCommerce Cart', 'matamko'),
        'woocommerce_checkout' => esc_html__('WooCommerce Checkout', 'matamko'),
        'woocommerce_account' => esc_html__('WooCommerce Account', 'matamko'),
        'woocommerce_thankyou' => esc_html__('WooCommerce Thank You', 'matamko'),
    ];
}

function matamko_render_layout_meta_box(WP_Post $post): void
{
    wp_nonce_field('matamko_save_layout_meta', 'matamko_layout_nonce');

    $location_type = (string) get_post_meta($post->ID, '_matamko_location_type', true);
    $target_type = (string) get_post_meta($post->ID, '_matamko_target_type', true);
    $object_ids = (array) get_post_meta($post->ID, '_matamko_object_ids', true);
    $priority = (int) get_post_meta($post->ID, '_matamko_priority', true);
    $is_active = get_post_meta($post->ID, '_matamko_is_active', true) === '1';
    ?>
    <p>
        <label for="matamko_location_type"><strong><?php esc_html_e('Location type', 'matamko'); ?></strong></label>
        <select id="matamko_location_type" name="matamko_location_type" class="widefat">
            <?php foreach (matamko_layout_location_types() as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($location_type, $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="matamko_target_type"><strong><?php esc_html_e('Target type', 'matamko'); ?></strong></label>
        <input id="matamko_target_type" class="widefat" type="text" name="matamko_target_type" value="<?php echo esc_attr($target_type); ?>" placeholder="<?php esc_attr_e('post, page, product, category, taxonomy slug', 'matamko'); ?>">
    </p>
    <p>
        <label for="matamko_object_ids"><strong><?php esc_html_e('Object IDs', 'matamko'); ?></strong></label>
        <input id="matamko_object_ids" class="widefat" type="text" name="matamko_object_ids" value="<?php echo esc_attr(implode(',', array_map('absint', $object_ids))); ?>" placeholder="<?php esc_attr_e('Comma-separated IDs. Leave empty for wildcard.', 'matamko'); ?>">
    </p>
    <p>
        <label for="matamko_priority"><strong><?php esc_html_e('Priority', 'matamko'); ?></strong></label>
        <input id="matamko_priority" type="number" name="matamko_priority" value="<?php echo esc_attr((string) $priority); ?>" step="1">
    </p>
    <p>
        <label>
            <input type="checkbox" name="matamko_is_active" value="1" <?php checked($is_active); ?>>
            <?php esc_html_e('Set as active layout', 'matamko'); ?>
        </label>
    </p>
    <?php if ($is_active) : ?>
        <p><strong><?php esc_html_e('This layout is active for its target.', 'matamko'); ?></strong></p>
    <?php endif; ?>
    <?php
}

function matamko_save_layout_meta(int $post_id): void
{
    if (! matamko_can_save_builder_meta($post_id, 'matamko_layout_nonce', 'matamko_save_layout_meta')) {
        return;
    }

    $location_type = isset($_POST['matamko_location_type']) ? sanitize_key(wp_unslash($_POST['matamko_location_type'])) : '';
    $target_type = isset($_POST['matamko_target_type']) ? sanitize_key(wp_unslash($_POST['matamko_target_type'])) : '';
    $object_ids = isset($_POST['matamko_object_ids'])
        ? matamko_sanitize_id_list((string) wp_unslash($_POST['matamko_object_ids']))
        : [];
    $priority = isset($_POST['matamko_priority']) ? (int) wp_unslash($_POST['matamko_priority']) : 0;
    $is_active = isset($_POST['matamko_is_active']) ? '1' : '0';

    if (! array_key_exists($location_type, matamko_layout_location_types())) {
        $location_type = 'home';
    }

    update_post_meta($post_id, '_matamko_location_type', $location_type);
    update_post_meta($post_id, '_matamko_target_type', $target_type);
    update_post_meta($post_id, '_matamko_object_ids', $object_ids);
    update_post_meta($post_id, '_matamko_priority', $priority);
    update_post_meta($post_id, '_matamko_is_active', $is_active);

    if ($is_active === '1') {
        matamko_deactivate_conflicting_layouts($post_id, $location_type, $object_ids);
    }
}
add_action('save_post_theme_layout', 'matamko_save_layout_meta');

function matamko_sanitize_id_list(string $value): array
{
    $ids = array_filter(array_map('absint', explode(',', $value)));
    $ids = array_values(array_unique($ids));
    sort($ids);

    return $ids;
}

function matamko_deactivate_conflicting_layouts(int $active_post_id, string $location_type, array $object_ids): void
{
    $layouts = get_posts(
        [
            'post_type' => 'theme_layout',
            'post_status' => 'any',
            'posts_per_page' => -1,
            'post__not_in' => [$active_post_id],
            'meta_query' => [
                [
                    'key' => '_matamko_is_active',
                    'value' => '1',
                ],
                [
                    'key' => '_matamko_location_type',
                    'value' => $location_type,
                ],
            ],
        ],
    );

    $target = matamko_normalize_object_ids($object_ids);

    foreach ($layouts as $layout) {
        $current = matamko_normalize_object_ids((array) get_post_meta($layout->ID, '_matamko_object_ids', true));

        if ($current === $target) {
            update_post_meta($layout->ID, '_matamko_is_active', '0');
        }
    }
}

function matamko_normalize_object_ids(array $object_ids): string
{
    $ids = array_values(array_unique(array_filter(array_map('absint', $object_ids))));
    sort($ids);

    return implode(',', $ids);
}

function matamko_get_current_location(): array
{
    if (class_exists('WooCommerce')) {
        if (function_exists('is_order_received_page') && is_order_received_page()) {
            return ['location_type' => 'woocommerce_thankyou', 'object_id' => get_queried_object_id()];
        }

        if (function_exists('is_shop') && is_shop()) {
            return ['location_type' => 'woocommerce_shop', 'object_id' => (int) wc_get_page_id('shop')];
        }

        if (function_exists('is_product') && is_product()) {
            return ['location_type' => 'woocommerce_product', 'object_id' => get_queried_object_id()];
        }

        if (function_exists('is_product_category') && is_product_category()) {
            return ['location_type' => 'woocommerce_product_category', 'object_id' => get_queried_object_id()];
        }

        if (function_exists('is_product_tag') && is_product_tag()) {
            return ['location_type' => 'woocommerce_product_tag', 'object_id' => get_queried_object_id()];
        }

        if (function_exists('is_cart') && is_cart()) {
            return ['location_type' => 'woocommerce_cart', 'object_id' => (int) wc_get_page_id('cart')];
        }

        if (function_exists('is_checkout') && is_checkout()) {
            return ['location_type' => 'woocommerce_checkout', 'object_id' => (int) wc_get_page_id('checkout')];
        }

        if (function_exists('is_account_page') && is_account_page()) {
            return ['location_type' => 'woocommerce_account', 'object_id' => (int) wc_get_page_id('myaccount')];
        }
    }

    if (is_front_page()) {
        return ['location_type' => 'home', 'object_id' => get_queried_object_id()];
    }

    if (is_home()) {
        return ['location_type' => 'blog', 'object_id' => get_queried_object_id()];
    }

    if (is_singular('post')) {
        return ['location_type' => 'single_post', 'object_id' => get_queried_object_id()];
    }

    if (is_singular()) {
        return ['location_type' => 'single_cpt', 'object_id' => get_queried_object_id()];
    }

    if (is_category()) {
        return ['location_type' => 'category', 'object_id' => get_queried_object_id()];
    }

    if (is_tax()) {
        return ['location_type' => 'taxonomy', 'object_id' => get_queried_object_id()];
    }

    if (is_search()) {
        return ['location_type' => 'search', 'object_id' => 0];
    }

    if (is_404()) {
        return ['location_type' => '404', 'object_id' => 0];
    }

    if (is_archive()) {
        return ['location_type' => 'archive', 'object_id' => get_queried_object_id()];
    }

    return ['location_type' => 'archive', 'object_id' => 0];
}

function matamko_get_matching_layout_id(): int
{
    $location = matamko_get_current_location();
    $layouts = get_posts(
        [
            'post_type' => 'theme_layout',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => '_matamko_is_active',
                    'value' => '1',
                ],
                [
                    'key' => '_matamko_location_type',
                    'value' => $location['location_type'],
                ],
            ],
            'orderby' => 'date',
            'order' => 'DESC',
        ],
    );

    $matches = [];

    foreach ($layouts as $layout) {
        $object_ids = array_map('absint', (array) get_post_meta($layout->ID, '_matamko_object_ids', true));
        $is_exact = (int) $location['object_id'] > 0 && in_array((int) $location['object_id'], $object_ids, true);
        $is_wildcard = $object_ids === [] || $object_ids === [0];

        if (! $is_exact && ! $is_wildcard) {
            continue;
        }

        $matches[] = [
            'id' => $layout->ID,
            'exact' => $is_exact ? 1 : 0,
            'priority' => (int) get_post_meta($layout->ID, '_matamko_priority', true),
            'date' => strtotime((string) $layout->post_date_gmt) ?: 0,
        ];
    }

    usort(
        $matches,
        static function (array $a, array $b): int {
            return [$b['exact'], $b['priority'], $b['date']] <=> [$a['exact'], $a['priority'], $a['date']];
        },
    );

    return isset($matches[0]['id']) ? (int) $matches[0]['id'] : 0;
}

function matamko_layout_override(string $template): string
{
    if (is_admin() || is_singular(MATAMKO_BUILDER_POST_TYPES)) {
        return $template;
    }

    $layout_id = matamko_get_matching_layout_id();

    if ($layout_id <= 0) {
        return $template;
    }

    $layout_template = get_template_directory() . '/template-parts/layout-builder.php';

    if (! file_exists($layout_template)) {
        return $template;
    }

    $GLOBALS['matamko_active_layout_id'] = $layout_id;

    return $layout_template;
}
add_filter('template_include', 'matamko_layout_override', 999);
