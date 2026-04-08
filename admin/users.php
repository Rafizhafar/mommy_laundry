<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); 
    exit;
}

$conn = new mysqli("sql100.infinityfree.com",  "if0_41571279", "rafizhaf123", "if0_41571279_mommylaundry");
if ($conn->connect_error) die("Koneksi gagal");

$msg = '';

// 1. Hitung total baris dari tabel
function hitungTotal($conn, $tabel) {
    $result = $conn->query("SELECT COUNT(*) c FROM $tabel");
    return $result->fetch_assoc()['c'];
}

// 2. Ambil data user berdasarkan ID
function ambilUserById($conn, $id) {
    $result = $conn->query("SELECT * FROM users WHERE id_user=" . (int)$id);
    return $result->fetch_assoc();
}

// 3. Hapus user berdasarkan ID
function hapusUser($conn, $id) {
    $conn->query("DELETE FROM users WHERE id_user=" . (int)$id);
}

// 4. Simpan user (insert atau update)
function simpanUser($conn, $id, $user, $role, $pass) {
    if ($id) {
        if ($pass) {
            $sql = "UPDATE users SET username='$user', role='$role', password='$pass' WHERE id_user=$id";
        } else {
            $sql = "UPDATE users SET username='$user', role='$role' WHERE id_user=$id";
        }
        $conn->query($sql);
        return 'update';
    } else {
        $conn->query("INSERT INTO users (username, role, password) VALUES ('$user', '$role', '$pass')");
        return 'insert';
    }
}

// 5. Cari users berdasarkan keyword
function cariUsers($conn, $search) {
    $keyword = $conn->real_escape_string($search);
    $where   = $search ? "WHERE username LIKE '%$keyword%' OR role LIKE '%$keyword%'" : '';
    return $conn->query("SELECT * FROM users $where ORDER BY id_user DESC");
}

$msg = '';

// DELETE
if (isset($_GET['delete'])) {
    hapusUser($conn, $_GET['delete']);
    $msg = 'Pengguna berhasil dihapus.';
}

// INSERT & UPDATE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $user = $conn->real_escape_string($_POST['username']);
    $role = $conn->real_escape_string($_POST['role']);
    $pass = $conn->real_escape_string($_POST['password']);

    $hasil = simpanUser($conn, $id, $user, $role, $pass);
    $msg   = $hasil === 'update' ? 'Data berhasil diperbarui!' : 'Pengguna berhasil ditambahkan!';
}

// EDIT
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = ambilUserById($conn, $_GET['edit']);
}

// SEARCH
$search = $_GET['search'] ?? '';
$users  = cariUsers($conn, $search);
$total  = hitungTotal($conn, 'users');

