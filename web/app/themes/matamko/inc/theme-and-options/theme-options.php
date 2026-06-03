<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

const MATAMKO_BUILDER_POST_TYPES = ['theme_header', 'theme_footer', 'theme_layout'];

function matamko_setup(): void
{
    load_theme_textdomain('matamko', get_template_directory() . '/languages');

    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support(
        'html5',
        ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'],
    );

    register_nav_menus(
        [
            'primary' => esc_html__('Primary Menu', 'matamko'),
            'footer' => esc_html__('Footer Menu', 'matamko'),
        ],
    );
}
add_action('after_setup_theme', 'matamko_setup');

function matamko_enqueue_assets(): void
{
    $css_path = get_template_directory() . '/assets/css/main.css';
    $js_path = get_template_directory() . '/assets/js/main.js';

    wp_enqueue_style(
        'matamko-main',
        get_template_directory_uri() . '/assets/css/main.css',
        [],
        file_exists($css_path) ? (string) filemtime($css_path) : wp_get_theme()->get('Version'),
    );

    wp_enqueue_script(
        'matamko-main',
        get_template_directory_uri() . '/assets/js/main.js',
        [],
        file_exists($js_path) ? (string) filemtime($js_path) : wp_get_theme()->get('Version'),
        true,
    );
}
add_action('wp_enqueue_scripts', 'matamko_enqueue_assets');

function matamko_admin_menu(): void
{
    add_menu_page(
        esc_html__('Theme Builder', 'matamko'),
        esc_html__('Theme Builder', 'matamko'),
        'edit_theme_options',
        'matamko-theme-builder',
        'matamko_render_theme_builder_page',
        'dashicons-layout',
        58,
    );

    add_theme_page(
        esc_html__('MATAMKO Settings', 'matamko'),
        esc_html__('Matamko Settings', 'matamko'),
        'manage_options',
        'matamko-settings',
        'matamko_render_settings_page',
    );
}
add_action('admin_menu', 'matamko_admin_menu');

function matamko_render_theme_builder_page(): void
{
    if (! current_user_can('edit_theme_options')) {
        wp_die(esc_html__('You do not have permission to access this page.', 'matamko'));
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Theme Builder', 'matamko'); ?></h1>
        <p><?php esc_html_e('Manage structural Elementor templates for this theme.', 'matamko'); ?></p>
        <p>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('edit.php?post_type=theme_header')); ?>"><?php esc_html_e('Headers', 'matamko'); ?></a>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('edit.php?post_type=theme_footer')); ?>"><?php esc_html_e('Footers', 'matamko'); ?></a>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('edit.php?post_type=theme_layout')); ?>"><?php esc_html_e('Layouts', 'matamko'); ?></a>
        </p>
    </div>
    <?php
}

function matamko_render_settings_page(): void
{
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to access this page.', 'matamko'));
    }

    $theme = wp_get_theme();
    $wp_default_theme = defined('WP_DEFAULT_THEME') ? (string) WP_DEFAULT_THEME : esc_html__('Not defined', 'matamko');
    $elementor_status = did_action('elementor/loaded') ? esc_html__('Loaded', 'matamko') : esc_html__('Not loaded', 'matamko');
    $elementor_support = matamko_get_elementor_builder_cpt_support_status();
    $header = matamko_get_active_builder_post('theme_header');
    $footer = matamko_get_active_builder_post('theme_footer');
    $layout_count = count(matamko_get_active_layout_ids());
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('MATAMKO Settings', 'matamko'); ?></h1>
        <p><?php esc_html_e('Theme integration status for Bedrock, Elementor, Yoast SEO, and MATAMKO Builder content.', 'matamko'); ?></p>

        <table class="widefat striped">
            <tbody>
                <?php
                matamko_render_status_row(
                    esc_html__('Theme', 'matamko'),
                    sprintf(
                        '%s %s',
                        esc_html(strtoupper($theme->get('Name'))),
                        esc_html($theme->get('Version')),
                    ),
                );
    matamko_render_status_row(esc_html__('Active stylesheet', 'matamko'), esc_html(get_stylesheet()));
    matamko_render_status_row(esc_html__('WP_DEFAULT_THEME', 'matamko'), esc_html($wp_default_theme));
    matamko_render_status_row(esc_html__('Elementor', 'matamko'), esc_html($elementor_status));
    matamko_render_status_row(esc_html__('Elementor builder CPT support', 'matamko'), esc_html($elementor_support));
    matamko_render_status_row(
        esc_html__('Yoast SEO builder exclusion', 'matamko'),
        esc_html__('Headers, footers, and layouts are excluded from Yoast sitemap/access lists and marked noindex on direct singular requests.', 'matamko'),
    );
    matamko_render_status_row(esc_html__('Active header', 'matamko'), matamko_format_builder_post_link($header));
    matamko_render_status_row(esc_html__('Active footer', 'matamko'), matamko_format_builder_post_link($footer));
    matamko_render_status_row(esc_html__('Active layouts', 'matamko'), esc_html((string) $layout_count));
    ?>
            </tbody>
        </table>
    </div>
    <?php
}

