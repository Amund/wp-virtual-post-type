<?php

declare(strict_types=1);

namespace VirtualPostType\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VirtualPostType\VirtualPostType;

class VirtualPostTypeTest extends TestCase
{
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

    public function test_register_returns_true(): void
    {
        $vpt = new VirtualPostType('ad', [
            'label' => 'Ads',
            'single_callback' => function (string $id) {
                return ['title' => "Ad {$id}"];
            },
        ]);

        $result = $vpt->register();

        $this->assertTrue($result);
    }

    public function test_register_returns_false_when_already_registered(): void
    {
        $vpt = new VirtualPostType('ad');
        $vpt->register();

        $result = $vpt->register();

        $this->assertFalse($result);
    }

    public function test_create_post_creates_wp_post(): void
    {
        $vpt = new VirtualPostType('ad');

        $post = $vpt->create_post(
            'ext-123',
            'Beautiful Apartment',
            'Full content',
            'Short excerpt',
            ['ville' => 'Nantes', 'prix' => 250000]
        );

        $this->assertInstanceOf(\WP_Post::class, $post);
        $this->assertSame('ext-123', $post->virtual_external_id);
        $this->assertSame('ad', $post->post_type);
        $this->assertSame('Beautiful Apartment', $post->post_title);
    }

    public function test_create_post_with_object_data(): void
    {
        $vpt = new VirtualPostType('ad');

        $ad = new class {
            public string $title = 'Test Ad';
            public int $price = 100000;
        };

        $post = $vpt->create_post('1', 'Test', '', '', $ad);

        $this->assertInstanceOf(\WP_Post::class, $post);
        $this->assertSame($ad, $post->virtual_data);
        $this->assertInstanceOf(get_class($ad), $post->virtual_data);
    }

    public function test_create_post_with_minimal_data(): void
    {
        $vpt = new VirtualPostType('ad');

        $post = $vpt->create_post('1', 'Title');

        $this->assertInstanceOf(\WP_Post::class, $post);
        $this->assertSame('1', $post->virtual_external_id);
        $this->assertSame('Title', $post->post_title);
        $this->assertSame('', $post->post_content);
    }

    public function test_constructor_accepts_archive_callback(): void
    {
        $vpt = new VirtualPostType('ad', [
            'archive_callback' => function (array $filters) {
                return ['total' => 10];
            },
        ]);

        $args = $vpt->get_args();

        $this->assertIsCallable($args['archive_callback']);
    }

    public function test_constructor_accepts_field_callbacks(): void
    {
        $vpt = new VirtualPostType('ad', [
            'title_callback' => fn($data) => $data->getTitle(),
            'content_callback' => fn($data) => $data->getContent(),
            'excerpt_callback' => fn($data) => $data->getExcerpt(),
        ]);

        $args = $vpt->get_args();

        $this->assertIsCallable($args['title_callback']);
        $this->assertIsCallable($args['content_callback']);
        $this->assertIsCallable($args['excerpt_callback']);
    }

    public function test_constructor_accepts_match_group(): void
    {
        $vpt = new VirtualPostType('ad', [
            'rewrite_rule' => '^(acheter|louer)/[^/]+/(\d+)/?$',
            'match_group' => 2,
        ]);

        $args = $vpt->get_args();

        $this->assertSame(2, $args['match_group']);
    }

    public function test_constructor_accepts_cpt_args(): void
    {
        $vpt = new VirtualPostType('ad', [
            'cpt_args' => [
                'supports' => ['title', 'editor'],
                'hierarchical' => true,
            ],
        ]);

        $args = $vpt->get_args();

        $this->assertSame(['title', 'editor'], $args['cpt_args']['supports']);
        $this->assertTrue($args['cpt_args']['hierarchical']);
    }
}
