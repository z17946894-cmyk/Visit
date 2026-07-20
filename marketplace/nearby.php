<?php

session_start();

include "../config/koneksi.php";
include "../includes/header.php";

?>

<div class="container mt-5">

<h2>Marketplace Terdekat</h2>

<p>
Cari produk di sekitar lokasi Anda.
</p>

<hr>

<div class="row">

<div class="col-md-12">

<button
class="btn btn-primary"
onclick="getLocation()">

📍 Gunakan Lokasi Saya

</button>

</div>

</div>

<br>

<form method="GET">

<div class="row">

<div class="col-md-4">

<input
type="text"
name="lat"
id="lat"
class="form-control"
placeholder="Latitude"
required>

</div>

<div class="col-md-4">

<input
type="text"
name="lng"
id="lng"
class="form-control"
placeholder="Longitude"
required>

</div>

<div class="col-md-2">

<select
name="radius"
class="form-control">

<option value="1">1 KM</option>
<option value="5">5 KM</option>
<option value="10">10 KM</option>
<option value="20">20 KM</option>

</select>   

</div>

<div class="col-md-2">

<button
type="submit"
class="btn btn-success w-100">

Cari

</button>

</div>

</div>

</form>

<hr>

<?php

if(
isset($_GET['lat']) &&
isset($_GET['lng'])
)
{

$lat = $_GET['lat'];
$lng = $_GET['lng'];
$radius = $_GET['radius'];

$query = mysqli_query($conn,"
SELECT *,
(
6371 *
acos(
cos(radians($lat))
*
cos(radians(latitude))
*
cos(
radians(longitude)
-
radians($lng)
)
+
sin(radians($lat))
*
sin(radians(latitude))
)
)
AS distance

FROM marketplace_posts

WHERE status='approved'

HAVING distance < $radius

ORDER BY distance ASC
");

?>

<h4>Hasil Pencarian</h4>

<div class="row">

<?php

while($row=mysqli_fetch_array($query))
{
?>

<div class="col-md-4 mb-4">

<div class="card h-100">

<?php

if($row['gambar']!="")
{
?>

<img
src="../uploads/marketplace/<?php echo $row['gambar']; ?>"
class="card-img-top"
style="height:220px;object-fit:cover;">

<?php
}
?>

<div class="card-body">

<h5>

<?php echo $row['judul']; ?>

</h5>

<p>

Rp <?php echo number_format($row['harga']); ?>

</p>

<p>

Jarak:

<?php echo round($row['distance'],2); ?>

KM

</p>

<a
href="detail.php?id=<?php echo $row['id']; ?>"
class="btn btn-primary">

Detail

</a>

</div>

</div>

</div>

<?php
}
?>

</div>

<?php
}
?>

</div>

<script>

function getLocation()
{
    if(navigator.geolocation)
    {
        navigator.geolocation.getCurrentPosition(
        function(position)
        {
            document.getElementById("lat").value =
            position.coords.latitude;

            document.getElementById("lng").value =
            position.coords.longitude;
        });
    }
    else
    {
        alert("Browser tidak mendukung GPS");
    }
}

</script>

<?php
include "../includes/footer.php";
?>