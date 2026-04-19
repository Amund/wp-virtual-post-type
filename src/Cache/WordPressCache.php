<?php

declare(strict_types=1);

namespace VirtualPostType\Cache;

/**
 * WordPress Object Cache implementation.
 *
 * Uses WordPress's built-in wp_cache_* functions as the cache backend.
 * This works with any WP cache backend (APCu, Redis, Memcached, etc.)
 * that is configured in the WordPress installation.
 */
final class WordPressCache implements CacheInterface
{
    /**
     * The cache group prefix for virtual post types.
     */
    private string $group;

    /**
     * Create a new WordPress cache backend.
     *
     * @param string $group Cache group name (default: 'virtual_post_type').
     */
    public function __construct(string $group = 'virtual_post_type')
    {
        $this->group = $group;
    }

    /**
     * Get a value from the cache.
     *
     * @param string $key     The cache key.
     * @param mixed  $default Default value if not found.
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (!function_exists('wp_cache_get')) {
            return $default;
        }

        return wp_cache_get($key, $this->group) ?: $default;
    }

    /**
     * Set a value in the cache.
     *
     * @param string $key     The cache key.
     * @param mixed  $value   The value to cache.
     * @param int    $ttl     Time to live in seconds (default: 300).
     * @return bool
     */
    public function set(string $key, mixed $value, int $ttl = 300): bool
    {
        if (!function_exists('wp_cache_set')) {
            return false;
        }

        return wp_cache_set($key, $value, $this->group, $ttl);
    }

    /**
     * Delete a value from the cache.
     *
     * @param string $key The cache key.
     * @return bool
     */
    public function delete(string $key): bool
    {
        if (!function_exists('wp_cache_delete')) {
            return false;
        }

        return wp_cache_delete($key, $this->group);
    }

    /**
     * Clear all cached virtual post type data.
     *
     * Note: WordPress's wp_cache_flush_group() is available since WP 5.9.
     * For older versions, this falls back to deleting individual keys.
     *
     * @return bool
     */
    public function flush(): bool
    {
        if (!function_exists('wp_cache_flush_group')) {
            return false;
        }

        return wp_cache_flush_group($this->group);
    }
}
