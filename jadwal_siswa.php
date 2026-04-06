<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa'){
    header("location:login.php");
    exit;
}

$id_siswa = $_SESSION['username'];

$siswa = mysqli_query($conn,"
    SELECT siswa.*, kelas.nama_kelas
    FROM siswa
    JOIN kelas ON siswa.kelas_id = kelas.id_kelas
    WHERE id_siswa='$id_siswa'
");
$s = mysqli_fetch_array($siswa);

$hari_map = [
    'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu',
    'Thursday'=>'Kamis','Friday'=>'Jumat'
];
$hari_ini = $hari_map[date('l')] ?? '';

$urutan_hari = ['Senin','Selasa','Rabu','Kamis','Jumat'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Jadwal Pelajaran</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .hari-section {
        margin-bottom: 24px;
    }

    .hari-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 18px;
        border-radius: 10px 10px 0 0;
        background: linear-gradient(90deg, #2c3e50, #34495e);
        color: white;
        font-weight: bold;
        font-size: 15px;
    }

    .hari-header.hari-aktif {
        background: linear-gradient(90deg, #2980b9, #3498db);
    }

    .hari-header .hari-badge {
        background: rgba(255,255,255,0.2);
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 12px;
        margin-left: auto;
    }

    .jadwal-card-list {
        background: white;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        overflow: hidden;
    }

    .jadwal-card-item {
        display: flex;
        align-items: center;
        padding: 14px 18px;
        border-bottom: 1px solid #f0f0f0;
        gap: 16px;
        transition: background 0.2s;
    }

    .jadwal-card-item:last-child { border-bottom: none; }
    .jadwal-card-item:hover { background: #f8f9fa; }

    .jam-box {
        background: #eaf4ff;
        color: #3498db;
        border-radius: 8px;
        padding: 8px 14px;
        text-align: center;
        font-size: 13px;
        font-weight: bold;
        min-width: 90px;
        flex-shrink: 0;
    }

    .jam-box small {
        display: block;
        font-size: 11px;
        color: #888;
        font-weight: normal;
        margin-top: 2px;
    }

    .guru-info {
        flex: 1;
    }

    .guru-info span {
        font-size: 14px;
        font-weight: 500;
        color: #2c3e50;
        display: block;
    }

    .guru-info small {
        font-size: 12px;
        color: #aaa;
    }

    .kosong-hari {
        padding: 16px 18px;
        color: #aaa;
        font-size: 14px;
        background: white;
        border-radius: 0 0 10px 10px;
    }
</style>
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="siswa.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>
    <div class="navbar-menu">
        <a href="siswa.php"><i class="fas fa-arrow-left"></i> Kembali</a>
        <a href="logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">

    <div class="top-bar">
        <div>
            <h2><i class="fas fa-calendar-alt"></i> Jadwal Pelajaran</h2>
            <p style="color:#888; margin:0; font-size:14px;">
                Kelas <?php echo $s['nama_kelas']; ?>
            </p>
        </div>
    </div>

    <?php foreach($urutan_hari as $hari): ?>
    <?php
    $jadwal = mysqli_query($conn,"
        SELECT jadwal.*, guru.nama_guru, guru.mapel
        FROM jadwal
        JOIN guru ON jadwal.guru_id = guru.id_guru
        WHERE jadwal.kelas_id='{$s['kelas_id']}'
        AND hari='$hari'
        ORDER BY jam_mulai
    ");
    $is_hari_ini = ($hari == $hari_ini);
    ?>

    <div class="hari-section">
        <div class="hari-header <?php echo $is_hari_ini ? 'hari-aktif' : ''; ?>">
            <i class="fas fa-calendar-day"></i>
            <?php echo $hari; ?>
            <?php if($is_hari_ini): ?>
                <span class="hari-badge">Hari Ini</span>
            <?php endif; ?>
        </div>

        <div class="jadwal-card-list">
        <?php if(mysqli_num_rows($jadwal) == 0): ?>
            <div class="kosong-hari">
                <i class="fas fa-coffee"></i> Tidak ada pelajaran
            </div>
        <?php else: ?>
            <?php while($j = mysqli_fetch_array($jadwal)): ?>
            <div class="jadwal-card-item">
                <div class="jam-box">
                    <?php echo substr($j['jam_mulai'],0,5); ?>
                    <small><?php echo substr($j['jam_selesai'],0,5); ?></small>
                </div>
                <div class="guru-info">
                    <span><?php echo $j['nama_guru']; ?></span>
                    <small><i class="fas fa-book"></i> <?php echo $j['mapel']; ?></small>
                </div>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
        </div>
    </div>

    <?php endforeach; ?>

</div>

</body>
</html>