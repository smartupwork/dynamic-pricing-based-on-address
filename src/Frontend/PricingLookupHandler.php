<?php

namespace Electrascape\Frontend;



class PricingLookupHandler
{

    const AUTHORIZED_SENDER_EMAIL = 'info@baltistanorganichub.com';

    private $plugin_file;

    public function __construct($plugin_file)
    {
        $this->plugin_file = $plugin_file;
    }

    public function register()
    {

        add_action('wp_enqueue_scripts', [$this, 'enqueueFrontendAssets']);
        add_action('wp_ajax_electra_lookup_pricing', [$this, 'lookupPricing']);
        add_action('wp_ajax_nopriv_electra_lookup_pricing', [$this, 'lookupPricing']);

        add_action('wp_ajax_electra_send_estimate', [$this, 'sendEstimateRequest']);
        add_action('wp_ajax_nopriv_electra_send_estimate', [$this, 'sendEstimateRequest']);
    }

    /**
     * Enqueues frontend scripts and styles.
     */
    public function enqueueFrontendAssets()
    {
        // Temporarily remove the IF check to see if scripts appear
        // if (is_singular('service')) { 

        wp_enqueue_style(
            'electrascape-frontend-css',
            plugin_dir_url($this->plugin_file) . 'assets/css/electra-frontend.css',
            [],
            '1.0.1'
        );

        wp_enqueue_script(
            'electrascape-pricing-js',
            plugin_dir_url($this->plugin_file) . 'assets/js/electra-frontend.js',
            ['jquery'],
            '1.0.1',
            true
        );

        wp_localize_script('electrascape-pricing-js', 'electraPricing', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('electra_pricing_nonce')
        ]);
        // }
    }

    /**
     * Adds the "Get Pricing" button and the hidden modal HTML.
     * This hooks into 'the_content' but should be adapted based on where you want the button.
     */
    // electrascape-service-pricing/src/Frontend/PricingLookupHandler.php

    public static function renderPricingButton()
    {
        // Define the post type you are targeting
        $target_post_type = 'service';

        $plugin_file = defined('ELECTRASCAPE_SERVICE_PRICING_FILE')
            ? ELECTRASCAPE_SERVICE_PRICING_FILE
            : WP_PLUGIN_DIR . '/electrascape-service-pricing/electrascape-service-pricing.php';

        $post = get_post();

        // Early exit if we don't have a valid post or if it's not the target post type
        if (!$post || $post->post_type !== $target_post_type) {
            return;
        }

        // Use the post_name property, which is the URL slug (e.g., 'cut-trim')
        $service_slug = $post->post_name;

        // Load the modal HTML from a view file
        ob_start();
        // require plugin_dir_path($plugin_file) . 'views/frontend-modal.php';
        // $modal_html = ob_get_clean();

        // The button HTML - Corrected concatenation and added name="service_slug"
        $button_html = '
    <div class="search-wrapper">
        <form id="electra-address-form" class="search-container">
            <span class="search-icon-left">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#999" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </span>
            <input type="text" placeholder="Find services by address..." id="address-search" style="background-color: transparent;">
            
            <input type="hidden" id="electra-house" name="house">
            <input type="hidden" id="electra-street" name="street">
            <input type="hidden" id="electra-city" name="city">
            <input type="hidden" id="electra-state" name="state">
            <input type="hidden" id="electra-zipcode" name="zipcode">

            <input type="hidden" id="cache-house" name="cache_house">
            <input type="hidden" id="cache-street" name="cache_street">
            <input type="hidden" id="cache-city" name="cache_city">
            <input type="hidden" id="cache-state" name="cache_state">
            <input type="hidden" id="cache-zipcode" name="cache_zipcode">

            <input type="hidden" id="electra-service-slug" name="service_slug" value="' . esc_attr($service_slug) . '">

            <button type="submit" class="search-button" id="main-search-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </button>
        </form>
    </div>';

        echo $button_html;
    }

    /**
     * AJAX handler to lookup pricing based on address.
     */
    // electrascape-service-pricing/src/Frontend/PricingLookupHandler.php

    // ... existing code ...

    /**
     * AJAX handler to lookup pricing based on address and use indexed columns.
     */
    // public function lookupPricing()
    // {

    //     check_ajax_referer('electra_pricing_nonce', 'security');

    //     $service_column_map = [
    //         'lawn-de-thatch'   => 'lawn_dethatch',
    //         'lawn-aeration'    => 'lawn_aeration',
    //         'cut-trim'         => 'lawn_cut',
    //         'bush-removal'     => 'small_bush_rem',
    //         'bush-installation' => 'small_bush_ins',
    //         'basic-plan'       => 'basic',
    //         'seed-application' => 'standard_seed',
    //         'beefy-plan'       => 'beefy',
    //         'deluxe-plan'      => 'deluxe',
    //     ];

    //     // print_r($_POST);
    //     // exit;

    //     // Sanitize all inputs from the AJAX request
    //     $house        = sanitize_text_field($_POST['house']);
    //     $street       = sanitize_text_field($_POST['street']);
    //     $city         = sanitize_text_field($_POST['city']);
    //     $state        = sanitize_text_field($_POST['state']);
    //     $zipcode      = sanitize_text_field($_POST['zipcode']);
    //     $service_slug = sanitize_text_field($_POST['service_slug']);

    //     // --- STRICT CHECK: Ensure every address component is present ---
    //     if (empty($house) || empty($street) || empty($city) || empty($state) || empty($zipcode) || empty($service_slug)) {
    //         wp_send_json_error("Missing critical address details. Please select a specific house number from the list.");
    //     }

    //     $price_column = $service_column_map[$service_slug] ?? null;

    //     if (!$price_column) {
    //         wp_send_json_success(['status' => 'error', 'message' => 'Service not mapped.']);
    //     }

    //     global $wpdb;
    //     $table_name = $wpdb->prefix . 'electra_pricing';

    //     /**
    //      * ✅ THE RESILIENT QUERY:
    //      * We match exactly on House, City, State, and Zipcode.
    //      * We use a LIKE check for the Street to handle "Rd" vs "Road" vs "Avenue" mismatches.
    //      */
    //     $sql = $wpdb->prepare(
    //         "SELECT * FROM $table_name 
    //  WHERE house = %s 
    //  AND zipcode = %s 
    //  AND city = %s 
    //  AND (
    //     -- Check if Google's street (Lawrence Lane) contains the DB street (Lawrence)
    //     %s LIKE CONCAT('%%', street, '%%') 
    //     OR 
    //     -- OR check if DB street contains Google's street (for shorter names)
    //     street LIKE CONCAT('%%', %s, '%%')
    //  )
    //  LIMIT 1",
    //         $house,
    //         $zipcode,
    //         $city,
    //         $street, // This is "Lawrence Lane" from Google
    //         $street
    //     );

    //     $pricing_data = $wpdb->get_results($sql, ARRAY_A);

    //     // 1. ADDRESS FOUND IN DATABASE
    //     if ($pricing_data) {
    //         $data = $pricing_data[0];
    //         $service_price = $data[$price_column] ?? null;

    //         // A. PRICE IS PRESENT IN THE COLUMN
    //         if ($service_price !== null && $service_price !== '') {
    //             $service_post = get_page_by_path($service_slug, OBJECT, 'service');
    //             $display_category = 'Service';

    //             if ($service_post) {
    //                 $terms = wp_get_post_terms($service_post->ID, 'services-cat');
    //                 if (!empty($terms) && !is_wp_error($terms)) {
    //                     $display_category = $terms[0]->name;
    //                 }
    //             }

    //             wp_send_json_success([
    //                 'status'          => 'found',
    //                 'acreage'         => $data['acreage'] ?? null,
    //                 'address'         => trim($data['house'] . ' ' . $data['street'] . ', ' . $data['city'] . ' ' . $data['state']),
    //                 'category_name'   => $display_category,
    //                 'current_service' => [
    //                     'name'  => $price_column,
    //                     'price' => $service_price,
    //                     'label' => $service_post ? $service_post->post_title : ucwords(str_replace('-', ' ', $service_slug))
    //                 ],
    //                 'plans'           => [
    //                     'basic'  => $data['basic'] ?? null,
    //                     'beefy'  => $data['beefy'] ?? null,
    //                     'deluxe' => $data['deluxe'] ?? null,
    //                 ]
    //             ]);
    //         }
    //         // B. PRICE IS NULL/BLANK (Trigger Site Visit Request)
    //         else {
    //             wp_send_json_success([
    //                 'status'  => 'not_found',
    //                 'reason'  => 'blank_field',
    //                 'message' => 'This service requires a site visit to be priced accurately...'
    //             ]);
    //         }
    //     }
    //     // 2. ADDRESS NOT FOUND IN YOUR 150,000 RECORDS
    //     else {
    //         wp_send_json_success([
    //             'status'  => 'not_found',
    //             'reason'  => 'area_not_established',
    //             'message' => "We're sorry but we aren't yet established in your area..."
    //         ]);
    //     }
    // }

    public function lookupPricing()
    {
        check_ajax_referer('electra_pricing_nonce', 'security');

        $service_column_map = [
            'lawn-de-thatch'    => 'lawn_dethatch',
            'lawn-aeration'     => 'lawn_aeration',
            'cut-trim'          => 'lawn_cut',
            'soil-testing' => 'soil_test',
            'weed-defense' => 'weed_prevention',
            'fertilization' => 'fertilization',
            'trimming' => 'hedge_trimming',
            'spring-cleanup' => 'spring_cleanup',
            'fall-leaf-cleanup' => 'fall_cleanup',
            'walkway-deweeding' => 'walkway_deweeding',
            'walkway-joint-sealing' => 'walkway_sealing',
            'bed-deweeding' => 'bed_deweeding',
            'rainwater-barrel-install' => 'barrel_install',
            'steel-hose-reel-install' => 'steel_reel_ins',
            'bush-removal'     => 'small_bush_rem',
            'bush-installation' => 'small_bush_ins',
            'basic-plan'       => 'basic',
            'seed-application' => 'std_seed',
            'beefy-plan'       => 'beefy',
            'deluxe-plan'      => 'deluxe',
        ];

        $house        = sanitize_text_field($_POST['house']);
        $street       = sanitize_text_field($_POST['street']);
        $city         = sanitize_text_field($_POST['city']);
        $state        = sanitize_text_field($_POST['state']);
        $zipcode      = sanitize_text_field($_POST['zipcode']);
        $service_slug = sanitize_text_field($_POST['service_slug']);

        if (empty($house) || empty($street) || empty($city) || empty($state) || empty($zipcode) || empty($service_slug)) {
            wp_send_json_error("Missing critical address details.");
        }

        $price_column = $service_column_map[$service_slug] ?? null;

        if (!$price_column) {
            wp_send_json_success(['status' => 'error', 'message' => 'Service not mapped.']);
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'electra_pricing';

        $sql = $wpdb->prepare(
            "SELECT * FROM $table_name 
         WHERE house = %s 
         AND zipcode = %s 
         AND city = %s 
         AND (%s LIKE CONCAT('%%', street, '%%') OR street LIKE CONCAT('%%', %s, '%%'))
         LIMIT 1",
            $house,
            $zipcode,
            $city,
            $street,
            $street
        );

        $data = $wpdb->get_row($sql, ARRAY_A);

        if ($data) {
            $service_price = $data[$price_column] ?? null;

            // Gather ONLY relevant columns based on the specific page
            $extra_prices = [];
            if ($service_slug === 'bush-installation') {
                $extra_prices = [
                    'small_bush_ins' => $data['small_bush_ins'] ?? null,
                    'large_bush_ins' => $data['large_bush_ins'] ?? null,
                ];
            } elseif ($service_slug === 'bush-removal') {
                $extra_prices = [
                    'small_bush_rem' => $data['small_bush_rem'] ?? null,
                    'large_bush_rem' => $data['large_bush_rem'] ?? null,
                ];
            }elseif ($service_slug === 'cut-trim') {
                $extra_prices = [
                    'lawn_cut' => $data['lawn_cut'] ?? null,
                    'lawn_cut_weed' => $data['lawn_cut_weed'] ?? null,
                ];
            }elseif ($service_slug === 'seed-application') {
                $extra_prices = [
                    'std_seed' => $data['std_seed'] ?? null,
                    'over_seed' => $data['over_seed'] ?? null,
                ];
            }

           
            if ($service_price !== null && $service_price !== '') {
                $service_post = get_page_by_path($service_slug, OBJECT, 'service');
                $display_category = 'Service';

                if ($service_post) {
                    $terms = wp_get_post_terms($service_post->ID, 'services-cat');
                    if (!empty($terms) && !is_wp_error($terms)) {
                        $display_category = $terms[0]->name;
                    }
                }

                wp_send_json_success([
                    'status'          => 'found',
                    'acreage'         => $data['acreage'] ?? null,
                    'address'         => trim($data['house'] . ' ' . $data['street'] . ', ' . $data['city']),
                    'category_name'   => $display_category,
                    'extra_prices'    => $extra_prices, // Sends both small/large prices
                    'current_service' => [
                        'name'  => $price_column,
                        'price' => $service_price,
                        'label' => $service_post ? $service_post->post_title : ucwords(str_replace('-', ' ', $service_slug))
                    ],
                    'plans'           => [
                        'basic'  => $data['basic'] ?? null,
                        'beefy'  => $data['beefy'] ?? null,
                        'deluxe' => $data['deluxe'] ?? null,
                    ]
                ]);
            } else {
                wp_send_json_success([
                    'status'  => 'not_found',
                    'reason'  => 'blank_field',
                    'message' => 'This service requires a site visit to be priced accurately...'
                ]);
            }
        } else {
            wp_send_json_success([
                'status'  => 'not_found',
                'reason'  => 'area_not_established',
                'message' => "We're sorry but we aren't yet established in your area..."
            ]);
        }
    }


    public function sendEstimateRequest()
    {

        if (!check_ajax_referer('electra_pricing_nonce', 'security', false)) {
            wp_send_json_error(array('message' => 'Security check failed.'), 403);
            return;
        }



        $data = array(
            'first_name' => sanitize_text_field($_POST['first_name'] ?? ''),
            'last_name'  => sanitize_text_field($_POST['last_name'] ?? ''),
            'user_email' => sanitize_email($_POST['email'] ?? ''), // Safely retrieve email
            'notes'      => sanitize_textarea_field($_POST['notes'] ?? ''),
            'services'   => array_map('sanitize_text_field', (array) ($_POST['services'] ?? array())),

            'house'      => sanitize_text_field($_POST['house'] ?? ''),
            'street'     => sanitize_text_field($_POST['street'] ?? ''),
            'city'       => sanitize_text_field($_POST['city'] ?? ''),
            'state'      => sanitize_text_field($_POST['state'] ?? ''),
            'zipcode'    => sanitize_text_field($_POST['zipcode'] ?? ''),
            'service_slug' => sanitize_text_field($_POST['service_slug'] ?? ''),
        );




        if (empty($data['user_email']) || !is_email($data['user_email'])) {
            wp_send_json_error(array('message' => 'Required email address is missing or invalid.'), 400);
            return;
        }

        $address_components = array_filter([
            $data['house'],
            $data['street'],
            $data['city'],
            $data['state'],
            $data['zipcode']
        ]);
        $full_address = implode(', ', $address_components);


        $requested_service_name = !empty($data['service_slug'])
            ? ucwords(str_replace('-', ' ', $data['service_slug']))
            : 'N/A or Unknown';

        $selected_services = empty($data['services']) ? 'None specified' : implode(', ', $data['services']);

        $admin_content = "NEW ESTIMATE REQUEST:\n\n" .
            "Customer: {$data['first_name']} {$data['last_name']} ({$data['user_email']})\n" .
            "--- Address Details ---\n" .
            "Primary Service: {$requested_service_name}\n" .
            "Address: {$full_address}\n" . // <-- This is the fixed line
            "Selected Service: {$selected_services}\n" .
            "--- Notes ---\n" .
            "{$data['notes']}\n";

        $user_content = "Thank you, {$data['first_name']}! We successfully received your estimate request for the address **{$full_address}** and will review your details shortly. We will contact you by email within 1-2 business days.";

        // $admin_email = get_option('admin_email');
        $admin_email = 'tajammulhussain822@gmail.com';
        $admin_subject = 'New Estimate Request from Website';
        $user_subject = 'Your Electrascape Estimate Request Confirmation';

        // ==========================================================
        // >>> FIX: SET AUTHORIZED SENDER EMAIL & CONTENT TYPE <<<
        // ==========================================================

        // Use a filter to enforce the SMTP 'From' email (bypassing default WP email)
        $set_from_email = function ($email) {
            return self::AUTHORIZED_SENDER_EMAIL;
        };
        add_filter('wp_mail_from', $set_from_email);

        // Use a filter for HTML content type
        $set_content_type = function () {
            return 'text/html';
        };
        add_filter('wp_mail_content_type', $set_content_type);

        // 4. Send Confirmation Email to User
        // Note: The user email will appear to come from AUTHORIZED_SENDER_EMAIL

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Electrascape <info@electrascape.com>', // MUST be an email from your domain
            'Reply-To: ' . $data['user_email']
        );

        add_action('wp_mail_failed', function ($error) {
            error_log('WP_MAIL FAILED: ' . print_r($error, true));
        });

        // 3. Update the user confirmation email to use the same headers
        $user_sent = wp_mail($data['user_email'], $user_subject, nl2br($user_content), $headers);

        // 4. Update the admin email
        $admin_sent = wp_mail($admin_email, $admin_subject, nl2br($admin_content), $headers);

        $user_sent = wp_mail($data['user_email'], $user_subject, nl2br($user_content));

        add_action('wp_mail_failed', function ($error) {
            error_log('WP_MAIL FAILED: ' . print_r($error, true));
        });

        remove_filter('wp_mail_from', $set_from_email);
        remove_filter('wp_mail_content_type', $set_content_type);
        // ==========================================================

        // 7. Send JSON Response
        if ($admin_sent) {
            wp_send_json_success(array('message' => 'Estimate request sent successfully. Confirmation email status: ' . ($user_sent ? 'Sent' : 'Failed') . '.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to send estimate request to admin. Please check your mail logs.'), 500);
        }
    }
}
