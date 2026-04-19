<?php

declare(strict_types=1);

namespace VirtualPostType\Integration;

use VirtualPostType\VirtualPostTypeRegistry;

/**
 * Template integration for virtual post types.
 *
 * This class hooks into WordPress's template hierarchy to ensure
 * that virtual posts use the correct template files. It also provides
 * a filter for overriding the template selection.
 */
final class TemplateIntegration
{
    /**
     * Register the template integration hooks.
     */
    public function register(): void
    {
        add_filter('template_include', [$this, 'filter_template'], 99);
        add_filter('single_template_hierarchy', [$this, 'filter_template_hierarchy'], 10, 2);
    }

    /**
     * Filter the template_include to allow template hierarchy to work normally.
     *
     * Virtual posts should follow the standard template hierarchy:
     * single-{post-type}.php -> singular.php -> index.php
     *
     * We don't bypass this filter with high priority - we let WordPress
     * resolve the template naturally.
     *
     * @param string $template The template file path.
     * @return string
     */
    public function filter_template(string $template): string
    {
        /** @var \WP_Post|null $post */
        global $post;

        // Only filter for virtual posts
        if ($post === null || !isset($post->is_virtual) || !$post->is_virtual) {
            return $template;
        }

        // Allow users to override the template
        $custom_template = apply_filters(
            'virtual_post_type_template',
            '',
            $post->post_type,
            $post->virtual_external_id ?? ''
        );

        if ($custom_template !== '' && file_exists($custom_template)) {
            return $custom_template;
        }

        return $template;
    }

    /**
     * Filter the template hierarchy to include virtual post type templates.
     *
     * @param string[] $templates List of template file paths.
     * @param string   $template  The template file path.
     * @return string[]
     */
    public function filter_template_hierarchy(array $templates, string $template): array
    {
        /** @var \WP_Post|null $post */
        global $post;

        if ($post === null || !isset($post->is_virtual) || !$post->is_virtual) {
            return $templates;
        }

        $post_type = $post->post_type;

        // Insert the virtual post type template early in the hierarchy
        $virtual_template = get_template_directory() . "/single-{$post_type}.php";
        if (file_exists($virtual_template)) {
            array_unshift($templates, $virtual_template);
        }

        // Also check child theme
        $child_template = get_stylesheet_directory() . "/single-{$post_type}.php";
        if (file_exists($child_template) && $child_template !== $virtual_template) {
            array_unshift($templates, $child_template);
        }

        return $templates;
    }
}
