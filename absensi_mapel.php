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

$filter_bulan  = (int)($_GET['bulan']  ?? date('m'));
$filter_tahun  = (int)($_GET['tahun']  ?? date('Y'));
$filter_jadwal = $_GET['jadwal'] ?? '';

// Hari libur bulan ini
$hariLibur = getHariLiburBulan($conn, $filter_bulan, $filter_tahun);

// Semua jadwal kelas siswa
$stmt_jadwal = $conn->prepare("
    SELECT jadwal.id_jadwal, jadwal.mata_pelajaran AS mapel, jadwal.hari,
           jadwal.jam_mulai, jadwal.jam_selesai, guru.nama_guru
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id = ?
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jadwal.jam_mulai
");
$stmt_jadwal->bind_param("s", $siswa['id_kelas']);
$stmt_jadwal->execute();
$semua_jadwal = $stmt_jadwal->get_result()->fetch_all(MYSQLI_ASSOC);

// Default: pilih jadwal pertama jika belum dipilih
if ($filter_jadwal === '' && !empty($semua_jadwal)) {
    $filter_jadwal = $semua_jadwal[0]['id_jadwal'];
}

// Data absensi mapel yang dipilih bulan ini
$abs_data = [];
$detail_jadwal = null;

if ($filter_jadwal !== '') {
    // Info jadwal yang dipilih
    foreach ($semua_jadwal as $jd) {
        if ($jd['id_jadwal'] == $filter_jadwal) { $detail_jadwal = $jd; break; }
    }

    $stmt_abs = $conn->prepare("
        SELECT tanggal, status FROM absensi
        WHERE siswa_id = ? AND jadwal_id = ?
        AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        ORDER BY tanggal ASC
    ");
    $stmt_abs->bind_param("ssii", $id_siswa, $filter_jadwal, $filter_bulan, $filter_tahun);
    $stmt_abs->execute();
    $res = $stmt_abs->get_result();
    while ($r = $res->fetch_assoc()) {
        $abs_data[$r['tanggal']] = $r['status'];
    }
}

// Rekap per mapel (semua jadwal, bulan ini)
$rekap_mapel = [];
if (!empty($semua_jadwal)) {
    $ids = array_column($semua_jadwal, 'id_jadwal');
    $placeholder = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('s', count($ids));
    $params = array_merge([$id_siswa], $ids, [$filter_bulan, $filter_tahun]);
    $param_types = 's' . $types . 'ii';

    $stmt_rekap = $conn->prepare("
        SELECT jadwal_id, status, COUNT(*) as total
        FROM absensi
        WHERE siswa_id = ? AND jadwal_id IN ($placeholder)
        AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        GROUP BY jadwal_id, status
    ");
    $stmt_rekap->bind_param($param_types, ...$params);
    $stmt_rekap->execute();
    $res_rekap = $stmt_rekap->get_result();
    while ($r = $res_rekap->fetch_assoc()) {
        $rekap_mapel[$r['jadwal_id']][$r['status']] = $r['total'];
    }
}

// Hitung total pertemuan per jadwal bulan ini
$total_pertemuan_per_jadwal = [];
if (!empty($semua_jadwal)) {
    $ids = array_column($semua_jadwal, 'id_jadwal');
    $placeholder = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('s', count($ids));
    $params2 = array_merge($ids, [$filter_bulan, $filter_tahun]);
    $stmt_tp = $conn->prepare("
        SELECT jadwal_id, COUNT(DISTINCT tanggal) as total
        FROM absensi
        WHERE jadwal_id IN ($placeholder) AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        GROUP BY jadwal_id
    ");
    $stmt_tp->bind_param($types . 'ii', ...$params2);
    $stmt_tp->execute();
    $res_tp = $stmt_tp->get_result();
    while ($r = $res_tp->fetch_assoc()) {
        $total_pertemuan_per_jadwal[$r['jadwal_id']] = $r['total'];
    }
}

$bulan_list = [
    '1'=>'Januari','2'=>'Februari','3'=>'Maret','4'=>'April',
    '5'=>'Mei','6'=>'Juni','7'=>'Juli','8'=>'Agustus',
    '9'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];
?>
<!DOCTYPE html>
<html>
<head>
<title>Absensi Mata Pelajaran</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.filter-bar{background:white;padding:16px 20px;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);margin-bottom:24px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.filter-bar label{font-size:14px;font-weight:bold;color:#555}
.filter-bar select,.filter-bar input{padding:8px 12px;border-radius:6px;border:1px solid #ddd;font-size:14px}
.filter-bar button{padding:8px 16px;background:#3498db;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px}
.filter-bar button:hover{background:#2980b9}

.kartu-mapel-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;margin-bottom:28px}
.kartu-mapel{background:white;border-radius:12px;padding:18px;box-shadow:0 3px 10px rgba(0,0,0,.08);cursor:pointer;transition:.2s;border:2px solid transparent;text-decoration:none;display:block}
.kartu-mapel:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(0,0,0,.12)}
.kartu-mapel.aktif{border-color:#3498db}
.kartu-mapel .mapel-nama{font-size:15px;font-weight:bold;color:#2c3e50;margin-bottom:4px}
.kartu-mapel .mapel-guru{font-size:12px;color:#888;margin-bottom:12px}
.kartu-mapel .persen-bar{background:#f0f0f0;border-radius:10px;height:6px;margin-bottom:6px}
.kartu-mapel .persen-fill{height:6px;border-radius:10px;background:#2ecc71;transition:width .4s}
.kartu-mapel .persen-fill.kuning{background:#f39c12}
.kartu-mapel .persen-fill.merah{background:#e74c3c}
.kartu-mapel .persen-angka{font-size:13px;font-weight:bold}
.kartu-mapel .stat-mini{display:flex;gap:6px;margin-top:8px;flex-wrap:wrap}
.kartu-mapel .stat-mini span{font-size:11px;padding:2px 6px;border-radius:10px}

.detail-panel{background:white;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);overflow:hidden;margin-bottom:24px}
.detail-header{background:linear-gradient(90deg,#2c3e50,#34495e);color:white;padding:16px 20px}
.detail-header h3{margin:0;font-size:16px}
.detail-header p{margin:4px 0 0;opacity:.7;font-size:13px}

.riwayat-list-detail{max-height:420px;overflow-y:auto}
.riwayat-row{display:flex;align-items:center;justify-content:space-between;padding:12px 20px;border-bottom:1px solid #f0f0f0;font-size:14px;gap:8px}
.riwayat-row:last-child{border-bottom:none}
.riwayat-row:hover{background:#f8f9fa}
.tgl-col{min-width:140px;font-weight:500;color:#2c3e50}
.hari-col{color:#888;font-size:12px;min-width:60px}
.status-col{min-width:80px;text-align:right}

.badge-hadir{background:#eafaf1;color:#27ae60;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-izin{background:#fef9e7;color:#e67e22;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-sakit{background:#eaf4ff;color:#2980b9;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-alfa{background:#fdecea;color:#e74c3c;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold}

.kosong-panel{text-align:center;padding:40px;color:#aaa}
.kosong-panel i{font-size:36px;margin-bottom:10px;display:block}

.section-title{font-size:16px;font-weight:bold;color:#2c3e50;margin-bottom:14px;display:flex;align-items:center;gap:8px}

.rekap-summary{display:flex;gap:10px;flex-wrap:wrap;padding:16px 20px;border-top:1px solid #f0f0f0}
.rekap-summary .item{display:flex;flex-direction:column;align-items:center;min-width:60px}
.rekap-summary .item .angka{font-size:20px;font-weight:bold}
.rekap-summary .item .label{font-size:11px;color:#888}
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
            <h2><i class="fas fa-book-open"></i> Absensi Mata Pelajaran</h2>
            <p style="color:#888;margin:0;font-size:14px;"><?= htmlspecialchars($siswa['nama_siswa']) ?> — Kelas <?= htmlspecialchars($siswa['nama_kelas']) ?></p>
        </div>
    </div>

    <!-- Filter Bulan/Tahun -->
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
        <?php if ($filter_jadwal): ?>
        <input type="hidden" name="jadwal" value="<?= htmlspecialchars($filter_jadwal) ?>">
        <?php endif; ?>
        <button type="submit"><i class="fas fa-filter"></i> Filter</button>
    </form>

    <!-- Kartu Mata Pelajaran -->
    <div class="section-title"><i class="fas fa-th-large"></i> Semua Mata Pelajaran — <?= $bulan_list[$filter_bulan] ?> <?= $filter_tahun ?></div>
    <div class="kartu-mapel-grid">
    <?php foreach ($semua_jadwal as $jd):
        $jid   = $jd['id_jadwal'];
        $rk    = $rekap_mapel[$jid] ?? [];
        $hadir = $rk['hadir'] ?? 0;
        $total = $total_pertemuan_per_jadwal[$jid] ?? 0;
        $pct   = $total > 0 ? round(($hadir / $total) * 100) : 0;
        $fill  = $pct >= 80 ? '' : ($pct >= 60 ? 'kuning' : 'merah');
        $warna_pct = $pct >= 80 ? '#27ae60' : ($pct >= 60 ? '#f39c12' : '#e74c3c');
        $is_aktif  = ($jid == $filter_jadwal);
    ?>
    <a href="?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>&jadwal=<?= $jid ?>"
       class="kartu-mapel <?= $is_aktif ? 'aktif' : '' ?>">
        <div class="mapel-nama"><i class="fas fa-book" style="color:#8e44ad;margin-right:6px;font-size:12px;"></i><?= htmlspecialchars($jd['mapel']) ?></div>
        <div class="mapel-guru"><i class="fas fa-chalkboard-teacher" style="margin-right:4px;"></i><?= htmlspecialchars($jd['nama_guru']) ?></div>
        <div class="persen-bar"><div class="persen-fill <?= $fill ?>" style="width:<?= $pct ?>%"></div></div>
        <div class="persen-angka" style="color:<?= $warna_pct ?>;"><?= $pct ?>% Kehadiran</div>
        <div class="stat-mini">
            <span class="badge-hadir"><?= $hadir ?>H</span>
            <span class="badge-izin"><?= $rk['izin'] ?? 0 ?>I</span>
            <span class="badge-sakit"><?= $rk['sakit'] ?? 0 ?>S</span>
            <span class="badge-alfa"><?= $rk['alfa'] ?? 0 ?>A</span>
        </div>
    </a>
    <?php endforeach; ?>
    </div>

    <!-- Detail Mapel yang Dipilih -->
    <?php if ($detail_jadwal): ?>
    <div class="section-title">
        <i class="fas fa-list-alt"></i>
        Detail: <?= htmlspecialchars($detail_jadwal['mapel']) ?> — <?= $bulan_list[$filter_bulan] ?> <?= $filter_tahun ?>
    </div>
    <div class="detail-panel">
        <div class="detail-header">
            <h3><i class="fas fa-book"></i> <?= htmlspecialchars($detail_jadwal['mapel']) ?></h3>
            <p><i class="fas fa-chalkboard-teacher"></i> <?= htmlspecialchars($detail_jadwal['nama_guru']) ?>
               &nbsp;·&nbsp;
               <i class="fas fa-calendar"></i> <?= htmlspecialchars($detail_jadwal['hari']) ?>
               &nbsp;·&nbsp;
               <i class="fas fa-clock"></i> <?= substr($detail_jadwal['jam_mulai'],0,5) ?> - <?= substr($detail_jadwal['jam_selesai'],0,5) ?>
            </p>
        </div>

        <?php if (empty($abs_data)): ?>
        <div class="kosong-panel">
            <i class="fas fa-calendar-times"></i>
            Belum ada data absensi untuk mata pelajaran ini di bulan <?= $bulan_list[$filter_bulan] ?>.
        </div>
        <?php else: ?>
        <div class="riwayat-list-detail">
            <?php
            $st_count = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0];
            foreach ($abs_data as $tgl => $status):
                if (isset($st_count[$status])) $st_count[$status]++;
                $badge = 'badge-' . $status;
            ?>
            <div class="riwayat-row">
                <span class="tgl-col"><i class="fas fa-calendar-check" style="color:#3498db;margin-right:6px;"></i><?= date('d F Y', strtotime($tgl)) ?></span>
                <span class="hari-col"><?= namaHari($tgl) ?></span>
                <?php if (isset($hariLibur[$tgl])): ?>
                <span style="font-size:12px;color:#f39c12;"><i class="fas fa-star"></i> <?= htmlspecialchars($hariLibur[$tgl]['keterangan']) ?></span>
                <?php endif; ?>
                <span class="status-col"><span class="<?= $badge ?>"><?= ucfirst($status) ?></span></span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="rekap-summary">
            <div class="item"><span class="angka" style="color:#27ae60;"><?= $st_count['hadir'] ?></span><span class="label">Hadir</span></div>
            <div class="item"><span class="angka" style="color:#e67e22;"><?= $st_count['izin'] ?></span><span class="label">Izin</span></div>
            <div class="item"><span class="angka" style="color:#2980b9;"><?= $st_count['sakit'] ?></span><span class="label">Sakit</span></div>
            <div class="item"><span class="angka" style="color:#e74c3c;"><?= $st_count['alfa'] ?></span><span class="label">Alfa</span></div>
            <?php
            $t_total  = array_sum($st_count);
            $t_pct    = $t_total > 0 ? round(($st_count['hadir'] / $t_total) * 100) : 0;
            $t_warna  = $t_pct >= 80 ? '#27ae60' : ($t_pct >= 60 ? '#f39c12' : '#e74c3c');
            ?>
            <div class="item" style="margin-left:auto;">
                <span class="angka" style="color:<?= $t_warna ?>;"><?= $t_pct ?>%</span>
                <span class="label">Kehadiran</span>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</body>
</html>