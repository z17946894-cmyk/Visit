<?php

session_start();

include "../config/koneksi.php";
include "../includes/header.php";

?>

<div class="container mt-5">

<h2>Peta Marketplace Batam</h2>

<p>
Lihat lokasi iklan marketplace yang tersedia di Batam.
</p>

<hr>

<div id="map" style="height:700px;"></div>

</div>

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

var map = L.map('map').setView(
[1.1300,104.0530],
11
);

L.tileLayer(
'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
{
maxZoom:19
}
).addTo(map);

<?php

$data = mysqli_query($conn,"
SELECT *
FROM marketplace_posts
WHERE status='approved'
AND latitude IS NOT NULL
AND longitude IS NOT NULL
");

while($row=mysqli_fetch_array($data))
{
?>

L.marker([
<?php echo $row['latitude']; ?>,
<?php echo $row['longitude']; ?>
]).addTo(map)
.bindPopup(`
<b><?php echo addslashes($row['judul']); ?></b>
<br>
Rp <?php echo number_format($row['harga']); ?>
<br><br>

<a href="detail.php?id=<?php echo $row['id']; ?>">
Lihat Detail
</a>
`);

<?php
}
?>

</script>

<?php
include "../includes/footer.php";
?>