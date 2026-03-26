<?php

namespace Electrascape\Admin;

use Electrascape\Admin\Pages\DashboardPage;
use Electrascape\Admin\Pages\ManageAddressPage;

class Menu
{

    private $plugin_file;

    public function __construct($plugin_file = null)
    {
        // If provided, use it; otherwise fallback to main plugin file
        $this->plugin_file = $plugin_file ?: __DIR__ . '/../../../../electrascape-service-pricing.php';
    }

    public function register()
    {
        add_action('admin_menu', [$this, 'addMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
    }

    public function addMenu()
    {
        add_menu_page(
            'Electrascape Pricing',
            'Electrascape Pricing',
            'manage_options',
            'electrascape_pricing',
            [new DashboardPage(), 'render'],
            'dashicons-money-alt',
            6
        );

        add_submenu_page(
            'electrascape_pricing',
            'Manage Addresses',
            'Manage Addresses',
            'manage_options',
            'electrascape_addresses',
            [new ManageAddressPage(), 'render']
        );
    }

    public function enqueueAdminAssets($hook)
    {
        error_log("Admin enqueue hook: " . $hook);

        $allowed_hooks = [
            'toplevel_page_electrascape_pricing',
            'electrascape-pricing_page_electrascape_addresses'
        ];

        if (!in_array($hook, $allowed_hooks)) {
            error_log("Not a plugin page, skipping enqueue.");
            return;
        }

        // Use main plugin file for correct base URL
        $css_url = plugin_dir_url($this->plugin_file) . 'assets/css/electra-admin.css';

        error_log("Enqueueing CSS: " . $css_url);

        wp_enqueue_style(
            'electrascape-admin-css',
            $css_url,
            [],
            '1.0.0'
        );
    }
}
