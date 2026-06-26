<?php
session_start();
include "config/koneksi.php";
include "config/navbar.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:login.php");
    exit;
}

$success = isset($_GET['success']) && $_GET['success'] == 1;

// Generate next ID guru
$data = $conn->query("SELECT id_guru FROM guru ORDER BY id_guru");
$used_ids = [];
while ($row = $data->fetch_assoc()) {
    $used_ids[] = (int) substr($row['id_guru'], 1);
}
$i = 1;
while (in_array($i, $used_ids)) $i++;
$next_id = "G" . str_pad($i, 3, "0", STR_PAD_LEFT);

if (isset($_POST['simpan'])) {
    $nama  = $_POST['nama'];
    $mapel = $_POST['mapel'];
    $id    = $_POST['id_guru_hidden'];

    $stmt = $conn->prepare("INSERT INTO guru (id_guru, nama_guru, mapel) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $id, $nama, $mapel);

    if ($stmt->execute()) {
        // Cek & insert user
        $cek = $conn->prepare("SELECT username FROM users WHERE username = ?");
        $cek->bind_param("s", $id);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows == 0) {
            $ins = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, '123', 'guru')");
            $ins->bind_param("s", $id);
            $ins->execute();
        }

        header("Location: tambah_guru.php?success=1");
        exit();
    } else {
        echo "ERROR: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Guru</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="staff-bg">
<div class="container">
<div class="form-card">

    <h2><i class="fas fa-chalkboard-teacher"></i> Tambah Guru</h2>

    <?php if ($success): ?>
    <div style="background:#2ecc71; color:white; padding:12px 16px; border-radius:8px; margin-bottom:16px;">
        <i class="fas fa-check-circle"></i> Data guru berhasil disimpan!
    </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="id_guru_hidden" value="<?php echo $next_id; ?>">

        <div class="form-group">
            <label>ID Guru</label>
            <input type="text" value="<?php echo $next_id; ?>" readonly style="background:#f4f6f9; color:#888;">
        </div>

        <div class="form-group">
            <label>Nama Guru</label>
            <input type="text" name="nama" required>
        </div>

        <div class="form-group">
            <label>Mata Pelajaran</label>
            <input type="text" name="mapel" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="simpan" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Simpan
            </button>
            <a href="data_guru.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-list"></i> Lihat Data Guru
            </a>
        </div>
    </form>

</div>
</div>
</body>
</html>