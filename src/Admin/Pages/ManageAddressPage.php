<?php

namespace Electrascape\Admin\Pages;

class ManageAddressPage
{
    public function render()
    {
        require plugin_dir_path(__FILE__) . '../../../views/manage-address.php';
    }
}