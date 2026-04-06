<?php
include "../config/koneksi.php";

if(!isset($_POST['id'])){
    header("Location: ../data_siswa.php");
    exit();
}

$id = mysqli_real_escape_string($conn, $_POST['id']);

$cek = mysqli_query($conn,"SELECT id_siswa FROM siswa WHERE id_siswa='$id'");

if(mysqli_num_rows($cek) > 0){
    mysqli_query($conn,"DELETE FROM siswa WHERE id_siswa='$id'");
}

header("Location: ../data_siswa.php");
exit();
?>