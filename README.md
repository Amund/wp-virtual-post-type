# Virtual Post Type

Serve virtual (non-database) content by injecting it dynamically into the WordPress query cycle.

## Overview

VirtualPostType allows you to serve content from external APIs (real estate listings, product catalogs, etc.) without storing them in WordPress's database. The content appears as regular WordPress posts, respecting the full template hierarchy, pagination, and all native WordPress features.

## Features

- **True CPT registration**: Virtual posts use a real registered post type, enabling proper template hierarchy resolution
- **Clean query integration**: Uses `pre_get_posts` and `setup_postdata()` instead of SQL hacks
- **Template hierarchy support**: `single-{post-type}.php` works naturally
- **Archive support**: Pagination and archive templates work out of the box
- **Object caching**: Built-in support for WP Object Cache (APCu, Redis, Memcached)
- **404 handling**: Proper 404 detection when external data is unavailable
- **Extensible**: Filters and actions for every stage of the lifecycle

## Requirements

- WordPress 6.4+
- PHP 8.2+
- Composer

## Installation

### Via Composer (Recommended)

```bash
composer require virtualposttype/wp-virtual-post-type
```

Then activate the plugin in WordPress.

### Manual Installation

1. Download the plugin and extract it to `wp-content/plugins/wp-virtual-post-type/`
2. Run `composer install --no-dev` in the plugin directory
3. Activate the plugin in WordPress

## Usage

### Basic Registration

Register a virtual post type in your theme's `functions.php` or a custom plugin:

```php
use VirtualPostType\VirtualPostTypeRegistry;

add_action('init', function () {
    VirtualPostTypeRegistry::register('ad', [
        'label' => 'Property Listings',
        
        // Rewrite rule pattern
        'rewrite_rule' => '^(acheter|louer)/[^/]+/[^/]+/(\d+)/?$',
        'match_group' => 2,  // The regex group containing the external ID
        
        // Callback to fetch a single post
        'single_callback' => function (string $id) {
            return $api->getAd($id);  // Returns array or null for 404
        },
        
        // Callback to fetch archive/listing
        'archive_callback' => function (array $filters) {
            return [
                'posts' => $api->getAds($filters),
                'total' => $api->getTotalAds($filters),
                'pages' => $api->getPageCount($filters),
            ];
        },
        
        // Map external data fields to post meta
        'meta_mapping' => [
            'ville' => 'data.ville.value',
            'prix' => 'data.prix.value',
            'surface' => 'data.surface_habitable.value',
        ],
    ]);
});
```

### URL Structure

With the above configuration:

- **Single post**: `/acheter/nantes-44300/beautiful-apartment/123456/`
- **Archive**: `/acheter/`

The rewrite rule captures `123456` as the external ID and passes it to `single_callback`.

### Data Format

The `single_callback` should return an array with at least a `title` field:

```php
'single_callback' => function (string $id) {
    $data = $api->getAd($id);
    
    if (!$data) {
        return null;  // Triggers 404
    }
    
    return [
        'title' => $data['title'],
        'content' => $data['description'],
        'excerpt' => $data['short_description'],
        'ville' => ['value' => $data['city']],
        'prix' => ['value' => $data['price']],
    ];
},
```

### Using the VirtualPostType Class

For more control, use the `VirtualPostType` class directly:

```php
use VirtualPostType\VirtualPostType;

add_action('init', function () {
    $vpt = new VirtualPostType('ad', [
        'label' => 'Property Listings',
        'rewrite_rule' => '^(acheter|louer)/[^/]+/[^/]+/(\d+)/?$',
        'match_group' => 2,
        'single_callback' => function (string $id) {
            return $api->getAd($id);
        },
        'archive_callback' => function (array $filters) {
            return [
                'posts' => $api->getAds($filters),
                'total' => $api->getTotalAds($filters),
                'pages' => $api->getPageCount($filters),
            ];
        },
    ]);
    
    $vpt->register();
});
```

### Creating Virtual Posts Programmatically

