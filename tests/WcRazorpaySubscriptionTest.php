<?php

use PHPUnit\Framework\TestCase;

final class WcRazorpaySubscriptionTest extends TestCase
{
    const ORDER_ID        = 101;
    const RAZORPAY_SUB_ID = 'sub_test';

    /**
     * @dataProvider subscriptionCancelledCases
     */
    public function testSubscriptionCancelled(Closure $prepare, array $want): void
    {
        $this->assertSame($want, $this->runStatusHook('subscription_cancelled', $prepare));
    }

    public function subscriptionCancelledCases(): array
    {
        return array(
            'should cancel on Razorpay immediately when the status is cancelled' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $subscription->status = 'cancelled';
                },
                self::synced('cancel', array('cancel_at_cycle_end' => 0)),
            ),
            'should cancel on Razorpay at the cycle end when the status is pending-cancel' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $subscription->status = 'pending-cancel';
                },
                self::synced('cancel', array('cancel_at_cycle_end' => 1)),
            ),
            'should read the Razorpay subscription id from the order when HPOS is enabled' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->hposEnabled   = true;
                    $subscription->status = 'cancelled';
                },
                self::synced('cancel', array('cancel_at_cycle_end' => 0)),
            ),
            'should skip the cancel call when Razorpay already shows cancelled' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->spy->subscriptionStatus = 'cancelled';
                },
                self::fetchedOnly(),
            ),
            'should add a private note when Razorpay rejects the cancel call' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $subscription->status = 'cancelled';
                    $suite->replyWithFailure('subscription.cancel', 'Gateway timeout');
                },
                self::syncFailed('cancel', array('cancel_at_cycle_end' => 0), 'Gateway timeout'),
            ),
            'should make no Razorpay call when the parent order has no Razorpay subscription id' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    $subscription->parent = new WC_Order(self::ORDER_ID);
                },
                self::untouched(),
            ),
            'should make no Razorpay call when the subscription has no parent order' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    $subscription->parent = false;
                },
                self::untouched(),
            ),
        );
    }

    /**
     * @dataProvider subscriptionOnHoldCases
     */
    public function testSubscriptionOnHold(Closure $prepare, array $want): void
    {
        $this->assertSame($want, $this->runStatusHook('subscription_on_hold', $prepare));
    }

    public function subscriptionOnHoldCases(): array
    {
        return array(
            'should pause on Razorpay when the Razorpay subscription is active' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                },
                self::synced('pause', array('pause_at' => 'now')),
            ),
            'should read the Razorpay subscription id from the order when HPOS is enabled' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->hposEnabled = true;
                },
                self::synced('pause', array('pause_at' => 'now')),
            ),
            'should skip the pause call when the Razorpay subscription is not active' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->spy->subscriptionStatus = 'paused';
                },
                self::fetchedOnly(),
            ),
            'should add a private note when Razorpay rejects the pause call' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->replyWithFailure('subscription.pause', 'Gateway timeout');
                },
                self::syncFailed('pause', array('pause_at' => 'now'), 'Gateway timeout'),
            ),
            'should make no Razorpay call when the parent order has no Razorpay subscription id' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    $subscription->parent = new WC_Order(self::ORDER_ID);
                },
                self::untouched(),
            ),
        );
    }

    /**
     * @dataProvider subscriptionReactivateCases
     */
    public function testSubscriptionReactivate(Closure $prepare, array $want): void
    {
        $this->assertSame($want, $this->runStatusHook('subscription_reactivate', $prepare));
    }

    public function subscriptionReactivateCases(): array
    {
        return array(
            'should resume on Razorpay when the Razorpay subscription is paused' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->spy->subscriptionStatus = 'paused';
                },
                self::synced('resume', array('resume_at' => 'now')),
            ),
            'should read the Razorpay subscription id from the order when HPOS is enabled' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->hposEnabled      = true;
                    $suite->spy->subscriptionStatus = 'paused';
                },
                self::synced('resume', array('resume_at' => 'now')),
            ),
            'should skip the resume call when the Razorpay subscription is not paused' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                },
                self::fetchedOnly(),
            ),
            'should add a private note when Razorpay rejects the resume call' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    self::withRazorpaySubscription($suite, $subscription);
                    $suite->spy->subscriptionStatus = 'paused';
                    $suite->replyWithFailure('subscription.resume', 'Gateway timeout');
                },
                self::syncFailed('resume', array('resume_at' => 'now'), 'Gateway timeout'),
            ),
            'should make no Razorpay call when the parent order has no Razorpay subscription id' => array(
                function (RzpTestSuite $suite, FakeWcSubscription $subscription) {
                    $subscription->parent = new WC_Order(self::ORDER_ID);
                },
                self::untouched(),
            ),
        );
    }

    private function runStatusHook(string $hook, Closure $prepare): array
    {
        $suite        = RzpTestSuite::setup();
        $subscription = new FakeWcSubscription();

        $prepare($suite, $subscription);

        $gateway = (new ReflectionClass(WC_Razorpay_Subscription::class))->newInstanceWithoutConstructor();
        $gateway->$hook($subscription);

        return array(
            'razorpayCalls' => $suite->spy->calls,
            'notes'         => $subscription->notes,
        );
    }

    private static function withRazorpaySubscription(RzpTestSuite $suite, FakeWcSubscription $subscription): void
    {
        $subscription->parent = new WC_Order(self::ORDER_ID);
        $suite->expectRazorpaySubscriptionOnOrder(self::ORDER_ID, self::RAZORPAY_SUB_ID);
    }

    private static function synced(string $action, array $options): array
    {
        return array(
            'razorpayCalls' => array(
                'subscription.fetch'     => array(self::RAZORPAY_SUB_ID),
                'subscription.' . $action => array($options),
            ),
            'notes'         => array(),
        );
    }

    private static function fetchedOnly(): array
    {
        return array(
            'razorpayCalls' => array('subscription.fetch' => array(self::RAZORPAY_SUB_ID)),
            'notes'         => array(),
        );
    }

    private static function untouched(): array
    {
        return array('razorpayCalls' => array(), 'notes' => array());
    }

    private static function syncFailed(string $action, array $options, string $error): array
    {
        $want = self::synced($action, $options);

        $want['notes'] = array(
            array(
                'note'     => 'Razorpay was not updated: could not ' . $action . ' Razorpay subscription '
                    . self::RAZORPAY_SUB_ID . ' (' . $error . '). WooCommerce and Razorpay are now out of sync.'
                    . ' Please ' . $action . ' this subscription from the Razorpay Dashboard.',
                'customer' => 0,
            ),
        );

        return $want;
    }
}