$showForm = isset($_GET['form']) || $editUser;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengguna - MommY Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Chewy&family=Nunito:wght@600;700;800&family=Montserrat:wght@800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        
        /* =====================
           LAYOUT UTAMA
        ===================== */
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
        .content { padding: 24px 26px; }
        /* =====================
           ALERT
        ===================== */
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
        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 2px solid #bbf7d0;
        }
        /* =====================
           CARD
        ===================== */
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .04);
            overflow: hidden;
        }
        .card-head {
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--gray);
            flex-wrap: wrap;
            gap: 10px;
        }
        .card-head-left  { display: flex; align-items: center; gap: 10px; }
        .card-head-right { display: flex; align-items: center; gap: 9px; }
        .card-icon {
            width: 38px;
            height: 38px;
            background: var(--blue-light);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--blue);
            font-size: 15px;
        }
        .card-title { font-size: 14px; font-weight: 800; }
        .card-sub   { font-size: 11px; color: var(--gray-text); }
        /* =====================
           SEARCH
        ===================== */
        .search-wrap { position: relative; }
        .search-wrap i {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-text);
            font-size: 12px;
        }
        .search-wrap input {
            padding: 8px 12px 8px 30px;
            width: 190px;
            border: 2px solid #dde8f0;
            border-radius: 10px;
            font-family: 'Nunito', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
            background: var(--gray);
            outline: none;
            transition: .2s;
        }
        .search-wrap input:focus {
            border-color: var(--blue);
            background: #fff;
        }
        /* =====================
           TOMBOL
        ===================== */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            font-family: 'Nunito', sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: .2s;
        }
        .btn-primary { background: var(--blue); color: #fff; }
        .btn-primary:hover { background: var(--blue-dark); }
        .btn-cancel { background: #fff; color: var(--gray-text); border: 2px solid #dde8f0; }
        .btn-cancel:hover { background: var(--gray); }
        .btn-sm { padding: 5px 9px; font-size: 12px; border-radius: 8px; }
        .btn-edit { background: var(--blue-light); color: var(--blue-dark); }
        .btn-edit:hover { background: var(--blue); color: #fff; }
        .btn-delete { background: #fff0f5; color: var(--pink); }
        .btn-delete:hover { background: var(--pink); color: #fff; }
        /* =====================
           FORM PANEL
        ===================== */
        .form-panel {
            background: var(--blue-light);
            border-bottom: 2px solid #d0eeff;
            padding: 18px 20px;
        }
        .form-panel h3 {
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 13px;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .form-row {
            display: flex;
            gap: 11px;
            flex-wrap: wrap;
            margin-bottom: 11px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
            min-width: 150px;
        }
        .form-group label {
            font-size: 11px;
            font-weight: 700;
            color: var(--gray-text);
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .form-group input,
        .form-group select {
            padding: 9px 11px;
            border: 2px solid #fff;
            border-radius: 10px;
            font-family: 'Nunito', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
            background: #fff;
            outline: none;
            transition: .2s;
            width: 100%;
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--blue);
        }
        .form-actions {
            display: flex;
            gap: 8px;
        }
        /* =====================
           TABEL
        ===================== */
        table { width: 100%; border-collapse: collapse; }
        thead th {
            padding: 11px 15px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--gray-text);
            background: var(--gray);
            text-align: left;
        }
        tbody tr { border-bottom: 1px solid var(--gray); }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: #f8fbff; }
        tbody td {
            padding: 12px 15px;
            font-size: 13px;
            font-weight: 600;
            vertical-align: middle;
        }
        /* User cell */
        .user-cell { display: flex; align-items: center; gap: 9px; }
        .user-name  { font-size: 13px; font-weight: 700; }
        /* Role badge */
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .role-admin { background: #e8f6ff; color: #3b82f6; }
        .role-kasir { background: #fdf4ff; color: #a855f7; }
        /* Footer tabel */
        .table-footer {
            padding: 11px 16px;
            border-top: 2px solid var(--gray);
            font-size: 12px;
            color: var(--gray-text);
            font-weight: 600;
        }
        /* Empty state */
        .empty {
            padding: 44px;
            text-align: center;
            color: var(--gray-text);
        }
        .empty i {
            font-size: 38px;
            color: #b8e4ff;
            display: block;
            margin-bottom: 8px;
        }
        a.link-clear {
            color: var(--blue);
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>
<!-- =====================
     SIDEBAR
===================== -->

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
        <a href="../admin/dashboard_admin.php" class="menu-item">
            <i class="fas fa-house"></i> Dashboard
        </a>
        <a href="../admin/users.php" class="menu-item active">
            <i class="fas fa-user"></i> Pengguna
        </a>
         <a href="../admin/layanan.php" class="menu-item">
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
<!-- =====================
     MAIN
===================== -->
<div class="main">
    <header class="topbar">
        <h1>Manajemen Pengguna</h1>
        <p>Kelola akun admin dan kasir</p>
    </header>
    <div class="content">
        <?php if ($msg): ?>
        <div class="alert alert-success">
            <i class="fas fa-circle-check"></i> <?= $msg ?>
        </div>
        <?php endif; ?>
        <div class="card">
            <!-- HEADER CARD -->
            <div class="card-head">
                <div class="card-head-left">
                    <div class="card-icon"><i class="fas fa-users-gear"></i></div>
                    <div>
                        <div class="card-title">Daftar Pengguna</div>
                        <div class="card-sub">Total <?= $total ?> pengguna</div>
                    </div>
                </div>
                <div class="card-head-right">
                    <form method="GET">
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Cari..." value="<?= htmlspecialchars($search) ?>">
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
                    <i class="fas fa-<?= $editUser ? 'pen' : 'user-plus' ?>"></i>
                    <?= $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?>
                </h3>
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $editUser['id_user'] ?? 0 ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username"
                                value="<?= htmlspecialchars($editUser['username'] ?? '') ?>"
                                placeholder="Masukkan username" required>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role">
                                <option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="kasir" <?= ($editUser['role'] ?? '') === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Password <?= $editUser ? '(opsional)' : '' ?></label>
                            <input type="password" name="password"
                                placeholder="<?= $editUser ? 'Kosongkan jika tidak diubah' : 'Masukkan password' ?>"
                                <?= !$editUser ? 'required' : '' ?>>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-floppy-disk"></i>
                            <?= $editUser ? 'Simpan' : 'Tambah' ?>
                        </button>
                        <a href="users.php" class="btn btn-cancel">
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
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th style="text-align: center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $roleIcon = [
                        'admin' => 'fa-shield-halved',
                        'kasir' => 'fa-cash-register',
                    ];
                    $no = 1;
                    if ($users && $users->num_rows > 0):
                        while ($r = $users->fetch_assoc()):
                            $init = strtoupper(substr($r['username'], 0, 1));
                            $role = strtolower($r['role']);
                            $ico  = $roleIcon[$role] ?? 'fa-user';
                    ?>
                    <tr>
                        <td style="color: var(--gray-text); font-size: 12px"><?= $no++ ?></td>
                        <td>
                            <div class="user-cell">
                                <div>
                                    <div class="user-name"><?= htmlspecialchars($r['username']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="role-badge role-<?= $role ?>">
                                <i class="fas <?= $ico ?>"></i> <?= ucfirst($role) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 5px; justify-content: center">
                                <a href="?edit=<?= $r['id_user'] ?>" class="btn btn-sm btn-edit">
                                    <i class="fas fa-pen"></i> Edit
                                </a>
                                <a href="?delete=<?= $r['id_user'] ?>"
                                   class="btn btn-sm btn-delete"
                                   onclick="return confirm('Hapus pengguna <?= addslashes(htmlspecialchars($r['username'])) ?>?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty">
                                <i class="fas fa-users-slash"></i>
                                <p>Tidak ada pengguna<?= $search ? ' untuk "' . htmlspecialchars($search) . '"' : '' ?></p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- FOOTER TABEL -->
            <div class="table-footer">
                <?= $users ? $users->num_rows : 0 ?> pengguna ditampilkan
                <?php if ($search): ?>
                    · Pencarian: <strong><?= htmlspecialchars($search) ?></strong>
                    <a href="users.php" class="link-clear">× Hapus</a>
                <?php endif; ?>
            </div>
        </div><!-- /card -->
    </div><!-- /content -->
</div><!-- /main -->

</body>
</html>