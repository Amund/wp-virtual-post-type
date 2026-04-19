<?php

declare(strict_types=1);

namespace VirtualPostType;

/**
 * Represents a virtual post with WordPress-compatible properties.
 *
 * This class wraps the data returned by a virtual post type's callback
 * and presents it as a WP_Post-like object that can be injected into
 * the WordPress query cycle.
 */
final class VirtualPost
{
    /**
     * The external ID of the virtual post.
     */
    private string $external_id;

    /**
     * The post type this virtual post belongs to.
     */
    private string $post_type;

    /**
     * The post title.
     */
    private string $title;

    /**
     * The post content (empty for virtual posts by default).
     */
    private string $content;

    /**
     * The post excerpt.
     */
    private string $excerpt;

    /**
     * Arbitrary data returned by the callback.
     *
     * @var array<string, mixed>
     */
    private array $data;

    /**
     * Custom metadata stored separately from the main data array.
     *
     * @var array<string, mixed>
     */
    private array $meta;

    /**
     * The parent page ID (0 for no parent).
     */
    private int $parent_id;

    /**
     * Optional URL path for the parent page.
     */
    private string $parent_url;

    /**
     * Custom GUID override.
     */
    private ?string $guid_override = null;

    /**
     * Custom post name (slug) override.
     */
    private ?string $post_name_override = null;

    /**
     * Create a new VirtualPost instance.
     *
     * @param string $external_id The external ID of the virtual post.
     * @param string $post_type   The post type slug.
     * @param string $title       The post title.
     * @param string $content     The post content (default: empty).
     * @param string $excerpt     The post excerpt (default: empty).
     * @param array<string, mixed> $data Arbitrary data from the callback.
     * @param array<string, mixed> $meta Custom metadata.
     * @param int    $parent_id   Parent page ID (default: 0).
     * @param string $parent_url  Parent URL path (default: '').
     */
    public function __construct(
        string $external_id,
        string $post_type,
        string $title,
        string $content = '',
        string $excerpt = '',
        array $data = [],
        array $meta = [],
        int $parent_id = 0,
        string $parent_url = ''
    ) {
        $this->external_id = $external_id;
        $this->post_type = $post_type;
        $this->title = $title;
        $this->content = $content;
        $this->excerpt = $excerpt;
        $this->data = $data;
        $this->meta = $meta;
        $this->parent_id = $parent_id;
        $this->parent_url = $parent_url;
    }

    /**
     * Get the external ID.
     */
    public function get_external_id(): string
    {
        return $this->external_id;
    }

    /**
     * Get the post type.
     */
    public function get_post_type(): string
    {
        return $this->post_type;
    }

    /**
     * Get the title.
     */
    public function get_title(): string
    {
        return $this->title;
    }

    /**
     * Get the content.
     */
    public function get_content(): string
    {
        return $this->content;
    }

    /**
     * Get the excerpt.
     */
    public function get_excerpt(): string
    {
        return $this->excerpt;
    }

    /**
     * Get the arbitrary data array.
     *
     * @return array<string, mixed>
     */
    public function get_data(): array
    {
        return $this->data;
    }

    /**
     * Get a specific data value by dot notation path.
     *
     * @param string $path   The dot-notation path (e.g., 'data.ville.value').
     * @param mixed  $default Default value if path not found.
     * @return mixed
     */
    public function get_data_path(string $path, mixed $default = null): mixed
    {
        $keys = explode('.', $path);
        $value = $this->data;

        foreach ($keys as $key) {
            if (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Get custom metadata.
     *
     * @param string|null $key   Metadata key, or null to get all.
     * @return mixed|array|null
     */
    public function get_meta(string|null $key = null): mixed
    {
        if ($key === null) {
            return $this->meta;
        }

        return $this->meta[$key] ?? null;
    }

    /**
     * Set custom metadata.
     *
     * @param string $key   Metadata key.
     * @param mixed  $value Metadata value.
     */
    public function set_meta(string $key, mixed $value): void
    {
        $this->meta[$key] = $value;
    }

    /**
     * Get the parent page ID.
     */
    public function get_parent_id(): int
    {
        return $this->parent_id;
    }

    /**
     * Get the parent URL path.
     */
    public function get_parent_url(): string
    {
        return $this->parent_url;
    }

    /**
     * Set a custom GUID override.
     */
    public function set_guid(?string $guid): void
    {
        $this->guid_override = $guid;
    }

    /**
     * Set a custom post name (slug) override.
     */
    public function set_post_name(?string $post_name): void
    {
        $this->post_name_override = $post_name;
    }

    /**
     * Convert to an array suitable for WP_Post construction.
     *
     * @return array<string, mixed> Array with all standard WP_Post properties.
     */
    public function to_array(): array
    {
        $now = current_time('mysql');
        $now_gmt = current_time('mysql', true);

        $author = is_user_logged_in() ? get_current_user_id() : 0;

        // Build the slug from external_id and title
        $slug = $this->post_name_override ?? sanitize_title($this->external_id . '-' . $this->title);

        // Build the GUID
        $guid = $this->guid_override;
        if ($guid === null) {
            if ($this->parent_id !== 0) {
                $guid = get_permalink($this->parent_id) . $slug . '/';
            } elseif ($this->parent_url !== '') {
                $guid = home_url($this->parent_url . '/' . $slug) . '/';
            } else {
                $guid = home_url($slug) . '/';
            }
        }

        return [
            'ID' => 0,
            'post_author' => $author,
            'post_date' => $now,
            'post_date_gmt' => $now_gmt,
            'post_content' => $this->content,
            'post_title' => $this->title,
            'post_excerpt' => $this->excerpt,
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
            'post_parent' => $this->parent_id,
            'guid' => $guid,
            'menu_order' => 0,
            'post_type' => $this->post_type,
            'post_mime_type' => '',
            'comment_count' => 0,
            'filter' => 'raw',
            // Virtual post markers
            'is_virtual' => true,
            'virtual_external_id' => $this->external_id,
            'virtual_data' => $this->data,
            'virtual_meta' => $this->meta,
        ];
    }

    /**
     * Build a WP_Post object from this VirtualPost.
     *
     * @return \WP_Post
     */
    public function to_wp_post(): \WP_Post
    {
        $props = $this->to_array();

        return new \WP_Post((object) $props);
    }
}
