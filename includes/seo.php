<?php

function createSlug($text)
{
    $text = strtolower($text);

    $text = preg_replace(
    '/[^a-z0-9]+/',
    '-',
    $text
    );

    $text = trim(
    $text,
    '-'
    );

    return $text;
}
?>