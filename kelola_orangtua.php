<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:login.php");
    exit;
}

$pesan = '';
$error = '';

// ── HAPUS ────────────────────────────────────────────────────
if(isset($_GET['hapus'])){
    $id_hapus = (int)$_GET['hapus'];

    $stmt_get = $conn->prepare("SELECT username_ortu FROM orangtua WHERE id_orangtua = ?");
    $stmt_get->bind_param("i", $id_hapus);
    $stmt_get->execute();
    $row_hapus = $stmt_get->get_result()->fetch_assoc();

    if($row_hapus){
        $del_o = $conn->prepare("DELETE FROM orangtua WHERE id_orangtua = ?");
        $del_o->bind_param("i", $id_hapus);
        $del_o->execute();

        $del_u = $conn->prepare("DELETE FROM users WHERE username = ? AND role='orangtua'");
        $del_u->bind_param("s", $row_hapus['username_ortu']);
        $del_u->execute();

        $pesan = "Akun orang tua berhasil dihapus.";
    }
    header("Location: kelola_orangtua.php?msg=" . urlencode($pesan));
    exit;
}

if(isset($_GET['msg'])) $pesan = $_GET['msg'];

// Ambil daftar akun orang tua
$daftar_ortu = mysqli_query($conn,"
    SELECT o.*, s.nama_siswa, k.nama_kelas
    FROM orangtua o
    JOIN siswa s ON o.siswa_id = s.id_siswa
    JOIN kelas k ON s.kelas_id = k.id_kelas
    ORDER BY k.nama_kelas, s.nama_siswa
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Akun Orang Tua</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .form-card { background:white; border-radius:14px; padding:28px; box-shadow:0 3px 14px rgba(0,0,0,0.08); margin-bottom:28px; }
    .form-title { font-size:17px; font-weight:bold; color:#2c3e50; margin:0 0 20px 0; display:flex; align-items:center; gap:9px; padding-bottom:14px; border-bottom:1px solid #eee; }
    .alert-ok  { background:#eafaf1; color:#27ae60; border:1px solid #a9dfbf; border-radius:8px; padding:12px 16px; margin-bottom:20px; }
    .alert-err { background:#fdecea; color:#c0392b; border:1px solid #f1948a; border-radius:8px; padding:12px 16px; margin-bottom:20px; }
    .tbl { width:100%; border-collapse:collapse; font-size:14px; }
    .tbl th { background:#2c3e50; color:white; padding:11px 12px; text-align:left; }
    .tbl td { padding:10px 12px; border-bottom:1px solid #eee; vertical-align:middle; }
    .tbl tr:hover td { background:#f7f9fb; }
    .btn-hapus { background:#e74c3c; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer; font-size:12px; text-decoration:none; display:inline-flex; align-items:center; gap:5px; }
    .btn-hapus:hover { background:#c0392b; }
    .kelas-chip { background:#eaf4ff; color:#2980b9; padding:2px 9px; border-radius:12px; font-size:12px; font-weight:bold; }
    code { background:#f0f4f8; padding:2px 7px; border-radius:4px; font-size:12px; color:#e74c3c; }
    .info-box { background:#eaf4ff; border:1px solid #aed6f1; border-radius:8px; padding:12px 16px; margin-bottom:20px; font-size:13px; color:#1a5276; }
</style>
</head>

<body class="staff-bg">
<?php include "config/navbar.php"; ?>

<div class="container">

    <div class="top-bar">
        <h2><i class="fas fa-user-friends"></i> Data Akun Orang Tua</h2>
        <a href="staff.php" style="color:#888; font-size:14px;">&#8592; Kembali ke Dashboard</a>
    </div>

    <?php if($pesan): ?><div class="alert-ok"><i class="fas fa-check-circle"></i> <?php echo $pesan; ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert-err"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

    <div class="info-box">
        <i class="fas fa-info-circle"></i>
        Akun orang tua dibuat <strong>otomatis</strong> saat siswa ditambahkan. Username: <code>wm_(nama siswa)</code>, sandi awal: <code>(nama siswa)</code>.
    </div>

    <div class="form-card">
        <div class="form-title"><i class="fas fa-list"></i> Daftar Akun Orang Tua</div>

        <?php if(mysqli_num_rows($daftar_ortu) > 0): ?>
        <table class="tbl">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Username Orang Tua</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no=1; while($o = mysqli_fetch_assoc($daftar_ortu)): ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($o['nama_siswa']); ?></td>
                <td><span class="kelas-chip"><?php echo htmlspecialchars($o['nama_kelas']); ?></span></td>
                <td><code><?php echo htmlspecialchars($o['username_ortu']); ?></code></td>
                <td>
                    <a href="kelola_orangtua.php?hapus=<?php echo $o['id_orangtua']; ?>"
                       class="btn-hapus"
                       onclick="return confirm('Hapus akun orang tua siswa <?php echo addslashes($o['nama_siswa']); ?>?')">
                        <i class="fas fa-trash"></i> Hapus
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="text-align:center; padding:40px; color:#aaa;">
            <i class="fas fa-users" style="font-size:36px; display:block; margin-bottom:12px;"></i>
            Belum ada akun orang tua. Akun akan muncul otomatis saat siswa ditambahkan.
        </div>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
