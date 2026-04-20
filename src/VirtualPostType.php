<?php

declare(strict_types=1);

namespace VirtualPostType;

/**
 * Core class for registering and managing a virtual post type.
 *
 * Example usage:
 * ```php
 * $vpt = new VirtualPostType('ad', [
 *     'rewrite' => '^(acheter|louer)/[^/]+/[^/]+/(\d+)/?$',
 *     'match_group' => 2,
 *     'single_callback' => function(string $id) { return $api->getAd($id); },
 *     'title_callback' => fn($data) => $data->getTitle(),
 *     'content_callback' => fn($data) => $data->getContent(),
 *     'excerpt_callback' => fn($data) => $data->getExcerpt(),
 * ]);
 * $vpt->register();
 * ```
 */
final class VirtualPostType
{
    private string $type;

    /**
     * @var array<string, mixed>
     */
    private array $args;

    private string $query_var;
    private bool $registered = false;

    /**
     * @param array<string, mixed> $args
     */
    public function __construct(string $type, array $args = [])
    {
        $this->type = sanitize_key($type);
        $this->query_var = 'virtual_' . $this->type;

        $this->args = array_merge([
            'label' => ucfirst($type),
            'description' => '',
            'public' => true,
            'publicly_queryable' => true,
            'has_archive' => false,
            'show_in_rest' => true,
            'rewrite' => ['slug' => $type, 'with_front' => false],
            'rewrite_rule' => null,
            'match_group' => 1,
            'single_callback' => null,
            'archive_callback' => null,
            'title_callback' => null,
            'content_callback' => null,
            'excerpt_callback' => null,
            'query_var' => null,
            'cpt_args' => [],
        ], $args);
    }

    /**
     * @return array<string, mixed>
     */
    public function get_args(): array
    {
        return $this->args;
    }

    /**
     * Register this virtual post type with WordPress.
     */
    public function register(): bool
    {
        if ($this->registered) {
            return false;
        }

        if ($this->args['query_var'] === null) {
            $this->args['query_var'] = $this->query_var;
        }

        $this->register_cpt();
        $this->register_rewrite_rules();
        $this->register_query_var();
        $this->hook_query_cycle();

        $this->registered = true;

        return true;
    }

    /**
     * Create a WP_Post from raw data.
     */
    public function create_post(
        string $external_id,
        string $title,
        string $content = '',
        string $excerpt = '',
        mixed $data = []
    ): \WP_Post {
        $props = $this->build_wp_post_props($external_id, $title, $content, $excerpt, $data);

        return new \WP_Post((object) $props);
    }

    private function register_cpt(): void
    {
        $default_cpt_args = [
            'label' => $this->args['label'],
            'description' => $this->args['description'],
            'public' => $this->args['public'],
            'publicly_queryable' => $this->args['publicly_queryable'],
            'has_archive' => $this->args['has_archive'],
            'show_in_rest' => $this->args['show_in_rest'],
            'rewrite' => $this->args['rewrite'],
            'query_var' => $this->args['query_var'] ?? false,
            'supports' => [],
            'show_ui' => false,
            'show_in_menu' => false,
            'menu_icon' => 'dashicons-admin-generic',
            'capability_type' => 'post',
            'map_meta_cap' => true,
            'hierarchical' => false,
            'menu_position' => null,
        ];

        $cpt_args = array_merge($default_cpt_args, $this->args['cpt_args'] ?? []);

        if ($cpt_args['query_var'] === false) {
            $cpt_args['query_var'] = $this->query_var;
        }

        register_post_type($this->type, $cpt_args);
    }

    private function register_rewrite_rules(): void
    {
        if ($this->args['rewrite_rule'] !== null) {
            $rule = $this->args['rewrite_rule'];
            $query_var = $this->args['query_var'];
            $match_group = $this->args['match_group'];

            add_rewrite_rule(
                $rule,
                "index.php?{$query_var}=\$matches[{$match_group}]",
                'top'
            );
        } else {
            $slug = $this->args['rewrite']['slug'] ?? $this->type;
            $query_var = $this->args['query_var'];
            $match_group = $this->args['match_group'];

            add_rewrite_rule(
                "^{$slug}/([^/]+)/?$",
                "index.php?{$query_var}=\$matches[{$match_group}]",
                'top'
            );
        }
    }

    private function register_query_var(): void
    {
        add_filter('query_vars', function (array $vars): array {
            if (!in_array($this->query_var, $vars, true)) {
                $vars[] = $this->query_var;
            }
            return $vars;
        });
    }

