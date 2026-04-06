<?php include "config/navbar.php"; ?>
<?php
session_start();
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard Staff</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>




<div class="container">

<h2>Dashboard Staff</h2>

<h3>Input Data</h3>

<div class="menu-grid">

<a href="tambah_guru.php" class="menu-card">
    <i class="fas fa-chalkboard-teacher"></i>
    <span>Tambah Guru</span>
</a>

<a href="tambah_siswa.php" class="menu-card">
    <i class="fas fa-user-graduate"></i>
    <span>Tambah Siswa</span>
</a>

<a href="tambah_jadwal.php" class="menu-card">
    <i class="fas fa-calendar-plus"></i>
    <span>Tambah Jadwal</span>
</a>

</div>

<br>

<h3>Data</h3>

<div class="menu-grid">

<a href="data_guru.php" class="menu-card">
<i class="fas fa-users"></i>
<span>data guru</span>
</a>

<a href="data_siswa.php" class="menu-card">
<i class="fas fa-id-card"></i>
 <span>Data Siswa</span>
 </a>


<a href="data_jadwal.php" class="menu-card">
<i class="fas fa-calendar-alt"></i>
<span>data jadwal</span>
</a>

</div>

</div>
</html>

