<?php
session_start();
include "config/koneksi.php";
include "config/absensi_helper.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa') {
    header("location:login.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];

// Info siswa
$stmt = $conn->prepare("
    SELECT siswa.*, kelas.nama_kelas, kelas.id_kelas
    FROM siswa JOIN kelas ON siswa.kelas_id = kelas.id_kelas
    WHERE id_siswa = ?
");
$stmt->bind_param("s", $id_siswa);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

$filter_bulan = (int)($_GET['bulan'] ?? date('m'));
$filter_tahun = (int)($_GET['tahun'] ?? date('Y'));

// Hari libur bulan ini
$hariLibur = getHariLiburBulan($conn, $filter_bulan, $filter_tahun);

// ── PERUBAHAN UTAMA: Baca dari absensi_kelas (bukan absensi mapel) ──
$stmt_abs = $conn->prepare("
    SELECT DATE_FORMAT(tanggal, '%Y-%m-%d') as tgl, status
    FROM absensi_kelas
    WHERE siswa_id = ?
    AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
    ORDER BY tanggal ASC
");
$stmt_abs->bind_param("sii", $id_siswa, $filter_bulan, $filter_tahun);
$stmt_abs->execute();
$res_abs = $stmt_abs->get_result();

// Status harian langsung dari absensi_kelas (1 baris per hari per siswa)
$status_harian = [];
while ($r = $res_abs->fetch_assoc()) {
    $tgl_key = trim($r['tgl']);
    $st = trim($r['status']);
    if ($st === 'alpha') $st = 'alfa';
    $status_harian[$tgl_key] = $st;  // langsung assign, bukan aggregate
}

// Rekap bulanan
$rekap = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0];
foreach ($status_harian as $sh) {
    if ($sh && isset($rekap[$sh])) $rekap[$sh]++;
}

$jumlahHari    = cal_days_in_month(CAL_GREGORIAN, $filter_bulan, $filter_tahun);
$hariEfektif   = hitungHariEfektif($filter_bulan, $filter_tahun, $hariLibur);
$persenHadir   = $hariEfektif > 0 ? round(($rekap['hadir'] / $hariEfektif) * 100, 1) : 0;

$firstDow    = (int) date('w', mktime(0,0,0,$filter_bulan,1,$filter_tahun));
$startOffset = ($firstDow + 6) % 7;

$bulan_list = [
    1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
    5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
    9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
];
?>
<!DOCTYPE html>
<html>
<head>
<title>Absensi Harian</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.filter-bar{background:white;padding:16px 20px;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);margin-bottom:24px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.filter-bar label{font-size:14px;font-weight:bold;color:#555}
.filter-bar select{padding:8px 12px;border-radius:6px;border:1px solid #ddd;font-size:14px}
.filter-bar button{padding:8px 16px;background:#3498db;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px}

.summary-row{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:24px}
@media(max-width:700px){.summary-row{grid-template-columns:repeat(3,1fr)}}
@media(max-width:420px){.summary-row{grid-template-columns:repeat(2,1fr)}}
.sum-card{background:white;border-radius:12px;padding:16px;box-shadow:0 3px 10px rgba(0,0,0,.08);text-align:center}
.sum-card .angka{font-size:26px;font-weight:bold;margin:6px 0 2px}
.sum-card .lbl{font-size:12px;color:#888}
.sum-card i{font-size:20px}

.kalender-wrap{background:white;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);overflow:hidden;margin-bottom:28px}
.kalender-header{background:linear-gradient(90deg,#2c3e50,#34495e);color:white;padding:16px 20px;font-size:16px;font-weight:bold;display:flex;align-items:center;gap:8px}
.kal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:0}
.kal-day-name{text-align:center;padding:10px 4px;font-size:12px;font-weight:bold;color:#888;background:#f8f9fa;border-bottom:1px solid #eee}
.kal-cell{min-height:70px;padding:6px;border:1px solid #f0f0f0;position:relative;font-size:12px;transition:.15s}
.kal-cell:hover{background:#f8f9fa}
.kal-cell.kosong{background:#fafafa}
.kal-cell.weekend{background:#f9f9f9}
.kal-cell .tgl{font-weight:bold;font-size:13px;color:#2c3e50;margin-bottom:4px;display:block}
.kal-cell.hari-ini .tgl{background:#3498db;color:white;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:12px}
.kal-cell .status-dot{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:bold;margin-top:2px}
.kal-cell.libur{background:#fffbea}
.kal-cell .libur-label{font-size:10px;color:#e67e22;line-height:1.2;margin-top:2px}

.st-hadir{background:#eafaf1;color:#27ae60}
.st-izin{background:#fef9e7;color:#e67e22}
.st-sakit{background:#eaf4ff;color:#2980b9}
.st-alfa{background:#fdecea;color:#e74c3c}
.st-libur{background:#fef9e7;color:#f39c12}

.section-title{font-size:16px;font-weight:bold;color:#2c3e50;margin-bottom:12px;display:flex;align-items:center;gap:8px}
.daftar-harian{background:white;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);overflow:hidden}
.daftar-row{display:flex;align-items:center;padding:11px 18px;border-bottom:1px solid #f0f0f0;font-size:14px;gap:10px}
.daftar-row:last-child{border-bottom:none}
.daftar-row:hover{background:#f8f9fa}
.daftar-tgl{min-width:150px;font-weight:500;color:#2c3e50}
.daftar-hari{min-width:60px;font-size:12px;color:#888}

.badge-hadir{background:#eafaf1;color:#27ae60;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-izin{background:#fef9e7;color:#e67e22;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-sakit{background:#eaf4ff;color:#2980b9;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-alfa{background:#fdecea;color:#e74c3c;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-libur{background:#fef9e7;color:#f39c12;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}

.persen-besar{font-size:28px;font-weight:bold}

/* Info sumber absensi */
.info-sumber{background:#eaf4ff;border:1px solid #aed6f1;border-radius:10px;padding:10px 16px;margin-bottom:18px;font-size:13px;color:#2980b9;display:flex;align-items:center;gap:8px;}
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
        <a href="murid.php"><i class="fas fa-arrow-left"></i> Kembali</a>
        <a href="logout.php" class="navbar-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="container">
    <div class="top-bar">
        <div>
            <h2><i class="fas fa-calendar-check"></i> Absensi Harian</h2>
            <p style="color:#888;margin:0;font-size:14px;"><?= htmlspecialchars($siswa['nama_siswa']) ?> — Kelas <?= htmlspecialchars($siswa['nama_kelas']) ?></p>
        </div>
    </div>

    <div class="info-sumber">
        <i class="fas fa-info-circle"></i>
        Absensi harian diisi oleh <strong>Sekretaris Kelas</strong>.
    </div>

    <!-- Filter -->
    <form method="GET" class="filter-bar">
        <label>Bulan:</label>
        <select name="bulan">
            <?php foreach ($bulan_list as $val => $label): ?>
            <option value="<?= $val ?>" <?= $val == $filter_bulan ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <label>Tahun:</label>
        <select name="tahun">
            <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
            <option value="<?= $y ?>" <?= $y == $filter_tahun ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit"><i class="fas fa-filter"></i> Tampilkan</button>
    </form>

    <!-- Summary Cards -->
    <div class="summary-row">
        <div class="sum-card">
            <i class="fas fa-check-circle" style="color:#2ecc71;"></i>
            <div class="angka" style="color:#2ecc71;"><?= $rekap['hadir'] ?></div>
            <div class="lbl">Hadir</div>
        </div>
        <div class="sum-card">
            <i class="fas fa-file-alt" style="color:#e67e22;"></i>
            <div class="angka" style="color:#e67e22;"><?= $rekap['izin'] ?></div>
            <div class="lbl">Izin</div>
        </div>
        <div class="sum-card">
            <i class="fas fa-briefcase-medical" style="color:#3498db;"></i>
            <div class="angka" style="color:#3498db;"><?= $rekap['sakit'] ?></div>
            <div class="lbl">Sakit</div>
        </div>
        <div class="sum-card">
            <i class="fas fa-times-circle" style="color:#e74c3c;"></i>
            <div class="angka" style="color:#e74c3c;"><?= $rekap['alfa'] ?></div>
            <div class="lbl">Alfa</div>
        </div>
        <div class="sum-card">
            <?php $pw = $persenHadir >= 80 ? '#27ae60' : ($persenHadir >= 60 ? '#f39c12' : '#e74c3c'); ?>
            <i class="fas fa-percentage" style="color:<?= $pw ?>;"></i>
            <div class="angka persen-besar" style="color:<?= $pw ?>;"><?= $persenHadir ?>%</div>
            <div class="lbl">Kehadiran</div>
        </div>
    </div>

    <!-- Kalender -->
    <div class="kalender-wrap">
        <div class="kalender-header">
            <i class="fas fa-calendar-alt"></i>
            <?= $bulan_list[$filter_bulan] ?> <?= $filter_tahun ?>
            <span style="margin-left:auto;font-size:13px;opacity:.7;"><?= $hariEfektif ?> hari efektif</span>
        </div>
        <div class="kal-grid">
            <?php foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $dn): ?>
            <div class="kal-day-name"><?= $dn ?></div>
            <?php endforeach; ?>

            <?php
            for ($k = 0; $k < $startOffset; $k++) echo '<div class="kal-cell kosong"></div>';

            for ($d = 1; $d <= $jumlahHari; $d++):
                $tgl   = sprintf('%04d-%02d-%02d', $filter_tahun, $filter_bulan, $d);
                $dayow = (int) date('N', strtotime($tgl));
                $isWe  = $dayow >= 6;
                $isLib = isset($hariLibur[$tgl]);
                $isTdy = ($tgl == date('Y-m-d'));
                $sh    = $status_harian[$tgl] ?? null;

                $cls = '';
                if ($isWe)  $cls .= ' weekend';
                if ($isLib) $cls .= ' libur';
                if ($isTdy) $cls .= ' hari-ini';
            ?>
            <div class="kal-cell<?= $cls ?>">
                <span class="tgl"><?= $d ?></span>
                <?php if ($isLib): ?>
                    <div class="status-dot st-libur"><i class="fas fa-star" style="font-size:9px;"></i></div>
                    <div class="libur-label"><?= htmlspecialchars(mb_strimwidth($hariLibur[$tgl]['keterangan'],0,20,'…')) ?></div>
                <?php elseif ($sh): ?>
                    <div class="status-dot st-<?= $sh ?>"><?= strtoupper(substr($sh,0,1)) ?></div>
                <?php endif; ?>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Daftar Harian -->
    <div class="section-title"><i class="fas fa-list"></i> Riwayat Harian — <?= $bulan_list[$filter_bulan] ?> <?= $filter_tahun ?></div>
    <div class="daftar-harian">
        <?php
        $ada = false;
        for ($d = 1; $d <= $jumlahHari; $d++):
            $tgl   = sprintf('%04d-%02d-%02d', $filter_tahun, $filter_bulan, $d);
            $dayow = (int) date('N', strtotime($tgl));
            if ($dayow >= 6) continue;
            $isLib = isset($hariLibur[$tgl]);
            $sh    = $status_harian[$tgl] ?? null;
            if (!$isLib && !$sh) continue;
            $ada = true;
        ?>
        <div class="daftar-row">
            <span class="daftar-tgl"><i class="fas fa-calendar" style="color:#3498db;margin-right:6px;"></i><?= date('d F Y', strtotime($tgl)) ?></span>
            <span class="daftar-hari"><?= namaHari($tgl) ?></span>
            <?php if ($isLib): ?>
                <span class="badge-libur"><i class="fas fa-star" style="font-size:10px;margin-right:3px;"></i><?= htmlspecialchars($hariLibur[$tgl]['keterangan']) ?></span>
            <?php else: ?>
                <span class="badge-<?= $sh ?>"><?= ucfirst($sh) ?></span>
            <?php endif; ?>
        </div>
        <?php endfor; ?>
        <?php if (!$ada): ?>
        <div style="text-align:center;padding:40px;color:#aaa;">
            <i class="fas fa-calendar-times" style="font-size:36px;display:block;margin-bottom:10px;"></i>
            Belum ada data absensi harian untuk <?= $bulan_list[$filter_bulan] ?> <?= $filter_tahun ?>.
            <?php
            // Cek apakah kelas ini punya sekretaris
            $cek_sek_kelas = $conn->prepare("SELECT sekretaris_id FROM kelas WHERE id_kelas = ?");
            $cek_sek_kelas->bind_param("i", $siswa['id_kelas']);
            $cek_sek_kelas->execute();
            $sek = $cek_sek_kelas->get_result()->fetch_assoc();
            if (!$sek['sekretaris_id']): ?>
            <p style="color:#e67e22;font-size:13px;margin-top:10px;">
                <i class="fas fa-exclamation-triangle"></i> Kelas ini belum memiliki sekretaris. Hubungi staff untuk menunjuk sekretaris.
            </p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>