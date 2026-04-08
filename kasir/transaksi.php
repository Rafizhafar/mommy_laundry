<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'kasir') {
    header("Location: ../index.php");
    exit;
}

$conn = new mysqli("sql100.infinityfree.com", "if0_41571279", "rafizhaf123", "if0_41571279_mommylaundry");
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

$layanan_result = $conn->query("SELECT id_layanan, nama_layanan, harga FROM layanan ORDER BY nama_layanan ASC");
$layanan_list   = [];
$harga_map      = [];
while ($row = $layanan_result->fetch_assoc()) {
    $layanan_list[]               = $row;
    $harga_map[$row['id_layanan']] = (float)$row['harga'];
}

// ─────────────────────────────────────────────────────────────
// FUNCTIONS
// ─────────────────────────────────────────────────────────────

function tambahBarisLayanan(array $layanan): array
{
    $layanan[] = ['id_layanan' => 0, 'berat' => ''];
    return $layanan;
}

function hapusBarisLayanan(array $layanan, int $index): array
{
    if (isset($layanan[$index])) {
        array_splice($layanan, $index, 1);
    }
    if (empty($layanan)) {
        $layanan = [['id_layanan' => 0, 'berat' => '']];
    }
    return $layanan;
}

function validateTransaksi(array $old): array
{
    $errors = [];

    if (!$old['nama_pelanggan']) $errors[] = 'Nama pelanggan wajib diisi.';
    if (!$old['no_hp'])          $errors[] = 'No. HP wajib diisi.';
    if (!$old['tanggal_masuk'])  $errors[] = 'Tanggal masuk wajib diisi.';

    $layanan_valid = array_filter($old['layanan'], fn($ld) => (int)$ld['id_layanan'] > 0);

    if (empty($layanan_valid)) {
        $errors[] = 'Minimal pilih 1 layanan.';
    } else {
        $ids = array_column(array_values($layanan_valid), 'id_layanan');
        if (count($ids) !== count(array_unique($ids))) {
            $errors[] = 'Layanan yang sama tidak boleh dipilih dua kali.';
        }
    }

    return $errors;
}

function hitungTotal(array $layanan_valid, array $harga_map): float
{
    $total = 0.0;
    foreach ($layanan_valid as $ld) {
        $total += $harga_map[(int)$ld['id_layanan']] ?? 0;
    }
    return $total;
}

