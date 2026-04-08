<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

$conn = new mysqli("sql100.infinityfree.com", "if0_41571279", "rafizhaf123", "if0_41571279_mommylaundry");
if ($conn->connect_error) die("Koneksi gagal");

$msg = '';

// ── FUNGSI ──────────────────────────────────────────────────────────────────

function hapusLayanan($conn, $id) {
    $id = (int)$id;

    $cek = $conn->query("SELECT COUNT(*) as total FROM detail_transaksi WHERE id_layanan=$id");
    if ($cek) {
        $row = $cek->fetch_assoc();
        if ($row['total'] > 0) {
            return ['success' => false, 'msg' => 'Layanan tidak dapat dihapus karena masih digunakan dalam ' . $row['total'] . ' transaksi.'];
        }
    }

    $hapus = $conn->query("DELETE FROM layanan WHERE id_layanan=$id");
    if ($hapus) {
        return ['success' => true, 'msg' => 'Layanan berhasil dihapus.'];
    } else {
        return ['success' => false, 'msg' => 'Gagal menghapus layanan. Silakan coba lagi.'];
    }
}

function simpanLayanan($conn, $data) {
    $id    = (int)($data['id_layanan'] ?? 0);
    $nama  = $conn->real_escape_string($data['nama_layanan']);
    $harga = (float)$data['harga'];

    if ($id) {
        return $conn->query("UPDATE layanan SET nama_layanan='$nama', harga=$harga WHERE id_layanan=$id");
    } else {
        return $conn->query("INSERT INTO layanan (nama_layanan, harga) VALUES ('$nama', $harga)");
    }
}

function getLayananById($conn, $id) {
    $id = (int)$id;
    $result = $conn->query("SELECT * FROM layanan WHERE id_layanan=$id");
    return $result ? $result->fetch_assoc() : null;
}

function getAllLayanan($conn, $search = '') {
    $keyword = $conn->real_escape_string($search);
    $where   = $search ? "WHERE nama_layanan LIKE '%$keyword%'" : '';
    return $conn->query("SELECT * FROM layanan $where ORDER BY id_layanan DESC");
}

function getStatistikHarga($conn) {
    $min = $conn->query("SELECT MIN(CAST(harga AS DECIMAL(15,2))) AS h FROM layanan")->fetch_assoc();
    $max = $conn->query("SELECT MAX(CAST(harga AS DECIMAL(15,2))) AS h FROM layanan")->fetch_assoc();
    return [
        'min' => $min['h'] ?? 0,
        'max' => $max['h'] ?? 0,
    ];
}

function getTotalLayanan($conn) {
    $result = $conn->query("SELECT COUNT(*) as c FROM layanan")->fetch_assoc();
    return $result['c'] ?? 0;
}

// ── AKSI GET/POST ────────────────────────────────────────────────────────────

// DELETE
$msgType = 'success';
if (isset($_GET['delete'])) {
    $id     = (int)$_GET['delete'];
    $result = hapusLayanan($conn, $id);
    $msg     = $result['msg'];
    $msgType = $result['success'] ? 'success' : 'error';
}

// SIMPAN / UPDATE (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (simpanLayanan($conn, $_POST)) {
        $id      = (int)($_POST['id_layanan'] ?? 0);
        $postMsg = $id ? 'Layanan berhasil diperbarui.' : 'Layanan baru berhasil ditambahkan.';
        header("Location: layanan.php?msg=" . urlencode($postMsg) . "&msgtype=success");
        exit;
    }
}

// Ambil pesan dari redirect
if (isset($_GET['msg']) && $_GET['msg']) {
    $msg     = htmlspecialchars($_GET['msg']);
    $msgType = $_GET['msgtype'] ?? 'success';
}

// EDIT — ambil data layanan untuk diisi ke form
$editLayanan = null;
if (isset($_GET['edit'])) {
    $editLayanan = getLayananById($conn, (int)$_GET['edit']);
}

