<?php

session_start();

include "../config/koneksi.php";

$id = $_GET['id'];

$data = mysqli_fetch_array(
mysqli_query($conn,"
SELECT *
FROM investment_requests
WHERE id='$id'
")
);

if(isset($_POST['simpan']))
{
    $review = mysqli_real_escape_string(
        $conn,
        $_POST['review']
    );

    mysqli_query($conn,"
    UPDATE investment_requests
    SET review_notes='$review',
    status='review'
    WHERE id='$id'
    ");

    header("Location: investment.php");
}

include "../includes/header.php";

?>

<div class="container mt-5">

<h2>
Review Proposal
</h2>

<form method="POST">

<textarea
name="review"
rows="10"
class="form-control mb-3"><?php echo $data['review_notes']; ?></textarea>

<button
type="submit"
name="simpan"
class="btn btn-primary">

Simpan Review

</button>

</form>

</div>

<?php
include "../includes/footer.php";
?>