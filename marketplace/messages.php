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

// ============================================================
// AMBIL DATA CHAT ROOM
// ============================================================
$data = mysqli_query($conn,"
SELECT *
FROM marketplace_chat_rooms
WHERE seller_id='$user_id'
OR buyer_id='$user_id'
ORDER BY id DESC
");

// ============================================================
// HITUNG STATISTIK
// ============================================================
$stat_total = mysqli_num_rows($data);

// Reset pointer query untuk digunakan lagi
mysqli_data_seek($data, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Marketplace - Batam</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           ROOT VARIABLES (DISAMAKAN DENGAN MARKETPLACE INDEX)
           ============================================================ */
        :root {
            --ink: #10302B;
            --teal-deep: #0E4B45;
            --teal-mid: #17685F;
            --sea-foam: #D9EEE8;
            --sand: #FBF6EC;
            --sand-dim: #F3ECDC;
            --coral: #FF6F4D;
            --coral-deep: #E2502F;
            --gold: #F2B705;
            --white: #FFFFFF;
            --line-soft: rgba(16,48,43,0.12);
            --text-soft: #5B6C67;
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
            --radius-lg: 26px;
            --radius-md: 18px;
            --radius-sm: 10px;
            --shadow-soft: 0 18px 40px -18px rgba(16,48,43,0.35);
            --shadow-deep: 0 28px 60px -20px rgba(16,48,43,0.55);
            --ease: cubic-bezier(.22,.9,.32,1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-body);
            background: #f8f9fa;
            color: var(--ink);
            line-height: 1.6;
        }

        a { text-decoration: none; color: inherit; }
        img { max-width: 100%; height: auto; display: block; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; }
        }

        .reveal { opacity: 0; transform: translateY(10px); animation: reveal-up .6s var(--ease) forwards; }
        @keyframes reveal-up { to { opacity: 1; transform: translateY(0); } }

        /* ============================================================
           CONTAINER
           ============================================================ */
        .chat-container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ============================================================
           PAGE HEADER (style marketplace index.php)
           ============================================================ */
        .page-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 3rem;
            padding: 0 20px;
        }

        .page-header .chat-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: .78rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--teal-mid);
            background: rgba(23,104,95,0.1);
            padding: 7px 16px;
            border-radius: 999px;
            margin-bottom: 18px;
        }

        .page-header h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: clamp(2rem, 4vw, 2.8rem);
            color: var(--ink);
            line-height: 1.12;
            margin: 0 0 10px;
        }

        .page-header h1 span {
            font-style: italic;
            color: var(--teal-mid);
            font-weight: 500;
        }

        .page-header .subtitle {
            font-family: var(--font-body);
            font-size: 1rem;
            color: var(--text-soft);
            max-width: 520px;
            margin: 0 auto 22px;
        }

        .page-header .header-line {
            width: 64px;
            height: 3px;
            margin: 0 auto;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--teal-mid), var(--teal-deep));
        }

        /* ============================================================
           STATISTICS CARDS (style marketplace index.php)
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-card {
            background: var(--white);
            padding: 1.2rem 1.5rem;
            border-radius: var(--radius-md);
            border: 1px solid #e5e5e5;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-soft);
            border-color: var(--teal-mid);
        }

        .stats-card .stats-number {
            font-family: var(--font-display);
            font-size: 1.8rem;
            font-weight: 700;
            line-height: 1.2;
            display: block;
            color: var(--ink);
        }

        .stats-card .stats-label {
            font-family: var(--font-body);
            font-size: 0.75rem;
            color: var(--text-soft);
            font-weight: 500;
            margin-top: 0.3rem;
        }

        .stats-card.card-unread .stats-number { color: var(--coral-deep); }
        .stats-card.card-active .stats-number { color: var(--teal-mid); }

        /* ============================================================
           SECTION TITLE (style marketplace index.php)
           ============================================================ */
        .section-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 0 4px;
        }

        .section-title h3 {
            font-family: var(--font-display);
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--ink);
            margin: 0;
            white-space: nowrap;
        }

        .section-title .line {
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, var(--line-soft), transparent);
            border-radius: 2px;
        }

        /* ============================================================
           CHAT ROOM LIST
           ============================================================ */
        .chat-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .chat-item {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            padding: 1.1rem 1.4rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            color: var(--ink);
        }

        .chat-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-soft);
            border-color: var(--teal-mid);
        }

        .chat-item .chat-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--sea-foam);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-display);
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--teal-deep);
            flex-shrink: 0;
            overflow: hidden;
        }

        .chat-item .chat-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .chat-item .chat-content {
            flex: 1;
            min-width: 0;
        }

        .chat-item .chat-content .chat-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 0.3rem 0.8rem;
            margin-bottom: 0.3rem;
        }

        .chat-item .chat-content .chat-header .chat-name {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 600;
            color: var(--ink);
        }

        .chat-item .chat-content .chat-header .chat-product {
            font-family: var(--font-body);
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: var(--teal-deep);
            background: var(--sea-foam);
            padding: 0.18rem 0.75rem;
            border-radius: 100px;
            white-space: nowrap;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-item .chat-content .chat-header .chat-time {
            font-family: var(--font-body);
            font-size: 0.7rem;
            font-weight: 500;
            color: var(--text-soft);
            white-space: nowrap;
        }

        .chat-item .chat-content .chat-preview {
            font-family: var(--font-body);
            font-size: 0.86rem;
            color: var(--text-soft);
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .chat-item .chat-content .chat-preview .chat-unread {
            display: inline-block;
            background: var(--coral);
            color: #ffffff;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.15rem 0.6rem;
            border-radius: 100px;
            margin-left: 0.5rem;
            vertical-align: middle;
        }

        .chat-item .chat-action {
            flex-shrink: 0;
        }

        .chat-item .chat-action .btn-chat {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.65rem 1.4rem;
            background: var(--teal-mid);
            color: #ffffff;
            border-radius: 999px;
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 0.8rem;
            border: none;
            transition: all 0.3s ease;
        }

        .chat-item .chat-action .btn-chat:hover {
            background: var(--teal-deep);
            gap: 12px;
        }

        /* ============================================================
           EMPTY STATE (style marketplace index.php)
           ============================================================ */
        .empty-state-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 40vh;
            padding: 40px 20px;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2.5rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            max-width: 500px;
            width: 100%;
        }

        .empty-state .empty-icon {
            font-size: 3rem;
            margin-bottom: 1.25rem;
            display: block;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 0.6rem;
        }

        .empty-state p {
            font-family: var(--font-body);
            color: var(--text-soft);
            font-size: 0.95rem;
            max-width: 400px;
            margin: 0 auto 1.6rem;
            line-height: 1.6;
        }

        .empty-state .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.7rem 1.8rem;
            background: var(--teal-mid);
            color: #ffffff;
            text-decoration: none;
            border-radius: 50px;
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
        }

        .empty-state .btn-back:hover {
            background: var(--teal-deep);
            gap: 14px;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 991.98px) {
            .stats-grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 767.98px) {
            .chat-container { padding: 1.5rem 1rem 3rem; }

            .page-header h1 { font-size: 1.8rem; }

            .stats-grid { grid-template-columns: repeat(3, 1fr); gap: 0.7rem; }
            .stats-card { padding: 1rem 0.9rem; }
            .stats-card .stats-number { font-size: 1.4rem; }

            .chat-item { padding: 0.9rem 1.1rem; flex-wrap: wrap; border-radius: var(--radius-md); }

            .chat-item .chat-avatar { width: 42px; height: 42px; font-size: 1rem; }

            .chat-item .chat-content .chat-header .chat-name { font-size: 0.88rem; }
            .chat-item .chat-content .chat-header .chat-product { font-size: 0.6rem; max-width: 120px; }
            .chat-item .chat-content .chat-header .chat-time { font-size: 0.6rem; }

            .chat-item .chat-action .btn-chat { font-size: 0.72rem; padding: 0.5rem 1rem; }

            .section-title h3 { font-size: 1.15rem; }
        }

        @media (max-width: 575.98px) {
            .stats-grid { grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem; }

            .stats-card { padding: 0.8rem 0.6rem; }
            .stats-card .stats-number { font-size: 1.15rem; }
            .stats-card .stats-label { font-size: 0.62rem; }

            .chat-item { flex-direction: column; align-items: stretch; gap: 0.7rem; }

            .chat-item .chat-avatar { width: 40px; height: 40px; font-size: 0.9rem; }

            .chat-item .chat-content .chat-header { flex-wrap: wrap; }
            .chat-item .chat-content .chat-header .chat-product { max-width: 100%; white-space: normal; }

            .chat-item .chat-action { text-align: right; }
            .chat-item .chat-action .btn-chat { width: 100%; justify-content: center; }

            .empty-state { padding: 2.5rem 1.5rem; }
        }
    </style>
