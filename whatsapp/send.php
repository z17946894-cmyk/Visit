<?php

$nomor = "628123456789";

$pesan =
urlencode(
"Selamat datang di VISIT"
);

$link =
"https://wa.me/$nomor?text=$pesan";

header(
"Location: $link"
);