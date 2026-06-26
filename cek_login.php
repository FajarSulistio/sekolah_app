<?php
session_start();
include "config/koneksi.php";

$username = $_POST['username'];
$password = $_POST['password'];

$stmt = $conn->prepare("
    SELECT users.*, siswa.id_siswa
    FROM users
    LEFT JOIN siswa ON siswa.nama_siswa = users.username
    WHERE users.username = ?
    LIMIT 1
");

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {

    if ($password == $user['password']) {

        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

        if ($user['role'] == 'siswa' && $user['id_siswa']) {
            $_SESSION['id_siswa'] = $user['id_siswa'];
        }

        // Kalau orangtua, ambil siswa_id dari tabel orangtua
        if ($user['role'] == 'orangtua') {
            $stmt_ortu = $conn->prepare("SELECT siswa_id FROM orangtua WHERE username_ortu = ? LIMIT 1");
            $stmt_ortu->bind_param("s", $username);
            $stmt_ortu->execute();
            $row_ortu = $stmt_ortu->get_result()->fetch_assoc();
            if ($row_ortu) {
                $_SESSION['id_siswa'] = $row_ortu['siswa_id'];
            }
        }

        if ($user['role'] == "staff") {
            header("location:staff.php");
        } else if ($user['role'] == "guru") {
            header("location:guru.php");
        } else if ($user['role'] == "siswa") {
            header("location:murid.php");
        } else if ($user['role'] == "orangtua") {
            header("location:orangtua.php");
        }
        exit;

    } else {
        echo "<script>alert('Password salah!'); window.history.back();</script>";
    }

} else {
    echo "<script>alert('User tidak ditemukan!'); window.history.back();</script>";
}
?>
