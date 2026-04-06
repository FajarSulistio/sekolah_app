<?php include "config/navbar.php"; ?>
<?php
include "config/koneksi.php";

if(isset($_POST['simpan'])){
$nis = $_POST['nis'];
$nama = $_POST['nama'];
$kelas = $_POST['kelas'];
$password = $_POST['password'];

mysqli_query($conn,"
INSERT INTO siswa VALUES('$nis','$nama','$kelas')
");

mysqli_query($conn,"
INSERT INTO users VALUES(NULL,'$nis','$password','siswa')
");

header("location:data_siswa.php");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Tambah Siswa</title>
<link rel="stylesheet" href="style.css">
</head>

<body class="staff-bg">

<div class="container">

<div class="form-card">

<h2>Tambah Siswa</h2>

<form method="POST">

<div class="form-group">
<label>NIS</label>
<input type="text" name="nis" required>
</div>

<div class="form-group">
<label>Nama</label>
<input type="text" name="nama" required>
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
<label>Password</label>
<input type="text" name="password" required>
</div>

<button type="submit" name="simpan" class="btn">Simpan</button>

</form>

</div>

</div>

</body>
</html>