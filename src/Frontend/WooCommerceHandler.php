<?php

namespace Electrascape\Frontend;

class WooCommerceHandler
{
    public function register()
    {
        add_action('wp_ajax_woocommerce_add_to_cart', [$this, 'handleAjaxAddToCart']);
        add_action('wp_ajax_nopriv_woocommerce_add_to_cart', [$this, 'handleAjaxAddToCart']);
        add_filter('woocommerce_add_cart_item_data', [$this, 'addCustomCartItemData'], 10, 3);
        add_action('woocommerce_before_calculate_totals', [$this, 'setCustomPriceAndTitle'], 20, 1);
        add_filter('woocommerce_cart_item_name', [$this, 'setDynamicCartItemName'], 10, 3);
        add_filter('woocommerce_get_item_data', [$this, 'displayServiceDetailsInCart'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'saveDetailsToOrder'], 10, 4);
    }

    public function handleAjaxAddToCart()
    {

        $product_id = apply_filters('woocommerce_add_to_cart_product_id', absint($_POST['product_id']));
        $quantity = empty($_POST['quantity']) ? 1 : wc_stock_amount($_POST['quantity']);
        $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity);

        if ($passed_validation && \WC()->cart->add_to_cart($product_id, $quantity)) {
            error_log('AJAX: Product ' . $product_id . ' added successfully.');
            wp_send_json_success();
        } else {
            error_log('AJAX ERROR: Product ' . $product_id . ' failed validation or add_to_cart.');
            wp_send_json_error();
        }
        wp_die();
    }

    public function addCustomCartItemData($cart_item_data, $product_id, $variation_id)
    {

        $product = wc_get_product($product_id);
        $service_title = $product ? $product->get_name() : 'Service';

        if (isset($_POST['dynamic_price'])) {
            $cart_item_data['custom_price'] = (float) $_POST['dynamic_price'];
            $cart_item_data['service_full_title'] = $service_title; // ✅ Save to session
            $cart_item_data['service_address'] = sanitize_text_field($_POST['service_address']);
            $cart_item_data['date'] = sanitize_text_field($_POST['date']);
            $cart_item_data['note'] = sanitize_textarea_field($_POST['note']);
            $cart_item_data['unique_key'] = md5(microtime() . rand());
        }
        return $cart_item_data;
    }

    public function setCustomPriceAndTitle($cart)
    {
        if (is_admin() && !defined('DOING_AJAX')) return;

        foreach ($cart->get_cart() as $cart_item) {
            // 1. Override the Price
            if (isset($cart_item['custom_price'])) {
                $cart_item['data']->set_price($cart_item['custom_price']);
            }

            // 2. Override the Title
            if (!empty($cart_item['service_full_title'])) {
                $cart_item['data']->set_name($cart_item['service_full_title']);
            }
        }
    }

    public function saveDetailsToOrder($item, $cart_item_key, $values, $order)
    {
        // 1. Set the Title permanently
        if (!empty($values['service_full_title'])) {
            $item->set_name($values['service_full_title']);
        }

        // 2. Save Address ONCE
        // Using service_address as the single source of truth
        if (!empty($values['service_address'])) {
            $item->add_meta_data(__('Service Address', 'electrascape'), $values['service_address'], true);
        }

        // 3. Save other fields
        if (!empty($values['date'])) {
            $item->add_meta_data(__('Scheduled Date', 'electrascape'), $values['date'], true);
        }
        if (!empty($values['note'])) {
            $item->add_meta_data(__('Special Notes', 'electrascape'), $values['note'], true);
        }
    }

    public function setDynamicCartItemName($name, $cart_item, $cart_item_key)
    {
        if (!empty($cart_item['service_full_title'])) {
            $custom_title = $cart_item['service_full_title'];
            if (strpos($name, '</a>') !== false) {
                $permalink = $cart_item['data']->get_permalink($cart_item);
                return sprintf('<a href="%s">%s</a>', esc_url($permalink), esc_html($custom_title));
            }
            return esc_html($custom_title);
        }
        return $name;
    }

    public function displayServiceDetailsInCart($item_data, $cart_item)
    {
        if (isset($cart_item['service_address'])) {
            $item_data[] = ['name' => 'Service Address', 'value' => $cart_item['service_address']];
        }
        return $item_data;
    }
}
