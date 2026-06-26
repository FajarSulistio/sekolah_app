<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'staff') {
    header("location:login.php");
    exit;
}

$success = "";
$error   = "";

// TAMBAH
if (isset($_POST['tambah'])) {
    $tanggal    = $_POST['tanggal'];
    $keterangan = trim($_POST['keterangan']);
    $jenis      = $_POST['jenis'];

    if ($tanggal && $keterangan) {
        $cek = $conn->prepare("SELECT id_libur FROM hari_libur WHERE tanggal = ?");
        $cek->bind_param("s", $tanggal);
        $cek->execute();
        $cek->store_result();
        if ($cek->num_rows > 0) {
            $error = "Tanggal " . date('d F Y', strtotime($tanggal)) . " sudah terdaftar sebagai hari libur!";
        } else {
            $ins = $conn->prepare("INSERT INTO hari_libur (tanggal, keterangan, jenis) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $tanggal, $keterangan, $jenis);
            $ins->execute();
            $success = "Hari libur " . date('d F Y', strtotime($tanggal)) . " berhasil ditambahkan!";
        }
    } else {
        $error = "Tanggal dan keterangan wajib diisi!";
    }
}

// HAPUS
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id'];
    $del = $conn->prepare("DELETE FROM hari_libur WHERE id_libur = ?");
    $del->bind_param("i", $id);
    $del->execute();
    $success = "Hari libur berhasil dihapus.";
}

// Filter tahun
$filter_tahun = (int)($_GET['tahun'] ?? date('Y'));

// Ambil data libur
$data = $conn->prepare("
    SELECT * FROM hari_libur
    WHERE YEAR(tanggal) = ?
    ORDER BY tanggal ASC
");
$data->bind_param("i", $filter_tahun);
$data->execute();
$rows = $data->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Kelola Hari Libur</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.tambah-card{background:white;border-radius:12px;padding:20px 24px;box-shadow:0 3px 10px rgba(0,0,0,.08);margin-bottom:24px}
.tambah-card h3{margin:0 0 16px;font-size:15px;color:#2c3e50;display:flex;align-items:center;gap:8px}
.form-inline{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
.form-inline .fg{display:flex;flex-direction:column;gap:4px}
.form-inline label{font-size:12px;font-weight:bold;color:#555}
.form-inline input,.form-inline select{padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px}
.form-inline input[type="text"]{min-width:200px}
.btn-tambah-inline{background:#3498db;color:white;border:none;padding:9px 18px;border-radius:6px;cursor:pointer;font-size:14px;white-space:nowrap}
.btn-tambah-inline:hover{background:#2980b9}
.filter-bar{display:flex;gap:10px;align-items:center;margin-bottom:16px}
.filter-bar label{font-size:14px;font-weight:bold;color:#555}
.filter-bar select{padding:7px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px}
.filter-bar button{padding:7px 14px;background:#3498db;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px}
.badge-nasional{background:#fdecea;color:#e74c3c;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-sekolah{background:#eaf4ff;color:#2980b9;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold}
.btn-hapus-kecil{background:none;border:1px solid #e74c3c;color:#e74c3c;padding:4px 10px;border-radius:6px;font-size:12px;cursor:pointer}
.btn-hapus-kecil:hover{background:#e74c3c;color:white}
.alert-s{background:#2ecc71;color:white;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px}
.alert-e{background:#e74c3c;color:white;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px}
</style>
</head>
<body class="staff-bg">
<?php include "config/navbar.php"; ?>
<div class="container">

    <div class="top-bar">
        <h2><i class="fas fa-calendar-times"></i> Kelola Hari Libur</h2>
        <a href="staff.php" class="btn-tambah"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <?php if ($success): ?><div class="alert-s"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert-e"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Form Tambah -->
    <div class="tambah-card">
        <h3><i class="fas fa-plus-circle" style="color:#3498db;"></i> Tambah Hari Libur</h3>
        <form method="POST">
            <div class="form-inline">
                <div class="fg">
                    <label>Tanggal</label>
                    <input type="date" name="tanggal" required>
                </div>
                <div class="fg">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" placeholder="cth: Hari Kemerdekaan RI" required>
                </div>
                <div class="fg">
                    <label>Jenis</label>
                    <select name="jenis">
                        <option value="nasional">Libur Nasional</option>
                        <option value="sekolah">Libur Sekolah</option>
                    </select>
                </div>
                <button type="submit" name="tambah" class="btn-tambah-inline">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>

    <!-- Filter Tahun -->
    <form method="GET" class="filter-bar">
        <label>Tampilkan Tahun:</label>
        <select name="tahun">
            <?php for ($y = date('Y') + 1; $y >= date('Y') - 1; $y--): ?>
            <option value="<?= $y ?>" <?= $y == $filter_tahun ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit"><i class="fas fa-filter"></i> Filter</button>
    </form>

    <!-- Tabel -->
    <table>
        <thead>
            <tr>
                <th style="width:40px">No</th>
                <th>Tanggal</th>
                <th>Hari</th>
                <th>Keterangan</th>
                <th>Jenis</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
        <tr><td colspan="6"><div class="empty-state"><i class="fas fa-calendar-check"></i> Tidak ada hari libur untuk tahun <?= $filter_tahun ?>.</div></td></tr>
        <?php else: ?>
        <?php $no = 1; foreach ($rows as $r): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><strong><?= date('d F Y', strtotime($r['tanggal'])) ?></strong></td>
            <td><span class="badge-hari"><?= date('l', strtotime($r['tanggal'])) ?></span></td>
            <td><?= htmlspecialchars($r['keterangan']) ?></td>
            <td>
                <?php if ($r['jenis'] == 'nasional'): ?>
                <span class="badge-nasional"><i class="fas fa-flag"></i> Nasional</span>
                <?php else: ?>
                <span class="badge-sekolah"><i class="fas fa-school"></i> Sekolah</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $r['id_libur'] ?>">
                    <button type="submit" name="hapus" class="btn-hapus-kecil"
                            onclick="return confirm('Hapus libur <?= htmlspecialchars($r['keterangan']) ?>?')">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </form>
            </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>