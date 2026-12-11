<?php

/**
 * Per-test world shared by the WordPress, WooCommerce and Razorpay stand-ins.
 */
final class RzpTestSuite
{
    /** @var RzpTestSuite */
    private static $current;

    /** @var RazorpaySpy */
    public $spy;

    /** @var FakeRazorpayApi */
    public $api;

    public $hposEnabled = false;

    public $postMeta = array();

    public $orderItems = array();

    public $productLength = array();

    public $subscriptionsForOrder = array();

    public $logs = array();

    public static function setup(): self
    {
        self::$current      = new self();
        self::$current->spy = new RazorpaySpy();
        self::$current->api = new FakeRazorpayApi(self::$current->spy);

        return self::$current;
    }

    public static function current(): self
    {
        return self::$current;
    }

    public function expectSubscriptionOrder(int $orderId, int $productId, int $length, int $interval): FakeWcSubscription
    {
        $this->orderItems[$orderId] = array(
            array('product_id' => $productId, 'qty' => 1, 'name' => 'Box'),
        );

        $this->productLength[$productId] = $length;

        $subscription                   = new FakeWcSubscription();
        $subscription->billingInterval  = $interval;
        $subscription->parent           = new WC_Order($orderId);

        $this->subscriptionsForOrder[$orderId] = array($subscription);

        return $subscription;
    }

    public function expectRazorpaySubscriptionOnOrder(int $orderId, string $razorpaySubscriptionId): void
    {
        $this->postMeta[$orderId]['razorpay_subscription_id'] = array($razorpaySubscriptionId);
    }

    /**
     * An order that will reach the gateway without a WooCommerce subscription
     * attached, which is the path that used to dereference false.
     */
    public function expectSubscriptionProductWithoutWooSubscription(int $orderId, int $productId, int $length): void
    {
        $this->orderItems[$orderId] = array(
            array('product_id' => $productId, 'qty' => 1, 'name' => 'Box'),
        );

        $this->productLength[$productId] = $length;

        $this->subscriptionsForOrder[$orderId] = array();
    }

    public function replyWithFailure(string $operation, string $message): void
    {
        $this->spy->failures[$operation] = $message;
    }
}

/**
 * Records every outbound Razorpay call, so "no call" is an asserted empty array.
 */
final class RazorpaySpy
{
    public $calls = array();

    public $failures = array();

    public $subscriptionStatus = 'active';

    public function record(string $operation, $payload): void
    {
        $this->calls[$operation][] = $payload;

        if (isset($this->failures[$operation]))
        {
            throw new Exception($this->failures[$operation]);
        }
    }
}

final class FakeRazorpayApi
{
    public $subscription;

    public $plan;

    public $customer;

    public function __construct(RazorpaySpy $spy)
    {
        $this->subscription = new FakeRazorpayResource('subscription', $spy);
        $this->plan         = new FakeRazorpayResource('plan', $spy);
        $this->customer     = new FakeRazorpayResource('customer', $spy);
    }
}

final class FakeRazorpayResource
{
    private $name;

    private $spy;

    public function __construct(string $name, RazorpaySpy $spy)
    {
        $this->name = $name;
        $this->spy  = $spy;
    }

    public function create($payload)
    {
        $this->spy->record($this->name . '.create', $payload);

        return array('id' => $this->name . '_test');
    }

    public function fetch($id)
    {
        $this->spy->record($this->name . '.fetch', $id);

        return new FakeRazorpaySubscription($this->spy);
    }
}

final class FakeRazorpaySubscription
{
    public $status;

    private $spy;

    public function __construct(RazorpaySpy $spy)
    {
        $this->spy    = $spy;
        $this->status = $spy->subscriptionStatus;
    }

    public function cancel($options)
    {
        $this->spy->record('subscription.cancel', $options);
    }

    public function pause($options)
    {
        $this->spy->record('subscription.pause', $options);
    }

    public function resume($options)
    {
        $this->spy->record('subscription.resume', $options);
    }
}

final class FakeWcSubscription
{
    public $billingInterval = 1;

    public $status = 'active';

    public $parent;

    public $notes = array();

    public function get_billing_period()
    {
        return 'month';
    }

    public function get_billing_interval()
    {
        return $this->billingInterval;
    }

    public function get_total()
    {
        return 500;
    }

    public function get_status()
    {
        return $this->status;
    }

    public function get_parent()
    {
        return $this->parent;
    }

    public function add_order_note($note, $isCustomerNote = 0)
    {
        $this->notes[] = array('note' => $note, 'customer' => $isCustomerNote);
    }
}

final class FakeWcSession
{
    public $values = array();

    public function set($key, $value)
    {
        $this->values[$key] = $value;
    }
}

final class FakeWcLogger
{
    public function log($level, $message, $context = array())
    {
        RzpTestSuite::current()->logs[] = array('level' => $level, 'message' => $message);
    }
}
