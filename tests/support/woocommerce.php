<?php

namespace Automattic\WooCommerce\Utilities
{
    class OrderUtil
    {
        public static function custom_orders_table_usage_is_enabled()
        {
            return \RzpTestSuite::current()->hposEnabled;
        }
    }
}

namespace
{
    class WC_Order
    {
        private $id;

        public function __construct($id)
        {
            $this->id = $id;
        }

        public function get_id()
        {
            return $this->id;
        }

        public function get_items()
        {
            return RzpTestSuite::current()->orderItems[$this->id];
        }

        public function get_item_count()
        {
            return count($this->get_items());
        }

        public function get_meta($key)
        {
            return get_post_meta($this->id, $key, true);
        }
    }

    class WC_Subscriptions_Product
    {
        public static function get_length($productId)
        {
            return RzpTestSuite::current()->productLength[$productId];
        }

        public static function get_sign_up_fee($productId)
        {
            return 0;
        }

        public static function get_trial_length($productId)
        {
            return 0;
        }

        public static function get_first_renewal_payment_time($productId)
        {
            return 0;
        }
    }

    function wc_get_order($orderId)
    {
        return new WC_Order($orderId);
    }

    function wc_get_product($productId)
    {
        return new stdClass();
    }

    function wc_get_logger()
    {
        return new FakeWcLogger();
    }

    function wcs_get_subscriptions_for_order($orderId)
    {
        return RzpTestSuite::current()->subscriptionsForOrder[$orderId] ?? array();
    }

    function wcs_get_price_including_tax($product, $args = array())
    {
        return $args['price'];
    }

    function get_woocommerce_currency()
    {
        return 'INR';
    }

    $GLOBALS['woocommerce'] = (object) array('session' => new FakeWcSession());
}
