<?php

use PHPUnit\Framework\TestCase;

final class RzpSubscriptionsTest extends TestCase
{
    const ORDER_ID   = 101;
    const PRODUCT_ID = 55;

    /**
     * @dataProvider createSubscriptionCases
     */
    public function testCreateSubscription(array $args, array $want): void
    {
        $suite = RzpTestSuite::setup();

        if (isset($args['noWooSubscription']) === true)
        {
            $suite->expectSubscriptionProductWithoutWooSubscription(self::ORDER_ID, self::PRODUCT_ID, $args['length']);
        }
        else
        {
            $suite->expectSubscriptionOrder(self::ORDER_ID, self::PRODUCT_ID, $args['length'], $args['interval']);
        }

        $got = array('error' => null);

        try
        {
            (new RZP_Subscriptions('', ''))->createSubscription(self::ORDER_ID);
        }
        catch (Exception $e)
        {
            $got['error'] = get_class($e);
        }

        $got['plans']         = $suite->spy->calls['plan.create'] ?? array();
        $got['subscriptions'] = $suite->spy->calls['subscription.create'] ?? array();

        $this->assertSame($want, $got);
    }

    public function createSubscriptionCases(): array
    {
        return array(
            'should send the length as total_count when billed every period' => array(
                array('length' => 6, 'interval' => 1),
                self::created(1, 6),
            ),
            'should send 3 billing cycles when billed every 2 months for 6 months' => array(
                array('length' => 6, 'interval' => 2),
                self::created(2, 3),
            ),
            'should send 4 billing cycles when billed every 3 months for 12 months' => array(
                array('length' => 12, 'interval' => 3),
                self::created(3, 4),
            ),
            'should send a single billing cycle when the length equals the interval' => array(
                array('length' => 3, 'interval' => 3),
                self::created(3, 1),
            ),
            'should count a partial last cycle when the length is not a multiple of the interval' => array(
                array('length' => 5, 'interval' => 2),
                self::created(2, 3),
            ),
            'should not create any Razorpay entity when the product never expires' => array(
                array('length' => 0, 'interval' => 2),
                array(
                    'error'         => Exception::class,
                    'plans'         => array(),
                    'subscriptions' => array(),
                ),
            ),
            'should fail with a typed error when the order has no WooCommerce subscription' => array(
                array('length' => 6, 'interval' => 1, 'noWooSubscription' => true),
                array(
                    'error'         => \Razorpay\Api\Errors\Error::class,
                    'plans'         => array(),
                    'subscriptions' => array(),
                ),
            ),
        );
    }

    private static function created(int $interval, int $totalCount): array
    {
        return array(
            'error'         => null,
            'plans'         => array(self::planPayload($interval)),
            'subscriptions' => array(
                array(
                    'customer_id'     => 'customer_test',
                    'plan_id'         => 'plan_test',
                    'quantity'        => 1,
                    'total_count'     => $totalCount,
                    'customer_notify' => 0,
                    'notes'           => array(
                        'woocommerce_order_id'   => self::ORDER_ID,
                        'woocommerce_product_id' => self::PRODUCT_ID,
                    ),
                    'source'          => 'WooCommerce',
                ),
            ),
        );
    }

    private static function planPayload(int $interval): array
    {
        return array(
            'period'   => 'monthly',
            'interval' => $interval,
            'item'     => array(
                'name'     => 'Box',
                'amount'   => 50000,
                'currency' => 'INR',
            ),
        );
    }
}
