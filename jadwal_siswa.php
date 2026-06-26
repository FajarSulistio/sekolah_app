<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa'){
    header("location:login.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];

$stmt = $conn->prepare("
    SELECT siswa.*, kelas.nama_kelas, kelas.id_kelas
    FROM siswa
    JOIN kelas ON siswa.kelas_id = kelas.id_kelas
    WHERE id_siswa = ?
");
$stmt->bind_param("s", $id_siswa);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();

$hari_map = [
    'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu',
    'Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'
];
$hari_ini    = $hari_map[date('l')] ?? '';
$urutan_hari = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

// Ambil semua jadwal kelas ini sekaligus — satu query
$stmt2 = $conn->prepare("
    SELECT jadwal.*, guru.nama_guru, jadwal.mata_pelajaran AS mapel
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id = ?
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jadwal.jam_mulai
");
$stmt2->bind_param("s", $s['id_kelas']);
$stmt2->execute();
$all_jadwal = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// Kelompokkan per hari
$jadwal_per_hari = [];
foreach($all_jadwal as $j){
    $jadwal_per_hari[$j['hari']][] = $j;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Jadwal Pelajaran</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .hari-section { margin-bottom: 24px; }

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

    .hari-header.hari-aktif { background: linear-gradient(90deg, #2980b9, #3498db); }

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

    .jadwal-info { flex: 1; }

    .jadwal-info .mapel {
        font-size: 14px;
        font-weight: 600;
        color: #2c3e50;
        display: block;
    }

    .jadwal-info .guru {
        font-size: 12px;
        color: #888;
        margin-top: 2px;
        display: block;
    }

    .kosong-hari {
        padding: 16px 18px;
        color: #aaa;
        font-size: 14px;
        background: white;
        border-radius: 0 0 10px 10px;
    }

    .badge-mapel-siswa {
        background: #f0e6ff;
        color: #8e44ad;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 11px;
        margin-left: 6px;
    }
</style>
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="murid.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>

<button class="navbar-burger" id="navBurger" onclick="toggleNavMobile()" aria-label="Menu">
    <span></span>
    <span></span>
    <span></span>
</button>
<script>
if (!window._navBurgerInit) {
    window._navBurgerInit = true;
    function toggleNavMobile() {
        document.getElementById('navMenu').classList.toggle('open');
        document.getElementById('navBurger').classList.toggle('active');
    }
    document.addEventListener('click', function(e) {
        var navbar = document.querySelector('.navbar');
        if (navbar && !navbar.contains(e.target)) {
            var m = document.getElementById('navMenu');
            var b = document.getElementById('navBurger');
            if (m) m.classList.remove('open');
            if (b) b.classList.remove('active');
        }
    });
}
</script>
    <div class="navbar-menu" id="navMenu">
        <a href="murid.php"><i class="fas fa-arrow-left"></i> Kembali</a>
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
                Kelas <?php echo htmlspecialchars($s['nama_kelas']); ?>
            </p>
        </div>
    </div>

    <?php foreach($urutan_hari as $hari): ?>
    <?php
    $jadwal_hari = $jadwal_per_hari[$hari] ?? [];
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
        <?php if(empty($jadwal_hari)): ?>
            <div class="kosong-hari">
                <i class="fas fa-coffee"></i> Tidak ada pelajaran
            </div>
        <?php else: ?>
            <?php foreach($jadwal_hari as $j): ?>
            <div class="jadwal-card-item">
                <div class="jam-box">
                    <?php echo substr($j['jam_mulai'],0,5); ?>
                    <small><?php echo substr($j['jam_selesai'],0,5); ?></small>
                </div>
                <div class="jadwal-info">
                    <span class="mapel">
                        <i class="fas fa-book" style="color:#8e44ad; margin-right:5px;"></i>
                        <?php echo htmlspecialchars($j['mapel']); ?>
                    </span>
                    <span class="guru">
                        <i class="fas fa-chalkboard-teacher" style="margin-right:4px;"></i>
                        <?php echo htmlspecialchars($j['nama_guru']); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>

    <?php endforeach; ?>

</div>

</body>
</html>