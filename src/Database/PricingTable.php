<?php

namespace Electrascape\Database;

class PricingTable
{
    public function createTable()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'electra_pricing';
        $charset = $wpdb->get_charset_collate();


        $sql = "CREATE TABLE $table (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        house VARCHAR(50),
        street VARCHAR(255),
        city VARCHAR(100),
        state VARCHAR(100),
        zipcode VARCHAR(20),
        acreage VARCHAR(50),
        basic DECIMAL(10,2),
        beefy DECIMAL(10,2),
        deluxe DECIMAL(10,2),
        lawn_cut DECIMAL(10,2),
        lawn_cut_weed DECIMAL(10,2),
        lawn_dethatch DECIMAL(10,2),
        lawn_aeration DECIMAL(10,2),
        soil_test DECIMAL(10,2),
        weed_prevention DECIMAL(10,2),
        fertilization DECIMAL(10,2),
        std_seed DECIMAL(10,2),
        over_seed DECIMAL(10,2),
        hedge_trimming DECIMAL(10,2),
        small_bush_rem DECIMAL(10,2),
        large_bush_rem DECIMAL(10,2),
        small_bush_ins DECIMAL(10,2),
        large_bush_ins DECIMAL(10,2),
        spring_cleanup DECIMAL(10,2),
        fall_cleanup DECIMAL(10,2),
        black_mulch DECIMAL(10,2),
        natural_mulch DECIMAL(10,2),
        top_soil DECIMAL(10,2),
        walkway_sealing DECIMAL(10,2),
        walkway_deweeding DECIMAL(10,2),
        bed_deweeding DECIMAL(10,2),
        barrel_install DECIMAL(10,2),
        steel_reel_ins DECIMAL(10,2),
        subscription_options TEXT,
        service_type VARCHAR(100),
        additional_params TEXT,
        PRIMARY KEY (id),
        KEY idx_house (house),
        KEY idx_street (street),
        KEY idx_city (city),
        KEY idx_state (state),
        KEY idx_zipcode (zipcode),
        KEY idx_service_type (service_type)
    ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
