<?php
include "../config/koneksi.php";
include "../includes/header.php";

// ============================================================
// HELPER: Normalisasi nilai jenis ke 'hilang' atau 'ditemukan'
// ============================================================
function normalizeJenis($jenis) {
    $j = strtolower(trim($jenis));
    if (in_array($j, ['hilang', 'lost'])) return 'hilang';
    if (in_array($j, ['ketemu', 'ditemukan', 'found'])) return 'ditemukan';
    return 'unknown';
}

// ============================================================
// FILTER BERDASARKAN DURASI TAMPIL
// - Hilang: 1 minggu (7 hari)
// - Ditemukan: 1 bulan (30 hari)
// ============================================================
$query = "SELECT 
    lf.*,
    u.nama_lengkap,
    u.email,
    u.no_hp
FROM lost_found lf
LEFT JOIN users u ON lf.user_id = u.id
WHERE lf.status = 'approved'
  AND (
    -- Hilang: tampil 7 hari
    (lf.jenis IN ('Hilang', 'hilang', 'lost', 'LOST') 
     AND lf.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
    OR
    -- Ditemukan: tampil 30 hari
    (lf.jenis IN ('Ditemukan', 'ditemukan', 'ketemu', 'found', 'FOUND', 'KETEMU') 
     AND lf.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY))
  )
ORDER BY lf.id DESC
LIMIT 20";

$lost_data = mysqli_query($conn, $query);

// ========================================== //
// HITUNG STATISTIK DARI LOST_FOUND SAJA
// (Hanya untuk laporan yang masih aktif/tampil)
// ========================================== //
$stat_hilang = 0;
$stat_ditemukan = 0;
$stat_total = 0;

