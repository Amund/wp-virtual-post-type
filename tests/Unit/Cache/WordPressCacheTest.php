<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit\Cache;

use PHPUnit\Framework\TestCase;
use VirtualPostType\Cache\WordPressCache;

class WordPressCacheTest extends TestCase
{
    public function test_get_returns_default_when_cache_miss(): void
    {
        $cache = new WordPressCache();

        $result = $cache->get('nonexistent_key', 'default_value');

        $this->assertSame('default_value', $result);
    }

    public function test_get_returns_null_when_no_default(): void
    {
        $cache = new WordPressCache();

        $result = $cache->get('nonexistent_key');

        $this->assertNull($result);
    }

    public function test_set_returns_true(): void
    {
        $cache = new WordPressCache();

        $result = $cache->set('test_key', 'test_value', 60);

        $this->assertTrue($result);
    }

    public function test_delete_returns_true(): void
    {
        $cache = new WordPressCache();

        $result = $cache->delete('test_key');

        $this->assertTrue($result);
    }

    public function test_flush_returns_true(): void
    {
        $cache = new WordPressCache();

        $result = $cache->flush();

        $this->assertTrue($result);
    }

    public function test_uses_custom_group(): void
    {
        $cache = new WordPressCache('my_custom_group');

        // Use reflection to check the group property
        $reflection = new \ReflectionClass($cache);
        $property = $reflection->getProperty('group');
        $property->setAccessible(true);

        $this->assertSame('my_custom_group', $property->getValue($cache));
    }

    public function test_default_group_is_virtual_post_type(): void
    {
        $cache = new WordPressCache();

        $reflection = new \ReflectionClass($cache);
        $property = $reflection->getProperty('group');
        $property->setAccessible(true);

        $this->assertSame('virtual_post_type', $property->getValue($cache));
    }
}
