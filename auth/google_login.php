<?php

require_once "../config/google-config.php";

header("Location: " . $client->createAuthUrl());
exit;