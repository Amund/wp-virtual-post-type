<?php
/**
 * Plugin Name: Virtual Post Type
 * Plugin URI:  https://github.com/virtualposttype/wp-virtual-post-type
 * Description: Serve virtual (non-database) content by injecting it dynamically into the WordPress query cycle.
 * Version:     1.0.0
 * Author:      VirtualPostType Contributors
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: virtual-post-type
 * Requires at least: 6.4
 * Requires PHP:      8.2
 */

if (!defined('ABSPATH')) {
    exit;
}

define('VPT_VERSION', '1.0.0');
define('VPT_PATH', plugin_dir_path(__FILE__));
define('VPT_URL', plugin_dir_url(__FILE__));

require_once VPT_PATH . 'vendor/autoload.php';

use VirtualPostType\Plugin;

Plugin::instance()->init();
