<?php

$host = "localhost";
$user = "root";
$password = "";
$db = "db_sekolah";

$conn = mysqli_connect($host,$user,$password,$db);

if(!$conn){
    die("Koneksi gagal");
}

// HAPUS/COMMENT SEMUA INI
// $result = mysqli_query($conn,"SELECT * FROM guru");
// echo "<pre>DATA GURU SAAT HALAMAN LOAD:\n";
// while($r = mysqli_fetch_assoc($result)){
//     print_r($r);
// }
// echo "</pre>";

?>