$all_lost = mysqli_query($conn, "
    SELECT jenis FROM lost_found 
    WHERE status = 'approved'
      AND (
        (jenis IN ('Hilang', 'hilang', 'lost', 'LOST') 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
        OR
        (jenis IN ('Ditemukan', 'ditemukan', 'ketemu', 'found', 'FOUND', 'KETEMU') 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY))
      )
");

while ($row = mysqli_fetch_assoc($all_lost)) {
    $norm = normalizeJenis($row['jenis']);
    if ($norm === 'hilang') {
        $stat_hilang++;
    } elseif ($norm === 'ditemukan') {
        $stat_ditemukan++;
    }
    $stat_total++;
}

$stats = [
    'total' => $stat_total,
    'hilang' => $stat_hilang,
    'ditemukan' => $stat_ditemukan,
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost & Found Batam</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================ */
        /* FONTS */
        /* ============================================ */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        /* ============================================ */
        /* GLOBAL RESET & DESIGN TOKENS */
        /* ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            --bg: #FAFAF8;
            --ink: #1C1C1A;
            --ink-soft: #6B6B63;
            --line: #E7E4DC;
            --surface: #FFFFFF;
            --price: #1F5E52;
            --accent: #C1632F;
            --hilang: #9C4A3A;
            --ditemukan: #1F5E52;
            --radius: 10px;

            font-family: 'Inter', sans-serif;
            font-weight: 400;
            background: var(--bg);
            color: var(--ink);
        }

        .lostfound-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        /* ============================================ */
        /* PAGE HEADER */
        /* ============================================ */
        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header .header-left h1 {
            font-family: 'Inter', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            color: var(--ink);
            margin: 0 0 0.5rem 0;
            letter-spacing: -1px;
            line-height: 1.2;
        }

        .page-header .header-left p {
            color: var(--ink-soft);
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .page-header .header-right .btn-tambah {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.7rem 1.4rem;
            background: var(--ink);
            color: #ffffff;
            text-decoration: none;
            border-radius: var(--radius);
            font-weight: 500;
            font-size: 0.9rem;
            transition: opacity 0.2s ease;
            white-space: nowrap;
        }

        .page-header .header-right .btn-tambah:hover {
            opacity: 0.78;
        }

        /* ============================================ */
        /* STATISTICS CARDS */
        /* ============================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 2.5rem;
        }

        .stats-card {
            background: var(--surface);
            padding: 1.4rem 1.5rem;
            border-radius: var(--radius);
            border: 1px solid var(--line);
            text-align: left;
        }

        .stats-card .stats-label {
            font-size: 0.72rem;
            color: var(--ink-soft);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.4rem;
        }

        .stats-card .stats-number {
            font-family: 'Inter', sans-serif;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
        }

        .stats-card.card-hilang .stats-number {
            color: var(--hilang);
        }

        .stats-card.card-ditemukan .stats-number {
            color: var(--ditemukan);
        }

        /* Info durasi tampil */
        .duration-info {
            background: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            color: #004085;
        }
        .duration-info i { margin-right: 0.5rem; }
        .duration-info .hilang-dur { color: #dc3545; font-weight: 700; }
        .duration-info .ditemukan-dur { color: #28a745; font-weight: 700; }

        /* ============================================ */
        /* SECTION TITLE */
        /* ============================================ */
        .section-title {
            display: flex;
            align-items: baseline;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        .section-title h3 {
            font-family: 'Inter', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .section-title .line {
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        .section-title .count-badge {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--ink-soft);
            background: var(--line);
            padding: 0.15rem 0.7rem;
            border-radius: 100px;
        }

        /* ============================================ */
        /* GRID CARDS */
        /* ============================================ */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 2.5rem;
        }

        .card-item {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--line);
            overflow: hidden;
            transition: box-shadow 0.25s ease, transform 0.25s ease;
            display: flex;
            flex-direction: column;
        }

        .card-item:hover {
            border-color: #D8D4C9;
            box-shadow: 0 10px 28px rgba(28, 28, 26, 0.07);
            transform: translateY(-2px);
        }

        .card-item .card-image-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 5 / 4;
            background: #F1EFE9;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-item .card-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-item .card-image-wrapper .no-image-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--ink-soft);
            font-size: 0.78rem;
            gap: 0.4rem;
        }

        .card-item .card-image-wrapper .no-image-placeholder i {
            font-size: 1.8rem;
            opacity: 0.5;
        }

        .card-item .card-body {
            padding: 0.85rem 0.95rem 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .card-item .card-body .card-title {
            font-family: 'Inter', sans-serif;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--ink);
            margin: 0 0 0.45rem 0;
            line-height: 1.32;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-item .card-body .card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-bottom: 0.55rem;
        }

        .card-item .card-body .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--ink-soft) !important;
            background: transparent !important;
            padding: 0.16rem 0.55rem;
            border: 1px solid var(--line);
            border-radius: 100px;
        }

        /* ============================================ */
        /* BADGE STATUS */
        /* ============================================ */
        .card-item .card-body .badge.badge-status {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            font-size: 0.66rem;
        }

        .card-item .card-body .badge.badge-hilang {
            background: #dc3545 !important;
            color: #ffffff !important;
        }

        .card-item .card-body .badge.badge-ditemukan {
            background: #1e7e34 !important;
            color: #ffffff !important;
        }

        .card-item .card-body .badge.badge-unknown {
            background: #fff3cd !important;
            color: #6b4f04 !important;
        }

        /* Badge sisa waktu */
        .card-item .card-body .badge.badge-time {
            background: #f8f9fa !important;
            color: #6c757d !important;
            border: 1px solid #e9ecef !important;
            font-size: 0.6rem;
        }

        .card-item .card-body .badge.badge-time i {
            font-size: 0.6rem;
        }

        .card-item .card-body .card-desc {
            font-size: 0.78rem;
            font-weight: 500;
            color: var(--ink-soft);
            margin-bottom: 0.55rem;
            line-height: 1.45;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-item .card-body .card-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 0.55rem;
            border-top: 1px solid var(--line);
        }

        .card-item .card-body .card-footer .user-info {
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--ink-soft);
        }

        .card-item .card-body .card-footer .user-info i {
            margin-right: 0.3rem;
        }

        .card-item .card-body .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            color: var(--ink);
            text-decoration: none;
            font-size: 0.78rem;
            font-weight: 700;
            transition: opacity 0.2s ease, gap 0.2s ease;
        }

        .card-item .card-body .btn-detail:hover {
            opacity: 0.6;
            gap: 0.5rem;
        }

        /* ============================================ */
        /* EMPTY STATE */
        /* ============================================ */
        .empty-state {
            text-align: center;
            padding: 3.5rem 2.5rem;
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--line);
            max-width: 460px;
            margin: 0 auto;
        }

        .empty-state .empty-icon {
            font-size: 2.5rem;
            margin-bottom: 1.25rem;
            display: block;
            opacity: 0.6;
        }

        .empty-state h3 {
            font-family: 'Inter', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 0.6rem;
        }

        .empty-state p {
            color: var(--ink-soft);
            font-size: 0.95rem;
            max-width: 400px;
            margin: 0 auto 1.6rem;
            line-height: 1.6;
        }

        .empty-state .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.65rem 1.5rem;
            background: var(--ink);
            color: #ffffff;
            text-decoration: none;
            border-radius: var(--radius);
            font-weight: 500;
            font-size: 0.9rem;
            transition: opacity 0.2s ease;
        }

        .empty-state .btn-back:hover {
            opacity: 0.78;
        }

        /* ============================================ */
        /* RESPONSIVE */
        /* ============================================ */
        @media (max-width: 992px) {
            .card-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .lostfound-container {
                padding: 1.25rem 1rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .page-header .header-left h1 {
                font-size: 1.65rem;
            }

            .page-header .header-right .btn-tambah {
                width: 100%;
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.6rem;
            }

            .stats-card {
                padding: 1rem 0.9rem;
            }

            .stats-card .stats-number {
                font-size: 1.5rem;
            }

            .card-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }

            .section-title h3 {
                font-size: 1.05rem;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.6rem;
            }

            .stats-card {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 0.85rem 1.1rem;
            }

            .stats-card .stats-label {
                margin-bottom: 0;
            }

            .stats-card .stats-number {
                font-size: 1.4rem;
            }

            .card-grid {
                grid-template-columns: 1fr;
            }

            .page-header .header-left h1 {
                font-size: 1.5rem;
            }

            .empty-state {
                padding: 2.5rem 1.5rem;
            }

            .duration-info {
                font-size: 0.75rem;
                padding: 0.6rem 0.8rem;
            }
        }
    </style>
