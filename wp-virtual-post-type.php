<?php

/**
 * Plugin Name:       Virtual Post Type
 * Description:       Serve virtual (non-database) content by injecting it dynamically into the WordPress query cycle.
 * Requires at least: 6.4
 * Requires PHP:      8.3
 * Author:            Dimitri Avenel
 * License:           MIT
 */

if (!defined('ABSPATH')) {
    exit;
}

define('VPT_PATH', plugin_dir_path(__FILE__));
define('VPT_URL', plugin_dir_url(__FILE__));

if (file_exists(VPT_PATH . 'vendor/autoload.php')) {
    require_once VPT_PATH . 'vendor/autoload.php';
}

use VirtualPostType\Plugin;

Plugin::instance()->init();
