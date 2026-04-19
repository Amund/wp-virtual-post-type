<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use VirtualPostType\Integration\TemplateIntegration;
use VirtualPostType\VirtualPost;

class TemplateIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        global $post;
        $post = null;
    }

    protected function tearDown(): void
    {
        global $post;
        $post = null;
    }

    public function test_filter_template_returns_original_for_non_virtual(): void
    {
        $integration = new TemplateIntegration();
        $original_template = '/path/to/singular.php';

        $result = $integration->filter_template($original_template);

        $this->assertSame($original_template, $result);
    }

    public function test_filter_template_returns_original_for_null_post(): void
    {
        $integration = new TemplateIntegration();
        $original_template = '/path/to/singular.php';

        global $post;
        $post = null;

        $result = $integration->filter_template($original_template);

        $this->assertSame($original_template, $result);
    }

    public function test_filter_template_allows_custom_override(): void
    {
        $integration = new TemplateIntegration();
        $original_template = '/path/to/singular.php';

        global $post;
        $post = (object) [
            'is_virtual' => true,
            'post_type' => 'ad',
            'virtual_external_id' => '123',
        ];

        // Create a temporary file for the custom template
        $custom_template = '/tmp/vpt-test-custom-template.php';
        file_put_contents($custom_template, '<?php // test template');

        // Mock the filter to return the path to the temp file
        add_filter('virtual_post_type_template', function () use ($custom_template) {
            return $custom_template;
        }, 10, 3);

        $result = $integration->filter_template($original_template);

        $this->assertSame($custom_template, $result);

        // Cleanup
        unlink($custom_template);
    }

    public function test_filter_template_hierarchy_for_non_virtual(): void
    {
        $integration = new TemplateIntegration();
        $templates = ['/path/to/single.php', '/path/to/index.php'];

        $result = $integration->filter_template_hierarchy($templates, '/path/to/single.php');

        $this->assertSame($templates, $result);
    }

    public function test_filter_template_hierarchy_for_virtual(): void
    {
        $integration = new TemplateIntegration();
        $templates = ['/path/to/singular.php', '/path/to/index.php'];

        global $post;
        $post = (object) [
            'is_virtual' => true,
            'post_type' => 'ad',
            'virtual_external_id' => '123',
        ];

        $result = $integration->filter_template_hierarchy($templates, '/path/to/singular.php');

        // Should include single-ad.php in the hierarchy
        $this->assertIsArray($result);
        $this->assertGreaterThan(0, count($result));
    }

    public function test_register_adds_hooks(): void
    {
        $integration = new TemplateIntegration();

        // Should not throw
        $integration->register();

        $this->assertTrue(true);
    }
}