// Tampilkan form jika ?form=1 atau sedang edit
$showForm = isset($_GET['form']) || !empty($editLayanan);

// Pencarian
$search = trim($_GET['search'] ?? '');

// Data untuk tampilan
$layanan  = getAllLayanan($conn, $search);
$statistik = getStatistikHarga($conn);
$hargaMin = $statistik['min'];
$hargaMax = $statistik['max'];
$total    = getTotalLayanan($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan - MommY Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Chewy&family=Nunito:wght@600;700;800&family=Montserrat:wght@800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .main {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #fff;
            padding: 14px 26px;
            box-shadow: 0 2px 12px rgba(105, 198, 255, .1);
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .topbar h1 { font-size: 18px; font-weight: 800; }
        .topbar p  { font-size: 12px; color: var(--gray-text); }
        .content   { padding: 24px 26px; }

        /* ALERT */
        .alert {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 11px 15px;
            border-radius: 11px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 14px;
        }
        .alert-success { background: #f0fdf4; color: #16a34a; border: 2px solid #bbf7d0; }
        .alert-error {
            background: #fef2f2;   /* merah sangat muda */
            color: #dc2626;        /* merah utama */
            border: 2px solid #fecaca; /* border merah soft */
        }

        /* SUMMARY CARDS */
        .summary-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .summary-card {
            background: #fff;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .summary-icon {
            width: 40px; height: 40px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; flex-shrink: 0;
        }
        .summary-icon.blue   { background: var(--blue-light); color: var(--blue); }
        .summary-icon.green  { background: #f0fdf4; color: #16a34a; }
        .summary-icon.purple { background: #fdf4ff; color: #a855f7; }
        .summary-val { font-size: 20px; font-weight: 800; color: var(--dark); line-height: 1; }
        .summary-lbl { font-size: 11px; color: var(--gray-text); font-weight: 600; margin-top: 2px; }

        /* CARD */
        .card { background: #fff; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,.04); overflow: hidden; }
        .card-head {
            padding: 16px 20px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 2px solid var(--gray);
            flex-wrap: wrap; gap: 10px;
        }
        .card-head-left  { display: flex; align-items: center; gap: 10px; }
        .card-head-right { display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
        .card-icon {
            width: 38px; height: 38px;
            background: var(--blue-light); border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: var(--blue); font-size: 15px;
        }
        .card-title { font-size: 14px; font-weight: 800; }
        .card-sub   { font-size: 11px; color: var(--gray-text); }

        /* SEARCH */
        .search-wrap { position: relative; }
        .search-wrap i {
            position: absolute; left: 10px; top: 50%;
            transform: translateY(-50%); color: var(--gray-text); font-size: 12px;
        }
        .search-wrap input {
            padding: 8px 12px 8px 30px; width: 190px;
            border: 2px solid #dde8f0; border-radius: 10px;
            font-family: 'Nunito', sans-serif; font-size: 13px; font-weight: 600;
            color: var(--dark); background: var(--gray); outline: none; transition: .2s;
        }
        .search-wrap input:focus { border-color: var(--blue); background: #fff; }

        /* TOMBOL */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: 10px;
            font-family: 'Nunito', sans-serif; font-size: 13px; font-weight: 700;
            cursor: pointer; border: none; text-decoration: none; transition: .2s;
        }
        .btn-primary { background: var(--blue); color: #fff; }
        .btn-primary:hover { background: var(--blue-dark); }
        .btn-cancel  { background: #fff; color: var(--gray-text); border: 2px solid #dde8f0; }
        .btn-cancel:hover { background: var(--gray); }
        .btn-sm      { padding: 5px 9px; font-size: 12px; border-radius: 8px; }
        .btn-edit    { background: var(--blue-light); color: var(--blue-dark); }
        .btn-edit:hover { background: var(--blue); color: #fff; }
        .btn-delete  { background: #fff0f5; color: var(--pink); }
        .btn-delete:hover { background: var(--pink); color: #fff; }

        /* FORM PANEL */
        .form-panel { background: var(--blue-light); border-bottom: 2px solid #d0eeff; padding: 18px 20px; }
        .form-panel h3 {
            font-size: 14px; font-weight: 800; margin-bottom: 13px;
            display: flex; align-items: center; gap: 7px;
        }
        .form-row    { display: flex; gap: 11px; flex-wrap: wrap; margin-bottom: 11px; }
        .form-group  { display: flex; flex-direction: column; gap: 4px; flex: 1; min-width: 150px; }
        .form-group label {
            font-size: 11px; font-weight: 700; color: var(--gray-text);
            text-transform: uppercase; letter-spacing: .5px;
        }
        .form-group input {
            padding: 9px 11px; border: 2px solid #fff; border-radius: 10px;
            font-family: 'Nunito', sans-serif; font-size: 13px; font-weight: 600;
            color: var(--dark); background: #fff; outline: none; transition: .2s;
            width: 100%; box-sizing: border-box;
        }
        .form-group input:focus { border-color: var(--blue); }
        .form-actions { display: flex; gap: 8px; }

        /* TABEL */
        table { width: 100%; border-collapse: collapse; }
        thead th {
            padding: 11px 15px; font-size: 11px; font-weight: 700;
            letter-spacing: 1px; text-transform: uppercase;
            color: var(--gray-text); background: var(--gray); text-align: left;
        }
        tbody tr { border-bottom: 1px solid var(--gray); }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: #f8fbff; }
        tbody td { padding: 12px 15px; font-size: 13px; font-weight: 600; vertical-align: middle; }

        .layanan-cell { display: flex; align-items: center; gap: 10px; }
        .layanan-icon {
            width: 36px; height: 36px; border-radius: 10px;
            background: var(--blue-light); color: var(--blue);
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; flex-shrink: 0;
        }
        .layanan-name { font-size: 13px; font-weight: 700; }
        .harga-cell   { font-size: 13px; font-weight: 800; color: var(--blue-dark); }

        .table-footer {
            padding: 11px 16px; border-top: 2px solid var(--gray);
            font-size: 12px; color: var(--gray-text); font-weight: 600;
        }
        .empty { padding: 44px; text-align: center; color: var(--gray-text); }
        .empty i { font-size: 38px; color: #b8e4ff; display: block; margin-bottom: 8px; }
        a.link-clear { color: var(--blue); text-decoration: none; font-weight: 700; }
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
        <div class="menu-label">Menu Utama</div>
        <a href="../admin/dashboard_admin.php" class="menu-item">
            <i class="fas fa-house"></i> Dashboard
        </a>
        <a href="../admin/users.php" class="menu-item">
            <i class="fas fa-user"></i> Pengguna
        </a>
        <a href="../admin/layanan.php" class="menu-item active">
            <i class="fas fa-shirt"></i> Layanan
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar"><i class="fas fa-user-tie"></i></div>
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

<!-- ===== MAIN ===== -->
<div class="main">
    <header class="topbar">
        <h1>Manajemen Layanan</h1>
        <p>Kelola daftar layanan laundry yang tersedia</p>
    </header>
    <div class="content">

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?= $msgType ?>">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <!-- SUMMARY CARDS -->
        <div class="summary-row">
            <div class="summary-card">
                <div class="summary-icon blue"><i class="fas fa-shirt"></i></div>
                <div>
                    <div class="summary-val"><?= $total ?></div>
                    <div class="summary-lbl">Total Layanan</div>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon green"><i class="fas fa-arrow-down"></i></div>
                <div>
                    <div class="summary-val" style="font-size:15px">Rp <?= number_format($hargaMin, 0, ',', '.') ?></div>
                    <div class="summary-lbl">Harga Terendah</div>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon purple"><i class="fas fa-arrow-up"></i></div>
                <div>
                    <div class="summary-val" style="font-size:15px">Rp <?= number_format($hargaMax, 0, ',', '.') ?></div>
                    <div class="summary-lbl">Harga Tertinggi</div>
                </div>
            </div>
        </div>

        <div class="card">
            <!-- HEADER CARD -->
            <div class="card-head">
                <div class="card-head-left">
                    <div class="card-icon"><i class="fas fa-shirt"></i></div>
                    <div>
                        <div class="card-title">Daftar Layanan</div>
                        <div class="card-sub">Total <?= $total ?> layanan tersedia</div>
                    </div>
                </div>
                <div class="card-head-right">
                    <form method="GET">
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Cari layanan..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </form>
                    <a href="?form=1" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah
                    </a>
                </div>
            </div>

            <!-- FORM PANEL -->
            <?php if ($showForm): ?>
            <div class="form-panel">
                <h3>
                    <i class="fas fa-<?= $editLayanan ? 'pen' : 'plus-circle' ?>"></i>
                    <?= $editLayanan ? 'Edit Layanan' : 'Tambah Layanan Baru' ?>
                </h3>
                <form method="POST">
                    <input type="hidden" name="id_layanan" value="<?= $editLayanan['id_layanan'] ?? 0 ?>">
                    <div class="form-row">
                        <div class="form-group" style="flex:2;min-width:200px">
                            <label>Nama Layanan</label>
                            <input type="text" name="nama_layanan"
                                value="<?= htmlspecialchars($editLayanan['nama_layanan'] ?? '') ?>"
                                placeholder="cth. Cuci Kiloan Reguler" required>
                        </div>
                        <div class="form-group">
                            <label>Harga (Rp)</label>
                            <input type="number" name="harga" min="0" step="500"
                                value="<?= $editLayanan['harga'] ?? '' ?>"
                                placeholder="cth. 7000" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-floppy-disk"></i>
                            <?= $editLayanan ? 'Simpan Perubahan' : 'Tambah Layanan' ?>
                        </button>
                        <a href="layanan.php" class="btn btn-cancel">
                            <i class="fas fa-xmark"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- TABEL -->
            <div style="overflow-x: auto">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Layanan</th>
                            <th>Harga</th>
                            <th style="text-align:center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    if ($layanan && $layanan->num_rows > 0):
                        while ($r = $layanan->fetch_assoc()):
                    ?>
                    <tr>
                        <td style="color:var(--gray-text);font-size:12px"><?= $no++ ?></td>
                        <td>
                            <div class="layanan-cell">
                                <div class="layanan-icon">
                                    <i class="fas fa-shirt"></i>
                                </div>
                                <div class="layanan-name"><?= htmlspecialchars($r['nama_layanan']) ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="harga-cell">Rp <?= number_format($r['harga'], 0, ',', '.') ?></div>
                        </td>
                        <td>
                            <div style="display:flex;gap:5px;justify-content:center">
                                <a href="?edit=<?= $r['id_layanan'] ?>" class="btn btn-sm btn-edit">
                                    <i class="fas fa-pen"></i> Edit
                                </a>
                                <a href="?delete=<?= $r['id_layanan'] ?>"
                                   class="btn btn-sm btn-delete"
                                   onclick="return confirm('Hapus layanan <?= addslashes(htmlspecialchars($r['nama_layanan'])) ?>?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty">
                                <i class="fas fa-shirt"></i>
                                <p>Tidak ada layanan<?= $search ? ' untuk "' . htmlspecialchars($search) . '"' : '' ?></p>
                                <?php if ($search): ?>
                                <a href="layanan.php" class="link-clear">× Hapus pencarian</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER TABEL -->
            <div class="table-footer">
                <?= $layanan ? $layanan->num_rows : 0 ?> layanan ditampilkan
                <?php if ($search): ?>
                    · Pencarian: <strong><?= htmlspecialchars($search) ?></strong>
                    <a href="layanan.php" class="link-clear">× Hapus</a>
                <?php endif; ?>
            </div>
        </div><!-- /card -->
    </div><!-- /content -->
</div><!-- /main -->

</body>
</html>