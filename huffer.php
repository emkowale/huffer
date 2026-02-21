<?php
/*
 * Version: 1.0.3
 * Plugin Name: Huffer
 * Description: Affiliate commission reporting for WooCommerce.
 * Author: Eric Kowalewski
 * Plugin URI: https://github.com/emkowale/huffer
 * Update URI: https://github.com/emkowale/huffer
 */
if (!defined('ABSPATH')) exit;
define('HUFFER_VERSION','1.0.3');
define('HUFFER_OPT_KEY','huffer_settings');
define('HUFFER_CAP','manage_woocommerce');
define('HUFFER_FUZZY_CUTOFF','2025-11-01');
define('HUFFER_REPO','emkowale/huffer');
define('HUFFER_UPDATE_TRANSIENT','huffer_github_update');
define('HUFFER_PATH', plugin_dir_path(__FILE__));
define('HUFFER_URL', plugin_dir_url(__FILE__));
require HUFFER_PATH.'includes/common.php';
require HUFFER_PATH.'includes/updates.php';
require HUFFER_PATH.'includes/activation.php';
require HUFFER_PATH.'includes/admin-ui.php';
require HUFFER_PATH.'includes/affiliates.php';
require HUFFER_PATH.'includes/commissions.php';
require HUFFER_PATH.'includes/user-roles.php';
require HUFFER_PATH.'includes/materials.php';
require HUFFER_PATH.'includes/report.php';
register_activation_hook(__FILE__,'huffer_activate');
add_action('admin_menu','huffer_menu');
add_action('admin_init','huffer_maybe_upgrade');
add_action('admin_enqueue_scripts','huffer_enqueue');
add_filter('site_transient_update_plugins','huffer_check_for_updates');
add_filter('plugins_api','huffer_plugin_info',10,3);
