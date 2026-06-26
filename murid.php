<?php
session_start();
include "config/koneksi.php";
include "config/absensi_helper.php";
require 'auth.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa') {
    header("location:login.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'] ?? null;

// Kalau id_siswa belum ada di session (siswa belum login ulang), cari lewat nama
if (!$id_siswa) {
    $nama_user = $_SESSION['username'];
    $cari = $conn->prepare("SELECT id_siswa FROM siswa WHERE nama_siswa = ? LIMIT 1");
    $cari->bind_param("s", $nama_user);
    $cari->execute();
    $row_cari = $cari->get_result()->fetch_assoc();
    $id_siswa = $row_cari['id_siswa'] ?? null;
    if ($id_siswa) $_SESSION['id_siswa'] = $id_siswa;
}

// Info siswa
$info = $conn->prepare("
    SELECT siswa.*, kelas.nama_kelas
    FROM siswa JOIN kelas ON siswa.kelas_id = kelas.id_kelas
    WHERE id_siswa = ?
");
$info->bind_param("s", $id_siswa);
$info->execute();
$siswa = $info->get_result()->fetch_assoc();

// Cek apakah siswa ini adalah sekretaris kelas
$cek_sek = $conn->prepare("SELECT id_kelas FROM kelas WHERE sekretaris_id = ?");
$cek_sek->bind_param("s", $id_siswa);
$cek_sek->execute();
$is_sekretaris = $cek_sek->get_result()->num_rows > 0;

$bulan = (int) date('m');
$tahun = (int) date('Y');

// Hari libur bulan ini
$hariLibur = getHariLiburBulan($conn, $bulan, $tahun);

// Rekap absensi harian dari absensi_kelas
$stmt_abs = $conn->prepare("
    SELECT DATE_FORMAT(tanggal, '%Y-%m-%d') as tgl, status
    FROM absensi_kelas
    WHERE siswa_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
");
$stmt_abs->bind_param("sii", $id_siswa, $bulan, $tahun);
$stmt_abs->execute();
$res_abs = $stmt_abs->get_result();

$rekap = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0];
while ($r = $res_abs->fetch_assoc()) {
    $st = trim($r['status']);
    if ($st === 'alpha') $st = 'alfa';
    if (isset($rekap[$st])) $rekap[$st]++;
}
$hariEfektif = hitungHariEfektif($bulan, $tahun, $hariLibur);
$persenHadir = hitungPersen($rekap['hadir'], $hariEfektif);

// Semua jadwal kelas siswa + rekap kehadiran mapel bulan ini
$stmt_jadwal = $conn->prepare("
    SELECT jadwal.id_jadwal, jadwal.mata_pelajaran AS mapel, jadwal.hari,
           jadwal.jam_mulai, jadwal.jam_selesai, guru.nama_guru
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id = ?
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jadwal.jam_mulai
");
$stmt_jadwal->bind_param("s", $siswa['kelas_id']);
$stmt_jadwal->execute();
$semua_jadwal = $stmt_jadwal->get_result()->fetch_all(MYSQLI_ASSOC);

// Rekap per mapel bulan ini
$rekap_mapel = [];
if (!empty($semua_jadwal)) {
    $ids = array_column($semua_jadwal, 'id_jadwal');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $types = 's' . str_repeat('s', count($ids)) . 'ii';
    $params = array_merge([$id_siswa], $ids, [$bulan, $tahun]);
    $stm = $conn->prepare("
        SELECT jadwal_id, status, COUNT(*) as total
        FROM absensi
        WHERE siswa_id = ? AND jadwal_id IN ($ph)
        AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        GROUP BY jadwal_id, status
    ");
    $stm->bind_param($types, ...$params);
    $stm->execute();
    $res2 = $stm->get_result();
    while ($r = $res2->fetch_assoc()) {
        $rekap_mapel[$r['jadwal_id']][$r['status']] = $r['total'];
    }
}

// Total pertemuan per jadwal
$total_pt = [];
if (!empty($semua_jadwal)) {
    $ids = array_column($semua_jadwal, 'id_jadwal');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $types2 = str_repeat('s', count($ids)) . 'ii';
    $params2 = array_merge($ids, [$bulan, $tahun]);
    $stm2 = $conn->prepare("
        SELECT jadwal_id, COUNT(DISTINCT tanggal) as total
        FROM absensi WHERE jadwal_id IN ($ph) AND MONTH(tanggal)=? AND YEAR(tanggal)=?
        GROUP BY jadwal_id
    ");
    $stm2->bind_param($types2, ...$params2);
    $stm2->execute();
    $res3 = $stm2->get_result();
    while ($r = $res3->fetch_assoc()) $total_pt[$r['jadwal_id']] = $r['total'];
}

// Jadwal hari ini
$hari_map = ['Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu','Sunday'=>'Minggu'];
$hari_ini = $hari_map[date('l')];
$stmt_jhi = $conn->prepare("
    SELECT jadwal.*, guru.nama_guru, jadwal.mata_pelajaran AS mapel
    FROM jadwal JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id = ? AND hari = ?
    ORDER BY jam_mulai
");
$stmt_jhi->bind_param("ss", $siswa['kelas_id'], $hari_ini);
$stmt_jhi->execute();
$jadwal_hari_ini = $stmt_jhi->get_result()->fetch_all(MYSQLI_ASSOC);

// Cek libur hari ini
$cek_lib = $conn->prepare("SELECT keterangan FROM hari_libur WHERE tanggal = ?");
$tanggal_hari_ini = date('Y-m-d');
$cek_lib->bind_param("s", $tanggal_hari_ini);
$cek_lib->execute();
$libur_hari_ini = $cek_lib->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
<title>Dashboard Siswa</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.welcome-card{background:linear-gradient(135deg,#1a252f,#2ecc71);color:white;border-radius:12px;padding:24px;margin-bottom:24px;box-shadow:0 5px 15px rgba(46,204,113,.3)}
.welcome-card h3{margin:0 0 4px;font-size:20px}
.welcome-card p{margin:0;opacity:.8;font-size:14px}
.summary-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:28px}
@media(max-width:768px){.summary-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:420px){.summary-grid{grid-template-columns:repeat(2,1fr)}}
.summary-card{background:white;border-radius:12px;padding:18px;box-shadow:0 3px 10px rgba(0,0,0,.08);text-align:center}
.summary-card .angka{font-size:26px;font-weight:bold;margin:6px 0 2px}
.summary-card p{margin:0;font-size:12px;color:#888}
.summary-card i{font-size:22px}
.jadwal-hari-ini{background:#fffbea;border:1px solid #f39c12;border-radius:12px;padding:16px 20px;margin-bottom:24px}
.jadwal-hari-ini.libur{background:#fff3e0;border-color:#e67e22}
.section-title{font-size:16px;font-weight:bold;color:#2c3e50;margin-bottom:12px;display:flex;align-items:center;gap:8px}
.jadwal-hari-ini .section-title{color:#e67e22}
.jadwal-item{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0e8d0;flex-wrap:wrap;gap:8px}
.jadwal-item:last-child{border-bottom:none}
.jadwal-item-info{display:flex;align-items:center;gap:12px}
.jadwal-item-info i{color:#f39c12;font-size:18px}
.jadwal-item-info span{font-size:14px;color:#2c3e50;font-weight:500}
.jadwal-item-info small{display:block;color:#888;font-size:12px}
.kosong{color:#aaa;font-size:14px;padding:10px 0}
.menu-siswa{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:30px}
@media(max-width:480px){.menu-siswa{grid-template-columns:1fr}}
.menu-siswa a{background:white;border-radius:12px;padding:20px;text-align:center;text-decoration:none;box-shadow:0 3px 10px rgba(0,0,0,.08);transition:.2s;color:#2c3e50}
.menu-siswa a:hover{transform:translateY(-4px);box-shadow:0 8px 20px rgba(0,0,0,.12)}
.menu-siswa a i{font-size:28px;display:block;margin-bottom:8px}
.menu-siswa a span{font-size:13px;font-weight:bold;display:block}
.mapel-progress{background:white;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);overflow:hidden;margin-bottom:24px}
.mapel-row{display:flex;align-items:center;padding:12px 18px;border-bottom:1px solid #f0f0f0;gap:12px;flex-wrap:wrap}
.mapel-row:last-child{border-bottom:none}
.mapel-row:hover{background:#f8f9fa}
.mapel-nama-col{min-width:160px;font-size:14px;font-weight:500;color:#2c3e50;flex:1}
.mapel-nama-col small{display:block;color:#aaa;font-size:11px}
.progress-bar{flex:2;background:#f0f0f0;border-radius:10px;height:6px;min-width:80px}
.progress-fill{height:6px;border-radius:10px}
.pct-label{min-width:42px;font-size:13px;font-weight:bold;text-align:right}
</style>
</head>
<body class="staff-bg">

<div class="navbar">
    <a href="murid.php" class="navbar-brand"><i class="fas fa-school"></i><span>Sistem Sekolah</span></a>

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
        <a href="ganti_sandi_murid.php"><i class="fas fa-key"></i> Ganti Sandi</a>
        <a href="logout.php" class="navbar-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="container">

    <div class="welcome-card">
        <h3>Halo, <?= htmlspecialchars($siswa['nama_siswa']) ?> 👋</h3>
        <p>Kelas <?= htmlspecialchars($siswa['nama_kelas']) ?> — <?= date('l, d F Y') ?></p>
    </div>

    <!-- Summary Absensi Harian Bulan Ini -->
    <div class="section-title"><i class="fas fa-chart-bar"></i> Kehadiran Harian — <?= namaBulan($bulan) ?> <?= $tahun ?></div>
    <div class="summary-grid">
        <div class="summary-card"><i class="fas fa-check-circle" style="color:#2ecc71;"></i><div class="angka" style="color:#2ecc71;"><?= $rekap['hadir'] ?></div><p>Hadir</p></div>
        <div class="summary-card"><i class="fas fa-file-alt" style="color:#e67e22;"></i><div class="angka" style="color:#e67e22;"><?= $rekap['izin'] ?></div><p>Izin</p></div>
        <div class="summary-card"><i class="fas fa-briefcase-medical" style="color:#3498db;"></i><div class="angka" style="color:#3498db;"><?= $rekap['sakit'] ?></div><p>Sakit</p></div>
        <div class="summary-card"><i class="fas fa-times-circle" style="color:#e74c3c;"></i><div class="angka" style="color:#e74c3c;"><?= $rekap['alfa'] ?></div><p>Alfa</p></div>
        <?php $pw = $persenHadir >= 80 ? '#27ae60' : ($persenHadir >= 60 ? '#f39c12' : '#e74c3c'); ?>
        <div class="summary-card"><i class="fas fa-percentage" style="color:<?= $pw ?>;"></i><div class="angka" style="color:<?= $pw ?>;font-size:22px;"><?= $persenHadir ?>%</div><p>Kehadiran</p></div>
    </div>

    <!-- Jadwal Hari Ini -->
    <div class="jadwal-hari-ini<?= $libur_hari_ini ? ' libur' : '' ?>">
        <div class="section-title">
            <i class="fas fa-bolt"></i> Jadwal Hari Ini — <?= $hari_ini ?>
            <?php if ($libur_hari_ini): ?>
            <span style="margin-left:auto;font-size:12px;background:#f39c12;color:white;padding:2px 10px;border-radius:20px;">
                <i class="fas fa-star"></i> Libur
            </span>
            <?php endif; ?>
        </div>
        <?php if ($libur_hari_ini): ?>
        <p class="kosong"><i class="fas fa-star" style="color:#f39c12;"></i> <?= htmlspecialchars($libur_hari_ini['keterangan']) ?> — Tidak ada kegiatan belajar hari ini.</p>
        <?php elseif (empty($jadwal_hari_ini)): ?>
        <p class="kosong"><i class="fas fa-coffee"></i> Tidak ada jadwal pelajaran hari ini.</p>
        <?php else: ?>
            <?php foreach ($jadwal_hari_ini as $d): ?>
            <div class="jadwal-item">
                <div class="jadwal-item-info">
                    <i class="fas fa-book"></i>
                    <div>
                        <span><?= htmlspecialchars($d['mapel']) ?></span>
                        <small><i class="fas fa-chalkboard-teacher" style="margin-right:3px;"></i><?= htmlspecialchars($d['nama_guru']) ?></small>
                    </div>
                </div>
                <span class="badge-jam"><i class="fas fa-clock"></i> <?= substr($d['jam_mulai'],0,5) ?> - <?= substr($d['jam_selesai'],0,5) ?></span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Menu -->
    <div class="section-title"><i class="fas fa-th"></i> Menu</div>
    <div class="menu-siswa">
        <a href="jadwal_siswa.php"><i class="fas fa-calendar-alt" style="color:#3498db;"></i><span>Jadwal Pelajaran</span></a>
        <a href="absensi_harian.php"><i class="fas fa-calendar-check" style="color:#2ecc71;"></i><span>Absensi Harian</span></a>
        <a href="absensi_mapel.php"><i class="fas fa-book-open" style="color:#8e44ad;"></i><span>Absensi Mapel</span></a>
        <?php if ($is_sekretaris): ?>
<a href="absensi_kelas.php"><i class="fas fa-clipboard-list" style="color:#8e44ad;"></i><span>Absensi Kelas</span></a>
<?php endif; ?>
        <a href="ganti_sandi_murid.php"><i class="fas fa-key" style="color:#f39c12;"></i><span>Ganti Kata Sandi</span></a>

    </div>



</div>
</body>
</html>