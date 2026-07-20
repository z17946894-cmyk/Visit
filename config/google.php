<?php

require_once '../vendor/autoload.php';

$client = new Google_Client();

$client->setClientId('CLIENT_ID');
$client->setClientSecret('CLIENT_SECRET');

$client->setRedirectUri(
'http://localhost/visit/auth/google_callback.php'
);

$client->addScope("email");
$client->addScope("profile");