function matamko_render_status_row(string $label, string $value): void
{
    ?>
    <tr>
        <th scope="row"><?php echo esc_html($label); ?></th>
        <td><?php echo wp_kses_post($value); ?></td>
    </tr>
    <?php
}

function matamko_get_elementor_builder_cpt_support_status(): string
{
    $supported = get_option('elementor_cpt_support', []);
    $supported = is_array($supported) ? array_map('sanitize_key', $supported) : [];
    $builder_support = array_values(array_intersect(MATAMKO_BUILDER_POST_TYPES, $supported));

    return $builder_support === [] ? esc_html__('None', 'matamko') : implode(', ', $builder_support);
}

function matamko_format_builder_post_link(?WP_Post $post): string
{
    if (! $post instanceof WP_Post) {
        return esc_html__('None', 'matamko');
    }

    if (! current_user_can('edit_post', $post->ID)) {
        return esc_html(get_the_title($post));
    }

    return sprintf(
        '<a href="%1$s">%2$s</a>',
        esc_url(get_edit_post_link($post->ID, '')),
        esc_html(get_the_title($post)),
    );
}

function matamko_get_active_builder_post(string $post_type): ?WP_Post
{
    $posts = get_posts(
        [
            'post_type' => $post_type,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => 'date',
            'order' => 'DESC',
            'meta_key' => '_matamko_is_active',
            'meta_value' => '1',
        ],
    );

    return $posts[0] ?? null;
}

function matamko_get_active_layout_ids(): array
{
    return get_posts(
        [
            'fields' => 'ids',
            'post_type' => 'theme_layout',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_key' => '_matamko_is_active',
            'meta_value' => '1',
        ],
    );
}

function matamko_render_elementor_content(int $post_id): bool
{
    if ($post_id <= 0 || ! did_action('elementor/loaded') || ! class_exists('\Elementor\Plugin')) {
        return false;
    }

    echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

    return true;
}

function matamko_is_elementor_editing_builder_post(string $post_type): bool
{
    if (! is_admin() && ! isset($_GET['elementor-preview'])) {
        return false;
    }

    $post_id = 0;

    if (isset($_GET['post'])) {
        $post_id = absint(wp_unslash($_GET['post']));
    } elseif (isset($_GET['elementor-preview'])) {
        $post_id = absint(wp_unslash($_GET['elementor-preview']));
    } elseif (isset($_REQUEST['editor_post_id'])) {
        $post_id = absint(wp_unslash($_REQUEST['editor_post_id']));
    }

    return $post_id > 0 && get_post_type($post_id) === $post_type;
}

function matamko_activate_elementor_builder_post_types(): void
{
    $supported = get_option('elementor_cpt_support', ['post', 'page']);
    $supported = is_array($supported) ? $supported : ['post', 'page'];
    $supported = array_values(array_unique(array_merge($supported, MATAMKO_BUILDER_POST_TYPES)));

    update_option('elementor_cpt_support', $supported);
}
add_action('after_switch_theme', 'matamko_activate_elementor_builder_post_types');
add_action('admin_init', 'matamko_activate_elementor_builder_post_types');

