<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("Location: ../login.php");
    exit();
}

if(!isset($_POST['id'])){
    header("Location: ../data_jadwal.php");
    exit();
}

$id = $_POST['id'];

$cek = $conn->prepare("SELECT id_jadwal FROM jadwal WHERE id_jadwal = ?");
$cek->bind_param("s", $id);
$cek->execute();
$cek->store_result();

if($cek->num_rows > 0){
    // Hapus absensi terkait jadwal ini dulu
    $del_abs = $conn->prepare("DELETE FROM absensi WHERE jadwal_id = ?");
    $del_abs->bind_param("s", $id);
    $del_abs->execute();

    // Hapus jadwal
    $del = $conn->prepare("DELETE FROM jadwal WHERE id_jadwal = ?");
    $del->bind_param("s", $id);
    $del->execute();
}

header("Location: ../data_jadwal.php");
exit();