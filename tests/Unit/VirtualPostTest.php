<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VirtualPostType\VirtualPost;

class VirtualPostTest extends TestCase
{
    public function test_constructor_sets_all_properties(): void
    {
        $post = new VirtualPost(
            'ext-123',
            'ad',
            'Beautiful Apartment',
            'Full content here',
            'Short excerpt',
            ['price' => 250000, 'city' => 'Nantes'],
            ['ville' => 'Nantes', 'prix' => 250000],
            5,
            'acheter/'
        );

        $this->assertSame('ext-123', $post->get_external_id());
        $this->assertSame('ad', $post->get_post_type());
        $this->assertSame('Beautiful Apartment', $post->get_title());
        $this->assertSame('Full content here', $post->get_content());
        $this->assertSame('Short excerpt', $post->get_excerpt());
        $this->assertSame(5, $post->get_parent_id());
        $this->assertSame('acheter/', $post->get_parent_url());
    }

    public function test_get_data_returns_data_array(): void
    {
        $data = ['price' => 250000, 'city' => 'Nantes', 'rooms' => 3];
        $post = new VirtualPost('1', 'ad', 'Test', '', '', $data);

        $this->assertSame($data, $post->get_data());
    }

    public function test_get_data_path_with_dot_notation(): void
    {
        $data = [
            'ville' => ['value' => 'Nantes'],
            'prix' => ['value' => 250000],
            'surface' => '85',
        ];
        $post = new VirtualPost('1', 'ad', 'Test', '', '', $data);

        $this->assertSame('Nantes', $post->get_data_path('ville.value'));
        $this->assertSame(250000, $post->get_data_path('prix.value'));
        $this->assertSame('85', $post->get_data_path('surface'));
        $this->assertNull($post->get_data_path('nonexistent'));
        $this->assertSame('default', $post->get_data_path('nonexistent', 'default'));
    }

    public function test_get_meta_returns_all_or_single(): void
    {
        $meta = ['ville' => 'Nantes', 'prix' => 250000];
        $post = new VirtualPost('1', 'ad', 'Test', '', '', [], $meta);

        $this->assertSame($meta, $post->get_meta());
        $this->assertSame('Nantes', $post->get_meta('ville'));
        $this->assertSame(250000, $post->get_meta('prix'));
        $this->assertNull($post->get_meta('nonexistent'));
    }

    public function test_set_meta_adds_metadata(): void
    {
        $post = new VirtualPost('1', 'ad', 'Test');

        $this->assertNull($post->get_meta('new_key'));

        $post->set_meta('new_key', 'new_value');

        $this->assertSame('new_value', $post->get_meta('new_key'));
    }

    public function test_to_array_produces_wp_post_compatible_array(): void
    {
        $post = new VirtualPost('ext-456', 'ad', 'Test Property', 'Content', 'Excerpt', ['price' => 100]);

        $array = $post->to_array();

        $this->assertArrayHasKey('ID', $array);
        $this->assertArrayHasKey('post_type', $array);
        $this->assertArrayHasKey('post_status', $array);
        $this->assertArrayHasKey('is_virtual', $array);
        $this->assertArrayHasKey('virtual_external_id', $array);
        $this->assertArrayHasKey('virtual_data', $array);
        $this->assertArrayHasKey('virtual_meta', $array);

        $this->assertSame(0, $array['ID']);
        $this->assertSame('ad', $array['post_type']);
        $this->assertSame('publish', $array['post_status']);
        $this->assertTrue($array['is_virtual']);
        $this->assertSame('ext-456', $array['virtual_external_id']);
        $this->assertSame(['price' => 100], $array['virtual_data']);
    }

    public function test_to_array_includes_title_and_slug(): void
    {
        $post = new VirtualPost('12345', 'ad', 'My Beautiful Home');

        $array = $post->to_array();

        $this->assertSame('My Beautiful Home', $array['post_title']);
        $this->assertStringContainsString('12345', $array['post_name']);
        $this->assertStringContainsString('my-beautiful-home', $array['post_name']);
    }

    public function test_to_array_with_parent(): void
    {
        $post = new VirtualPost('1', 'ad', 'Test', '', '', [], [], 10, '');

        $array = $post->to_array();

        $this->assertSame(10, $array['post_parent']);
    }

    public function test_to_array_with_parent_url(): void
    {
        $post = new VirtualPost('1', 'ad', 'Test', '', '', [], [], 0, 'acheter/');

        $array = $post->to_array();

        $this->assertStringContainsString('acheter', $array['guid']);
    }

    public function test_to_array_with_guid_override(): void
    {
        $post = new VirtualPost('1', 'ad', 'Test');
        $post->set_guid('https://external-api.com/properties/1');

        $array = $post->to_array();

        $this->assertSame('https://external-api.com/properties/1', $array['guid']);
    }

    public function test_to_array_with_post_name_override(): void
    {
        $post = new VirtualPost('1', 'ad', 'Test');
        $post->set_post_name('custom-slug');

        $array = $post->to_array();

        $this->assertSame('custom-slug', $array['post_name']);
    }

    public function test_to_wp_post_creates_wp_post_instance(): void
    {
        $post = new VirtualPost('1', 'ad', 'Test');

        $wp_post = $post->to_wp_post();

        $this->assertInstanceOf(\WP_Post::class, $wp_post);
        $this->assertSame('Test', $wp_post->post_title);
        $this->assertSame('ad', $wp_post->post_type);
        $this->assertTrue($wp_post->is_virtual);
    }

    public function test_default_values(): void
    {
        $post = new VirtualPost('1', 'ad', 'Minimal');

        $this->assertSame('', $post->get_content());
        $this->assertSame('', $post->get_excerpt());
        $this->assertSame([], $post->get_data());
        $this->assertSame([], $post->get_meta());
        $this->assertSame(0, $post->get_parent_id());
        $this->assertSame('', $post->get_parent_url());
    }
}
