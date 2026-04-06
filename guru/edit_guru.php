<?php
include "../config/koneksi.php";

$id = $_GET['id'];
$data = mysqli_query($conn,"SELECT * FROM guru WHERE id_guru='$id'");
$d = mysqli_fetch_array($data);

if(isset($_POST['update'])){
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $mapel = $_POST['mapel'];

    mysqli_query($conn,"UPDATE guru SET nama_guru='$nama', mapel='$mapel' WHERE id_guru='$id'");
    header("location:../data_guru.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Guru</title>
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<div class="navbar">
    <h3>Sistem Sekolah</h3>
    <div>
        <a href="../staff.php">Dashboard</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
<div class="form-card">

    <h2><i class="fas fa-chalkboard-teacher"></i> Edit Guru</h2>

    <form method="POST">
        <input type="hidden" name="id" value="<?php echo $d['id_guru']; ?>">

        <div class="form-group">
            <label>ID Guru</label>
            <input type="text" value="<?php echo $d['id_guru']; ?>" readonly>
        </div>

        <div class="form-group">
            <label>Nama Guru</label>
            <input type="text" name="nama" value="<?php echo $d['nama_guru']; ?>" required>
        </div>

        <div class="form-group">
            <label>Mata Pelajaran</label>
            <input type="text" name="mapel" value="<?php echo $d['mapel']; ?>" required>
        </div>

        <button type="submit" name="update" class="btn">
            <i class="fas fa-save"></i> Update
        </button>

        <a href="../data_guru.php" style="display:block; text-align:center; margin-top:12px; color:#888; font-size:14px;">
            Batal
        </a>
    </form>

</div>
</div>

</body>
</html>