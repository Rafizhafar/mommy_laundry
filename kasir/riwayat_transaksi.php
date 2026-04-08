<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'kasir') {
    header("Location: ../index.php");
    exit;
}

// ============================================================
//  FUNGSI KONEKSI
// ============================================================
function buat_koneksi() {
    $conn = new mysqli(
        "sql100.infinityfree.com",
        "if0_41571279",
        "rafizhaf123",
        "if0_41571279_mommylaundry"
    );
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    return $conn;
}

// ============================================================
//  FUNGSI FILTER / PENCARIAN
// ============================================================
function ambil_filter_dari_get() {
    return [
        'status' => $_GET['status'] ?? '',
        'bayar'  => $_GET['bayar']  ?? '',
        'cari'   => trim($_GET['cari'] ?? ''),
    ];
}

function bangun_klausa_where($conn, $filter) {
    $where = ["1=1"];

    if ($filter['status']) {
        $where[] = "t.status = '" . $conn->real_escape_string($filter['status']) . "'";
    }

    if ($filter['bayar']) {
        $where[] = "(
            SELECT p2.status_bayar FROM pembayaran p2
            WHERE p2.id_transaksi = t.id_transaksi
            ORDER BY p2.id_pembayaran DESC LIMIT 1
        ) = '" . $conn->real_escape_string($filter['bayar']) . "'";
    }

    if ($filter['cari']) {
        $cari_esc = $conn->real_escape_string($filter['cari']);
        $where[]  = "(dt.nama_pelanggan LIKE '%{$cari_esc}%'
                      OR dt.no_hp LIKE '%{$cari_esc}%')";
    }

    return implode(' AND ', $where);
}

