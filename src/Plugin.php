<?php

declare(strict_types=1);

namespace VirtualPostType;

use VirtualPostType\Integration\TemplateIntegration;

/**
 * Plugin bootstrap class.
 *
 * Singleton that initializes all plugin components and hooks them
 * into the WordPress lifecycle at the appropriate points.
 */
final class Plugin
{
    private static ?self $instance = null;

    private TemplateIntegration $template_integration;

    private function __construct()
    {
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Initialize the plugin.
     */
    public function init(): void
    {
        $this->template_integration = new TemplateIntegration();
        $this->template_integration->register();

        $this->register_hooks();
    }

    /**
     * Register all plugin hooks.
     */
    private function register_hooks(): void
    {
        // Flush rewrite rules on activation/deactivation
        register_activation_hook(__FILE__, [$this, 'flush_rewrite_rules']);
        register_deactivation_hook(__FILE__, [$this, 'flush_rewrite_rules']);

        // Ensure rewrite rules are flushed after all CPTs are registered
        add_action('init', [$this, 'flush_rewrite_rules_late'], 20);
    }

    /**
     * Flush rewrite rules on activation/deactivation.
     */
    public function flush_rewrite_rules(): void
    {
        VirtualPostTypeRegistry::flush_rewrite_rules();
        flush_rewrite_rules();
    }

    /**
     * Late flush to ensure all registered CPTs have their rules.
     */
    public function flush_rewrite_rules_late(): void
    {
        static $flushed = false;

        if ($flushed) {
            return;
        }

        $flushed = true;

        // Only flush if there are registered types
        if (count(VirtualPostTypeRegistry::instance()->get_all()) > 0) {
            flush_rewrite_rules();
        }
    }
}
