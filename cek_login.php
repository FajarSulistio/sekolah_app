<?php
session_start();
include "config/koneksi.php";

$username = $_POST['username'];
$password = $_POST['password'];

$data = mysqli_query($conn,"
SELECT users.*, siswa.nama_siswa
FROM users
LEFT JOIN siswa ON users.username = siswa.id_siswa
WHERE
(users.username='$username'
OR siswa.nama_siswa='$username')
AND users.password='$password'
");

$cek = mysqli_num_rows($data);

if($cek > 0){

$user = mysqli_fetch_assoc($data);

$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

if($user['role']=="staff"){
header("location:staff.php");
}

else if($user['role']=="guru"){
header("location:guru.php");
}

else if($user['role']=="siswa"){
header("location:murid.php");
}

}else{

echo "Login gagal";

}
?>