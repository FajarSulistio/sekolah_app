<?php
session_start();
include "config/koneksi.php";
include "config/navbar.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:login.php");
    exit;
}

$success = false;

if(isset($_POST['simpan'])){
    $guru_id      = $_POST['guru'];
    $kelas_id     = $_POST['kelas'];
    $hari         = $_POST['hari'];
    $jam_mulai    = $_POST['jam_mulai'];
    $jam_selesai  = $_POST['jam_selesai'];
    $mata_pelajaran = trim($_POST['mata_pelajaran']);

    $stmt = $conn->prepare("
        INSERT INTO jadwal (guru_id, kelas_id, hari, jam_mulai, jam_selesai, mata_pelajaran)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssssss", $guru_id, $kelas_id, $hari, $jam_mulai, $jam_selesai, $mata_pelajaran);
    $stmt->execute();
    $success = true;
}

$guru_list  = $conn->query("SELECT * FROM guru ORDER BY nama_guru");
$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
?>

<!DOCTYPE html>
<html>
<head>
<title>Tambah Jadwal</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<div class="container">
<div class="form-card">

    <h2><i class="fas fa-calendar-plus"></i> Tambah Jadwal</h2>

    <?php if($success): ?>
    <div style="background:#2ecc71; color:white; padding:12px 16px; border-radius:8px; margin-bottom:16px;">
        <i class="fas fa-check-circle"></i> Jadwal berhasil disimpan!
    </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Guru</label>
            <select name="guru" required>
                <option value="">-- Pilih Guru --</option>
                <?php while($g = $guru_list->fetch_assoc()): ?>
                <option value="<?php echo $g['id_guru']; ?>">
                    <?php echo htmlspecialchars($g['id_guru']); ?> - <?php echo htmlspecialchars($g['nama_guru']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Mata Pelajaran</label>
            <input type="text" name="mata_pelajaran" placeholder="cth: Matematika, IPA, Bahasa Indonesia" required>
        </div>

        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas" required>
                <option value="">-- Pilih Kelas --</option>
                <?php while($k = $kelas_list->fetch_assoc()): ?>
                <option value="<?php echo $k['id_kelas']; ?>">
                    Kelas <?php echo htmlspecialchars($k['nama_kelas']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Hari</label>
            <select name="hari" required>
                <option value="">-- Pilih Hari --</option>
                <?php foreach(['Senin','Selasa','Rabu','Kamis','Jumat'] as $h): ?>
                <option value="<?php echo $h; ?>"><?php echo $h; ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Jam Mulai</label>
            <input type="time" name="jam_mulai" required>
        </div>

        <div class="form-group">
            <label>Jam Selesai</label>
            <input type="time" name="jam_selesai" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="simpan" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Simpan
            </button>
            <a href="data_jadwal.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-list"></i> Lihat Data Jadwal
            </a>
        </div>

    </form>

</div>
</div>

</body>
</html>