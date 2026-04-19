<?php

declare(strict_types=1);

namespace VirtualPostType;

use VirtualPostType\Cache\CacheInterface;
use VirtualPostType\Cache\WordPressCache;

/**
 * Registry for virtual post types.
 *
 * Singleton that manages the registration and retrieval of virtual post types.
 * Each registered type defines its own rewrite rules, callbacks, and CPT args.
 */
final class VirtualPostTypeRegistry
{
    /**
     * The singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Registered virtual post types.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $types = [];

    /**
     * Cache backend instance.
     */
    private CacheInterface $cache;

    /**
     * Private constructor for singleton pattern.
     */
    private function __construct()
    {
        $this->cache = new WordPressCache();
    }

    /**
     * Get the singleton instance.
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Set a custom cache backend.
     */
    public function set_cache(CacheInterface $cache): void
    {
        $this->cache = $cache;
    }

    /**
     * Get the cache backend.
     */
    public function get_cache(): CacheInterface
    {
        return $this->cache;
    }

    /**
     * Register a virtual post type.
     *
     * @param string $type   The post type slug (e.g., 'ad', 'listing').
     * @param array  $args   Registration arguments.
     * @return bool True if registered successfully.
     *
     * @phpstan-param array{
     *     label?: string,
     *     description?: string,
     *     public?: bool,
     *     publicly_queryable?: bool,
     *     has_archive?: bool,
     *     show_in_rest?: bool,
     *     rewrite?: array{slug?: string, with_front?: bool},
     *     rewrite_rule?: string,
     *     match_group?: int,
     *     single_callback?: callable,
     *     archive_callback?: callable,
     *     query_var?: string,
     *     meta_mapping?: array<string, string>,
     *     cpt_args?: array<string, mixed>
     * } $args
     */
    public function register(string $type, array $args): bool
    {
        if (isset($this->types[$type])) {
            return false;
        }

        $defaults = [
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
            'query_var' => 'virtual_' . $type,
            'meta_mapping' => [],
            'cpt_args' => [],
        ];

        $this->types[$type] = array_merge($defaults, $args);

        // Register the CPT
        $this->register_cpt($type);

        // Register rewrite rules
        $this->register_rewrite_rules($type);

        // Register query var
        $this->register_query_var($type);

        // Hook into the query cycle
        $this->hook_query_cycle($type);

        return true;
    }

    /**
     * Get a registered virtual post type definition.
     *
     * @param string $type The post type slug.
     * @return array<string, mixed>|null The type definition, or null if not found.
     */
    public function get(string $type): ?array
    {
        return $this->types[$type] ?? null;
    }

    /**
     * Get all registered virtual post types.
     *
     * @return array<string, array<string, mixed>>
     */
    public function get_all(): array
    {
        return $this->types;
    }

    /**
     * Check if a type is registered.
     */
    public function has(string $type): bool
    {
        return isset($this->types[$type]);
    }

    /**
     * Flush rewrite rules for all registered types.
     */
    public static function flush_rewrite_rules(): void
    {
        $instance = self::instance();
        foreach (array_keys($instance->types) as $type) {
            $instance->flush_rewrite_rules_for_type($type);
        }
    }

    /**
     * Flush rewrite rules for a specific type.
     */
    private function flush_rewrite_rules_for_type(string $type): void
    {
        $this->cache->delete("vpt_rules_{$type}");
    }

    /**
     * Register the CPT for a virtual post type.
     */
    private function register_cpt(string $type): void
    {
        $args = $this->types[$type];

        $default_cpt_args = [
            'label' => $args['label'],
            'description' => $args['description'],
            'public' => $args['public'],
            'publicly_queryable' => $args['publicly_queryable'],
            'has_archive' => $args['has_archive'],
            'show_in_rest' => $args['show_in_rest'],
            'rewrite' => $args['rewrite'],
            'query_var' => $args['query_var'] ?? false,
            'supports' => [],
            'show_ui' => false,
            'show_in_menu' => false,
            'menu_icon' => 'dashicons-admin-generic',
            'capability_type' => 'post',
            'map_meta_cap' => true,
            'hierarchical' => false,
            'menu_position' => null,
        ];

        $cpt_args = array_merge($default_cpt_args, $args['cpt_args'] ?? []);

        // If no custom query_var, use the default
        if ($cpt_args['query_var'] === false) {
            $cpt_args['query_var'] = 'virtual_' . $type;
        }

        register_post_type($type, $cpt_args);
    }

