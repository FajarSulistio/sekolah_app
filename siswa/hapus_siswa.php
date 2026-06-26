<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("Location: ../login.php");
    exit();
}

if(!isset($_POST['id'])){
    header("Location: ../data_siswa.php");
    exit();
}

$id = $_POST['id'];

$cek = $conn->prepare("SELECT id_siswa, nama_siswa FROM siswa WHERE id_siswa = ?");
$cek->bind_param("s", $id);
$cek->execute();
$siswa = $cek->get_result()->fetch_assoc();

if($siswa){
    $nama = $siswa['nama_siswa'];

    // Hapus absensi siswa
    $conn->prepare("DELETE FROM absensi WHERE siswa_id = ?")->bind_param("s", $id) && true;
    $del_abs = $conn->prepare("DELETE FROM absensi WHERE siswa_id = ?");
    $del_abs->bind_param("s", $id);
    $del_abs->execute();

    $del_abs2 = $conn->prepare("DELETE FROM absensi_kelas WHERE siswa_id = ?");
    $del_abs2->bind_param("s", $id);
    $del_abs2->execute();

    // Hapus user siswa (username = nama siswa)
    $del_user = $conn->prepare("DELETE FROM users WHERE username = ? AND role = 'siswa'");
    $del_user->bind_param("s", $nama);
    $del_user->execute();

    // Hapus akun orangtua
    $get_ortu = $conn->prepare("SELECT username_ortu FROM orangtua WHERE siswa_id = ?");
    $get_ortu->bind_param("s", $id);
    $get_ortu->execute();
    $ortu = $get_ortu->get_result()->fetch_assoc();
    if($ortu){
        $del_user_ortu = $conn->prepare("DELETE FROM users WHERE username = ? AND role = 'orangtua'");
        $del_user_ortu->bind_param("s", $ortu['username_ortu']);
        $del_user_ortu->execute();

        $del_ortu = $conn->prepare("DELETE FROM orangtua WHERE siswa_id = ?");
        $del_ortu->bind_param("s", $id);
        $del_ortu->execute();
    }

    // Hapus siswa
    $del_siswa = $conn->prepare("DELETE FROM siswa WHERE id_siswa = ?");
    $del_siswa->bind_param("s", $id);
    $del_siswa->execute();
}

header("Location: ../data_siswa.php");
exit();