<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'staff') {
    header("location:login.php");
    exit;
}

$pesan = '';

// ── SIMPAN penunjukan sekretaris ──────────────────────────────
if (isset($_POST['simpan'])) {
    csrf_verify();
    $kelas_id      = (int)$_POST['kelas_id'];
    $sekretaris_id = trim($_POST['sekretaris_id']);

    // Validasi: siswa harus ada dan di kelas yang benar
    $cek = $conn->prepare("SELECT id_siswa FROM siswa WHERE id_siswa = ? AND kelas_id = ?");
    $cek->bind_param("si", $sekretaris_id, $kelas_id);
    $cek->execute();
    $valid = $cek->get_result()->fetch_assoc();

    if ($valid) {
        $upd = $conn->prepare("UPDATE kelas SET sekretaris_id = ? WHERE id_kelas = ?");
        $upd->bind_param("si", $sekretaris_id, $kelas_id);
        $upd->execute();
        $pesan = "success";
    } else {
        $pesan = "error_siswa";
    }
}

// ── HAPUS sekretaris ──────────────────────────────────────────
if (isset($_POST['hapus'])) {
    csrf_verify();
    $kelas_id = (int)$_POST['kelas_id'];
    $upd = $conn->prepare("UPDATE kelas SET sekretaris_id = NULL WHERE id_kelas = ?");
    $upd->bind_param("i", $kelas_id);
    $upd->execute();
    $pesan = "hapus";
}

// ── Ambil semua kelas + sekretaris + nama siswa ───────────────
$stmt = $conn->query("
    SELECT k.id_kelas, k.nama_kelas, k.sekretaris_id,
           s.nama_siswa AS nama_sekretaris
    FROM kelas k
    LEFT JOIN siswa s ON k.sekretaris_id = s.id_siswa
    ORDER BY k.nama_kelas
");
$kelas_list = $stmt->fetch_all(MYSQLI_ASSOC);

// ── Siapkan daftar siswa per kelas untuk dropdown ─────────────
$siswa_per_kelas = [];
$res_siswa = $conn->query("SELECT id_siswa, nama_siswa, kelas_id FROM siswa ORDER BY nama_siswa");
while ($r = $res_siswa->fetch_assoc()) {
    $siswa_per_kelas[$r['kelas_id']][] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<title>Kelola Sekretaris Kelas</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.kelas-card{background:white;border-radius:14px;padding:24px;box-shadow:0 3px 12px rgba(0,0,0,.08);margin-bottom:22px;}
.kelas-header{display:flex;align-items:center;gap:12px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid #f0f0f0;}
.kelas-badge{background:linear-gradient(135deg,#2c3e50,#34495e);color:white;font-size:22px;font-weight:bold;border-radius:10px;width:52px;height:52px;display:flex;align-items:center;justify-content:center;}
.kelas-info h3{margin:0;font-size:17px;color:#2c3e50;}
.kelas-info p{margin:0;font-size:13px;color:#888;}
.sek-aktif{background:#eafaf1;border:1px solid #2ecc71;border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:10px;margin-bottom:14px;}
.sek-aktif .nama{font-weight:bold;color:#1e8449;font-size:15px;}
.sek-aktif .label{font-size:12px;color:#27ae60;}
.sek-kosong{background:#fef9e7;border:1px dashed #f39c12;border-radius:10px;padding:12px 16px;margin-bottom:14px;color:#e67e22;font-size:13px;}
.form-row{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;}
.form-row select{flex:1;min-width:200px;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;}
.btn-tunjuk{background:#3498db;color:white;padding:9px 18px;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600;}
.btn-tunjuk:hover{background:#2980b9;}
.btn-hapus-sek{background:#e74c3c;color:white;padding:7px 14px;border:none;border-radius:8px;cursor:pointer;font-size:13px;margin-left:auto;}
.btn-hapus-sek:hover{background:#c0392b;}
.alert-success{background:#2ecc71;color:white;padding:13px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;}
.alert-hapus{background:#95a5a6;color:white;padding:13px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;}
.alert-error{background:#e74c3c;color:white;padding:13px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;}
</style>
</head>
<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">
    <div class="top-bar">
        <div>
            <h2><i class="fas fa-user-edit"></i> Kelola Sekretaris Kelas</h2>
            <p style="color:#888;margin:0;font-size:14px;">Tunjuk satu siswa per kelas sebagai sekretaris yang berhak mengisi absensi kelas.</p>
        </div>
    </div>

    <?php if ($pesan === 'success'): ?>
    <div class="alert-success"><i class="fas fa-check-circle"></i> Sekretaris kelas berhasil ditunjuk!</div>
    <?php elseif ($pesan === 'hapus'): ?>
    <div class="alert-hapus"><i class="fas fa-info-circle"></i> Sekretaris kelas berhasil dihapus.</div>
    <?php elseif ($pesan === 'error_siswa'): ?>
    <div class="alert-error"><i class="fas fa-times-circle"></i> Siswa tidak ditemukan atau tidak terdaftar di kelas tersebut.</div>
    <?php endif; ?>

    <?php foreach ($kelas_list as $k):
        $siswa_list = $siswa_per_kelas[$k['id_kelas']] ?? [];
    ?>
    <div class="kelas-card">
        <div class="kelas-header">
            <div class="kelas-badge"><?= htmlspecialchars($k['nama_kelas']) ?></div>
            <div class="kelas-info">
                <h3>Kelas <?= htmlspecialchars($k['nama_kelas']) ?></h3>
                <p><?= count($siswa_list) ?> siswa terdaftar</p>
            </div>
        </div>

        <?php if ($k['sekretaris_id']): ?>
        <div class="sek-aktif">
            <i class="fas fa-user-check" style="color:#27ae60;font-size:20px;"></i>
            <div>
                <div class="label">Sekretaris Aktif</div>
                <div class="nama"><?= htmlspecialchars($k['nama_sekretaris']) ?></div>
                <div style="font-size:12px;color:#888;">ID: <?= htmlspecialchars($k['sekretaris_id']) ?></div>
            </div>
            <form method="POST" style="margin-left:auto;" onsubmit="return confirm('Hapus sekretaris kelas <?= htmlspecialchars($k['nama_kelas']) ?>?')">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="kelas_id" value="<?= $k['id_kelas'] ?>">
                <button type="submit" name="hapus" class="btn-hapus-sek"><i class="fas fa-times"></i> Hapus</button>
            </form>
        </div>
        <?php else: ?>
        <div class="sek-kosong"><i class="fas fa-exclamation-triangle"></i> Belum ada sekretaris yang ditunjuk untuk kelas ini.</div>
        <?php endif; ?>

        <!-- Form tunjuk/ganti sekretaris -->
        <form method="POST" class="form-row">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="kelas_id" value="<?= $k['id_kelas'] ?>">
            <select name="sekretaris_id" required>
                <option value="">-- Pilih Siswa --</option>
                <?php foreach ($siswa_list as $s): ?>
                <option value="<?= htmlspecialchars($s['id_siswa']) ?>"
                    <?= $s['id_siswa'] === $k['sekretaris_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nama_siswa']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="simpan" class="btn-tunjuk">
                <i class="fas fa-<?= $k['sekretaris_id'] ? 'sync-alt' : 'user-plus' ?>"></i>
                <?= $k['sekretaris_id'] ? 'Ganti Sekretaris' : 'Tunjuk Sekretaris' ?>
            </button>
        </form>
    </div>
    <?php endforeach; ?>
</div>
</body>
</html>