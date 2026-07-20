<?php

session_start();

include "../config/koneksi.php";
include "../includes/header.php";

$room_id = (int)$_GET['id'];

$room = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM marketplace_chat_rooms
WHERE id='$room_id'
")
);

/*
|--------------------------------------------------------------------------
| Tandai pesan sebagai sudah dibaca
|--------------------------------------------------------------------------
*/

mysqli_query($conn,"
UPDATE marketplace_messages
SET is_read='1'
WHERE room_id='$room_id'
AND sender_id!='".$_SESSION['id']."'
");

if(isset($_POST['kirim']))
{
    $pesan = mysqli_real_escape_string(
    $conn,
    $_POST['pesan']
    );

    mysqli_query($conn,"
    INSERT INTO marketplace_messages
    (
    room_id,
    sender_id,
    message
    )
    VALUES
    (
    '$room_id',
    '".$_SESSION['id']."',
    '$pesan'
    )
    ");

    // Kirim notifikasi ke penerima
    if($room['seller_id'] == $_SESSION['id'])
    {
        $target_user = $room['buyer_id'];
    }
    else
    {
        $target_user = $room['seller_id'];
    }

    mysqli_query($conn,"
    INSERT INTO notifications
    (
    user_id,
    title,
    message,
    url
    )
    VALUES
    (
    '$target_user',
    'Pesan Baru',
    'Ada pesan baru dari marketplace',
    '/visit/marketplace/room.php?id=$room_id'
    )
    ");

    header("Location: room.php?id=".$room_id);
}
?>

<div class="container mt-5">

<h2>Chat Marketplace</h2>

<hr>

<div class="border p-3 mb-3" style="height:400px;overflow:auto;">

<?php

$msg = mysqli_query($conn,"
SELECT *
FROM marketplace_messages
WHERE room_id='$room_id'
ORDER BY id ASC
");

while($m=mysqli_fetch_array($msg))
{
?>

<p>

<b>

<?php

if($m['sender_id']==$_SESSION['id'])
{
    echo "Saya";
}
else
{
    echo "Lawan Bicara";
}

?>:</b>

<?php echo $m['message']; ?>

</p>

<?php
}
?>

</div>

<form method="POST">

<div class="input-group">

<input
type="text"
name="pesan"
class="form-control"
required>

<button
name="kirim"
class="btn btn-primary">

Kirim

</button>

</div>

</form>

</div>

<?php
include "../includes/footer.php";
?>