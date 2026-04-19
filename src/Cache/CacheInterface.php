<?php

declare(strict_types=1);

namespace VirtualPostType\Cache;

/**
 * Cache interface for virtual post type data.
 *
 * Implement this interface to provide a custom cache backend
 * such as APCu, Redis, or Memcached.
 */
interface CacheInterface
{
    /**
     * Get a value from the cache.
     *
     * @param string $key       The cache key.
     * @param mixed  $default   Default value if not found.
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Set a value in the cache.
     *
     * @param string $key     The cache key.
     * @param mixed  $value   The value to cache.
     * @param int    $ttl     Time to live in seconds (default: 300).
     * @return bool
     */
    public function set(string $key, mixed $value, int $ttl = 300): bool;

    /**
     * Delete a value from the cache.
     *
     * @param string $key The cache key.
     * @return bool
     */
    public function delete(string $key): bool;

    /**
     * Clear all cached virtual post type data.
     *
     * @return bool
     */
    public function flush(): bool;
}