    /**
     * Register rewrite rules for a virtual post type.
     */
    private function register_rewrite_rules(string $type): void
    {
        $args = $this->types[$type];

        // If a custom rewrite rule is provided, use it
        if ($args['rewrite_rule'] !== null) {
            $rule = $args['rewrite_rule'];
            $query_var = $args['query_var'] ?? 'virtual_' . $type;
            $match_group = $args['match_group'];

            add_rewrite_rule(
                $rule,
                "index.php?{$query_var}=\$matches[{$match_group}]",
                'top'
            );

            // Archive rule
            $slug = $args['rewrite']['slug'] ?? $type;
            add_rewrite_rule(
                "^{$slug}/?$",
                "index.php?{$query_var}=archive",
                'top'
            );
        } else {
            // Auto-generate rewrite rule from slug
            $slug = $args['rewrite']['slug'] ?? $type;
            $query_var = $args['query_var'] ?? 'virtual_' . $type;
            $match_group = $args['match_group'];

            // Single post rule: /slug/anything/
            add_rewrite_rule(
                "^{$slug}/([^/]+)/?$",
                "index.php?{$query_var}=\$matches[{$match_group}]",
                'top'
            );

            // Archive rule
            add_rewrite_rule(
                "^{$slug}/?$",
                "index.php?{$query_var}=archive",
                'top'
            );
        }
    }

    /**
     * Register the query var for a virtual post type.
     */
    private function register_query_var(string $type): void
    {
        $query_var = $this->types[$type]['query_var'] ?? 'virtual_' . $type;

        add_filter('query_vars', function (array $vars) use ($query_var): array {
            if (!in_array($query_var, $vars, true)) {
                $vars[] = $query_var;
            }
            return $vars;
        });
    }

    /**
     * Hook into the WordPress query cycle for a virtual post type.
     */
    private function hook_query_cycle(string $type): void
    {
        $query_var = $this->types[$type]['query_var'] ?? 'virtual_' . $type;

        // Intercept the main query before posts are fetched
        add_action('pre_get_posts', function (\WP_Query $query) use ($type, $query_var): void {
            // Only handle main queries on the front end
            if (!$query->is_main_query() || is_admin()) {
                return;
            }

            $virtual_id = $query->get($query_var);

            // Single post request
            if ($virtual_id !== 'archive' && $virtual_id !== '') {
                $this->handle_single($type, $query, $virtual_id);
            }
            // Archive request
            elseif ($virtual_id === 'archive' && ($query->is_archive || $query->is_home)) {
                $this->handle_archive($type, $query);
            }
        }, 1);

        // Prevent 404 for virtual posts
        add_filter('pre_handle_404', function (bool $bypass, \WP_Query $query) use ($query_var): bool {
            if ($bypass) {
                return $bypass;
            }

            if (!$query->is_main_query() || is_admin()) {
                return $bypass;
            }

            $virtual_id = $query->get($query_var);

            if ($virtual_id !== 'archive' && $virtual_id !== '') {
                return true;
            }

            return $bypass;
        }, 10, 2);
    }

    /**
     * Handle a single virtual post request.
     */
    private function handle_single(string $type, \WP_Query $query, string $id): void
    {
        $args = $this->types[$type];
        $callback = $args['single_callback'];

        if ($callback === null) {
            return;
        }

        // Try to load from cache first
        $cache_key = "vpt_{$type}_{$id}";
        $cached = $this->cache->get($cache_key);

        if ($cached !== null) {
            $data = $cached;
        } else {
            // Call the user-provided callback to fetch data
            $data = call_user_func($callback, $id);

            // Cache the result for 5 minutes by default
            $this->cache->set($cache_key, $data, 300);
        }

        // If callback returns null, it's a 404
        if ($data === null) {
            do_action('virtual_post_type_404', $type, $id);
            return;
        }

        // Build the VirtualPost
        $post = $this->build_virtual_post($type, $id, $data);

        if ($post === null) {
            do_action('virtual_post_type_404', $type, $id);
            return;
        }

        // Set up the query
        $this->setup_single_query($query, $post, $type);
    }

    /**
     * Handle an archive virtual post request.
     */
    private function handle_archive(string $type, \WP_Query $query): void
    {
        $args = $this->types[$type];
        $callback = $args['archive_callback'];

        if ($callback === null) {
            return;
        }

        $paged = max(1, (int) $query->get('paged'));
        $posts_per_page = (int) $query->get('posts_per_page');

        // Build filters from query vars
        $filters = [
            'paged' => $paged,
            'posts_per_page' => $posts_per_page > 0 ? $posts_per_page : get_option('posts_per_page', 10),
        ];

        // Merge any additional query vars as filters
        foreach ($query->query as $key => $value) {
            if ($key !== 'paged' && $key !== 'posts_per_page' && $key !== ($args['query_var'] ?? 'virtual_' . $type)) {
                $filters[$key] = $value;
            }
        }

        // Call the user-provided callback
        $result = call_user_func($callback, $filters);

        if (!is_array($result) || !isset($result['posts']) || !isset($result['total'])) {
            do_action('virtual_post_type_404', $type, 'archive');
            return;
        }

        // Build VirtualPost objects
        $posts = [];
        foreach ($result['posts'] as $item) {
            $post = $this->build_virtual_post_from_item($type, $item);
            if ($post !== null) {
                $posts[] = $post;
            }
        }

        // Set up the query
        $this->setup_archive_query($query, $posts, (int) $result['total'], (int) ($result['pages'] ?? 1), $type);
    }

