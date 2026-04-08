<?php
session_start();
// Cek login & role
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'kasir') {
    header("Location: ../index.php");
    exit;
}
$conn = new mysqli("sql100.infinityfree.com", "if0_41571279", "rafizhaf123", "if0_41571279_mommylaundry");

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
// Tanggal hari ini
$today = date('Y-m-d');

// 💰 Pendapatan hari ini (yang sudah lunas)
$q1 = $conn->query("
    SELECT SUM(t.total) as total
    FROM transaksi t
    JOIN pembayaran p ON t.id_transaksi = p.id_transaksi
    WHERE DATE(t.tanggal_masuk) = '$today'
    AND p.status_bayar = 'lunas'
");
$pendapatan = $q1->fetch_assoc()['total'] ?? 0;

// 🧾 Total transaksi hari ini
$q2 = $conn->query("
    SELECT COUNT(*) as total
    FROM transaksi
    WHERE DATE(tanggal_masuk) = '$today'
");
$total_transaksi = $q2->fetch_assoc()['total'] ?? 0;

// ✔ Transaksi lunas hari ini
$q3 = $conn->query("
    SELECT COUNT(*) as total
    FROM transaksi t
    JOIN pembayaran p ON t.id_transaksi = p.id_transaksi
    WHERE DATE(t.tanggal_masuk) = '$today'
    AND p.status_bayar = 'lunas'
");
$total_lunas = $q3->fetch_assoc()['total'] ?? 0;

// ⏳ Belum lunas
$q4 = $conn->query("
    SELECT COUNT(*) as total
    FROM pembayaran
    WHERE status_bayar = 'belum'
");
$belum_lunas = $q4->fetch_assoc()['total'] ?? 0;

// 📦 Siap diambil (status selesai)
$q5 = $conn->query("
    SELECT COUNT(*) as total
    FROM transaksi
    WHERE status = 'selesai'
");
$siap_ambil = $q5->fetch_assoc()['total'] ?? 0;
$rows = [];

$result = $conn->query("
    SELECT 
        t.id_transaksi,
        t.total,
        MAX(p.status_bayar) as status_bayar,
        MIN(dt.nama_pelanggan) as nama_pelanggan,
        GROUP_CONCAT(DISTINCT l.nama_layanan SEPARATOR ', ') as layanan_list
    FROM transaksi t
    LEFT JOIN pembayaran p ON t.id_transaksi = p.id_transaksi
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN layanan l ON dt.id_layanan = l.id_layanan
    GROUP BY t.id_transaksi
    ORDER BY t.id_transaksi DESC
    LIMIT 5
");

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - MommY Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Chewy&family=Nunito:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_kasir.css">
    <style>
        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ===== TOPBAR ===== */
        .topbar {
            background: white;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 12px rgba(105, 198, 255, 0.1);
            position: sticky;
            top: 0; z-index: 50;
        }

        .topbar-left h1 { font-size: 20px; font-weight: 800; color: var(--dark); }
        .topbar-left p { font-size: 13px; color: var(--gray-text); margin-top: 1px; }

        .topbar-right { display: flex; align-items: center; gap: 14px; }

    
        /* ===== CONTENT AREA ===== */
        .content-area { padding: 28px 32px; flex: 1; }

        /* ===== STAT CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 26px;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 22px 20px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            transition: transform 0.25s, box-shadow 0.25s;
            animation: fadeSlideUp 0.4s ease both;
        }

        .stat-card:nth-child(1) { animation-delay: 0.05s; }
        .stat-card:nth-child(2) { animation-delay: 0.10s; }
        .stat-card:nth-child(3) { animation-delay: 0.15s; }
        .stat-card:nth-child(4) { animation-delay: 0.20s; }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(105,198,255,0.18);
        }

        .stat-card.blue {
            background: linear-gradient(135deg, var(--blue) 0%, #45b0f0 100%);
        }

        .stat-card.pink {
            background: linear-gradient(135deg, #ff6b9d 0%, #ff8fb8 100%);
        }

        .stat-icon {
            width: 46px; height: 46px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-card:not(.blue):not(.pink) .stat-icon { background: var(--blue-light); color: var(--blue); }
        .stat-card.blue .stat-icon,
        .stat-card.pink .stat-icon { background: rgba(255,255,255,0.25); color: white; }

        .stat-label { font-size: 12px; font-weight: 600; color: var(--gray-text); }
        .stat-card.blue .stat-label,
        .stat-card.pink .stat-label { color: rgba(255,255,255,0.85); }

        .stat-value { font-size: 28px; font-weight: 800; color: var(--dark); line-height: 1; }
        .stat-card.blue .stat-value,
        .stat-card.pink .stat-value { color: white; }

        .stat-change { font-size: 12px; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .stat-change.up { color: #22c55e; }
        .stat-change.down { color: var(--pink); }
        .stat-card.blue .stat-change,
        .stat-card.pink .stat-change { color: rgba(255,255,255,0.9); }

        .stat-card::after {
            content: '';
            position: absolute;
            width: 90px; height: 90px;
            border-radius: 50%;
            bottom: -30px; right: -20px;
            background: rgba(105, 198, 255, 0.08);
        }

        .stat-card.blue::after,
        .stat-card.pink::after { background: rgba(255,255,255,0.08); }

        /* ===== BOTTOM GRID ===== */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            overflow: hidden;
            animation: fadeSlideUp 0.5s ease both;
        }

        .card:nth-child(1) { animation-delay: 0.25s; }
        .card:nth-child(2) { animation-delay: 0.30s; }

        .card-header {
            padding: 20px 22px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--blue-light);
        }

        .card-title {
            font-size: 15px;
            font-weight: 800;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-title i { color: var(--blue); font-size: 14px; }

        .card-action {
            font-size: 12px;
            font-weight: 700;
            color: var(--blue);
            text-decoration: none;
            background: var(--blue-light);
            padding: 5px 12px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .card-action:hover { background: var(--blue); color: white; }

        /* ===== TRANSAKSI TABLE ===== */
        .order-table { width: 100%; border-collapse: collapse; }

        .order-table th {
            font-size: 11px;
            font-weight: 700;
            color: #aac8da;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 8px 10px;
            text-align: left;
            border-bottom: 2px solid var(--blue-light);
        }

        .order-table td {
            padding: 12px 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid #f0f6fb;
        }

        .order-table tr:last-child td { border-bottom: none; }
        .order-table tr:hover td { background: var(--gray-light); }

        .status-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 8px;
            display: inline-block;
        }

        .status-badge.lunas   { background: #d1fae5; color: #059669; }
        .status-badge.belum   { background: #ffe0eb; color: #cc0055; }
        .status-badge.dp      { background: #fff3cd; color: #b88a00; }

        .pay-method {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 7px;
            background: var(--blue-light);
            color: var(--blue-dark);
        }
        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--blue-soft); border-radius: 99px; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1100px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .bottom-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .content-area { padding: 20px 16px; }
        }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">
            <img src="../assets/logo1.png" alt="Logo Mommy Laundry">
        </div>
        <div class="sidebar-brand-text">
            <div class="brand-mommy">MommY</div>
            <div class="brand-laundry">Laundry</div>
        </div>
    </div>

    <nav class="sidebar-menu">
       

        <div class="menu-label">Menu Kasir</div>
        <a href="../kasir/dashboard_kasir.php" class="menu-item active">
            <i class="fas fa-house"></i> Dashboard
        </a>
        <a href="../kasir/transaksi.php" class="menu-item "><i class="fas fa-circle-plus"></i> Tambah Transaksi</a>
        <a href="../kasir/riwayat_transaksi.php" class="menu-item">
            <i class="fas fa-receipt"></i> Riwayat Transaksi
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="user-role">Kasir</div>
            </div>
        </div>
        <a href="../logout.php" class="btn-logout">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <h1>Dashboard Kasir</h1>
            <p>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>! Shift hari ini berjalan lancar 💼</p>
        </div>
    </header>

    <!-- CONTENT -->
    <div class="content-area">

        <!-- STAT CARDS -->
        <div class="stats-grid">
            <div class="stat-card pink">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div>
                    <div class="stat-label">Pendapatan Hari Ini</div>
                    <div class="stat-value">Rp <?= number_format($pendapatan, 0, ',', '.') ?></div>
                </div>
            </div>

            <div class="stat-card blue">
                <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                <div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                    <div class="stat-value"><?= $total_transaksi ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="stat-label">Menunggu Pembayaran</div>
                    <div class="stat-value"><?= $belum_lunas ?></div>
                </div>

            </div>

            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-box-open"></i></div>
                <div>
                    <div class="stat-label">Siap Diambil</div>
                    <div class="stat-value"><?= $siap_ambil ?></div>
                </div>
            </div>
        </div>
        <!-- BOTTOM GRID -->
        <div class="bottom-grid">
            <!-- TABEL TRANSAKSI TERBARU -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-receipt"></i> Transaksi Terbaru
                    </div>
                    <a href="../kasir/riwayat_transaksi.php" class="card-action">Lihat Semua</a>
                </div>
                <div style="padding: 0 0 4px;">
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Layanan</th>
                                <th>Total</th>
        
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($rows)): ?>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($r['nama_pelanggan'] ?? '-') ?>
                                    </td>
                                    <td><?= htmlspecialchars($r['layanan_list'] ?? '-') ?></td>

                                    <td>
                                        Rp <?= number_format($r['total'] ?? 0, 0, ',', '.') ?>
                                    </td>

                                    <td>
                                        <?php 
                                        $status = $r['status_bayar'] ?? 'belum';

                                        $class = 'belum';
                                        $label = 'Belum Lunas';

                                        if ($status == 'lunas') {
                                            $class = 'lunas';
                                            $label = 'Lunas';
                                        }
                                        ?>
                                        <span class="status-badge <?= $class ?>">
                                            <?= $label ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center;">Belum ada transaksi</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>