<?php

function logActivity(
    $conn,
    $user_id,
    $aktivitas,
    $detail=""
)
{
    $ip = $_SERVER['REMOTE_ADDR'];

    mysqli_query($conn,"
    INSERT INTO activity_logs
    (
        user_id,
        aktivitas,
        detail,
        ip_address
    )
    VALUES
    (
        '$user_id',
        '$aktivitas',
        '$detail',
        '$ip'
    )
    ");
}