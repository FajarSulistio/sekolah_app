<?php
include "../config/koneksi.php";

if(!isset($_POST['id'])){
    header("Location: ../data_jadwal.php");
    exit();
}

$id = mysqli_real_escape_string($conn, $_POST['id']);

$cek = mysqli_query($conn,"SELECT id_jadwal FROM jadwal WHERE id_jadwal='$id'");

if(mysqli_num_rows($cek) > 0){
    mysqli_query($conn,"DELETE FROM jadwal WHERE id_jadwal='$id'");
}

header("Location: ../data_jadwal.php");
exit();
?>