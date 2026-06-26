<?php
session_start();
include "../config/koneksi.php";
require '../auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:../login.php");
    exit;
}

if(!isset($_GET['id'])){
    header("location:../data_jadwal.php");
    exit;
}

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM jadwal WHERE id_jadwal = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();

if(!$d){
    header("location:../data_jadwal.php");
    exit;
}

if(isset($_POST['update'])){
    $id            = $_POST['id'];
    $guru          = $_POST['guru'];
    $kelas         = $_POST['kelas'];
    $hari          = $_POST['hari'];
    $jam_mulai     = $_POST['jam_mulai'];
    $jam_selesai   = $_POST['jam_selesai'];
    $mata_pelajaran = trim($_POST['mata_pelajaran']);

    $upd = $conn->prepare("
        UPDATE jadwal
        SET guru_id = ?, kelas_id = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, mata_pelajaran = ?
        WHERE id_jadwal = ?
    ");
    $upd->bind_param("sssssss", $guru, $kelas, $hari, $jam_mulai, $jam_selesai, $mata_pelajaran, $id);
    $upd->execute();
    header("location:../data_jadwal.php");
    exit();
}

$guru_list  = $conn->query("SELECT * FROM guru ORDER BY nama_guru");
$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Jadwal</title>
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

    <h2><i class="fas fa-calendar-alt"></i> Edit Jadwal</h2>

    <form method="POST">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($d['id_jadwal']); ?>">

        <div class="form-group">
            <label>Guru</label>
            <select name="guru">
                <?php while($g = $guru_list->fetch_assoc()): ?>
                <option value="<?php echo $g['id_guru']; ?>"
                    <?php if($g['id_guru'] == $d['guru_id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($g['id_guru']); ?> - <?php echo htmlspecialchars($g['nama_guru']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Mata Pelajaran</label>
            <input type="text" name="mata_pelajaran"
                   value="<?php echo htmlspecialchars($d['mata_pelajaran'] ?? ''); ?>"
                   required placeholder="cth: Matematika, IPA">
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

        <div class="form-group">
            <label>Hari</label>
            <select name="hari">
                <?php foreach(['Senin','Selasa','Rabu','Kamis','Jumat'] as $h): ?>
                <option value="<?php echo $h; ?>"
                    <?php if($h == $d['hari']) echo 'selected'; ?>>
                    <?php echo $h; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Jam Mulai</label>
            <input type="time" name="jam_mulai" value="<?php echo $d['jam_mulai']; ?>" required>
        </div>

        <div class="form-group">
            <label>Jam Selesai</label>
            <input type="time" name="jam_selesai" value="<?php echo $d['jam_selesai']; ?>" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="update" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Update
            </button>
            <a href="../data_jadwal.php" class="btn" style="background:#aaa; text-align:center; width:auto; padding:10px 24px;">
                <i class="fas fa-arrow-left"></i> Batal
            </a>
        </div>
    </form>

</div>
</div>

</body>
</html>