function simpanTransaksi(mysqli $conn, int $id_user, array $old, float $total): int
{
    $tgl_masuk       = $conn->real_escape_string($old['tanggal_masuk']);
    $tgl_selesai_sql = $old['tanggal_selesai']
        ? "'" . $conn->real_escape_string($old['tanggal_selesai']) . "'"
        : "NULL";

    $conn->query("INSERT INTO transaksi (id_user, tanggal_masuk, tanggal_selesai, status, total)
                  VALUES ($id_user, '$tgl_masuk', $tgl_selesai_sql, 'proses', $total)");

    return (int)$conn->insert_id;
}

function simpanDetailTransaksi(mysqli $conn, int $id_transaksi, array $layanan_valid, array $harga_map, string $nama_pelanggan, string $no_hp): void
{
    $nama_esc  = $conn->real_escape_string($nama_pelanggan);
    $no_hp_esc = $conn->real_escape_string($no_hp);

    foreach ($layanan_valid as $ld) {
        $idl      = (int)$ld['id_layanan'];
        $berat    = (float)($ld['berat'] ?: 0);
        $subtotal = $harga_map[$idl] ?? 0;

        $conn->query("INSERT INTO detail_transaksi (id_transaksi, id_layanan, berat, subtotal, nama_pelanggan, no_hp)
                      VALUES ($id_transaksi, $idl, $berat, $subtotal, '$nama_esc', '$no_hp_esc')");
    }
}

function simpanPembayaran(mysqli $conn, int $id_transaksi, string $status_bayar): void
{
    $status_esc    = $conn->real_escape_string($status_bayar);
    $tgl_bayar_sql = ($status_bayar === 'lunas')
        ? "'" . date('Y-m-d H:i:s') . "'"
        : "NULL";

    $conn->query("INSERT INTO pembayaran (id_transaksi, tanggal_bayar, status_bayar)
                  VALUES ($id_transaksi, $tgl_bayar_sql, '$status_esc')");
}

function prosesSimapanTransaksi(mysqli $conn, array $old, array $harga_map, int $id_user): int
{
    $layanan_valid = array_values(array_filter(
        $old['layanan'],
        fn($ld) => (int)$ld['id_layanan'] > 0
    ));

    $total        = hitungTotal($layanan_valid, $harga_map);
    $id_transaksi = simpanTransaksi($conn, $id_user, $old, $total);

    simpanDetailTransaksi($conn, $id_transaksi, $layanan_valid, $harga_map, $old['nama_pelanggan'], $old['no_hp']);
    simpanPembayaran($conn, $id_transaksi, $old['status_bayar']);

    return $id_transaksi;
}

// ─────────────────────────────────────────────────────────────
// LOGIKA UTAMA (tetap inline seperti semula)
// ─────────────────────────────────────────────────────────────

$errors     = [];
$success    = false;
$success_id = null;
$mode       = 'idle';

$old = [
    'nama_pelanggan'  => '',
    'no_hp'           => '',
    'tanggal_masuk'   => date('Y-m-d'),
    'tanggal_selesai' => date('Y-m-d', strtotime('+1 day')),
    'status_bayar'    => 'belum',
    'layanan'         => [['id_layanan' => 0, 'berat' => '']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['tambah_layanan']))  $mode = 'tambah';
    elseif (isset($_POST['hapus_index'])) $mode = 'hapus';
    elseif (isset($_POST['simpan']))      $mode = 'simpan';

    $old['nama_pelanggan']  = trim($_POST['nama_pelanggan']  ?? '');
    $old['no_hp']           = trim($_POST['no_hp']           ?? '');
    $old['tanggal_masuk']   = $_POST['tanggal_masuk']        ?? date('Y-m-d');
    $old['tanggal_selesai'] = $_POST['tanggal_selesai']      ?? '';
    $old['status_bayar']    = $_POST['status_bayar']         ?? 'belum';

    $id_layanan_arr = $_POST['id_layanan'] ?? [];
    $berat_arr      = $_POST['berat']      ?? [];

    $old['layanan'] = [];
    foreach ($id_layanan_arr as $i => $idl) {
        $old['layanan'][] = [
            'id_layanan' => (int)$idl,
            'berat'      => $berat_arr[$i] ?? '',
        ];
    }
    if (empty($old['layanan'])) {
        $old['layanan'] = [['id_layanan' => 0, 'berat' => '']];
    }

    if ($mode === 'tambah') {
        $old['layanan'] = tambahBarisLayanan($old['layanan']);
    }

    elseif ($mode === 'hapus') {
        $old['layanan'] = hapusBarisLayanan($old['layanan'], (int)$_POST['hapus_index']);
    }

    elseif ($mode === 'simpan') {
        $errors = validateTransaksi($old);

        if (empty($errors)) {
            $id_user    = $_SESSION['id_user'] ?? $_SESSION['id'] ?? 0;
            $success_id = prosesSimapanTransaksi($conn, $old, $harga_map, (int)$id_user);
            $success    = true;

            $old = [
                'nama_pelanggan'  => '',
                'no_hp'           => '',
                'tanggal_masuk'   => date('Y-m-d'),
                'tanggal_selesai' => date('Y-m-d', strtotime('+1 day')),
                'status_bayar'    => 'belum',
                'layanan'         => [['id_layanan' => 0, 'berat' => '']],
            ];
        }
    }
}

$conn->close();
function getNamaLayanan($id, $list) {
    foreach ($list as $l) if ($l['id_layanan'] == $id) return $l['nama_layanan'];
    return '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Transaksi - MommY Laundry</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Chewy&family=Nunito:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style_kasir.css">
<link rel="stylesheet" href="../assets/css/style_transaksi.css">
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
        <a href="../kasir/dashboard_kasir.php"class="menu-item"><i class="fas fa-house"></i> Dashboard</a>
        <a href="../kasir/transaksi.php" class="menu-item active"><i class="fas fa-circle-plus"></i> Tambah Transaksi</a>
        <a href="../kasir/riwayat_transaksi.php"class="menu-item"><i class="fas fa-receipt"></i> Riwayat Transaksi</a>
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
            <h1>Tambah Transaksi</h1>
            <p>Input pesanan laundry baru untuk pelanggan 🧺</p>
        </div>  
    </header>

    <div class="content-area">

    <?php if ($success): ?>
    <!-- SUCCESS -->
    <div class="success-wrap">
        <div class="success-card">
            <div class="success-icon-wrap"><i class="fas fa-circle-check"></i></div>
            <h2>Transaksi Berhasil! 🎉</h2>
            <p>Data pelanggan & layanan sudah tersimpan ke database.</p>
            <div class="success-id-badge"><i class="fas fa-hashtag"></i> ID Transaksi: #<?= $success_id ?></div>
            <div class="success-acts">
                <a href="../kasir/transaksi.php" class="btn-sa primary"><i class="fas fa-circle-plus"></i> Transaksi Lagi</a>
                <a href="../kasir/riwayat_transaksi.php"        class="btn-sa secondary"><i class="fas fa-list"></i> Lihat Semua</a>
            </div>
        </div>
    </div>

    <?php else: ?>

    <!-- ERROR -->
    <?php if (!empty($errors)): ?>
    <div class="alert error">
        <i class="fas fa-triangle-exclamation"></i>
        <div>
            Mohon perbaiki:
            <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    </div>
    <?php endif; ?>

    <!-- FORM -->
    <form method="POST" action="">
    <div class="form-layout">

        <!-- KIRI -->
        <div style="display:flex; flex-direction:column; gap:20px;">

            <!-- Data Pelanggan -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-user"></i></div>
                    <div>
                        <div class="card-title">Data Pelanggan</div>
                        <div class="card-sub">Identitas pemilik cucian</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label"><i class="fas fa-user"></i> Nama Pelanggan <span class="req">*</span></label>
                            <input type="text" name="nama_pelanggan"
                                class="form-control <?= in_array('Nama pelanggan wajib diisi.', $errors) ? 'err' : '' ?>"
                                placeholder="Nama lengkap pelanggan"
                                value="<?= htmlspecialchars($old['nama_pelanggan']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><i class="fas fa-phone"></i> No. HP <span class="req">*</span></label>
                            <input type="text" name="no_hp"
                                class="form-control <?= in_array('No. HP wajib diisi.', $errors) ? 'err' : '' ?>"
                                placeholder="Contoh: 08123456789"
                                value="<?= htmlspecialchars($old['no_hp']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label"><i class="fas fa-calendar-plus"></i> Tgl. Masuk <span class="req">*</span></label>
                            <input type="date" name="tanggal_masuk" class="form-control"
                                value="<?= htmlspecialchars($old['tanggal_masuk']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><i class="fas fa-calendar-check"></i> Estimasi Selesai</label>
                            <input type="date" name="tanggal_selesai" class="form-control"
                                value="<?= htmlspecialchars($old['tanggal_selesai']) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Layanan -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-soap"></i></div>
                    <div>
                        <div class="card-title">Pilih Layanan</div>
                        <div class="card-sub">Bisa lebih dari satu layanan</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="layanan-list">
                    <?php foreach ($old['layanan'] as $idx => $ld):
                        $id_selected = (int)$ld['id_layanan'];
                        $harga_sel   = $id_selected > 0 ? ($harga_map[$id_selected] ?? null) : null;
                    ?>
                    <div class="layanan-row">
                        <span class="row-badge"><?= $idx + 1 ?></span>

                        <div>
                            <div class="sub-label">Layanan</div>
                            <select name="id_layanan[]" class="form-control" onchange="this.form.submit()">
                                <option value="0">-- Pilih --</option>
                                <?php foreach ($layanan_list as $l): ?>
                                <option value="<?= $l['id_layanan'] ?>"
                                    <?= ($id_selected == $l['id_layanan']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($l['nama_layanan']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <div class="sub-label">Berat (kg)</div>
                            <input type="number" name="berat[]" class="form-control"
                                placeholder="0.0" min="0" step="0.1"
                                value="<?= htmlspecialchars($ld['berat']) ?>">
                        </div>

                        <div>
                            <div class="sub-label">Harga</div>
                            <div class="harga-box <?= $harga_sel ? '' : 'kosong' ?>">
                                <?php if ($harga_sel): ?>
                                    Rp <?= number_format($harga_sel, 0, ',', '.') ?>
                                <?php else: ?>
                                    <i class="fas fa-tag"></i> —
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (count($old['layanan']) > 1): ?>
                        <button type="submit" name="hapus_index" value="<?= $idx ?>"
                            class="btn-hapus" title="Hapus baris ini">
                            <i class="fas fa-trash-can"></i>
                        </button>
                        <?php else: ?>
                        <div></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    </div>

                    <button type="submit" name="tambah_layanan" value="1" class="btn-tambah-baris">
                        <i class="fas fa-circle-plus"></i> Tambah Layanan Lagi
                    </button>
                </div>
            </div>

        </div><!-- /kiri -->

        <!-- KANAN -->
        <div style="display:flex; flex-direction:column; gap:20px;">

            <!-- Status Pembayaran -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-credit-card"></i></div>
                    <div>
                        <div class="card-title">Status Pembayaran</div>
                        <div class="card-sub">Kondisi bayar saat ini</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="status-opts">
                        <div class="status-opt">
                            <input type="radio" name="status_bayar" id="sb_belum" value="belum"
                                <?= ($old['status_bayar'] === 'belum') ? 'checked' : '' ?>>
                            <label for="sb_belum" class="lbl-belum">
                                <i class="fas fa-clock"></i>
                                Belum Lunas
                            </label>
                        </div>
                        <div class="status-opt">
                            <input type="radio" name="status_bayar" id="sb_lunas" value="lunas"
                                <?= ($old['status_bayar'] === 'lunas') ? 'checked' : '' ?>>
                            <label for="sb_lunas" class="lbl-lunas">
                                <i class="fas fa-circle-check"></i>
                                Lunas
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Total -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-calculator"></i></div>
                    <div>
                        <div class="card-title">Ringkasan Total</div>
                        <div class="card-sub">Dihitung otomatis dari layanan</div>
                    </div>
                </div>
                <div class="card-body">
                    <?php
                    $preview_items = [];
                    $preview_total = 0;
                    foreach ($old['layanan'] as $ld) {
                        $idl = (int)$ld['id_layanan'];
                        if ($idl > 0 && isset($harga_map[$idl])) {
                            $preview_items[] = [
                                'nama'  => getNamaLayanan($idl, $layanan_list),
                                'harga' => $harga_map[$idl],
                            ];
                            $preview_total += $harga_map[$idl];
                        }
                    }
                    ?>
                    <div class="ringkasan-box">
                    <?php if (empty($preview_items)): ?>
                        <div class="ringkasan-empty">
                            <i class="fas fa-soap"></i>
                            Belum ada layanan dipilih
                        </div>
                    <?php else: ?>
                        <div class="ringkasan-title">Rincian Layanan</div>
                        <?php foreach ($preview_items as $item): ?>
                        <div class="ringkasan-item">
                            <span class="r-nama"><i class="fas fa-check-circle"></i><?= htmlspecialchars($item['nama']) ?></span>
                            <span class="r-harga">Rp <?= number_format($item['harga'], 0, ',', '.') ?></span>
                        </div>
                        <?php endforeach; ?>
                        <hr class="ringkasan-divider">
                        <div class="ringkasan-total">
                            <span class="lbl">Total Bayar</span>
                            <span class="val">Rp <?= number_format($preview_total, 0, ',', '.') ?></span>
                        </div>
                    <?php endif; ?>
                    </div>

                    <button type="submit" name="simpan" value="1" class="btn-submit">
                        <i class="fas fa-floppy-disk"></i> Simpan Transaksi
                    </button>
                    <a href="transaksi.php" class="btn-batal">
                        <i class="fas fa-xmark"></i> Batal
                    </a>
                </div>
            </div>
        </div><!-- /kanan -->
    </div><!-- /form-layout -->
    </form>
    <?php endif; ?>
    </div><!-- /content-area -->
</div><!-- /main-content -->

</body>
</html>