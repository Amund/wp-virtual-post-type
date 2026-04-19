<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VirtualPostType\Cache\CacheInterface;
use VirtualPostType\VirtualPost;
use VirtualPostType\VirtualPostTypeRegistry;

class VirtualPostTypeRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        // Clear registered types but keep the singleton instance
        vpt_clear_registry_types();
    }

    protected function tearDown(): void
    {
        vpt_clear_registry_types();
    }

    public function test_instance_returns_singleton(): void
    {
        $instance1 = VirtualPostTypeRegistry::instance();
        $instance2 = VirtualPostTypeRegistry::instance();

        $this->assertSame($instance1, $instance2);
    }

    public function test_register_adds_type(): void
    {
        $registry = VirtualPostTypeRegistry::instance();
        $result = $registry->register('ad', [
            'label' => 'Annonces',
            'single_callback' => function (string $id) {
                return ['title' => "Ad {$id}"];
            },
        ]);

        $this->assertTrue($result);
        $this->assertTrue($registry->has('ad'));
    }

    public function test_register_returns_false_for_duplicate(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('ad', ['label' => 'Annonces']);
        $result = $registry->register('ad', ['label' => 'Other']);

        $this->assertFalse($result);
    }

    public function test_get_returns_registered_type(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('listing', [
            'label' => 'Listings',
            'single_callback' => fn($id) => ['title' => $id],
        ]);

        $type = $registry->get('listing');

        $this->assertNotNull($type);
        $this->assertSame('Listings', $type['label']);
        $this->assertSame('virtual_listing', $type['query_var']);
    }

    public function test_get_returns_null_for_unregistered(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $this->assertNull($registry->get('nonexistent'));
    }

    public function test_get_all_returns_all_types(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('ad', ['label' => 'Ads']);
        $registry->register('listing', ['label' => 'Listings']);

        $all = $registry->get_all();

        $this->assertCount(2, $all);
        $this->assertArrayHasKey('ad', $all);
        $this->assertArrayHasKey('listing', $all);
    }

    public function test_register_applies_defaults(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('test_type', []);

        $type = $registry->get('test_type');

        $this->assertTrue($type['public']);
        $this->assertTrue($type['publicly_queryable']);
        $this->assertFalse($type['has_archive']);
        $this->assertTrue($type['show_in_rest']);
        $this->assertSame('test_type', $type['rewrite']['slug']);
        $this->assertFalse($type['rewrite']['with_front']);
        $this->assertSame('virtual_test_type', $type['query_var']);
        $this->assertSame(1, $type['match_group']);
        $this->assertNull($type['single_callback']);
        $this->assertNull($type['archive_callback']);
        $this->assertSame([], $type['meta_mapping']);
    }

    public function test_register_applies_custom_args(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('custom', [
            'label' => 'Custom Type',
            'has_archive' => true,
            'match_group' => 2,
            'query_var' => 'my_custom_var',
        ]);

        $type = $registry->get('custom');

        $this->assertSame('Custom Type', $type['label']);
        $this->assertTrue($type['has_archive']);
        $this->assertSame(2, $type['match_group']);
        $this->assertSame('my_custom_var', $type['query_var']);
    }

    public function test_set_cache_replaces_cache_backend(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $mock_cache = $this->createMock(CacheInterface::class);
        $registry->set_cache($mock_cache);

        $this->assertSame($mock_cache, $registry->get_cache());
    }

    public function test_flush_rewrite_rules_calls_flush_on_all_types(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('ad', []);
        $registry->register('listing', []);

        // Should not throw
        VirtualPostTypeRegistry::flush_rewrite_rules();

        $this->assertTrue(true);
    }

    public function test_register_with_meta_mapping(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('property', [
            'meta_mapping' => [
                'ville' => 'data.ville.value',
                'prix' => 'data.prix.value',
            ],
        ]);

        $type = $registry->get('property');

        $this->assertSame([
            'ville' => 'data.ville.value',
            'prix' => 'data.prix.value',
        ], $type['meta_mapping']);
    }

    public function test_register_with_cpt_args(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $registry->register('custom_cpt', [
            'cpt_args' => [
                'supports' => ['title', 'editor', 'thumbnail'],
                'hierarchical' => true,
            ],
        ]);

        $type = $registry->get('custom_cpt');

        $this->assertSame(['title', 'editor', 'thumbnail'], $type['cpt_args']['supports']);
        $this->assertTrue($type['cpt_args']['hierarchical']);
    }

    public function test_has_returns_correct_boolean(): void
    {
        $registry = VirtualPostTypeRegistry::instance();

        $this->assertFalse($registry->has('nonexistent'));

        $registry->register('test', []);

        $this->assertTrue($registry->has('test'));
    }
}
