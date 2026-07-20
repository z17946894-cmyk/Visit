<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

if(isset($_POST['kirim']))
{
    $rating=$_POST['rating'];
    $review=$_POST['review'];

    mysqli_query($conn,"
    INSERT INTO reviews
    (
        user_id,
        module_type,
        item_id,
        rating,
        review
    )
    VALUES
    (
        '".$_SESSION['UserID']."',
        'business',
        '$id',
        '$rating',
        '$review'
    )
    ");

    header("Location: detail.php?id=".$id);
}

include "../includes/header.php";
?>

<div class="container mt-5">

<h2>Tulis Review</h2>

<form method="POST">

<select
name="rating"
class="form-control mb-3">

<option value="5">★★★★★</option>
<option value="4">★★★★</option>
<option value="3">★★★</option>
<option value="2">★★</option>
<option value="1">★</option>

</select>

<textarea
name="review"
rows="5"
class="form-control mb-3"></textarea>

<button
name="kirim"
class="btn btn-primary">

Kirim Review

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>