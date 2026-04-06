<?php include "config/navbar.php"; ?>
<?php
include "config/koneksi.php";

// ambil data guru
$guru = mysqli_query($conn,"SELECT * FROM guru");

if(isset($_POST['simpan'])){
$guru_id = $_POST['guru'];
$kelas = $_POST['kelas'];
$hari = $_POST['hari'];
$jam_mulai = $_POST['jam_mulai'];
$jam_selesai = $_POST['jam_selesai'];

mysqli_query($conn,"
INSERT INTO jadwal VALUES(NULL,'$guru_id','$kelas','$hari','$jam_mulai','$jam_selesai')
");

header("location:data_jadwal.php");
exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Tambah Jadwal</title>
<link rel="stylesheet" href="style.css">
</head>

<body class="staff-bg">

<div class="container">

<div class="form-card">

<h2>Tambah Jadwal</h2>

<form method="POST">

<div class="form-group">
<label>Guru</label>
<select name="guru" required>
<option value="">-- Pilih Guru --</option>

<?php while($g = mysqli_fetch_array($guru)){ ?>
<option value="<?php echo $g['id_guru']; ?>">
<?php echo $g['id_guru']; ?> - <?php echo $g['nama_guru']; ?>
</option>
<?php } ?>

</select>
</div>

<div class="form-group">
<label>Kelas</label>
<select name="kelas">
<option value="1">10</option>
<option value="2">11</option>
<option value="3">12</option>
</select>
</div>

<div class="form-group">
<label>Hari</label>
<input type="text" name="hari" required>
</div>

<div class="form-group">
<label>Jam Mulai</label>
<input type="time" name="jam_mulai">
</div>

<div class="form-group">
<label>Jam Selesai</label>
<input type="time" name="jam_selesai">
</div>

<button type="submit" name="simpan" class="btn">Simpan</button>

</form>

</div>

</div>

</body>
</html>