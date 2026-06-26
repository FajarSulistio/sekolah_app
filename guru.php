<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'guru'){
    header("location:login.php");
    exit;
}

$id_guru = $_SESSION['username'];

// ambil nama guru
$stmt = $conn->prepare("SELECT * FROM guru WHERE id_guru = ?");
$stmt->bind_param("s", $id_guru);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// hari ini
$hari_map = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
];
$hari_indonesia = $hari_map[date('l')];

// total jadwal
$stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM jadwal WHERE guru_id = ?");
$stmt2->bind_param("s", $id_guru);
$stmt2->execute();
$total_jadwal = $stmt2->get_result()->fetch_assoc()['total'];

// total siswa yang diajar
$stmt3 = $conn->prepare("
    SELECT COUNT(DISTINCT siswa.id_siswa) as total
    FROM siswa
    JOIN jadwal ON siswa.kelas_id = jadwal.kelas_id
    WHERE jadwal.guru_id = ?
");
$stmt3->bind_param("s", $id_guru);
$stmt3->execute();
$total_siswa = $stmt3->get_result()->fetch_assoc()['total'];

// jadwal hari ini — ambil mata_pelajaran dari kolom jadwal (bukan dari tabel guru)
$stmt4 = $conn->prepare("
    SELECT jadwal.*, kelas.nama_kelas, jadwal.mata_pelajaran AS mapel
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE jadwal.guru_id = ? AND hari = ?
    ORDER BY jam_mulai
");
$stmt4->bind_param("ss", $id_guru, $hari_indonesia);
$stmt4->execute();
$jadwal_hari_ini = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC);
$total_hari_ini  = count($jadwal_hari_ini);

// semua jadwal — ambil mata_pelajaran dari kolom jadwal (bukan dari tabel guru)
$stmt5 = $conn->prepare("
    SELECT jadwal.*, kelas.nama_kelas, jadwal.mata_pelajaran AS mapel
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE jadwal.guru_id = ?
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jadwal.jam_mulai
");
$stmt5->bind_param("s", $id_guru);
$stmt5->execute();
$semua_jadwal = $stmt5->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard Guru</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    .welcome-card h3 { margin: 0 0 4px 0; font-size: 20px; }
    .welcome-card p  { margin: 0; opacity: 0.8; font-size: 14px; }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 30px;
    }
    @media(max-width: 600px){ .summary-grid { grid-template-columns: 1fr; } }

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
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; color: white; flex-shrink: 0;
    }
    .summary-info p  { margin: 0; font-size: 13px; color: #888; }
    .summary-info h4 { margin: 4px 0 0 0; font-size: 24px; color: #2c3e50; }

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
    .jadwal-hari-ini .section-title { color: #e67e22; }

    .kosong { color: #aaa; font-size: 14px; padding: 10px 0; }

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

    .jadwal-item-info { display: flex; align-items: center; gap: 12px; }
    .jadwal-item-info i { color: #f39c12; font-size: 18px; }
    .jadwal-item-info span { font-size: 14px; color: #2c3e50; font-weight: 500; }
    .jadwal-item-info small { display: block; color: #888; font-size: 12px; }

    .badge-mapel-alt {
        background: #f0e6ff;
        color: #8e44ad;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
    }
</style>
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="guru.php" class="navbar-brand">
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
        <a href="ganti_sandi_guru.php">
            <i class="fas fa-key"></i> Ganti Sandi
        </a>
        <a href="logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">

    <!-- Welcome -->
    <div class="welcome-card">
        <h3>Halo, <?php echo htmlspecialchars($guru['nama_guru']); ?> 👋</h3>
        <p><?php echo date('l, d F Y'); ?></p>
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
                <h4><?php echo $total_siswa; ?></h4>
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
            <?php foreach($jadwal_hari_ini as $d): ?>
            <div class="jadwal-item">
                <div class="jadwal-item-info">
                    <i class="fas fa-chalkboard"></i>
                    <div>
                        <span>Kelas <?php echo htmlspecialchars($d['nama_kelas']); ?></span>
                        <small>
                            <i class="fas fa-book" style="margin-right:3px;"></i>
                            <?php echo htmlspecialchars($d['mapel']); ?>
                            &nbsp;·&nbsp;
                            <?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?>
                        </small>
                    </div>
                </div>
                <a href="absensi.php?id=<?php echo $d['id_jadwal']; ?>" class="btn-edit">
                    <i class="fas fa-clipboard-check"></i> Absen
                </a>
            </div>
            <?php endforeach; ?>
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
                <th>Mata Pelajaran</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($semua_jadwal)): ?>
            <tr>
                <td colspan="5">
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        Belum ada jadwal mengajar
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php foreach($semua_jadwal as $d): ?>
            <tr>
                <td data-label="Kelas">
                    <span class="badge-mapel"><?php echo htmlspecialchars($d['nama_kelas']); ?></span>
                </td>
                <td data-label="Hari">
                    <span class="badge-hari"><?php echo htmlspecialchars($d['hari']); ?></span>
                </td>
                <td data-label="Jam">
                    <span class="badge-jam">
                        <i class="fas fa-clock"></i>
                        <?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?>
                    </span>
                </td>
                <td data-label="Mata Pelajaran">
                    <span class="badge-mapel-alt">
                        <i class="fas fa-book"></i>
                        <?php echo htmlspecialchars($d['mapel']); ?>
                    </span>
                </td>
                <td data-label="Aksi">
                    <a href="absensi.php?id=<?php echo $d['id_jadwal']; ?>" class="btn-edit">
                        <i class="fas fa-clipboard-check"></i> Absen
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>