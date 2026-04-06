
<?php include "config/navbar.php"; ?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// LOG semua yang terjadi
$log = date('H:i:s') . " | Method: " . $_SERVER['REQUEST_METHOD'];
$log .= " | POST: " . json_encode($_POST);
$log .= " | GET: " . json_encode($_GET);
file_put_contents("debug_guru.txt", $log . "\n", FILE_APPEND);

include "config/koneksi.php";
// ... sisa kode
include "config/koneksi.php";

$success = isset($_GET['success']) && $_GET['success'] == 1; // ✅ dari GET, bukan POST

// Hitung next_id SETELAH cek POST agar tidak race condition
$data = mysqli_query($conn, "SELECT id_guru FROM guru ORDER BY id_guru");
$used_ids = [];

while ($row = mysqli_fetch_array($data)) {
    $used_ids[] = (int) substr($row['id_guru'], 1);
}

$i = 1;
while (in_array($i, $used_ids)) {
    $i++;
}

$next_id = "G" . str_pad($i, 3, "0", STR_PAD_LEFT);

if (isset($_POST['simpan'])) {

    // ✅ Pakai prepared statement, hindari SQL injection
    $nama  = $_POST['nama'];
    $mapel = $_POST['mapel'];
    $id    = $_POST['id_guru_hidden']; // ✅ ambil dari hidden input, bukan generate ulang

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
    <link rel="stylesheet" href="style.css">
</head>
<body class="staff-bg">
<div class="container">
<div class="form-card">

<h2>Tambah Guru</h2>

<?php if ($success): ?>
    <div style="background:#2ecc71;color:white;padding:10px;border-radius:5px;margin-bottom:15px;">
        Data guru berhasil disimpan!
    </div>
<?php endif; ?>

<form method="POST">

    <!-- ✅ Simpan ID di hidden input agar tidak di-generate ulang saat submit -->
    <input type="hidden" name="id_guru_hidden" value="<?php echo $next_id; ?>">

    <div class="form-group">
        <label>ID Guru</label>
        <input type="text" value="<?php echo $next_id; ?>" readonly>
    </div>

    <div class="form-group">
        <label>Nama Guru</label>
        <input type="text" name="nama" required>
    </div>

    <div class="form-group">
        <label>Mapel</label>
        <input type="text" name="mapel" required>
    </div>

    <button type="submit" name="simpan" class="btn">Simpan</button>

</form>
</div>
</div>
</body>
</html>