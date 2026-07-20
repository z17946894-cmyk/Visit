<?php

session_start();

include "config/koneksi.php";
include "includes/header.php";

$keyword = "";

if(isset($_GET['keyword']))
{
    $keyword = mysqli_real_escape_string(
        $conn,
        $_GET['keyword']
    );
}

?>

<div class="container mt-5">

    <h2 class="mb-4">
        Hasil Pencarian
    </h2>

    <?php
    if($keyword == "")
    {
    ?>

        <div class="alert alert-warning">
            Silakan masukkan kata kunci pencarian.
        </div>

    <?php
    }
    else
    {
    ?>

        <div class="alert alert-info">
            Hasil pencarian untuk :
            <b><?php echo $keyword; ?></b>
        </div>

        <!-- NEWS -->

        <h3 class="mt-4">
            News & Update
        </h3>

        <div class="row">

        <?php

        $news = mysqli_query(
        $conn,
        "SELECT *
        FROM news
        WHERE
        judul LIKE '%$keyword%'
        OR isi LIKE '%$keyword%'
        ORDER BY id DESC
        LIMIT 6"
        );

        if(mysqli_num_rows($news) > 0)
        {
            while($n = mysqli_fetch_array($news))
            {
        ?>

            <div class="col-md-4 mb-4">

                <div class="card h-100">

                    <img
                    src="uploads/news/<?php echo $n['gambar']; ?>"
                    class="card-img-top"
                    style="height:250px;object-fit:cover;">

                    <div class="card-body">

                        <h5>
                            <?php echo $n['judul']; ?>
                        </h5>

                        <a
                        href="discover/news_detail.php?id=<?php echo $n['id']; ?>"
                        class="btn btn-primary">

                        Baca Selengkapnya

                        </a>

                    </div>

                </div>

            </div>

        <?php
            }
        }
        else
        {
            echo "<p>Tidak ada berita ditemukan.</p>";
        }
        ?>

        </div>

        <!-- EVENT -->

        <h3 class="mt-5">
            Events
        </h3>

        <div class="row">

        <?php

        $event = mysqli_query(
        $conn,
        "SELECT *
        FROM events
        WHERE
        nama_event LIKE '%$keyword%'
        OR deskripsi LIKE '%$keyword%'
        ORDER BY id DESC
        LIMIT 6"
        );

        if(mysqli_num_rows($event) > 0)
        {
            while($e = mysqli_fetch_array($event))
            {
        ?>

            <div class="col-md-4 mb-4">

                <div class="card h-100">

                    <img
                    src="uploads/events/<?php echo $e['gambar']; ?>"
                    class="card-img-top"
                    style="height:250px;object-fit:cover;">

                    <div class="card-body">

                        <h5>
                            <?php echo $e['nama_event']; ?>
                        </h5>

                        <p>
                            <?php echo date('d M Y',strtotime($e['tanggal'])); ?>
                        </p>

                        <a
                        href="discover/event_detail.php?id=<?php echo $e['id']; ?>"
                        class="btn btn-success">

                        Detail Event

                        </a>

                    </div>

                </div>

            </div>

        <?php
            }
        }
        else
        {
            echo "<p>Tidak ada event ditemukan.</p>";
        }
        ?>

        </div>

        <!-- GUIDE -->

        <h3 class="mt-5">
            Guide & Wisata
        </h3>

        <div class="row">

        <?php

        $guide = mysqli_query(
        $conn,
        "SELECT *
        FROM guides
        WHERE
        judul LIKE '%$keyword%'
        OR isi LIKE '%$keyword%'
        ORDER BY id DESC
        LIMIT 6"
        );

        if(mysqli_num_rows($guide) > 0)
        {
            while($g = mysqli_fetch_array($guide))
            {
        ?>

            <div class="col-md-4 mb-4">

                <div class="card h-100">

                    <img
                    src="uploads/guides/<?php echo $g['gambar']; ?>"
                    class="card-img-top"
                    style="height:250px;object-fit:cover;">

                    <div class="card-body">

                        <h5>
                            <?php echo $g['judul']; ?>
                        </h5>

                        <a
                        href="discover/guide_detail.php?id=<?php echo $g['id']; ?>"
                        class="btn btn-warning">

                        Baca Guide

                        </a>

                    </div>

                </div>

            </div>

        <?php
            }
        }
        else
        {
            echo "<p>Tidak ada guide ditemukan.</p>";
        }
        ?>

        </div>

        <!-- BUSINESS DIRECTORY -->

        <h3 class="mt-5">
            Business Directory
        </h3>

        <div class="row">

        <?php

        $business = mysqli_query(
        $conn,
        "SELECT *
        FROM business_directory
        WHERE
        nama_bisnis LIKE '%$keyword%'
        OR deskripsi LIKE '%$keyword%'
        ORDER BY id DESC
        LIMIT 6"
        );

        if(mysqli_num_rows($business) > 0)
        {
            while($b = mysqli_fetch_array($business))
            {
        ?>

            <div class="col-md-4 mb-4">

                <div class="card h-100">

                    <img
                    src="uploads/business/<?php echo $b['gambar']; ?>"
                    class="card-img-top"
                    style="height:250px;object-fit:cover;">

                    <div class="card-body">

                        <h5>
                            <?php echo $b['nama_bisnis']; ?>
                        </h5>

                        <a
                        href="directory/detail.php?id=<?php echo $b['id']; ?>"
                        class="btn btn-info">

                        Detail

                        </a>

                    </div>

                </div>

            </div>

        <?php
            }
        }
        else
        {
            echo "<p>Tidak ada bisnis ditemukan.</p>";
        }
        ?>

        </div>

        <!-- LOST & FOUND -->

        <h3 class="mt-5">
            Lost & Found
        </h3>

        <div class="row">

        <?php

        $lost = mysqli_query(
        $conn,
        "SELECT *
        FROM lost_found
        WHERE
        judul LIKE '%$keyword%'
        OR deskripsi LIKE '%$keyword%'
        ORDER BY id DESC
        LIMIT 6"
        );

        if(mysqli_num_rows($lost) > 0)
        {
            while($l = mysqli_fetch_array($lost))
            {
        ?>

            <div class="col-md-4 mb-4">

                <div class="card h-100">

                    <img
                    src="uploads/lostfound/<?php echo $l['gambar']; ?>"
                    class="card-img-top"
                    style="height:250px;object-fit:cover;">

                    <div class="card-body">

                        <h5>
                            <?php echo $l['judul']; ?>
                        </h5>

                        <a
                        href="discover/lost_found_detail.php?id=<?php echo $l['id']; ?>"
                        class="btn btn-danger">

                        Detail

                        </a>

                    </div>

                </div>

            </div>

        <?php
            }
        }
        else
        {
            echo "<p>Tidak ada lost & found ditemukan.</p>";
        }
        ?>

        </div>

        <!-- MARKETPLACE -->

        <h3 class="mt-5">
            Marketplace
        </h3>

        <div class="row">

        <?php

        $marketplace = mysqli_query(
        $conn,
        "SELECT *
        FROM marketplace_posts
        WHERE
        status='approved'
        AND
        (
            judul LIKE '%$keyword%'
            OR deskripsi LIKE '%$keyword%'
        )
        ORDER BY id DESC
        LIMIT 6"
        );

        if(mysqli_num_rows($marketplace) > 0)
        {
            while($m = mysqli_fetch_array($marketplace))
            {
        ?>

            <div class="col-md-4 mb-4">

                <div class="card h-100">

                    <img
                    src="uploads/marketplace/<?php echo $m['gambar']; ?>"
                    class="card-img-top"
                    style="height:250px;object-fit:cover;">

                    <div class="card-body">

                        <h5>
                            <?php echo $m['judul']; ?>
                        </h5>

                        <h4 class="text-success">
                            Rp <?php echo number_format($m['harga']); ?>
                        </h4>

                        <a
                        href="marketplace/detail.php?id=<?php echo $m['id']; ?>"
                        class="btn btn-dark">

                        Detail

                        </a>

                    </div>

                </div>

            </div>

        <?php
            }
        }
        else
        {
            echo "<p>Tidak ada marketplace ditemukan.</p>";
        }
        ?>

        </div>

    <?php
    }
    ?>

</div>

<?php
include "includes/footer.php";
?>