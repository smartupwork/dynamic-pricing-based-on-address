<?php

namespace Electrascape\Admin\Pages;

class DashboardPage
{
    public function render()
    {
        require plugin_dir_path(__FILE__) . '../../../views/dashboard.php';
    }
}