function matamko_maybe_activate_default_theme(): void
{
    if (! defined('WP_DEFAULT_THEME') || WP_DEFAULT_THEME !== 'matamko' || get_stylesheet() === 'matamko') {
        return;
    }

    if (wp_get_theme('matamko')->exists()) {
        switch_theme('matamko');
    }
}
add_action('init', 'matamko_maybe_activate_default_theme');

function matamko_disable_yoast_for_builder_posts(): void
{
    foreach (MATAMKO_BUILDER_POST_TYPES as $post_type) {
        remove_meta_box('wpseo_meta', $post_type, 'normal');
        remove_meta_box('wpseo_meta', $post_type, 'advanced');
    }
}
add_action('add_meta_boxes', 'matamko_disable_yoast_for_builder_posts', 99);

function matamko_yoast_exclude_builder_post_types($value, $post_type)
{
    if (is_string($post_type) && in_array($post_type, MATAMKO_BUILDER_POST_TYPES, true)) {
        return false;
    }

    return $value;
}
add_filter('wpseo_sitemap_exclude_post_type', 'matamko_yoast_exclude_builder_post_types', 10, 2);

function matamko_yoast_schema_graph_pieces(array $pieces, $context): array
{
    if (is_singular(MATAMKO_BUILDER_POST_TYPES)) {
        return [];
    }

    return $pieces;
}
add_filter('wpseo_schema_graph_pieces', 'matamko_yoast_schema_graph_pieces', 10, 2);

function matamko_yoast_should_index_builder_posts($indexable, $post_id): bool
{
    $post_id = is_numeric($post_id) ? (int) $post_id : 0;

    return $post_id > 0 && in_array(get_post_type($post_id), MATAMKO_BUILDER_POST_TYPES, true) ? false : (bool) $indexable;
}
add_filter('wpseo_should_index_post', 'matamko_yoast_should_index_builder_posts', 10, 2);

function matamko_remove_yoast_builder_columns(array $columns): array
{
    foreach (array_keys($columns) as $key) {
        if (str_starts_with((string) $key, 'wpseo-')) {
            unset($columns[$key]);
        }
    }

    return $columns;
}

foreach (MATAMKO_BUILDER_POST_TYPES as $matamko_builder_post_type) {
    add_filter("manage_{$matamko_builder_post_type}_posts_columns", 'matamko_remove_yoast_builder_columns', 99);
}
unset($matamko_builder_post_type);

function matamko_builder_post_type_args(string $singular, string $plural): array
{
    return [
        'labels' => [
            'name' => $plural,
            'singular_name' => $singular,
            'add_new_item' => sprintf(esc_html__('Add New %s', 'matamko'), $singular),
            'edit_item' => sprintf(esc_html__('Edit %s', 'matamko'), $singular),
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'matamko-theme-builder',
        'show_in_admin_bar' => true,
        'exclude_from_search' => true,
        'publicly_queryable' => true,
        'query_var' => false,
        'rewrite' => false,
        'has_archive' => false,
        'supports' => ['title'],
        'capability_type' => 'post',
    ];
}

function matamko_can_save_builder_meta(int $post_id, string $nonce_name, string $nonce_action): bool
{
    if (
        ! isset($_POST[$nonce_name])
        || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_name])), $nonce_action)
    ) {
        return false;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return false;
    }

    return current_user_can('edit_post', $post_id);
}

function matamko_deactivate_other_builder_posts(string $post_type, int $active_post_id): void
{
    $posts = get_posts(
        [
            'fields' => 'ids',
            'post_type' => $post_type,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'post__not_in' => [$active_post_id],
            'meta_key' => '_matamko_is_active',
            'meta_value' => '1',
        ],
    );

    foreach ($posts as $post_id) {
        update_post_meta((int) $post_id, '_matamko_is_active', '0');
    }
}
