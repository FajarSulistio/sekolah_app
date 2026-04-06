<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'guru'){
    header("location:login.php");
    exit;
}

$id_guru = $_SESSION['username'];

// ambil nama guru
$info = mysqli_query($conn,"SELECT * FROM guru WHERE id_guru='$id_guru'");
$guru = mysqli_fetch_array($info);

// hari ini
$hari_ini = date('l');
$hari_map = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
];
$hari_indonesia = $hari_map[$hari_ini];

// total jadwal
$total_jadwal = mysqli_num_rows(mysqli_query($conn,"SELECT * FROM jadwal WHERE guru_id='$id_guru'"));

// jadwal hari ini
$jadwal_hari_ini = mysqli_query($conn,"
    SELECT jadwal.*, kelas.nama_kelas
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE guru_id='$id_guru' AND hari='$hari_indonesia'
");
$total_hari_ini = mysqli_num_rows($jadwal_hari_ini);

// total siswa yang diajar (semua kelas unik)
$total_siswa = mysqli_query($conn,"
    SELECT COUNT(DISTINCT siswa.id_siswa) as total
    FROM siswa
    JOIN jadwal ON siswa.kelas_id = jadwal.kelas_id
    WHERE jadwal.guru_id='$id_guru'
");
$ts = mysqli_fetch_array($total_siswa);

// semua jadwal
$semua_jadwal = mysqli_query($conn,"
    SELECT jadwal.*, kelas.nama_kelas
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE guru_id='$id_guru'
    ORDER BY FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat')
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard Guru</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .welcome-card {
        background: linear-gradient(135deg, #2c3e50, #3498db);
        color: white;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 5px 15px rgba(52,152,219,0.3);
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
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 30px;
    }

    @media(max-width: 600px){
        .summary-grid { grid-template-columns: 1fr; }
    }

    .summary-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .summary-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: white;
        flex-shrink: 0;
    }

    .summary-info p {
        margin: 0;
        font-size: 13px;
        color: #888;
    }

    .summary-info h4 {
        margin: 4px 0 0 0;
        font-size: 24px;
        color: #2c3e50;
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

    .jadwal-hari-ini {
        background: #fffbea;
        border: 1px solid #f39c12;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 24px;
    }

    .jadwal-hari-ini .section-title {
        color: #e67e22;
    }

    .kosong {
        color: #aaa;
        font-size: 14px;
        padding: 10px 0;
    }

    .jadwal-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #f0e8d0;
        flex-wrap: wrap;
        gap: 10px;
    }

    .jadwal-item:last-child { border-bottom: none; }

    .jadwal-item-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .jadwal-item-info i {
        color: #f39c12;
        font-size: 18px;
    }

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
</style>
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="guru.php" class="navbar-brand">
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
        <h3>Halo, <?php echo $guru['nama_guru']; ?> 👋</h3>
        <p><?php echo date('l, d F Y'); ?> — <?php echo $guru['mapel']; ?></p>
    </div>

    <!-- Summary -->
    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon" style="background:#3498db;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="summary-info">
                <p>Total Jadwal</p>
                <h4><?php echo $total_jadwal; ?></h4>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon" style="background:#2ecc71;">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="summary-info">
                <p>Total Siswa Diajar</p>
                <h4><?php echo $ts['total']; ?></h4>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon" style="background:#e67e22;">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="summary-info">
                <p>Jadwal Hari Ini</p>
                <h4><?php echo $total_hari_ini; ?></h4>
            </div>
        </div>
    </div>

    <!-- Jadwal Hari Ini -->
    <div class="jadwal-hari-ini">
        <div class="section-title">
            <i class="fas fa-bolt"></i> Jadwal Hari Ini — <?php echo $hari_indonesia; ?>
        </div>
        <?php if($total_hari_ini == 0): ?>
            <p class="kosong"><i class="fas fa-coffee"></i> Tidak ada jadwal mengajar hari ini.</p>
        <?php else: ?>
            <?php
            $jadwal_hari_ini = mysqli_query($conn,"
                SELECT jadwal.*, kelas.nama_kelas
                FROM jadwal
                JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
                WHERE guru_id='$id_guru' AND hari='$hari_indonesia'
                ORDER BY jam_mulai
            ");
            while($d = mysqli_fetch_array($jadwal_hari_ini)):
            ?>
            <div class="jadwal-item">
                <div class="jadwal-item-info">
                    <i class="fas fa-chalkboard"></i>
                    <div>
                        <span>Kelas <?php echo $d['nama_kelas']; ?></span>
                        <small><?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?></small>
                    </div>
                </div>
                <a href="absensi.php?id=<?php echo $d['id_jadwal']; ?>" class="btn-edit">
                    <i class="fas fa-clipboard-check"></i> Absen
                </a>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- Semua Jadwal -->
    <div class="top-bar" style="margin-bottom:12px;">
    <div class="section-title" style="margin:0;">
        <i class="fas fa-calendar-alt"></i> Semua Jadwal Mengajar
    </div>
    <a href="rekap_absensi.php" class="btn-tambah">
        <i class="fas fa-chart-bar"></i> Rekap Absensi
    </a>
</div>
    <table>
        <thead>
            <tr>
                <th>Kelas</th>
                <th>Hari</th>
                <th>Jam</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if(mysqli_num_rows($semua_jadwal) == 0): ?>
            <tr>
                <td colspan="4">
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        Belum ada jadwal mengajar
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php while($d = mysqli_fetch_array($semua_jadwal)): ?>
            <tr>
                <td data-label="Kelas">
                    <span class="badge-mapel"><?php echo $d['nama_kelas']; ?></span>
                </td>
                <td data-label="Hari">
                    <span class="badge-hari"><?php echo $d['hari']; ?></span>
                </td>
                <td data-label="Jam">
                    <span class="badge-jam">
                        <i class="fas fa-clock"></i>
                        <?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?>
                    </span>
                </td>
                <td data-label="Aksi">
                    <a href="absensi.php?id=<?php echo $d['id_jadwal']; ?>" class="btn-edit">
                        <i class="fas fa-clipboard-check"></i> Absen
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>