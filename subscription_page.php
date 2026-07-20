<?php
include "config/koneksi.php";
include "includes/header.php";

$data = mysqli_query($conn,"
SELECT *
FROM subscriptions
WHERE status='aktif'
");
?>

<style>
.subscription-page {
    min-height: 80vh;
    display: flex;
    flex-direction: column;
}

.subscription-page .page-header {
    margin-bottom: 0.5rem;
    padding-bottom: 0.5rem;
    padding-top: 1.5rem;
    border-bottom: 2px solid #e8e8e8;
    position: relative;
    text-align: left;
    padding-left: 0;
    margin-left: -670px;
}

.subscription-page .page-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 60px;
    height: 2px;
    background-color: #000000;
}

.subscription-page .page-header h2 {
    font-size: 2rem;
    font-weight: 700;
    color: #000000;
    margin: 0;
    letter-spacing: -0.5px;
}

.subscription-page .page-header .subtitle {
    color: #666666;
    font-size: 1rem;
    margin-top: 0.25rem;
    margin-bottom: 0;
}

.subscription-page .row {
    display: flex;
    flex-wrap: wrap;
    margin: 0 -15px;
    position: relative;
    top: -140px;
}

.subscription-page .col-4 {
    flex: 0 0 33.333333%;
    max-width: 33.333333%;
    padding: 0 15px;
    margin-bottom: 1.5rem;
}

.subscription-page .card {
    background: #ffffff;
    border-radius: 0.5rem;
    border: 1px solid #e8e8e8;
    overflow: hidden;
    transition: all 0.3s ease;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.subscription-page .card:hover {
    border-color: #000000;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    transform: translateY(-4px);
}

.subscription-page .card-body {
    padding: 1.5rem 1.25rem;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.subscription-page .card-body h3 {
    font-size: 1.3rem;
    font-weight: 700;
    color: #000000;
    margin-bottom: 0.5rem;
}

.subscription-page .card-body .harga {
    font-size: 1.8rem;
    font-weight: 700;
    color: #000000;
    margin-bottom: 0.75rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid #e8e8e8;
}

.subscription-page .card-body .harga span {
    font-size: 1rem;
    font-weight: 400;
    color: #666666;
}

.subscription-page .card-body .fitur {
    color: #666666;
    font-size: 0.95rem;
    line-height: 1.8;
    flex: 1;
    margin-bottom: 1rem;
}

.subscription-page .card-body .btn {
    display: inline-block;
    padding: 0.5rem 1.25rem;
    background-color: #000000;
    color: #ffffff;
    text-decoration: none;
    border-radius: 0.25rem;
    border: 1px solid #000000;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s ease;
    text-align: center;
    align-self: stretch;
}

.subscription-page .card-body .btn:hover {
    background-color: #ffffff;
    color: #000000;
}

.subscription-page .empty-state-wrapper {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 60vh;
    padding: 40px 20px;
}

.subscription-page .empty-state {
    text-align: center;
    padding: 50px 40px;
    background: #f8f8f8;
    border-radius: 0.5rem;
    border: 1px solid #e8e8e8;
    max-width: 500px;
    width: 100%;
}

.subscription-page .empty-state .empty-icon {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    display: block;
}

.subscription-page .empty-state h3 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #000000;
    margin-bottom: 0.75rem;
}

.subscription-page .empty-state p {
    color: #666666;
    font-size: 1rem;
    line-height: 1.6;
    margin-bottom: 1.5rem;
}

.subscription-page .empty-state .btn-back {
    display: inline-block;
    padding: 0.6rem 1.5rem;
    background-color: #000000;
    color: #ffffff;
    text-decoration: none;
    border-radius: 0.3rem;
    border: 1px solid #000000;
    font-weight: 500;
    transition: all 0.3s ease;
}

.subscription-page .empty-state .btn-back:hover {
    background-color: #ffffff;
    color: #000000;
}

@media (max-width: 991.98px) {
    .subscription-page .col-4 {
        flex: 0 0 50%;
        max-width: 50%;
    }

    .subscription-page .empty-state-wrapper {
        min-height: 50vh;
    }
}

@media (max-width: 767.98px) {
    .container {
        padding-left: 15px;
        padding-right: 15px;
    }

    .subscription-page {
        padding-top: 0.5rem;
    }

    .subscription-page .col-4 {
        flex: 0 0 100%;
        max-width: 100%;
    }

    .subscription-page .page-header {
        padding-top: 1rem;
        margin-bottom: 0.25rem;
        padding-bottom: 0.25rem;
    }

    .subscription-page .page-header h2 {
        font-size: 1.5rem;
    }

    .subscription-page .page-header .subtitle {
        font-size: 0.9rem;
    }

    .subscription-page .page-header::after {
        left: 0;
        transform: none;
    }

    .subscription-page .row {
        margin: -2rem -15px 0 -15px; /* naik di mobile */
    }

    .subscription-page .empty-state-wrapper {
        min-height: 40vh;
        padding: 20px 15px;
    }

    .subscription-page .empty-state {
        padding: 35px 20px;
    }

    .subscription-page .empty-state .empty-icon {
        font-size: 3rem;
    }

    .subscription-page .empty-state h3 {
        font-size: 1.25rem;
    }
}

@media (max-width: 480px) {
    .subscription-page .empty-state-wrapper {
        min-height: 30vh;
        padding: 15px 10px;
    }

    .subscription-page .empty-state {
        padding: 25px 15px;
    }
}
</style>

<div class="container mt-2 subscription-page">

    <div class="page-header">
        <h2>Paket Berlangganan VISIT</h2>
        <p class="subtitle">Pilih paket berlangganan yang sesuai dengan kebutuhan Anda</p>
    </div>

    <?php if(mysqli_num_rows($data) > 0): ?>

    <div class="row">
        <?php while($paket = mysqli_fetch_array($data)): ?>
        <div class="col-4">
            <div class="card">
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($paket['nama_paket']); ?></h3>
                    <div class="harga">
                        Rp <?php echo number_format($paket['harga']); ?>
                        <span>/ bulan</span>
                    </div>
                    <div class="fitur">
                        <?php echo nl2br(htmlspecialchars($paket['fitur'])); ?>
                    </div>
                    <a href="https://wa.me/<?php echo htmlspecialchars($paket['whatsapp']); ?>"
                       target="_blank"
                       class="btn">
                        Berlangganan →
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>

    <div class="empty-state-wrapper">
        <div class="empty-state">
            <span class="empty-icon">📦</span>
            <h3>Belum Ada Paket</h3>
            <p>Belum ada paket berlangganan yang tersedia saat ini. Silakan cek kembali nanti.</p>
            <a href="index.php" class="btn-back">← Kembali ke Beranda</a>
        </div>
    </div>

    <?php endif; ?>

</div>

<?php
include "includes/footer.php";
?>