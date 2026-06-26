<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'staff'){
    header("location:login.php");
    exit;
}

$total_guru   = mysqli_num_rows(mysqli_query($conn, "SELECT id_guru FROM guru"));
$total_siswa  = mysqli_num_rows(mysqli_query($conn, "SELECT id_siswa FROM siswa"));
$total_jadwal = mysqli_num_rows(mysqli_query($conn, "SELECT id_jadwal FROM jadwal"));

// Hitung libur bulan ini
$total_libur = mysqli_num_rows(mysqli_query($conn,
    "SELECT id_libur FROM hari_libur WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())"
));
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard Staff</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    @media(max-width:800px){ .stat-grid { grid-template-columns: repeat(2,1fr); } }
    @media(max-width:500px){ .stat-grid { grid-template-columns: 1fr; } }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .stat-icon {
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; color: white; flex-shrink: 0;
    }

    .stat-info p { margin: 0; font-size: 13px; color: #888; }
    .stat-info h4 { margin: 4px 0 0 0; font-size: 28px; color: #2c3e50; }

    .section-label {
        font-size: 15px;
        font-weight: bold;
        color: #2c3e50;
        margin: 20px 0 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
</style>
</head>

<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">

    <div class="top-bar">
        <h2><i class="fas fa-tachometer-alt"></i> Dashboard Staff</h2>
        <span style="color:#888; font-size:14px;"><?php echo date('l, d F Y'); ?></span>
    </div>

    <!-- Statistik -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background:#3498db;">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stat-info">
                <p>Total Guru</p>
                <h4><?php echo $total_guru; ?></h4>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#2ecc71;">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-info">
                <p>Total Siswa</p>
                <h4><?php echo $total_siswa; ?></h4>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#e67e22;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stat-info">
                <p>Total Jadwal</p>
                <h4><?php echo $total_jadwal; ?></h4>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#e74c3c;">
                <i class="fas fa-calendar-times"></i>
            </div>
            <div class="stat-info">
                <p>Libur Bulan Ini</p>
                <h4><?php echo $total_libur; ?></h4>
            </div>
        </div>
    </div>

    <!-- Input Data -->
    <div class="section-label">
        <i class="fas fa-plus-circle"></i> Input Data
    </div>
    <div class="menu-grid">
        <a href="tambah_guru.php" class="menu-card">
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Tambah Guru</span>
        </a>
        <a href="tambah_siswa.php" class="menu-card">
            <i class="fas fa-user-graduate"></i>
            <span>Tambah Siswa</span>
        </a>
        <a href="tambah_jadwal.php" class="menu-card">
            <i class="fas fa-calendar-plus"></i>
            <span>Tambah Jadwal</span>
        </a>
    </div>

    <!-- Lihat Data -->
    <div class="section-label">
        <i class="fas fa-database"></i> Lihat Data
    </div>
    <div class="menu-grid">
        <a href="data_guru.php" class="menu-card">
            <i class="fas fa-users"></i>
            <span>Data Guru</span>
        </a>
        <a href="data_siswa.php" class="menu-card">
            <i class="fas fa-id-card"></i>
            <span>Data Siswa</span>
        </a>
        <a href="data_jadwal.php" class="menu-card">
            <i class="fas fa-calendar-alt"></i>
            <span>Data Jadwal</span>
        </a>
    </div>

    <!-- Kelola -->
    <div class="section-label">
        <i class="fas fa-cog"></i> Kelola
    </div>
    <div class="menu-grid">
        <a href="kelola_libur.php" class="menu-card" style="background: #e74c3c;">
            <i class="fas fa-calendar-times"></i>
            <span>Kelola Hari Libur</span>
        </a>
        <a href="export_staff.php" class="menu-card" style="background: #27ae60;">
            <i class="fas fa-file-excel"></i>
            <span>Ekstrak Absensi Harian</span>
        </a>
    </div>

</div>

</body>
</html>