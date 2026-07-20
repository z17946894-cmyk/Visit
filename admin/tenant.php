<?php

session_start();

include "../config/koneksi.php";
include "../includes/header.php";

$data = mysqli_query($conn,"
SELECT
bazaar_registrations.*,
bazaars.nama_bazaar
FROM bazaar_registrations
JOIN bazaars
ON bazaar_registrations.bazaar_id=
bazaars.id
ORDER BY bazaar_registrations.id DESC
");

?>

<div class="container mt-5">

<h2>
Pendaftaran Tenant
</h2>

<table class="table table-bordered">

<tr>

<th>Usaha</th>
<th>Pemilik</th>
<th>Bazaar</th>
<th>WhatsApp</th>
<th>Status</th>
<th>Aksi</th>

</tr>

<?php
while($tenant=mysqli_fetch_array($data))
{
?>

<tr>

<td>

<?php echo $tenant['nama_usaha']; ?>

</td>

<td>

<?php echo $tenant['nama_pemilik']; ?>

</td>

<td>

<?php echo $tenant['nama_bazaar']; ?>

</td>

<td>

<?php echo $tenant['whatsapp']; ?>

</td>

<td>

<?php echo $tenant['status']; ?>

</td>

<td>

<a
href="tenant_detail.php?id=<?php echo $tenant['id']; ?>"
class="btn btn-info btn-sm">

Detail

</a>

<a
href="tenant_approve.php?id=<?php echo $tenant['id']; ?>"
class="btn btn-success btn-sm">

Approve

</a>

<a
href="tenant_reject.php?id=<?php echo $tenant['id']; ?>"
class="btn btn-danger btn-sm">

Reject

</a>

</td>

</tr>

<?php
}
?>

</table>

</div>

<?php
include "../includes/footer.php";
?>