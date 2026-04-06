<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa'){
    header("location:login.php");
    exit;
}

$id_siswa = $_SESSION['username'];

// ambil info siswa
$info = mysqli_query($conn,"
    SELECT siswa.*, kelas.nama_kelas
    FROM siswa
    JOIN kelas ON siswa.kelas_id = kelas.id_kelas
    WHERE id_siswa='$id_siswa'
");
$siswa = mysqli_fetch_array($info);

// rekap absensi bulan ini
$rekap = mysqli_query($conn,"
    SELECT status, COUNT(*) as total
    FROM absensi
    WHERE siswa_id='$id_siswa'
    AND MONTH(tanggal)=MONTH(CURDATE())
    AND YEAR(tanggal)=YEAR(CURDATE())
    GROUP BY status
");
$stat = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
while($r = mysqli_fetch_array($rekap)){
    $stat[$r['status']] = $r['total'];
}
$total = array_sum($stat);

// jadwal hari ini
$hari_map = [
    'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu',
    'Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu','Sunday'=>'Minggu'
];
$hari_ini = $hari_map[date('l')];

$jadwal_hari_ini = mysqli_query($conn,"
    SELECT jadwal.*, guru.nama_guru
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id='{$siswa['kelas_id']}'
    AND hari='$hari_ini'
    ORDER BY jam_mulai
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard Siswa</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .welcome-card {
        background: linear-gradient(135deg, #1a252f, #2ecc71);
        color: white;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 5px 15px rgba(46,204,113,0.3);
    }

    .welcome-card h3 {
        margin: 0 0 4px 0;
        font-size: 20px;
    }

    .welcome-card p {
        margin: 0;
        opacity: 0.8;
        font-size: 14px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 30px;
    }

    @media(max-width: 768px){ .summary-grid { grid-template-columns: repeat(2,1fr); } }
    @media(max-width: 480px){ .summary-grid { grid-template-columns: 1fr; } }

    .summary-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        text-align: center;
    }

    .summary-card .angka {
        font-size: 28px;
        font-weight: bold;
        margin: 8px 0 4px;
    }

    .summary-card p {
        margin: 0;
        font-size: 13px;
        color: #888;
    }

    .summary-card i {
        font-size: 24px;
    }

    .jadwal-hari-ini {
        background: #fffbea;
        border: 1px solid #f39c12;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 24px;
    }

    .section-title {
        font-size: 16px;
        font-weight: bold;
        color: #2c3e50;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .jadwal-hari-ini .section-title { color: #e67e22; }

    .jadwal-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #f0e8d0;
        flex-wrap: wrap;
        gap: 8px;
    }

    .jadwal-item:last-child { border-bottom: none; }

    .jadwal-item-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .jadwal-item-info i { color: #f39c12; font-size: 18px; }

    .jadwal-item-info span {
        font-size: 14px;
        color: #2c3e50;
        font-weight: 500;
    }

    .jadwal-item-info small {
        display: block;
        color: #888;
        font-size: 12px;
    }

    .kosong {
        color: #aaa;
        font-size: 14px;
        padding: 10px 0;
    }

    .menu-siswa {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 30px;
    }

    @media(max-width: 480px){ .menu-siswa { grid-template-columns: 1fr; } }

    .menu-siswa a {
        background: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        text-decoration: none;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        transition: 0.2s;
        color: #2c3e50;
    }

    .menu-siswa a:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }

    .menu-siswa a i {
        font-size: 30px;
        display: block;
        margin-bottom: 10px;
    }

    .menu-siswa a span {
        font-size: 14px;
        font-weight: bold;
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
        <a href="logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">

    <!-- Welcome -->
    <div class="welcome-card">
        <h3>Halo, <?php echo $siswa['nama_siswa']; ?> 👋</h3>
        <p>Kelas <?php echo $siswa['nama_kelas']; ?> — <?php echo date('l, d F Y'); ?></p>
    </div>

    <!-- Summary Absensi Bulan Ini -->
    <div class="section-title">
        <i class="fas fa-chart-bar"></i> Absensi Bulan <?php echo date('F Y'); ?>
    </div>
    <div class="summary-grid" style="margin-bottom:30px;">
        <div class="summary-card">
            <i class="fas fa-check-circle" style="color:#2ecc71;"></i>
            <div class="angka" style="color:#2ecc71;"><?php echo $stat['hadir']; ?></div>
            <p>Hadir</p>
        </div>
        <div class="summary-card">
            <i class="fas fa-file-alt" style="color:#e67e22;"></i>
            <div class="angka" style="color:#e67e22;"><?php echo $stat['izin']; ?></div>
            <p>Izin</p>
        </div>
        <div class="summary-card">
            <i class="fas fa-briefcase-medical" style="color:#3498db;"></i>
            <div class="angka" style="color:#3498db;"><?php echo $stat['sakit']; ?></div>
            <p>Sakit</p>
        </div>
        <div class="summary-card">
            <i class="fas fa-times-circle" style="color:#e74c3c;"></i>
            <div class="angka" style="color:#e74c3c;"><?php echo $stat['alpha']; ?></div>
            <p>Alpha</p>
        </div>
    </div>

    <!-- Jadwal Hari Ini -->
    <div class="jadwal-hari-ini">
        <div class="section-title">
            <i class="fas fa-bolt"></i> Jadwal Hari Ini — <?php echo $hari_ini; ?>
        </div>
        <?php if(mysqli_num_rows($jadwal_hari_ini) == 0): ?>
            <p class="kosong"><i class="fas fa-coffee"></i> Tidak ada jadwal pelajaran hari ini.</p>
        <?php else: ?>
            <?php while($d = mysqli_fetch_array($jadwal_hari_ini)): ?>
            <div class="jadwal-item">
                <div class="jadwal-item-info">
                    <i class="fas fa-book"></i>
                    <div>
                        <span><?php echo $d['nama_guru']; ?></span>
                        <small><?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?></small>
                    </div>
                </div>
                <span class="badge-jam">
                    <i class="fas fa-clock"></i>
                    <?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?>
                </span>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- Menu -->
    <div class="section-title">
        <i class="fas fa-th"></i> Menu
    </div>
    <div class="menu-siswa">
        <a href="jadwal_siswa.php">
            <i class="fas fa-calendar-alt" style="color:#3498db;"></i>
            <span>Jadwal Pelajaran</span>
        </a>
        <a href="absensi_murid.php">
            <i class="fas fa-clipboard-list" style="color:#2ecc71;"></i>
            <span>Rekap Absensi Saya</span>
        </a>
    </div>

</div>

</body>
</html>