<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap file.
 *
 * Loads the autoloader and provides minimal WordPress function mocks
 * for testing outside of a WordPress environment.
 */

// Load simple autoloader (works without Composer)
require __DIR__ . '/autoload.php';

// Also load test classes
spl_autoload_register(function (string $class): void {
    $prefix = 'VirtualPostType\\Tests\\';
    $base_dir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Minimal WordPress function mocks for testing
if (!function_exists('sanitize_key')) {
    function sanitize_key(string $key): string
    {
        $sanitized = strtolower($key);
        $sanitized = preg_replace('/[^a-z0-9_\-]/', '', $sanitized);
        return $sanitized ?: 'unknown';
    }
}

if (!function_exists('sanitize_title')) {
    function sanitize_title(string $title): string
    {
        return strtolower(preg_replace('/[^a-z0-9_-]/i', '-', $title) ?: $title);
    }
}

if (!function_exists('current_time')) {
    function current_time(string $type, int|bool $utc = false): string
    {
        return gmdate($type === 'mysql' ? 'Y-m-d H:i:s' : 'Y-m-d');
    }
}

if (!function_exists('is_user_logged_in')) {
    function is_user_logged_in(): bool
    {
        return false;
    }
}

if (!function_exists('get_current_user_id')) {
    function get_current_user_id(): int
    {
        return 0;
    }
}

if (!function_exists('home_url')) {
    function home_url(string $path = ''): string
    {
        return 'http://example.com/' . ltrim($path, '/');
    }
}

if (!function_exists('get_permalink')) {
    function get_permalink(int|string $post_id = ''): string
    {
        return 'http://example.com/page/' . ($post_id ?: '') . '/';
    }
}

if (!function_exists('get_option')) {
    function get_option(string $option, mixed $default = false): mixed
    {
        if ($option === 'posts_per_page') {
            return 10;
        }
        return $default;
    }
}

if (!function_exists('add_filter')) {
    function add_filter(string $tag, callable $callback, int $priority = 10, int $accepted_args = 1): bool
    {
        global $wp_filters, $wp_filter;
        if (!isset($wp_filters[$tag])) {
            $wp_filters[$tag] = [];
        }
        if (!isset($wp_filter[$tag])) {
            $wp_filter[$tag] = [];
        }
        $wp_filters[$tag][] = [
            'callback' => $callback,
            'priority' => $priority,
            'accepted_args' => $accepted_args,
        ];
        $wp_filter[$tag] = true;
        return true;
    }
}

if (!function_exists('apply_filters')) {
    function apply_filters(string $tag, mixed $value, mixed ...$args): mixed
    {
        global $wp_filters;
        if (!isset($wp_filters[$tag])) {
            return $value;
        }

        foreach ($wp_filters[$tag] as $filter) {
            $value = call_user_func_array(
                $filter['callback'],
                array_merge([$value], $args)
            );
        }

        return $value;
    }
}

if (!function_exists('add_action')) {
    function add_action(string $tag, callable $callback, int $priority = 10, int $accepted_args = 1): bool
    {
        return true;
    }
}

if (!class_exists('WP_Post_Type')) {
    class WP_Post_Type
    {
        public string $name;
        public array $args = [];

        public function __construct(string $name, array $args = [])
        {
            $this->name = $name;
            $this->args = $args;
        }
    }
}

if (!class_exists('WP_Post')) {
    class WP_Post extends \stdClass
    {
        public mixed $ID;
        public mixed $post_author;
        public mixed $post_date;
        public mixed $post_date_gmt;
        public mixed $post_content;
        public mixed $post_title;
        public mixed $post_excerpt;
        public mixed $post_status;
        public mixed $comment_status;
        public mixed $ping_status;
        public mixed $post_password;
        public mixed $post_name;
        public mixed $to_ping;
        public mixed $pinged;
        public mixed $post_modified;
        public mixed $post_modified_gmt;
        public mixed $post_content_filtered;
        public mixed $post_parent;
        public mixed $guid;
        public mixed $menu_order;
        public mixed $post_type;
        public mixed $post_mime_type;
        public mixed $comment_count;
        public mixed $filter;

        public function __construct(object|array $obj)
        {
            if (is_array($obj)) {
                $obj = (object) $obj;
            }
            foreach ($obj as $key => $value) {
                $this->$key = $value;
            }
        }
    }
}

if (!function_exists('register_post_type')) {
    function register_post_type(string $post_type, array $args = []): ?object
    {
        return new WP_Post_Type($post_type, $args);
    }
}

if (!function_exists('register_activation_hook')) {
    function register_activation_hook(string $file, callable $callback): void
    {
    }
}

if (!function_exists('register_deactivation_hook')) {
    function register_deactivation_hook(string $file, callable $callback): void
    {
    }
}

if (!function_exists('flush_rewrite_rules')) {
    function flush_rewrite_rules(bool $hard = true): void
    {
    }
}

if (!function_exists('add_rewrite_rule')) {
    function add_rewrite_rule(string $regex, string $redirect, string $after = 'bottom'): void
    {
    }
}

if (!function_exists('get_template_directory')) {
    function get_template_directory(): string
    {
        return '/path/to/parent-theme';
    }
}

if (!function_exists('get_stylesheet_directory')) {
    function get_stylesheet_directory(): string
    {
        return '/path/to/child-theme';
    }
}

if (!function_exists('get_query_var')) {
    function get_query_var(string $var, mixed $default = ''): mixed
    {
        return $default;
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        return false;
    }
}

if (!function_exists('is_archive')) {
    function is_archive(): bool
    {
        return false;
    }
}

if (!function_exists('is_home')) {
    function is_home(): bool
    {
        return false;
    }
}

if (!function_exists('setup_postdata')) {
    function setup_postdata(\WP_Post $post): void
    {
    }
}

if (!function_exists('wp_cache_get')) {
    function wp_cache_get(string $key, string $group = '', bool $force = false, ?bool &$found = null): mixed
    {
        $found = false;
        return null;
    }
}

if (!function_exists('wp_cache_set')) {
    function wp_cache_set(string $key, mixed $data, string $group = '', int $expire = 0): bool
    {
        return true;
    }
}

if (!function_exists('wp_cache_delete')) {
    function wp_cache_delete(string $key, string $group = ''): bool
    {
        return true;
    }
}

if (!function_exists('wp_cache_flush_group')) {
    function wp_cache_flush_group(string $group): bool
    {
        return true;
    }
}

// Global WordPress variables
if (!isset($wp_filter)) {
    $wp_filter = [];
}

if (!isset($wp_filters)) {
    $wp_filters = [];
}

if (!isset($post)) {
    $post = null;
}

if (!isset($wp_query)) {
    $wp_query = null;
}

/**
 * Reset WordPress plugin singletons for testing.
 *
 * @param string ...$class_names Class names whose singletons to reset.
 */
function vpt_reset_singletons(string ...$class_names): void
{
    foreach ($class_names as $class_name) {
        if (class_exists($class_name)) {
            $ref = new \ReflectionClass($class_name);
            if ($ref->hasProperty('instance')) {
                $prop = $ref->getProperty('instance');
                // In PHP 8.1+, setAccessible is not needed for private properties
                $prop->setValue(null, null);
            }
        }
    }
}

/**
 * Clear registered types from the VirtualPostTypeRegistry.
 */
function vpt_clear_registry_types(): void
{
    $ref = new \ReflectionClass(\VirtualPostType\VirtualPostTypeRegistry::class);
    $prop = $ref->getProperty('types');
    $instance = $ref->getProperty('instance')->getValue(null);

    if ($instance !== null) {
        $prop->setValue($instance, []);
    }
}