</head>
<body>

<div class="lostfound-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER -->
    <!-- ========================================== -->
    <div class="page-header">
        <div class="header-left">
            <h1>Lost & Found Batam</h1>
            <p>Laporan barang hilang atau temuan barang di Kota Batam</p>
        </div>
        <div class="header-right">
            <a href="tambah.php" class="btn-tambah">
                <i class="fas fa-plus-circle"></i>
                Laporkan
            </a>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- DURATION INFO -->
    <!-- ========================================== -->
    <!-- <div class="duration-info">
        <i class="fas fa-info-circle"></i>
        <strong>Durasi Tampil Laporan:</strong>
        <span class="hilang-dur">Hilang</span> = 1 minggu (7 hari) &nbsp;|&nbsp;
        <span class="ditemukan-dur">Ditemukan</span> = 1 bulan (30 hari)
    </div>

    <!-- ========================================== -->
    <!-- STATISTICS -->
    <!-- ========================================== -->
    <!-- <div class="stats-grid">
        <div class="stats-card card-total">
            <div class="stats-label">Total laporan aktif</div>
            <div class="stats-number"><?php echo number_format($stats['total'] ?? 0); ?></div>
        </div>
        <div class="stats-card card-hilang">
            <div class="stats-label">Hilang</div>
            <div class="stats-number"><?php echo number_format($stats['hilang'] ?? 0); ?></div>
        </div>
        <div class="stats-card card-ditemukan">
            <div class="stats-label">Ditemukan</div>
            <div class="stats-number"><?php echo number_format($stats['ditemukan'] ?? 0); ?></div>
        </div>
    </div> -->

    <!-- ========================================== -->
    <!-- LAPORAN DARI LOST_FOUND -->
    <!-- ========================================== -->
    <?php if (mysqli_num_rows($lost_data) > 0): ?>
    <div class="section-title">
        <h3>Laporan terbaru</h3>
        <span class="count-badge"><?php echo mysqli_num_rows($lost_data); ?> laporan</span>
        <div class="line"></div>
    </div>

    <div class="card-grid">
        <?php while ($lost = mysqli_fetch_assoc($lost_data)):

            // --- Ambil Gambar ---
            $gambar_list = !empty($lost['gambar']) ? explode(",", $lost['gambar']) : [];
            $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
            $image_path = "../uploads/lost&found/" . $gambar_utama;
            $image_exists = !empty($gambar_utama) && file_exists($image_path);

            // --- Normalisasi Jenis ---
            $norm = normalizeJenis($lost['jenis']);
            if ($norm === 'hilang') {
                $jenis_text = 'Hilang';
                $badge_class = 'badge-hilang';
                $durasi_hari = 7;
            } elseif ($norm === 'ditemukan') {
                $jenis_text = 'Ditemukan';
                $badge_class = 'badge-ditemukan';
                $durasi_hari = 30;
            } else {
                $jenis_text = htmlspecialchars($lost['jenis'] ?? 'Unknown');
                $badge_class = 'badge-unknown';
                $durasi_hari = 0;
            }

            // --- Hitung Sisa Waktu ---
            $created_at = strtotime($lost['created_at']);
            $now = time();
            $expired_at = $created_at + ($durasi_hari * 86400); // 86400 = 1 hari dalam detik
            $sisa_detik = $expired_at - $now;
            $sisa_hari = ceil($sisa_detik / 86400);

            // --- Lokasi ---
            $lokasi = !empty($lost['lokasi']) ? $lost['lokasi'] : 'Tidak diketahui';

            // --- Tanggal ---
            $tgl_raw = !empty($lost['tanggal']) ? $lost['tanggal'] : $lost['created_at'];
            $tgl_show = date('d M Y', strtotime($tgl_raw));

            // --- Nama Pengguna ---
            $nama_pengguna = $lost['nama_lengkap'] ?? 'Anonim';
        ?>
        <div class="card-item">
            <div class="card-image-wrapper">
                <?php if ($image_exists): ?>
                    <img
                        src="../uploads/lost&found/<?php echo htmlspecialchars($gambar_utama); ?>"
                        alt="<?php echo htmlspecialchars($lost['judul']); ?>"
                        loading="lazy"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                <?php else: ?>
                    <div class="no-image-placeholder">
                        <i class="fas fa-image"></i>
                        <span>Tidak ada gambar</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($lost['judul']); ?></h5>
                <div class="card-meta">
                    <span class="badge badge-status <?php echo $badge_class; ?>">
                        <?php echo $jenis_text; ?>
                    </span>
                    <span class="badge">
                        <?php echo htmlspecialchars($lokasi); ?>
                    </span>
                    <span class="badge">
                        <?php echo $tgl_show; ?>
                    </span>
                    <?php if ($sisa_hari > 0 && $durasi_hari > 0): ?>
                    <span class="badge badge-time">
                        <i class="fas fa-clock"></i>
                        <?php echo $sisa_hari; ?> hari lagi
                    </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($lost['deskripsi'])): ?>
                <p class="card-desc">
                    <?php echo htmlspecialchars(substr($lost['deskripsi'], 0, 100)) . (strlen($lost['deskripsi']) > 100 ? '...' : ''); ?>
                </p>
                <?php endif; ?>
                <div class="card-footer">
                    <span class="user-info">
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($nama_pengguna); ?>
                    </span>
                    <a href="detail.php?id=<?php echo (int)$lost['id']; ?>" class="btn-detail">
                        Detail <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>

    <!-- ========================================== -->
    <!-- EMPTY STATE -->
    <!-- ========================================== -->
    <div class="empty-state">
        <span class="empty-icon">＋</span>
        <h3>Belum ada laporan aktif</h3>
        <p>Belum ada laporan Lost & Found yang aktif saat ini. Laporkan barang hilang atau temuan Anda!</p>
        <a href="tambah.php" class="btn-back">
            <i class="fas fa-plus-circle"></i>
            Laporkan sekarang
        </a>
    </div>
    <?php endif; ?>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>