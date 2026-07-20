<?php

session_start();

include "../config/koneksi.php";

if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['id'];

include "../includes/header.php";

/*
|--------------------------------------------------------------------------
| Statistik Marketplace
|--------------------------------------------------------------------------
*/

$total_iklan = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
")
);

$data_view = mysqli_fetch_array(
mysqli_query($conn,"
SELECT SUM(views) AS total
FROM marketplace_posts
WHERE user_id='$user_id'
")
);

$total_view = $data_view['total'];

if($total_view=="")
{
    $total_view = 0;
}

$pending = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
AND status='pending'
")
);

$approved = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
AND status='approved'
")
);

$rejected = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
AND status='rejected'
")
);

/*
|--------------------------------------------------------------------------
| Total Favorit
|--------------------------------------------------------------------------
*/

$favorit = mysqli_fetch_array(
mysqli_query($conn,"
SELECT COUNT(*) AS total
FROM favorites
WHERE module_type='marketplace'
AND item_id IN
(
    SELECT id
    FROM marketplace_posts
    WHERE user_id='$user_id'
)
")
);

$total_favorit = $favorit['total'];

if($total_favorit=="")
{
    $total_favorit = 0;
}

/*
|--------------------------------------------------------------------------
| Statistik AI
|--------------------------------------------------------------------------
*/

$ai_aman = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
AND ai_result='safe'
")
);

$ai_reject = mysqli_num_rows(
mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
AND ai_result='blocked'
")
);

?>

<div class="container mt-5">

<h2>Dashboard Penjual</h2>

<hr>

<div class="row">

<div class="col-md-3 mb-3">

<div class="card text-center">

<div class="card-body">

<h1>

<?php echo $total_iklan; ?>

</h1>

<p>Total Iklan</p>

</div>

</div>

</div>

<div class="col-md-3 mb-3">

<div class="card text-center">

<div class="card-body">

<h1>

<?php echo $total_view; ?>

</h1>

<p>Total View</p>

</div>

</div>

</div>

<div class="col-md-2 mb-3">

<div class="card text-center">

<div class="card-body">

<h2>

<?php echo $pending; ?>

</h2>

<p>Pending</p>

</div>

</div>

</div>

<div class="col-md-2 mb-3">

<div class="card text-center">

<div class="card-body">

<h2>

<?php echo $approved; ?>

</h2>

<p>Approved</p>

</div>

</div>

</div>

<div class="col-md-2 mb-3">

<div class="card text-center">

<div class="card-body">

<h2>

<?php echo $rejected; ?>

</h2>

<p>Rejected</p>

</div>

</div>

</div>

</div>

<!-- Row untuk Card Favorit dan AI -->
<div class="row">

<div class="col-md-3 mb-3">

<div class="card text-center">

<div class="card-body">

<h1>

<?php echo $total_favorit; ?>

</h1>

<p>Total Favorit</p>

</div>

</div>

</div>

<div class="col-md-3 mb-3">

<div class="card text-center">

<div class="card-body">

<h2>

<?php echo $ai_aman; ?>

</h2>

<p>AI Approved</p>

</div>

</div>

</div>

<div class="col-md-3 mb-3">

<div class="card text-center">

<div class="card-body">

<h2>

<?php echo $ai_reject; ?>

</h2>

<p>AI Blocked</p>

</div>

</div>

</div>

</div>

<hr>

<h4>Iklan Marketplace Saya</h4>

<div class="table-responsive">

<table class="table table-bordered">

<tr>

<th>No</th>
<th>Judul</th>
<th>Harga</th>
<th>Status</th>
<th>View</th>
<th>Favorit</th>
<th>Aksi</th>

</tr>

<?php

$no = 1;

$data = mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE user_id='$user_id'
ORDER BY id DESC
");

while($row=mysqli_fetch_array($data))
{
    $fav = mysqli_fetch_array(
    mysqli_query($conn,"
    SELECT COUNT(*) AS total
    FROM favorites
    WHERE module_type='marketplace'
    AND item_id='".$row['id']."'
    ")
    );
    
    $totalFav = $fav['total'];
?>

<tr>

<td>

<?php echo $no++; ?>

</td>

<td>

<?php echo $row['judul']; ?>

</td>

<td>

Rp <?php echo number_format($row['harga']); ?>

</td>

<td>

<?php

if($row['status']=="approved")
{
    echo "<span class='badge bg-success'>Approved</span>";
}
elseif($row['status']=="pending")
{
    echo "<span class='badge bg-warning'>Pending</span>";
}
else
{
    echo "<span class='badge bg-danger'>Rejected</span>";
}

?>

</td>

<td>

<?php echo $row['views']; ?>

</td>

<td>

<?php echo $totalFav; ?>

</td>

<td>

<a
href="detail.php?id=<?php echo $row['id']; ?>"
class="btn btn-info btn-sm">

Detail

</a>

<a
href="edit.php?id=<?php echo $row['id']; ?>"
class="btn btn-warning btn-sm">

Edit

</a>

</td>

</tr>

<?php
}
?>

</table>

</div>

</div>

<?php
include "../includes/footer.php";
?>