<?php

declare(strict_types=1);

namespace VirtualPostType;

/**
 * Core class for registering and managing a virtual post type.
 *
 * This class provides a convenient interface for registering a single
 * virtual post type with its rewrite rules, callbacks, and CPT definition.
 * Under the hood, it delegates to VirtualPostTypeRegistry.
 *
 * Example usage:
 * ```php
 * $vpt = new VirtualPostType('ad', [
 *     'rewrite' => '^(acheter|louer)/[^/]+/[^/]+/(\d+)/?$',
 *     'match_group' => 2,
 *     'single_callback' => function(string $id) {
 *         return $api->getAd($id);
 *     },
 *     'archive_callback' => function(array $filters) {
 *         return $api->getAds($filters);
 *     },
 * ]);
 * $vpt->register();
 * ```
 */
final class VirtualPostType
{
    /**
     * The post type slug.
     */
    private string $type;

    /**
     * The registration arguments.
     *
     * @var array<string, mixed>
     */
    private array $args;

    /**
     * The query var name for this type.
     */
    private string $query_var;

    /**
     * Whether this type has been registered.
     */
    private bool $registered = false;

    /**
     * Create a new VirtualPostType instance.
     *
     * @param string $type The post type slug.
     * @param array<string, mixed> $args Registration arguments.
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
            'query_var' => null,
            'meta_mapping' => [],
            'cpt_args' => [],
        ], $args);
    }

    /**
     * Get the post type slug.
     */
    public function get_type(): string
    {
        return $this->type;
    }

    /**
     * Get the query var name.
     */
    public function get_query_var(): string
    {
        return $this->query_var;
    }

    /**
     * Get the registration arguments.
     *
     * @return array<string, mixed> The full argument array.
     */
    public function get_args(): array
    {
        return $this->args;
    }

    /**
     * Register this virtual post type with the registry.
     *
     * @return bool True if registered successfully.
     */
    public function register(): bool
    {
        if ($this->registered) {
            return false;
        }

        // Set the query_var in args if not explicitly set
        if ($this->args['query_var'] === null) {
            $this->args['query_var'] = $this->query_var;
        }

        $result = VirtualPostTypeRegistry::instance()->register($this->type, $this->args);

        if ($result) {
            $this->registered = true;
        }

        return $result;
    }

    /**
     * Check if this type has been registered.
     */
    public function is_registered(): bool
    {
        return $this->registered;
    }

    /**
     * Create a VirtualPost object from raw data.
     *
     * This is a convenience method that builds a VirtualPost with the
     * correct post type and applies the meta_mapping from the args.
     *
     * @param string $external_id The external ID.
     * @param string $title       The post title.
     * @param string $content     The post content (default: '').
     * @param string $excerpt     The post excerpt (default: '').
     * @param array<string, mixed> $data Arbitrary data.
     * @param int    $parent_id   Parent page ID (default: 0).
     * @param string $parent_url  Parent URL path (default: '').
     * @return VirtualPost
     */
    public function create_post(
        string $external_id,
        string $title,
        string $content = '',
        string $excerpt = '',
        array $data = [],
        int $parent_id = 0,
        string $parent_url = ''
    ): VirtualPost {
        $meta_mapping = $this->args['meta_mapping'] ?? [];
        $meta = [];

        foreach ($meta_mapping as $meta_key => $data_path) {
            $meta[$meta_key] = $this->resolve_data_path($data, $data_path);
        }

        return new VirtualPost(
            $external_id,
            $this->type,
            $title,
            $content,
            $excerpt,
            $data,
            $meta,
            $parent_id,
            $parent_url
        );
    }

    /**
     * Resolve a dot-notation path in an array.
     *
     * @param array<string, mixed> $data The data array.
     */
    private function resolve_data_path(array $data, string $path): mixed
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
}