function ambil_data_transaksi($conn, $where_sql) {
    $sql = "
        SELECT
            t.id_transaksi,
            t.tanggal_masuk,
            t.tanggal_selesai,
            t.status,
            t.total,
            (
                SELECT p.status_bayar
                FROM pembayaran p
                WHERE p.id_transaksi = t.id_transaksi
                ORDER BY p.id_pembayaran DESC
                LIMIT 1
            ) AS status_bayar,
            MIN(dt.nama_pelanggan) AS nama_pelanggan,
            MIN(dt.no_hp)          AS no_hp,
            GROUP_CONCAT(
                DISTINCT l.nama_layanan
                ORDER BY l.nama_layanan
                SEPARATOR ', '
            ) AS layanan_list
        FROM transaksi t
        LEFT JOIN detail_transaksi dt ON dt.id_transaksi = t.id_transaksi
        LEFT JOIN layanan l           ON l.id_layanan    = dt.id_layanan
        WHERE $where_sql
        GROUP BY t.id_transaksi
        ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC
    ";

    $result = $conn->query($sql);
    $rows   = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

// ============================================================
//  FUNGSI PERUBAHAN STATUS
// ============================================================
function proses_tandai_lunas($conn, $id) {
    $id = (int)$id;
    $conn->query("
        UPDATE pembayaran
        SET status_bayar = 'lunas', tanggal_bayar = NOW()
        WHERE id_transaksi = $id
    ");
    header("Location: riwayat_transaksi.php");
    exit;
}

function proses_tandai_selesai($conn, $id) {
    $id = (int)$id;

    // Cek status bayar terbaru sebelum menyelesaikan transaksi
    $cek = $conn->query("
        SELECT status_bayar
        FROM pembayaran
        WHERE id_transaksi = $id
        ORDER BY id_pembayaran DESC
        LIMIT 1
    ")->fetch_assoc();

    // Hanya boleh selesai jika sudah lunas
    if ($cek && $cek['status_bayar'] === 'lunas') {
        $conn->query("
            UPDATE transaksi
            SET status = 'selesai'
            WHERE id_transaksi = $id
        ");
    }

    header("Location: riwayat_transaksi.php");
    exit;
}

function tangani_aksi_status($conn) {
    if (isset($_GET['lunas'])) {
        proses_tandai_lunas($conn, $_GET['lunas']);
    }
    if (isset($_GET['selesai'])) {
        proses_tandai_selesai($conn, $_GET['selesai']);
    }
}

// ============================================================
//  EKSEKUSI UTAMA
// ============================================================
$conn = buat_koneksi();

// Tangani aksi perubahan status (redirect jika ada)
tangani_aksi_status($conn);

// Ambil filter & data transaksi
$filter    = ambil_filter_dari_get();
$where_sql = bangun_klausa_where($conn, $filter);
$rows      = ambil_data_transaksi($conn, $where_sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Transaksi - MommY Laundry</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Chewy&family=Nunito:wght@400;600;700;800&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style_transaksi.css">
<link rel="stylesheet" href="../assets/css/style_riwayat.css">
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo"><img src="../assets/logo1.png" alt="MommY Laundry"></div>
        <div class="sidebar-brand-text">
            <div class="brand-mommy">MommY</div>
            <div class="brand-laundry">Laundry</div>
        </div>
    </div>
    <nav class="sidebar-menu">
        <div class="menu-label">Menu Kasir</div>
        <a href="../kasir/dashboard_kasir.php"        class="menu-item"><i class="fas fa-house"></i> Dashboard</a>
        <a href="../kasir/transaksi.php"         class="menu-item"><i class="fas fa-circle-plus"></i> Tambah Transaksi</a>
        <a href="../kasir/riwayat_transaksi.php" class="menu-item active"><i class="fas fa-receipt"></i> Riwayat Transaksi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-info">
                <div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div>
                <div class="user-role">Kasir</div>
            </div>
        </div>
        <a href="../logout.php" class="btn-logout"><i class="fas fa-right-from-bracket"></i> Logout</a>
    </div>
</aside>

<!-- MAIN -->
<div class="main-content">
    <header class="topbar">
        <div class="topbar-left">
            <h1>Riwayat Transaksi</h1>
            <p>Semua data transaksi laundry 🧾</p>
        </div>
        <a href="../kasir/transaksi.php" class="btn-sa primary"
           style="text-decoration:none;display:inline-flex;align-items:center;gap:7px;
                  padding:9px 16px;border-radius:11px;font-family:'Nunito',sans-serif;
                  font-size:13px;font-weight:700;">
            <i class="fas fa-circle-plus"></i> Transaksi Baru
        </a>
    </header>

    <div class="content-area">

        <!-- Filter -->
        <form method="GET" class="filter-bar">
            <input type="text" name="cari"
                   placeholder="🔍 Cari nama / no. HP..."
                   value="<?= htmlspecialchars($filter['cari']) ?>">

            <select name="status">
                <option value="">Semua Status</option>
                <option value="proses"  <?= $filter['status'] === 'proses'  ? 'selected' : '' ?>>Proses</option>
                <option value="selesai" <?= $filter['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>

            <select name="bayar">
                <option value="">Semua Bayar</option>
                <option value="lunas" <?= $filter['bayar'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="belum" <?= $filter['bayar'] === 'belum' ? 'selected' : '' ?>>Belum Lunas</option>
            </select>

            <button type="submit" class="btn-filter">
                <i class="fas fa-magnifying-glass"></i> Cari
            </button>

            <?php if ($filter['cari'] || $filter['status'] || $filter['bayar']): ?>
            <a href="riwayat_transaksi.php" class="btn-reset">
                <i class="fas fa-xmark"></i> Reset
            </a>
            <?php endif; ?>
        </form>

        <!-- Tabel -->
        <div class="table-wrap">
            <div class="table-head">
                <h2>
                    <i class="fas fa-receipt" style="color:var(--blue);margin-right:8px;"></i>
                    Data Transaksi
                </h2>
                <span><?= count($rows) ?> transaksi ditemukan</span>
            </div>

            <?php if (empty($rows)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>Belum ada transaksi<?= ($filter['cari'] || $filter['status'] || $filter['bayar']) ? ' yang sesuai filter' : '' ?>.</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Tgl Masuk</th>
                        <th>Est. Selesai</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; foreach ($rows as $r): ?>
                <tr>
                    <td data-label="#" class="td-id"><?= $no++ ?></td>

                    <td data-label="Pelanggan">
                        <div class="td-name"><?= htmlspecialchars($r['nama_pelanggan'] ?? '-') ?></div>
                        <div class="td-hp"><?= htmlspecialchars($r['no_hp'] ?? '-') ?></div>
                    </td>

                    <td data-label="Layanan" class="td-layanan"
                        title="<?= htmlspecialchars($r['layanan_list'] ?? '') ?>">
                        <?= htmlspecialchars($r['layanan_list'] ?? '-') ?>
                    </td>

                    <td data-label="Tgl Masuk">
                        <?= $r['tanggal_masuk'] ? date('d M Y', strtotime($r['tanggal_masuk'])) : '-' ?>
                    </td>

                    <td data-label="Est. Selesai">
                        <?= $r['tanggal_selesai'] ? date('d M Y', strtotime($r['tanggal_selesai'])) : '-' ?>
                    </td>

                    <td data-label="Total" class="td-total">
                        Rp <?= number_format($r['total'], 0, ',', '.') ?>
                    </td>

                    <td data-label="Status">
                        <?php
                        $s       = $r['status'] ?? 'proses';
                        $badge_s = ['proses' => 'badge-proses', 'selesai' => 'badge-selesai', 'batal' => 'badge-batal'];
                        $icon_s  = ['proses' => 'fa-spinner',   'selesai' => 'fa-circle-check', 'batal' => 'fa-circle-xmark'];
                        ?>
                        <span class="badge <?= $badge_s[$s] ?? 'badge-proses' ?>">
                            <i class="fas <?= $icon_s[$s] ?? 'fa-spinner' ?>"></i>
                            <?= ucfirst($s) ?>
                        </span>
                    </td>

                    <td data-label="Bayar">
                        <?php $b = $r['status_bayar'] ?? 'belum'; ?>
                        <span class="badge <?= $b === 'lunas' ? 'badge-lunas' : 'badge-belum' ?>">
                            <i class="fas <?= $b === 'lunas' ? 'fa-check' : 'fa-clock' ?>"></i>
                            <?= $b === 'lunas' ? 'Lunas' : 'Belum' ?>
                        </span>
                    </td>

                    <td data-label="Aksi" class="td-aksi">
                        <!-- Tombol Lunas -->
                        <?php if (($r['status_bayar'] ?? 'belum') !== 'lunas'): ?>
                            <a href="?lunas=<?= $r['id_transaksi'] ?>"
                               class="btn btn-lunas"
                               onclick="return confirm('Tandai sebagai lunas?')">
                               💳 Lunaskan
                            </a>
                        <?php else: ?>
                            <span class="badge badge-lunas">✔ Lunas</span>
                        <?php endif; ?>

                        <!-- Tombol Selesai -->
                        <?php if ($r['status'] !== 'selesai'): ?>
                            <?php if (($r['status_bayar'] ?? 'belum') === 'lunas'): ?>
                                <a href="?selesai=<?= $r['id_transaksi'] ?>"
                                   class="btn btn-selesai"
                                   onclick="return confirm('Selesaikan transaksi?')">
                                   ✔ Selesaikan
                                </a>
                            <?php else: ?>
                                <span class="btn-disabled">Menunggu bayar</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-selesai">✔ Selesai</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

    </div><!-- /content-area -->
</div><!-- /main-content -->

</body>
</html>