    /**
     * Build a VirtualPost from raw data.
     *
     * @param string $type     The post type.
     * @param string $external_id The external ID.
     * @param mixed  $data     The data from the callback.
     * @return VirtualPost|null
     */
    private function build_virtual_post(string $type, string $external_id, mixed $data): ?VirtualPost
    {
        // Allow the data to be transformed
        $data = apply_filters('virtual_post_type_data', $data, $type, $external_id);

        // Extract fields from data
        $title = $this->extract_field($data, 'title') ?? 'Untitled';
        $content = $this->extract_field($data, 'content') ?? '';
        $excerpt = $this->extract_field($data, 'excerpt') ?? '';
        $parent_id = (int) ($this->extract_field($data, 'parent_id') ?? 0);
        $parent_url = (string) ($this->extract_field($data, 'parent_url') ?? '');

        // Apply meta mapping if defined
        $meta_mapping = $this->types[$type]['meta_mapping'] ?? [];
        $meta = [];
        foreach ($meta_mapping as $meta_key => $data_path) {
            $meta[$meta_key] = $this->get_data_path($data, $data_path);
        }

        $post = new VirtualPost(
            $external_id,
            $type,
            $title,
            $content,
            $excerpt,
            $data,
            $meta,
            $parent_id,
            $parent_url
        );

        // Allow the post to be modified
        $post = apply_filters('virtual_post_type_post', $post, $type, $external_id);

        return $post;
    }

    /**
     * Build a VirtualPost from an array item (for archives).
     *
     * @param string $type The post type.
     * @param mixed  $item The item from the archive callback.
     * @return VirtualPost|null
     */
    private function build_virtual_post_from_item(string $type, mixed $item): ?VirtualPost
    {
        if (!is_array($item)) {
            return null;
        }

        $external_id = (string) ($item['id'] ?? $item['external_id'] ?? '');
        if ($external_id === '') {
            return null;
        }

        $title = $item['title'] ?? $item['post_title'] ?? 'Untitled';
        $content = $item['content'] ?? $item['post_content'] ?? '';
        $excerpt = $item['excerpt'] ?? $item['post_excerpt'] ?? '';
        $parent_id = (int) ($item['parent_id'] ?? 0);
        $parent_url = (string) ($item['parent_url'] ?? '');

        $meta_mapping = $this->types[$type]['meta_mapping'] ?? [];
        $meta = [];
        foreach ($meta_mapping as $meta_key => $data_path) {
            $meta[$meta_key] = $this->get_data_path($item, $data_path);
        }

        return new VirtualPost(
            $external_id,
            $type,
            (string) $title,
            $content,
            $excerpt,
            $item,
            $meta,
            $parent_id,
            $parent_url
        );
    }

    /**
     * Extract a field value from data using dot notation.
     *
     * @param array<string, mixed> $data The data array.
     */
    private function extract_field(array $data, string $field): ?string
    {
        $paths = [
            $field,
            "post_{$field}",
            "data.{$field}",
        ];

        foreach ($paths as $path) {
            $value = $this->get_data_path($data, $path);
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }

    /**
     * Get a value from data using dot notation.
     *
     * @param array<string, mixed> $data The data array.
     */
    private function get_data_path(array $data, string $path): mixed
    {
        $keys = explode('.', $path);
        $value = $data;

        foreach ($keys as $key) {
            if (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
            } else {
                return null;
            }
        }

        return $value;
    }

    /**
     * Set up the WP_Query for a single virtual post.
     */
    private function setup_single_query(\WP_Query $query, VirtualPost $post, string $type): void
    {
        $wp_post = $post->to_wp_post();

        // Reset the query with our virtual post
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

        // Update the global $post
        global $post;
        $post = $wp_post;

        // Set up post data for template tags
        setup_postdata($wp_post);
    }

    /**
     * Set up the WP_Query for an archive of virtual posts.
     *
     * @param array<VirtualPost> $posts The virtual posts.
     */
    private function setup_archive_query(\WP_Query $query, array $posts, int $total, int $pages, string $type): void
    {
        $wp_posts = array_map(fn(VirtualPost $p) => $p->to_wp_post(), $posts);

        $query->is_singular = false;
        $query->is_single = false;
        $query->is_page = false;
        $query->is_archive = true;
        $query->is_post_type_archive = true;
        $query->is_404 = false;

        $query->posts = $wp_posts;
        $query->found_posts = $total;
        $query->post_count = count($wp_posts);
        $query->max_num_pages = max(1, $pages);
        $query->queried_object = null;
        $query->queried_object_id = 0;
        $query->query_vars['posts'] = $wp_posts;

        // Update global $post
        global $post;
        if (!empty($wp_posts)) {
            $post = $wp_posts[0];
            setup_postdata($wp_posts[0]);
        } else {
            $post = null;
        }
    }
}
