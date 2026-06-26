<?php
session_start();
include "config/koneksi.php";
include "config/navbar.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:login.php");
    exit;
}

$success    = false;
$error      = "";
$nis_input  = "";
$saran      = "";

if(isset($_POST['simpan'])){
    $nis      = trim($_POST['nis']);
    $nama     = trim($_POST['nama']);
    $kelas_id = $_POST['kelas'];
    $password = $_POST['password'];
    $nis_input = $nis;

    if($nis === "") {
        $error = "NIS tidak boleh kosong!";
    } else {
        // Cek NIS sudah ada
        $cek_nis = $conn->prepare("SELECT id_siswa FROM siswa WHERE id_siswa = ?");
        $cek_nis->bind_param("s", $nis);
        $cek_nis->execute();
        $cek_nis->store_result();

        if($cek_nis->num_rows > 0){
            $error = "NIS $nis sudah terdaftar!";
        } else {
            // Cek username (nama) sudah ada di tabel users
            $cek_nama = $conn->prepare("SELECT username FROM users WHERE username = ?");
            $cek_nama->bind_param("s", $nama);
            $cek_nama->execute();
            $cek_nama->store_result();

            if($cek_nama->num_rows > 0){
                // Cari angka suffix yang belum dipakai
                $angka = 2;
                while(true){
                    $coba = "$nama $angka";
                    $cek_saran = $conn->prepare("SELECT username FROM users WHERE username = ?");
                    $cek_saran->bind_param("s", $coba);
                    $cek_saran->execute();
                    $cek_saran->store_result();
                    if($cek_saran->num_rows === 0) break;
                    $angka++;
                }
                $saran = "$nama $angka";
                $error = "Nama \"$nama\" sudah terdaftar sebagai username. Coba gunakan: <strong>" . htmlspecialchars($saran) . "</strong>";
            } else {
                // Insert siswa
                $ins1 = $conn->prepare("INSERT INTO siswa (id_siswa, nama_siswa, kelas_id) VALUES (?, ?, ?)");
                $ins1->bind_param("sss", $nis, $nama, $kelas_id);
                $ins1->execute();

                // Insert user siswa
                $ins2 = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'siswa')");
                $ins2->bind_param("ss", $nama, $password);
                $ins2->execute();

                // Auto buat akun orangtua
                $username_ortu = "wm_" . $nama;
                $password_ortu = $nama;

                $ins3 = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'orangtua')");
                $ins3->bind_param("ss", $username_ortu, $password_ortu);
                $ins3->execute();

                $ins4 = $conn->prepare("INSERT INTO orangtua (nama_orangtua, no_hp, siswa_id, username_ortu) VALUES (?, '', ?, ?)");
                $ins4->bind_param("sss", $nama, $nis, $username_ortu);
                $ins4->execute();

                $success   = true;
                $nis_input = "";
            }
        }
    }
}

$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
?>

<!DOCTYPE html>
<html>
<head>
<title>Tambah Siswa</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<div class="container">
<div class="form-card">

    <h2><i class="fas fa-user-plus"></i> Tambah Siswa</h2>

    <?php if($success): ?>
    <div style="background:#2ecc71; color:white; padding:12px 16px; border-radius:8px; margin-bottom:16px;">
        <i class="fas fa-check-circle"></i> Data siswa berhasil disimpan! Akun orang tua otomatis dibuat dengan username <strong>wm_<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?></strong> dan sandi <strong><?php echo htmlspecialchars($_POST['nama'] ?? ''); ?></strong>.
    </div>
    <?php endif; ?>

    <?php if($error): ?>
    <div style="background:#e74c3c; color:white; padding:12px 16px; border-radius:8px; margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <?php if($saran): ?>
        <br><br>
        <button type="button" onclick="pakaiSaran()" style="background:white; color:#e74c3c; border:none; padding:6px 14px; border-radius:6px; cursor:pointer; font-weight:bold;">
            Pakai "<?php echo htmlspecialchars($saran); ?>"
        </button>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="formSiswa">
        <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" id="inputNis" value="<?php echo htmlspecialchars($nis_input); ?>" required placeholder="Masukkan NIS siswa">
        </div>

        <div class="form-group">
            <label>Nama Siswa</label>
            <input type="text" name="nama" id="inputNama" value="<?php echo $success ? '' : htmlspecialchars($_POST['nama'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas" required>
                <option value="">-- Pilih Kelas --</option>
                <?php while($k = $kelas_list->fetch_assoc()): ?>
                <option value="<?php echo $k['id_kelas']; ?>"
                    <?php echo (!$success && isset($_POST['kelas']) && $_POST['kelas'] == $k['id_kelas']) ? 'selected' : ''; ?>>
                    Kelas <?php echo htmlspecialchars($k['nama_kelas']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Password Siswa</label>
            <input type="text" name="password" value="<?php echo $success ? '' : htmlspecialchars($_POST['password'] ?? ''); ?>" required>
        </div>

        <div style="background:#f0f4f8; border-radius:8px; padding:12px 16px; margin-top:8px; font-size:13px; color:#555;">
            <i class="fas fa-info-circle" style="color:#2980b9;"></i>
            Akun orang tua akan otomatis dibuat dengan username <strong>wm_(nama siswa)</strong> dan sandi <strong>(nama siswa)</strong>.
        </div>

        <div style="display:flex; gap:10px; margin-top:16px;">
            <button type="submit" name="simpan" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Simpan
            </button>
            <a href="data_siswa.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-list"></i> Lihat Data Siswa
            </a>
        </div>
    </form>

</div>
</div>

<script>
function pakaiSaran() {
    document.getElementById('inputNama').value = "<?php echo addslashes($saran); ?>";
}
</script>

</body>
</html>
