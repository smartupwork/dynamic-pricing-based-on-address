<?php
/*
Plugin Name: Electrascape Service Pricing
Description: Pricing & estimate manager for Electrascape.
Version: 1.0
Author: Syed
*/

if (!defined('ABSPATH')) exit;

define('ELECTRASCAPE_SERVICE_PRICING_FILE', __FILE__);

require_once __DIR__ . '/autoload.php';

// Activation hook - only DB
register_activation_hook(__FILE__, function () {
    (new \Electrascape\Database\PricingTable())->createTable();
});

// Load plugin (menus and AJAX)
add_action('init', function () {
    (new \Electrascape\Admin\Menu(__FILE__))->register();
    (new \Electrascape\Admin\ImportHandler())->register();
    (new \Electrascape\Frontend\PricingLookupHandler(__FILE__))->register();
    (new \Electrascape\Frontend\WooCommerceHandler())->register();
});

function electrascape_include_estimate_modal()
{
    // Check if the current request is for the frontend
    if (! is_admin()) {
        // Define the path to the estimate modal view file
        $modal_path = plugin_dir_path(__FILE__) . 'views/estimate-modal.php';

        // Check if the file exists before including
        if (file_exists($modal_path)) {
            // Include the file to render the modal HTML into the page's output
            include_once($modal_path);
        }
    }
}

// Hook into a standard action that fires late on the frontend, like wp_footer
add_action('wp_footer', 'electrascape_include_estimate_modal');

add_action('wp_enqueue_scripts', 'electra_enqueue_frontend_logic');

function electra_enqueue_frontend_logic()
{
    wp_enqueue_script('electra-frontend-js', plugins_url('/js/electra-frontend.js', __FILE__), array('jquery'), '1.2', true);

    $user_data = [
        'isLoggedIn' => is_user_logged_in(),
        'house'      => '',
        'street'     => '',
        'city'       => '',
        'state'      => '',
        'zipcode'    => '',
        'full_address' => ''
    ];

    if (is_user_logged_in()) {
        $user_id = get_current_user_id();

        $addr_1  = get_user_meta($user_id, 'billing_address_1', true);
        $city    = get_user_meta($user_id, 'billing_city', true);
        $state   = get_user_meta($user_id, 'billing_state', true);
        $zipcode = get_user_meta($user_id, 'billing_postcode', true);

        $user_data['house']   = $addr_1;
        $user_data['city']    = $city;
        $user_data['state']   = $state;
        $user_data['zipcode'] = $zipcode;

        // FIX: Added $zipcode to the end of the string below
        if ($addr_1 && $city) {
            $user_data['full_address'] = $addr_1 . ', ' . $city . ' ' . $state . ' ' . $zipcode;
        }
    }

    wp_localize_script('electra-frontend-js', 'electraUserData', $user_data);
}
