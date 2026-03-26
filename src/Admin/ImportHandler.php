<?php

namespace Electrascape\Admin;

class ImportHandler
{
    public function register()
    {
        add_action('wp_ajax_electra_upload_csv', [$this, 'uploadCsv']);
        add_action('wp_ajax_electra_import_chunk', [$this, 'importChunk']);
    }

    public function uploadCsv()
    {
        check_ajax_referer('electra_import_nonce');

        if (!isset($_FILES['csv_file'])) {
            wp_send_json_error("No file uploaded.");
        }

        $file = $_FILES['csv_file'];
        $upload_dir = wp_upload_dir()['basedir'] . "/electrascape-imports";

        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }

        $target = $upload_dir . "/" . time() . "-" . basename($file['name']);

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            wp_send_json_error("Failed to save file.");
        }

        $count = 0;
        if (($h = fopen($target, "r")) !== false) {
            while (fgetcsv($h) !== false) {
                $count++;
            }
            fclose($h);
        }

        $count = $count - 1; // Subtract header

        wp_send_json_success([
            "file" => $target,
            "total_rows" => $count
        ]);
    }

    public function importChunk()
    {
        check_ajax_referer('electra_import_nonce');
        global $wpdb;

        $file = sanitize_text_field($_POST['file']);
        $offset = intval($_POST['offset']);
        $limit = 1000; // Processes 1000 rows at a time

        if (!file_exists($file)) {
            wp_send_json_error("File missing.");
        }

        $handle = fopen($file, "r");
        fgetcsv($handle); // Skip header

        // Fast-forward to the current offset
        for ($i = 0; $i < $offset; $i++) {
            fgetcsv($handle);
        }

        $rowsInserted = 0;
        $table = $wpdb->prefix . "electra_pricing";

        // Start transaction for better performance with large datasets
        $wpdb->query('START TRANSACTION');

        while ($rowsInserted < $limit && ($row = fgetcsv($handle))) {
            // Map data starting at index 3 to skip First, Last, Email
            $db = [
                "house"             => $row[3],
                "street"            => $row[4],
                "city"              => $row[5],
                "state"             => $row[6],
                "zipcode"           => $row[7],
                "acreage"           => $row[8],
                "basic"             => $this->num($row[9]),
                "beefy"             => $this->num($row[10]),
                "deluxe"            => $this->num($row[11]),
                "lawn_cut"          => $this->num($row[12]),
                "lawn_cut_weed"     => $this->num($row[13]),
                "lawn_dethatch"     => $this->num($row[14]),
                "lawn_aeration"     => $this->num($row[15]),
                "soil_test"         => $this->num($row[16]),
                "weed_prevention"   => $this->num($row[17]),
                "fertilization"     => $this->num($row[18]),
                "std_seed"          => $this->num($row[19]),
                "over_seed"         => $this->num($row[20]),
                "hedge_trimming"    => $this->num($row[21]),
                "small_bush_rem"    => $this->num($row[22]),
                "large_bush_rem"    => $this->num($row[23]),
                "small_bush_ins"    => $this->num($row[24]),
                "large_bush_ins"    => $this->num($row[25]),
                "spring_cleanup"    => $this->num($row[26]),
                "fall_cleanup"      => $this->num($row[27]),
                "black_mulch"       => $this->num($row[28]),
                "natural_mulch"     => $this->num($row[29]),
                "top_soil"          => $this->num($row[30]),
                "walkway_sealing"   => $this->num($row[31]),
                "walkway_deweeding" => $this->num($row[32]),
                "bed_deweeding"     => $this->num($row[33]),
                "barrel_install"    => $this->num($row[34]),
                "steel_reel_ins"    => $this->num($row[35])
            ];

            $wpdb->insert($table, $db);
            $rowsInserted++;
        }

        $wpdb->query('COMMIT'); // Finalize the 1000-row batch
        fclose($handle);

        // Continue or finish logic
        if ($rowsInserted < $limit) {
            wp_send_json_success(["finished" => true]);
        } else {
            wp_send_json_success(["finished" => false, "next" => $offset + $rowsInserted]);
        }
    }

    private function num($value)
    {
        $v = trim($value);
        if ($v === "" || strtolower($v) === "na" || $v === "$") return null;

        // Remove currency symbols or commas before conversion
        $v = str_replace(['$', ','], '', $v);
        return is_numeric($v) ? floatval($v) : null;
    }
}
