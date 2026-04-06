<?php
include "config/koneksi.php";

$id_jadwal = $_GET['id'];

$jadwal = mysqli_query($conn,"SELECT * FROM jadwal WHERE id_jadwal='$id_jadwal'");
$j = mysqli_fetch_array($jadwal);

$kelas = $j['kelas_id'];

$siswa = mysqli_query($conn,"SELECT * FROM siswa WHERE kelas_id='$kelas'");
?>

