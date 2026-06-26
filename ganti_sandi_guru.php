<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'guru'){
    header("location:login.php");
    exit;
}

$username = $_SESSION['username'];
$success  = false;
$error    = "";

if(isset($_POST['simpan'])){
    $sandi_lama = mysqli_real_escape_string($conn, $_POST['sandi_lama']);
    $sandi_baru = mysqli_real_escape_string($conn, $_POST['sandi_baru']);
    $konfirmasi = mysqli_real_escape_string($conn, $_POST['konfirmasi']);

    // Cek sandi lama benar
    $cek = mysqli_query($conn,"
        SELECT * FROM users
        WHERE username='$username' AND password='$sandi_lama'
    ");

    if(mysqli_num_rows($cek) == 0){
        $error = "Kata sandi lama tidak sesuai!";
    } elseif(strlen($sandi_baru) < 3){
        $error = "Kata sandi baru minimal 3 karakter!";
    } elseif($sandi_baru != $konfirmasi){
        $error = "Konfirmasi kata sandi tidak cocok!";
    } else {
        mysqli_query($conn,"
            UPDATE users SET password='$sandi_baru'
            WHERE username='$username'
        ");
        $success = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Ganti Kata Sandi</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="guru.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>

<button class="navbar-burger" id="navBurger" onclick="toggleNavMobile()" aria-label="Menu">
    <span></span>
    <span></span>
    <span></span>
</button>
<script>
if (!window._navBurgerInit) {
    window._navBurgerInit = true;
    function toggleNavMobile() {
        document.getElementById('navMenu').classList.toggle('open');
        document.getElementById('navBurger').classList.toggle('active');
    }
    document.addEventListener('click', function(e) {
        var navbar = document.querySelector('.navbar');
        if (navbar && !navbar.contains(e.target)) {
            var m = document.getElementById('navMenu');
            var b = document.getElementById('navBurger');
            if (m) m.classList.remove('open');
            if (b) b.classList.remove('active');
        }
    });
}
</script>
    <div class="navbar-menu" id="navMenu">
        <a href="guru.php"><i class="fas fa-arrow-left"></i> Kembali</a>
        <a href="logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">
<div class="form-card" style="margin-top:40px;">

    <h2><i class="fas fa-key"></i> Ganti Kata Sandi</h2>
    <p style="color:#888; font-size:13px; margin-bottom:20px;">
        Username: <strong><?php echo $username; ?></strong>
    </p>

    <?php if($success): ?>
    <div style="background:#2ecc71; color:white; padding:12px 16px; border-radius:8px; margin-bottom:16px;">
        <i class="fas fa-check-circle"></i> Kata sandi berhasil diubah!
    </div>
    <?php endif; ?>

    <?php if($error): ?>
    <div style="background:#e74c3c; color:white; padding:12px 16px; border-radius:8px; margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Kata Sandi Lama</label>
            <input type="password" name="sandi_lama" required placeholder="Masukkan kata sandi lama">
        </div>

        <div class="form-group">
            <label>Kata Sandi Baru</label>
            <input type="password" name="sandi_baru" required placeholder="Minimal 3 karakter">
        </div>

        <div class="form-group">
            <label>Konfirmasi Kata Sandi Baru</label>
            <input type="password" name="konfirmasi" required placeholder="Ulangi kata sandi baru">
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="simpan" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Simpan
            </button>
            <a href="guru.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-arrow-left"></i> Batal
            </a>
        </div>

    </form>

</div>
</div>

</body>
</html>