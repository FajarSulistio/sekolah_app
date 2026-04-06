<?php
include "../config/koneksi.php";

$id = $_GET['id'];
$data = mysqli_query($conn,"SELECT * FROM siswa WHERE id_siswa='$id'");
$d = mysqli_fetch_array($data);

if(isset($_POST['update'])){
    $id_lama = $_POST['id_lama'];
    $nis = $_POST['nis'];
    $nama = $_POST['nama'];
    $kelas = $_POST['kelas'];

    mysqli_query($conn,"UPDATE siswa SET id_siswa='$nis', nama_siswa='$nama', kelas_id='$kelas' WHERE id_siswa='$id_lama'");
    mysqli_query($conn,"UPDATE users SET username='$nis' WHERE username='$id_lama'");
    header("location:../data_siswa.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Siswa</title>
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

    <h2><i class="fas fa-user-graduate"></i> Edit Siswa</h2>

    <form method="POST">
        <input type="hidden" name="id_lama" value="<?php echo $d['id_siswa']; ?>">

        <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" value="<?php echo $d['id_siswa']; ?>" required>
        </div>

        <div class="form-group">
            <label>Nama Siswa</label>
            <input type="text" name="nama" value="<?php echo $d['nama_siswa']; ?>" required>
        </div>

        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas">
                <?php
                $kelas_list = mysqli_query($conn,"SELECT * FROM kelas ORDER BY nama_kelas");
                while($k = mysqli_fetch_array($kelas_list)): ?>
                <option value="<?php echo $k['id_kelas']; ?>"
                    <?php if($k['id_kelas'] == $d['kelas_id']) echo 'selected'; ?>>
                    Kelas <?php echo $k['nama_kelas']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit" name="update" class="btn">
            <i class="fas fa-save"></i> Update
        </button>

        <a href="../data_siswa.php" style="display:block; text-align:center; margin-top:12px; color:#888; font-size:14px;">
            Batal
        </a>
    </form>

</div>
</div>

</body>
</html>