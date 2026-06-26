<?php
session_start();
include "../config/koneksi.php";

// FIX: path auth.php dari subfolder guru/ harus ke ../auth.php
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'staff') {
    header("location:../login.php");
    exit;
}

if(!isset($_GET['id'])){
    header("location:../data_guru.php");
    exit;
}

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM guru WHERE id_guru = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();

if(!$d){
    header("location:../data_guru.php");
    exit;
}

if(isset($_POST['update'])){
    $id    = $_POST['id'];
    $nama  = $_POST['nama'];
    $mapel = $_POST['mapel'];

    $upd = $conn->prepare("UPDATE guru SET nama_guru = ?, mapel = ? WHERE id_guru = ?");
    $upd->bind_param("sss", $nama, $mapel, $id);
    $upd->execute();
    header("location:../data_guru.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Guru</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="../staff.php" class="navbar-brand">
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
        <a href="../staff.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="../logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">
<div class="form-card">

    <h2><i class="fas fa-chalkboard-teacher"></i> Edit Guru</h2>

    <form method="POST">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($d['id_guru']); ?>">

        <div class="form-group">
            <label>ID Guru</label>
            <input type="text" value="<?php echo htmlspecialchars($d['id_guru']); ?>" readonly style="background:#f4f6f9; color:#888;">
        </div>

        <div class="form-group">
            <label>Nama Guru</label>
            <input type="text" name="nama" value="<?php echo htmlspecialchars($d['nama_guru']); ?>" required>
        </div>

        <div class="form-group">
            <label>Mata Pelajaran (di profil guru)</label>
            <input type="text" name="mapel" value="<?php echo htmlspecialchars($d['mapel']); ?>" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="update" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Update
            </button>
            <a href="../data_guru.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-arrow-left"></i> Batal
            </a>
        </div>
    </form>

</div>
</div>

</body>
</html>