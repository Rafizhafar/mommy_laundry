<?php
session_start();
include '../koneksi.php';
// Cek login & role
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

function hitungJumlah($conn, $tabel, $alias = 'total') {
    $query = mysqli_query($conn, "SELECT COUNT(*) as $alias FROM $tabel");
    $data = mysqli_fetch_assoc($query);
    return $data[$alias];
}

$total_user = hitungJumlah($conn, "users", "total_user");
$total_layanan = hitungJumlah($conn, "layanan", "total_layanan");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - MommY Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Chewy&family=Nunito:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ===== TOPBAR ===== */
        .topbar {
            background: white;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 12px rgba(105, 198, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .topbar-left h1 {
            font-size: 20px;
            font-weight: 800;
            color: var(--dark);
        }

        .topbar-left p {
            font-size: 13px;
            color: var(--gray-text);
            margin-top: 1px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        /* ===== CONTENT AREA ===== */
        .content-area {
            padding: 28px 32px;
            flex: 1;
        }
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
            color: white;
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-card:not(.blue) .stat-icon { background: var(--blue-light); color: var(--blue); }
        .stat-card.blue .stat-icon { background: rgba(255,255,255,0.25); color: white; }

        .stat-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--gray-text);
        }

        .stat-card.blue .stat-label { color: rgba(255,255,255,0.8); }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            line-height: 1;
        }

        .stat-card.blue .stat-value { color: white; }

        .stat-change {
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .stat-change.up { color: #22c55e; }
        .stat-change.down { color: #ff6b9d; }
        .stat-card.blue .stat-change { color: rgba(255,255,255,0.85); }

        .stat-card::after {
            content: '';
            position: absolute;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            bottom: -30px;
            right: -20px;
            background: rgba(105, 198, 255, 0.08);
        }

        .stat-card.blue::after { background: rgba(255,255,255,0.08); }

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
            <img src="../assets/logo1.png" alt="Logo Mommy Laundry" srcset="">
        </div>
        <div class="sidebar-brand-text">
            <div class="brand-mommy">MommY</div>
            <div class="brand-laundry">Laundry</div>
        </div>
    </div>

    <nav class="sidebar-menu">
    <div class="menu-label">Menu Utama</div>
    
    <a href="/admin/dashboard.php" class="menu-item active">
        <i class="fas fa-house"></i> Dashboard
    </a>
    
    <a href="/admin/users.php" class="menu-item">
        <i class="fas fa-user"></i> Pengguna
    </a>
    
    <a href="/admin/layanan.php" class="menu-item">
        <i class="fas fa-shirt"></i> Layanan
    </a>
</nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="user-role">Administrator</div>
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
            <h1>Dashboard Admin</h1>
            <p>Selamat datang kembali, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</p>
        </div>
        
    </header>

    <!-- CONTENT -->
    <div class="content-area">

        <div class="stats-grid">

    <!-- TOTAL USER -->
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-user"></i></div>
        <div>
            <div class="stat-label">Total Pengguna</div>
            <div class="stat-value"><?php echo $total_user; ?></div>
        </div>
        <div class="stat-change up">
            <i class="fas fa-database"></i> Data dari database
        </div>
    </div>

    <!-- TOTAL LAYANAN -->
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-shirt"></i></div>
        <div>
            <div class="stat-label">Total Layanan</div>
            <div class="stat-value"><?php echo $total_layanan; ?></div>
        </div>
        <div class="stat-change up">
            <i class="fas fa-database"></i> Data dari database
        </div>
    </div>

</div>
    </div>
</div>

</body>
</html>