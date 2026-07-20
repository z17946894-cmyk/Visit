<?php

require_once __DIR__ . '/../vendor/autoload.php';

$secret = require __DIR__ . '/secrets.php';

\Midtrans\Config::$serverKey = $secret['midtrans_server_key'];
\Midtrans\Config::$clientKey = $secret['midtrans_client_key'];
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;