</head>
<body>

<div class="chat-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER (style marketplace index.php) -->
    <!-- ========================================== -->
    <div class="page-header reveal">
        <span class="chat-label"><i class="fas fa-comment-dots"></i> Pesan</span>
        <h1>Pesan <span>Marketplace</span></h1>
        <p class="subtitle">Kelola percakapan dengan pembeli dan penjual</p>
        <div class="header-line"></div>
    </div>

    <!-- ========================================== -->
    <!-- STATISTICS -->
    <!-- ========================================== -->
    <!-- <div class="stats-grid">
        <div class="stats-card card-total">
            <span class="stats-number"><?php echo number_format($stat_total); ?></span>
            <span class="stats-label">Total percakapan</span>
        </div>
        <div class="stats-card card-unread">
            <span class="stats-number">
                <?php
                // Hitung pesan belum dibaca
                $unread_query = mysqli_query($conn,"
                    SELECT COUNT(*) as total 
                    FROM marketplace_messages m
                    JOIN marketplace_chat_rooms r ON m.room_id = r.id
                    WHERE (r.seller_id = '$user_id' OR r.buyer_id = '$user_id')
                    AND m.sender_id != '$user_id'
                    AND m.is_read = 0
                ");
                $unread = mysqli_fetch_assoc($unread_query);
                echo number_format($unread['total'] ?? 0);
                ?>
            </span>
            <span class="stats-label">Belum dibaca</span>
        </div>
        <div class="stats-card card-active">
            <span class="stats-number">
                <?php
                // Hitung percakapan aktif (7 hari terakhir)
                $active_query = mysqli_query($conn,"
                    SELECT COUNT(DISTINCT room_id) as total 
                    FROM marketplace_messages 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    AND room_id IN (
                        SELECT id FROM marketplace_chat_rooms 
                        WHERE seller_id = '$user_id' OR buyer_id = '$user_id'
                    )
                ");
                $active = mysqli_fetch_assoc($active_query);
                echo number_format($active['total'] ?? 0);
                ?>
            </span>
            <span class="stats-label">Percakapan aktif</span>
        </div>
    </div> -->

    <!-- ========================================== -->
    <!-- DAFTAR CHAT ROOM -->
    <!-- ========================================== -->
    <?php if (mysqli_num_rows($data) > 0): ?>

    <div class="section-title reveal">
        <h3>Percakapan Anda</h3>
        <div class="line"></div>
    </div>

    <div class="chat-list reveal" style="animation-delay:.06s">
        <?php 
        // Reset pointer data
        mysqli_data_seek($data, 0);
        
        while($room = mysqli_fetch_array($data)):

            // Tentukan lawan chat
            if($room['seller_id'] == $user_id) {
                $lawan_id = $room['buyer_id'];
            } else {
                $lawan_id = $room['seller_id'];
            }

            // Ambil data user
            $user = mysqli_fetch_array(mysqli_query($conn,"
                SELECT * FROM users WHERE id='$lawan_id'
            "));

            // Ambil data produk
            $produk = mysqli_fetch_array(mysqli_query($conn,"
                SELECT * FROM marketplace_posts WHERE id='".$room['marketplace_id']."'
            "));

            // Ambil pesan terakhir
            $last = mysqli_fetch_array(mysqli_query($conn,"
                SELECT * FROM marketplace_messages
                WHERE room_id='".$room['id']."'
                ORDER BY id DESC
                LIMIT 1
            "));

            // Hitung pesan belum dibaca
            $unread_count = mysqli_fetch_array(mysqli_query($conn,"
                SELECT COUNT(*) as total FROM marketplace_messages
                WHERE room_id='".$room['id']."'
                AND sender_id != '$user_id'
                AND is_read = 0
            "));

            // Format waktu
            $time = !empty($last['created_at']) ? date('d M Y, H:i', strtotime($last['created_at'])) : '';

            // Nama user
            $nama_user = $user ? $user['nama_lengkap'] : 'User Tidak Diketahui';

            // Nama produk
            $nama_produk = $produk ? $produk['judul'] : 'Produk tidak tersedia';

            // Inisial avatar
            $inisial = strtoupper(substr($nama_user, 0, 1));
        ?>
        <div class="chat-item">
            <div class="chat-avatar">
                <?php if(!empty($user['foto']) && file_exists("../uploads/users/" . $user['foto'])): ?>
                    <img src="../uploads/users/<?php echo htmlspecialchars($user['foto']); ?>" alt="<?php echo htmlspecialchars($nama_user); ?>">
                <?php else: ?>
                    <span><?php echo $inisial; ?></span>
                <?php endif; ?>
            </div>
            <div class="chat-content">
                <div class="chat-header">
                    <span class="chat-name"><?php echo htmlspecialchars($nama_user); ?></span>
                    <span class="chat-product"><?php echo htmlspecialchars($nama_produk); ?></span>
                    <?php if($time): ?>
                    <span class="chat-time"><i class="far fa-clock"></i> <?php echo $time; ?></span>
                    <?php endif; ?>
                </div>
                <div class="chat-preview">
                    <?php if($last): ?>
                        <?php echo htmlspecialchars(substr($last['message'], 0, 60)) . (strlen($last['message']) > 60 ? '...' : ''); ?>
                    <?php else: ?>
                        <span style="color: var(--text-soft); opacity: 0.7;">Belum ada pesan</span>
                    <?php endif; ?>
                    <?php if(!empty($unread_count['total']) && $unread_count['total'] > 0): ?>
                        <span class="chat-unread"><?php echo $unread_count['total']; ?> baru</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="chat-action">
                <a href="room.php?id=<?php echo $room['id']; ?>" class="btn-chat">
                    <i class="fas fa-comment-dots"></i> Buka
                </a>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>

    <!-- ========================================== -->
    <!-- EMPTY STATE (style marketplace index.php) -->
    <!-- ========================================== -->
    <div class="empty-state-wrapper reveal">
        <div class="empty-state">
            <span class="empty-icon">💬</span>
            <h3>Belum Ada Percakapan</h3>
            <p>Anda belum memiliki percakapan di marketplace. Mulai chatting dengan pembeli atau penjual sekarang!</p>
            <a href="../marketplace/index.php" class="btn-back">
                <i class="fas fa-store"></i>
                Kunjungi Marketplace
            </a>
        </div>
    </div>

    <?php endif; ?>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>