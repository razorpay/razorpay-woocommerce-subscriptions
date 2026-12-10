<?php

require_once __DIR__ . '/../vendor/autoload.php';

define('ABSPATH', __DIR__ . '/');
define('WP_PLUGIN_DIR', __DIR__ . '/support/plugins');

ini_set('error_log', '/dev/null');

require_once __DIR__ . '/support/TestSuite.php';
require_once __DIR__ . '/support/wordpress.php';
require_once __DIR__ . '/support/woocommerce.php';

require_once __DIR__ . '/../razorpay-subscriptions.php';

woocommerce_razorpay_subscriptions_init();
