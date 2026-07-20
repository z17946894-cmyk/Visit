<?php

require_once __DIR__ . '/../vendor/autoload.php';

$client = new Google\Client();

$secret = require __DIR__ . '/secrets.php';

$client->setClientId($secret['google_client_id']);
$client->setClientSecret($secret['google_client_secret']);
$client->setRedirectUri('http://localhost/visit/auth/google-callback.php');

$client->addScope("email");
$client->addScope("profile");