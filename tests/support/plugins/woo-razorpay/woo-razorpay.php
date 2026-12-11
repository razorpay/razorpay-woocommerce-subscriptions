<?php

class WC_Payment_Gateway
{
    public $settings = array();
}

class WC_Razorpay extends WC_Payment_Gateway
{
    public function __construct($hooks = true)
    {
    }

    public function getRazorpayApiInstance()
    {
        return RzpTestSuite::current()->api;
    }

    public function getCustomerInfo($order)
    {
        return array('name' => 'Test Customer');
    }

    public function getSetting($key)
    {
        return '';
    }
}

class RZP_Webhook
{
}
