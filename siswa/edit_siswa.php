<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:../login.php");
    exit;
}

if(!isset($_GET['id'])){
    header("location:../data_siswa.php");
    exit;
}

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM siswa WHERE id_siswa = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();

if(!$d){
    header("location:../data_siswa.php");
    exit;
}

if(isset($_POST['update'])){
    $id_lama = $_POST['id_lama'];
    $nis     = $_POST['nis'];
    $nama    = $_POST['nama'];
    $kelas   = $_POST['kelas'];

    $upd1 = $conn->prepare("UPDATE siswa SET id_siswa = ?, nama_siswa = ?, kelas_id = ? WHERE id_siswa = ?");
    $upd1->bind_param("ssss", $nis, $nama, $kelas, $id_lama);
    $upd1->execute();

    // Update juga absensi jika NIS berubah
    if ($nis !== $id_lama) {
        $upd_abs = $conn->prepare("UPDATE absensi SET siswa_id = ? WHERE siswa_id = ?");
        $upd_abs->bind_param("ss", $nis, $id_lama);
        $upd_abs->execute();
    }

    $upd2 = $conn->prepare("UPDATE users SET username = ? WHERE username = ?");
    $upd2->bind_param("ss", $nis, $id_lama);
    $upd2->execute();

    header("location:../data_siswa.php");
    exit();
}

$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Siswa</title>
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

    <h2><i class="fas fa-user-graduate"></i> Edit Siswa</h2>

    <form method="POST">
        <input type="hidden" name="id_lama" value="<?php echo htmlspecialchars($d['id_siswa']); ?>">

        <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" value="<?php echo htmlspecialchars($d['id_siswa']); ?>" required>
        </div>

        <div class="form-group">
            <label>Nama Siswa</label>
            <input type="text" name="nama" value="<?php echo htmlspecialchars($d['nama_siswa']); ?>" required>
        </div>

        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas">
                <?php while($k = $kelas_list->fetch_assoc()): ?>
                <option value="<?php echo $k['id_kelas']; ?>"
                    <?php if($k['id_kelas'] == $d['kelas_id']) echo 'selected'; ?>>
                    Kelas <?php echo htmlspecialchars($k['nama_kelas']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="update" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Update
            </button>
            <a href="../data_siswa.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-arrow-left"></i> Batal
            </a>
        </div>
    </form>

</div>
</div>

</body>
</html>