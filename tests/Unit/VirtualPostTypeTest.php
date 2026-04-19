<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VirtualPostType\VirtualPost;
use VirtualPostType\VirtualPostType;
use VirtualPostType\VirtualPostTypeRegistry;

class VirtualPostTypeTest extends TestCase
{
    protected function setUp(): void
    {
        vpt_clear_registry_types();
    }

    protected function tearDown(): void
    {
        vpt_clear_registry_types();
    }

    public function test_constructor_sets_type_and_query_var(): void
    {
        $vpt = new VirtualPostType('ad');

        $this->assertSame('ad', $vpt->get_type());
        $this->assertSame('virtual_ad', $vpt->get_query_var());
    }

    public function test_constructor_sanitizes_type(): void
    {
        $vpt = new VirtualPostType('My_Ad-Type!');

        $this->assertSame('my_ad-type', $vpt->get_type());
    }

    public function test_constructor_applies_defaults(): void
    {
        $vpt = new VirtualPostType('test');
        $args = $vpt->get_args();

        $this->assertSame('Test', $args['label']);
        $this->assertTrue($args['public']);
        $this->assertFalse($args['has_archive']);
        $this->assertNull($args['single_callback']);
    }

    public function test_constructor_accepts_custom_args(): void
    {
        $vpt = new VirtualPostType('listing', [
            'label' => 'My Listings',
            'has_archive' => true,
        ]);
        $args = $vpt->get_args();

        $this->assertSame('My Listings', $args['label']);
        $this->assertTrue($args['has_archive']);
    }

    public function test_register_registers_with_registry(): void
    {
        $vpt = new VirtualPostType('ad', [
            'label' => 'Ads',
            'single_callback' => function (string $id) {
                return ['title' => "Ad {$id}"];
            },
        ]);

        $result = $vpt->register();

        $this->assertTrue($result);
        $this->assertTrue($vpt->is_registered());
        $this->assertTrue(VirtualPostTypeRegistry::instance()->has('ad'));
    }

    public function test_register_returns_false_when_already_registered(): void
    {
        $vpt = new VirtualPostType('ad');
        $vpt->register();

        $result = $vpt->register();

        $this->assertFalse($result);
    }

    public function test_create_post_creates_virtual_post(): void
    {
        $vpt = new VirtualPostType('ad', [
            'meta_mapping' => [
                'ville' => 'ville.value',
                'prix' => 'prix.value',
            ],
        ]);

        $post = $vpt->create_post(
            'ext-123',
            'Beautiful Apartment',
            'Full content',
            'Short excerpt',
            ['ville' => ['value' => 'Nantes'], 'prix' => ['value' => 250000]],
            5,
            'acheter/'
        );

        $this->assertInstanceOf(VirtualPost::class, $post);
        $this->assertSame('ext-123', $post->get_external_id());
        $this->assertSame('ad', $post->get_post_type());
        $this->assertSame('Beautiful Apartment', $post->get_title());
        $this->assertSame('Nantes', $post->get_meta('ville'));
        $this->assertSame(250000, $post->get_meta('prix'));
        $this->assertSame(5, $post->get_parent_id());
        $this->assertSame('acheter/', $post->get_parent_url());
    }

    public function test_create_post_with_minimal_data(): void
    {
        $vpt = new VirtualPostType('ad');

        $post = $vpt->create_post('1', 'Title');

        $this->assertInstanceOf(VirtualPost::class, $post);
        $this->assertSame('1', $post->get_external_id());
        $this->assertSame('Title', $post->get_title());
        $this->assertSame('', $post->get_content());
        $this->assertSame([], $post->get_meta());
    }

    public function test_get_args_returns_full_args(): void
    {
        $vpt = new VirtualPostType('test', [
            'label' => 'Test Label',
            'rewrite' => ['slug' => 'custom', 'with_front' => true],
        ]);

        $args = $vpt->get_args();

        $this->assertSame('Test Label', $args['label']);
        $this->assertSame('custom', $args['rewrite']['slug']);
        $this->assertTrue($args['rewrite']['with_front']);
    }
}
