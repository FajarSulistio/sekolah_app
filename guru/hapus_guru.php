<?php
session_start();
include "../config/koneksi.php";

// FIX: cek session langsung, bukan require auth.php subfolder
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("Location: ../login.php");
    exit();
}

if(!isset($_POST['id'])){
    header("Location: ../data_guru.php");
    exit();
}

$id = $_POST['id'];

$cek = $conn->prepare("SELECT id_guru FROM guru WHERE id_guru = ?");
$cek->bind_param("s", $id);
$cek->execute();
$cek->store_result();

if($cek->num_rows > 0){
    // Hapus data absensi terkait jadwal guru ini dulu
    $del0 = $conn->prepare("DELETE absensi FROM absensi JOIN jadwal ON absensi.jadwal_id = jadwal.id_jadwal WHERE jadwal.guru_id = ?");
    $del0->bind_param("s", $id);
    $del0->execute();

    // Hapus jadwal guru
    $del_jadwal = $conn->prepare("DELETE FROM jadwal WHERE guru_id = ?");
    $del_jadwal->bind_param("s", $id);
    $del_jadwal->execute();

    // Hapus user
    $del1 = $conn->prepare("DELETE FROM users WHERE username = ?");
    $del1->bind_param("s", $id);
    $del1->execute();

    // Hapus guru
    $del2 = $conn->prepare("DELETE FROM guru WHERE id_guru = ?");
    $del2->bind_param("s", $id);
    $del2->execute();
}

header("Location: ../data_guru.php");
exit();