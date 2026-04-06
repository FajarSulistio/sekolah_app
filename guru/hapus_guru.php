<?php
include "../config/koneksi.php";

// Ganti GET ke POST
if(!isset($_POST['id'])){
    header("Location: ../data_guru.php");
    exit();
}

$id = mysqli_real_escape_string($conn, $_POST['id']);

$cek = mysqli_query($conn,"SELECT id_guru FROM guru WHERE id_guru='$id'");

if(mysqli_num_rows($cek) > 0){
    mysqli_query($conn,"DELETE FROM users WHERE username='$id'");
    mysqli_query($conn,"DELETE FROM guru WHERE id_guru='$id'");
}

header("Location: ../data_guru.php");
exit();
?>