<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VirtualPostType\Plugin;
use VirtualPostType\VirtualPostTypeRegistry;

class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        vpt_reset_singletons(Plugin::class);
        vpt_clear_registry_types();
    }

    public function test_instance_returns_singleton(): void
    {
        $instance1 = Plugin::instance();
        $instance2 = Plugin::instance();

        $this->assertSame($instance1, $instance2);
    }

    public function test_init_does_not_throw(): void
    {
        $plugin = Plugin::instance();

        // Should not throw any exceptions
        $plugin->init();

        $this->assertTrue(true);
    }

    public function test_flush_rewrite_rules_does_not_throw(): void
    {
        $plugin = Plugin::instance();

        // Should not throw any exceptions
        $plugin->flush_rewrite_rules();

        $this->assertTrue(true);
    }

    public function test_flush_rewrite_rules_late_does_not_throw(): void
    {
        $plugin = Plugin::instance();

        // First call
        $plugin->flush_rewrite_rules_late();
        // Second call (should be a no-op due to static $flushed)
        $plugin->flush_rewrite_rules_late();

        $this->assertTrue(true);
    }

    public function test_template_integration_is_registered(): void
    {
        // After init, the template integration should have registered its hooks
        $plugin = Plugin::instance();
        $plugin->init();

        // Check that template_include filter is registered
        global $wp_filter;
        $this->assertArrayHasKey('template_include', $wp_filter ?? []);
    }
}