    private function hook_query_cycle(): void
    {
        add_action('pre_get_posts', function (\WP_Query $query): void {
            if (!$query->is_main_query() || is_admin()) {
                return;
            }

            $virtual_id = $query->get($this->query_var);

            if ($virtual_id === 'archive') {
                $callback = $this->args['archive_callback'];
                if ($callback !== null) {
                    call_user_func($callback, []);
                }
            } elseif ($virtual_id !== '') {
                $this->handle_single($query, $virtual_id);
            }
        }, 1);

        add_filter('pre_handle_404', function (bool $bypass, \WP_Query $query): bool {
            if ($bypass) {
                return $bypass;
            }

            if (!$query->is_main_query() || is_admin()) {
                return $bypass;
            }

            if ($query->is_404) {
                return $bypass;
            }

            $virtual_id = $query->get($this->query_var);

            if ($virtual_id !== '') {
                return true;
            }

            return $bypass;
        }, 10, 2);
    }

    private function handle_single(\WP_Query $query, string $id): void
    {
        $callback = $this->args['single_callback'];

        if ($callback === null) {
            return;
        }

        $data = call_user_func($callback, $id);

        if ($data === null) {
            do_action('virtual_post_type_404', $this->type, $id);
            $query->is_404 = true;
            $query->posts = [];
            $query->post = null;
            global $post;
            $post = null;
            return;
        }

        $wp_post = $this->build_wp_post_from_data($id, $data);

        if ($wp_post === null) {
            do_action('virtual_post_type_404', $this->type, $id);
            return;
        }

        $this->setup_single_query($query, $wp_post);
    }

    /**
     * @return array<string, mixed>
     */
    private function build_wp_post_props(
        string $external_id,
        string $title,
        string $content,
        string $excerpt,
        mixed $data
    ): array {
        $now = current_time('mysql');
        $now_gmt = current_time('mysql', true);

        $slug = sanitize_title($external_id . '-' . $title);
        $guid = home_url($slug) . '/';

        return [
            'ID' => 0,
            'post_author' => 0,
            'post_date' => $now,
            'post_date_gmt' => $now_gmt,
            'post_content' => $content,
            'post_title' => $title,
            'post_excerpt' => $excerpt,
            'post_status' => 'publish',
            'comment_status' => 'closed',
            'ping_status' => 'closed',
            'post_password' => '',
            'post_name' => $slug,
            'to_ping' => '',
            'pinged' => '',
            'post_modified' => $now,
            'post_modified_gmt' => $now_gmt,
            'post_content_filtered' => '',
            'post_parent' => 0,
            'guid' => $guid,
            'menu_order' => 0,
            'post_type' => $this->type,
            'post_mime_type' => '',
            'comment_count' => 0,
            'filter' => 'raw',
            'is_virtual' => true,
            'virtual_external_id' => $external_id,
            'virtual_data' => $data,
        ];
    }

    /**
     * @return \WP_Post|null
     */
    private function build_wp_post_from_data(string $external_id, mixed $data): ?\WP_Post
    {
        $data = apply_filters('virtual_post_type_data', $data, $this->type, $external_id);

        $title_callback = $this->args['title_callback'];
        $content_callback = $this->args['content_callback'];
        $excerpt_callback = $this->args['excerpt_callback'];

        $title = $title_callback !== null ? call_user_func($title_callback, $data) : '';
        $content = $content_callback !== null ? call_user_func($content_callback, $data) : '';
        $excerpt = $excerpt_callback !== null ? call_user_func($excerpt_callback, $data) : '';

        $props = $this->build_wp_post_props($external_id, $title, $content, $excerpt, $data);

        $wp_post = new \WP_Post((object) $props);

        $wp_post = apply_filters('virtual_post_type_post', $wp_post, $this->type, $external_id);

        return $wp_post;
    }

    private function setup_single_query(\WP_Query $query, \WP_Post $wp_post): void
    {
        $query->is_singular = true;
        $query->is_single = true;
        $query->is_page = false;
        $query->is_archive = false;
        $query->is_404 = false;

        $query->posts = [$wp_post];
        $query->post = $wp_post;
        $query->found_posts = 1;
        $query->post_count = 1;
        $query->max_num_pages = 1;
        $query->current_post = 0;
        $query->queried_object = $wp_post;
        $query->queried_object_id = 0;
        $query->query_vars['posts'] = [$wp_post];

        global $post;
        $post = $wp_post;
    }
}