```php
use VirtualPostType\VirtualPostType;

$vpt = new VirtualPostType('ad', [
    'meta_mapping' => [
        'ville' => 'data.ville.value',
        'prix' => 'data.prix.value',
    ],
]);

$post = $vpt->create_post(
    'ext-123',           // External ID
    'Beautiful Apartment', // Title
    'Full content...',   // Content
    'Short excerpt...',  // Excerpt
    ['ville' => ['value' => 'Nantes'], 'prix' => ['value' => 250000]],
    0,                   // Parent page ID
    ''                   // Parent URL path
);

// Convert to WP_Post for template use
$wp_post = $post->to_wp_post();
```

## Template Hierarchy

Virtual posts follow WordPress's native template hierarchy:

```
single-ad.php
singular.php
index.php
```

For archives:

```
archive-ad.php
index.php
```

You can override the template via the `virtual_post_type_template` filter:

```php
add_filter('virtual_post_type_template', function ($template, $post_type, $external_id) {
    if ($post_type === 'ad' && $external_id === '123456') {
        return get_template_directory() . '/single-ad-premium.php';
    }
    return $template;
}, 10, 3);
```

## Hooks

### Actions

| Hook | Description |
|------|-------------|
| `virtual_post_type_404` | Fires when a virtual post returns 404 |
| `virtual_post_type_data` | Filter the raw data before creating the VirtualPost |
| `virtual_post_type_post` | Filter the VirtualPost object before injection |

### Filters

| Filter | Description |
|--------|-------------|
| `virtual_post_type_template` | Override the template file for a virtual post |
| `virtual_post_type_single_template_hierarchy` | Modify the template hierarchy for single virtual posts |

## Caching

The plugin uses WordPress's Object Cache by default. To use a custom cache backend:

```php
use VirtualPostType\VirtualPostTypeRegistry;
use VirtualPostType\Cache\CacheInterface;

class RedisCache implements CacheInterface
{
    public function get(string $key, mixed $default = null): mixed { /* ... */ }
    public function set(string $key, mixed $value, int $ttl = 300): bool { /* ... */ }
    public function delete(string $key): bool { /* ... */ }
    public function flush(): bool { /* ... */ }
}

VirtualPostTypeRegistry::instance()->set_cache(new RedisCache());
```

## 404 Handling

When `single_callback` returns `null`, the plugin properly triggers a 404:

```php
'single_callback' => function (string $id) {
    $data = $api->getAd($id);
    
    if (!$data) {
        return null;  // 404
    }
    
    return $data;
},
```

You can hook into 404 events:

```php
add_action('virtual_post_type_404', function (string $type, string $id) {
    error_log("Virtual post 404: {$type} / {$id}");
});
```

## Testing

```bash
# Install dependencies
composer install

# Run tests
php phpunit.phar

# Or with Composer (if installed)
./vendor/bin/phpunit
```

## Project Structure

```
wp-virtual-post-type/
├── composer.json
├── wp-virtual-post-type.php          # Main plugin file
├── src/
│   ├── Plugin.php                    # Bootstrap
│   ├── VirtualPost.php               # Virtual post data class
│   ├── VirtualPostType.php           # Per-type configuration
│   ├── VirtualPostTypeRegistry.php   # Singleton registry
│   ├── Cache/
│   │   ├── CacheInterface.php        # Cache backend interface
│   │   └── WordPressCache.php        # WP Object Cache implementation
│   └── Integration/
│       └── TemplateIntegration.php   # Template hierarchy integration
├── tests/
│   ├── bootstrap.php                 # Test bootstrap with WP mocks
│   ├── autoload.php                  # Simple PSR-4 autoloader
│   └── Unit/
│       ├── Cache/WordPressCacheTest.php
│       ├── Integration/TemplateIntegrationTest.php
│       ├── PluginTest.php
│       ├── VirtualPostTest.php
│       ├── VirtualPostTypeRegistryTest.php
│       └── VirtualPostTypeTest.php
├── phpunit.xml.dist
└── README.md
```

## License

GPL-2.0-or-later
