<?php

function moderateContent($text)
{
    $blocked = [

        'judi',
        'casino',
        'slot',
        'narkoba',
        'sabu',
        'ganja',
        'sex',
        'bokep',
        'escort',
        'senjata',
        'hack',
        'phishing'

    ];

    $text = strtolower($text);

    foreach($blocked as $kata)
    {
        if(strpos($text,$kata)!==false)
        {
            return false;
        }
    }

    return true;
}