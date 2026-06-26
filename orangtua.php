<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'orangtua'){
    header("location:login.php");
    exit;
}

$username_ortu = $_SESSION['username'];

// Ambil data orang tua + siswa yang terhubung
$stmt = $conn->prepare("
    SELECT o.*, s.nama_siswa, s.kelas_id, k.nama_kelas
    FROM orangtua o
    JOIN siswa s ON o.siswa_id = s.id_siswa
    JOIN kelas k ON s.kelas_id = k.id_kelas
    WHERE o.username_ortu = ?
    LIMIT 1
");
$stmt->bind_param("s", $username_ortu);
$stmt->execute();
$ortu = $stmt->get_result()->fetch_assoc();

if(!$ortu){
    echo "<p style='padding:40px;color:red;'>Akun tidak terhubung ke data siswa. Hubungi admin sekolah.</p>";
    exit;
}

$siswa_id  = $ortu['siswa_id'];
$nama_anak = $ortu['nama_siswa'];
$kelas_id  = $ortu['kelas_id'];
$nama_kelas = $ortu['nama_kelas'];

// Filter bulan
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$bulan_list = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret',
    '04'=>'April','05'=>'Mei','06'=>'Juni',
    '07'=>'Juli','08'=>'Agustus','09'=>'September',
    '10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$nama_bulan = $bulan_list[$filter_bulan];

// Rekap absensi harian dari absensi_kelas
$stmt_rekap = $conn->prepare("
    SELECT status, COUNT(*) as total
    FROM absensi_kelas
    WHERE siswa_id = ?
    AND MONTH(tanggal) = ?
    AND YEAR(tanggal) = ?
    GROUP BY status
");
$stmt_rekap->bind_param("sss", $siswa_id, $filter_bulan, $filter_tahun);
$stmt_rekap->execute();
$result_rekap = $stmt_rekap->get_result();

$rekap = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0];
while($r = $result_rekap->fetch_assoc()){
    $st = $r['status'] === 'alpha' ? 'alfa' : $r['status'];
    $rekap[$st] = ($rekap[$st] ?? 0) + $r['total'];
}
$total_pertemuan = array_sum($rekap);
$persen_hadir = $total_pertemuan > 0 ? round(($rekap['hadir'] / $total_pertemuan) * 100) : 0;

// Detail absensi harian dari absensi_kelas
$stmt_detail = $conn->prepare("
    SELECT DATE(tanggal) as tgl, status
    FROM absensi_kelas
    WHERE siswa_id = ?
    AND MONTH(tanggal) = ?
    AND YEAR(tanggal) = ?
    ORDER BY tanggal DESC
");
$stmt_detail->bind_param("sss", $siswa_id, $filter_bulan, $filter_tahun);
$stmt_detail->execute();
$detail_absensi = $stmt_detail->get_result();

// Jadwal pelajaran anak
$jadwal_list = mysqli_query($conn, "
    SELECT j.*, g.nama_guru
    FROM jadwal j
    JOIN guru g ON j.guru_id = g.id_guru
    WHERE j.kelas_id = '$kelas_id'
    ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai
");

$hari_urut = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$jadwal_per_hari = [];
while($j = mysqli_fetch_assoc($jadwal_list)){
    $jadwal_per_hari[$j['hari']][] = $j;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal Orang Tua</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .ortu-header {
        background: linear-gradient(135deg, #1a5276, #2e86c1);
        color: white;
        padding: 24px 30px;
        border-radius: 14px;
        margin-bottom: 28px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 4px 16px rgba(30,82,150,0.18);
    }
    .ortu-avatar {
        width: 64px; height: 64px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 28px;
        flex-shrink: 0;
    }
    .ortu-info h2 { margin: 0 0 4px 0; font-size: 20px; }
    .ortu-info p  { margin: 0; font-size: 14px; opacity: 0.85; }
    .ortu-badge {
        margin-left: auto;
        background: rgba(255,255,255,0.18);
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 13px;
        text-align: center;
    }

    /* Statistik */
    .stat-grid-ortu {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 28px;
    }
    @media(max-width:700px){ .stat-grid-ortu { grid-template-columns: repeat(2,1fr); } }

    .stat-card-ortu {
        background: white;
        border-radius: 12px;
        padding: 18px 16px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.07);
        text-align: center;
        border-top: 4px solid #ddd;
    }
    .stat-card-ortu.hadir { border-color: #27ae60; }
    .stat-card-ortu.izin  { border-color: #e67e22; }
    .stat-card-ortu.sakit { border-color: #2980b9; }
    .stat-card-ortu.alfa  { border-color: #e74c3c; }
    .stat-card-ortu .angka { font-size: 32px; font-weight: bold; }
    .stat-card-ortu .label { font-size: 13px; color: #777; margin-top: 4px; }
    .stat-card-ortu.hadir .angka { color: #27ae60; }
    .stat-card-ortu.izin  .angka { color: #e67e22; }
    .stat-card-ortu.sakit .angka { color: #2980b9; }
    .stat-card-ortu.alfa  .angka { color: #e74c3c; }

    /* Progress bar */
    .kehadiran-bar {
        background: white;
        border-radius: 12px;
        padding: 20px 24px;
        margin-bottom: 28px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.07);
    }
    .kehadiran-bar h4 { margin: 0 0 12px 0; color: #2c3e50; font-size: 15px; }
    .bar-track {
        background: #eee;
        border-radius: 10px;
        height: 16px;
        overflow: hidden;
        position: relative;
    }
    .bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #27ae60, #2ecc71);
        border-radius: 10px;
        transition: width 0.6s ease;
    }
    .bar-label { margin-top: 8px; font-size: 13px; color: #555; }

    /* Filter */
    .filter-ortu {
        display: flex; gap: 12px; align-items: center;
        margin-bottom: 20px; flex-wrap: wrap;
    }
    .filter-ortu select {
        padding: 8px 12px; border-radius: 8px; border: 1px solid #ddd; font-size: 14px;
    }
    .filter-ortu button {
        padding: 8px 16px; background: #2e86c1; color: white;
        border: none; border-radius: 8px; cursor: pointer; font-size: 14px;
    }

    /* Tabs */
    .tab-nav {
        display: flex; gap: 4px; margin-bottom: 20px;
        border-bottom: 2px solid #e0e0e0;
    }
    .tab-btn {
        padding: 10px 20px; background: none; border: none;
        font-size: 14px; font-weight: 600; color: #888;
        cursor: pointer; border-bottom: 3px solid transparent;
        margin-bottom: -2px; border-radius: 6px 6px 0 0;
        transition: all 0.2s;
    }
    .tab-btn.active { color: #2e86c1; border-bottom-color: #2e86c1; background: #eaf4ff; }
    .tab-btn:hover:not(.active) { background: #f5f5f5; color: #555; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }

    /* Tabel absensi */
    .tbl-absensi { width:100%; border-collapse:collapse; font-size:14px; }
    .tbl-absensi th { background:#2c3e50; color:white; padding:10px 12px; text-align:left; }
    .tbl-absensi td { padding:9px 12px; border-bottom:1px solid #eee; }
    .tbl-absensi tr:hover td { background:#f7f9fb; }
    .badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    .badge-hadir { background:#eafaf1; color:#27ae60; }
    .badge-izin  { background:#fef9e7; color:#e67e22; }
    .badge-sakit { background:#eaf4ff; color:#2980b9; }
    .badge-alfa, .badge-alpha { background:#fdecea; color:#e74c3c; }

    /* Jadwal */
    .hari-block { margin-bottom: 20px; }
    .hari-label {
        background: #2c3e50; color: white;
        padding: 7px 14px; border-radius: 8px 8px 0 0;
        font-weight: bold; font-size: 14px;
    }
    .jadwal-row {
        display: flex; align-items: center; gap: 14px;
        padding: 10px 14px; background: white;
        border-bottom: 1px solid #f0f0f0;
        font-size: 14px;
    }
    .jadwal-row:last-child { border-bottom: none; border-radius: 0 0 8px 8px; }
    .jadwal-row:hover { background: #f7f9fb; }
    .jam-badge {
        background: #eaf4ff; color: #2980b9;
        padding: 4px 10px; border-radius: 6px;
        font-size: 12px; font-weight: bold; white-space: nowrap;
    }
    .mapel-name { font-weight: 600; color: #2c3e50; flex: 1; }
    .guru-name  { font-size: 12px; color: #888; }

    .section-card {
        background: white;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.07);
        margin-bottom: 24px;
    }
    .section-title {
        font-size: 16px; font-weight: bold;
        color: #2c3e50; margin: 0 0 18px 0;
        display: flex; align-items: center; gap: 8px;
    }
    .empty-state {
        text-align: center; padding: 40px;
        color: #aaa; font-size: 14px;
    }
    .empty-state i { font-size: 36px; display: block; margin-bottom: 12px; }
</style>
</head>

<body class="staff-bg">

<!-- Navbar minimal untuk orang tua -->
<div class="navbar">
    <a href="orangtua.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Portal Orang Tua</span>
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
        <a href="logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">

    <!-- Header info anak -->
    <div class="ortu-header">
        <div class="ortu-avatar"><i class="fas fa-user-graduate"></i></div>
        <div class="ortu-info">
            <h2><?php echo htmlspecialchars($nama_anak); ?></h2>
            <p><i class="fas fa-door-open"></i> Kelas <?php echo htmlspecialchars($nama_kelas); ?> &nbsp;|&nbsp;
               <i class="fas fa-id-card"></i> NIS: <?php echo htmlspecialchars($siswa_id); ?></p>
        </div>
        <div class="ortu-badge">
            <i class="fas fa-user-tie" style="font-size:20px; display:block; margin-bottom:4px;"></i>
            <?php echo htmlspecialchars($ortu['nama_orangtua']); ?>
        </div>
    </div>

    <!-- Filter bulan -->
    <form method="GET" class="filter-ortu">
        <label><i class="fas fa-calendar"></i> Periode:</label>
        <select name="bulan">
            <?php foreach($bulan_list as $val => $label): ?>
            <option value="<?php echo $val; ?>" <?php if($val==$filter_bulan) echo 'selected'; ?>>
                <?php echo $label; ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="tahun">
            <?php for($y=date('Y'); $y>=date('Y')-2; $y--): ?>
            <option value="<?php echo $y; ?>" <?php if($y==$filter_tahun) echo 'selected'; ?>>
                <?php echo $y; ?>
            </option>
            <?php endfor; ?>
        </select>
        <button type="submit"><i class="fas fa-filter"></i> Tampilkan</button>
    </form>

    <!-- Statistik -->
    <div class="stat-grid-ortu">
        <div class="stat-card-ortu hadir">
            <div class="angka"><?php echo $rekap['hadir']; ?></div>
            <div class="label"><i class="fas fa-check-circle"></i> Hadir</div>
        </div>
        <div class="stat-card-ortu izin">
            <div class="angka"><?php echo $rekap['izin']; ?></div>
            <div class="label"><i class="fas fa-file-alt"></i> Izin</div>
        </div>
        <div class="stat-card-ortu sakit">
            <div class="angka"><?php echo $rekap['sakit']; ?></div>
            <div class="label"><i class="fas fa-thermometer-half"></i> Sakit</div>
        </div>
        <div class="stat-card-ortu alfa">
            <div class="angka"><?php echo $rekap['alfa']; ?></div>
            <div class="label"><i class="fas fa-times-circle"></i> Alfa</div>
        </div>
    </div>

    <!-- Progress kehadiran -->
    <div class="kehadiran-bar">
        <h4><i class="fas fa-chart-bar"></i> Tingkat Kehadiran — <?php echo "$nama_bulan $filter_tahun"; ?></h4>
        <div class="bar-track">
            <div class="bar-fill" style="width:<?php echo $persen_hadir; ?>%"></div>
        </div>
        <div class="bar-label">
            <strong style="color:<?php echo $persen_hadir >= 75 ? '#27ae60' : '#e74c3c'; ?>">
                <?php echo $persen_hadir; ?>%
            </strong>
            kehadiran dari <?php echo $total_pertemuan; ?> pertemuan tercatat
            <?php if($persen_hadir < 75): ?>
            &nbsp;<span style="color:#e74c3c; font-size:12px;"><i class="fas fa-exclamation-triangle"></i> Di bawah batas 75%</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab konten -->
    <div class="tab-nav">
        <button class="tab-btn active" onclick="switchTab('absensi', this)">
            <i class="fas fa-clipboard-list"></i> Detail Absensi
        </button>
        <button class="tab-btn" onclick="switchTab('jadwal', this)">
            <i class="fas fa-calendar-alt"></i> Jadwal Pelajaran
        </button>
    </div>

    <!-- Tab: Detail Absensi -->
    <div id="tab-absensi" class="tab-panel active">
        <div class="section-card">
            <h3 class="section-title"><i class="fas fa-clipboard-list"></i> Absensi Harian — <?php echo "$nama_bulan $filter_tahun"; ?></h3>
            <?php if($detail_absensi->num_rows > 0): ?>
            <table class="tbl-absensi">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = $detail_absensi->fetch_assoc()):
                    $status_hari = $row['status'] === 'alpha' ? 'alfa' : $row['status'];
                    $label_map = ['hadir'=>'Hadir','izin'=>'Izin','sakit'=>'Sakit','alfa'=>'Alfa'];
                    $label_hari = $label_map[$status_hari] ?? ucfirst($status_hari);
                    $ket = '';
                ?>
                <tr>
                    <td><?php echo date('D, d M Y', strtotime($row['tgl'])); ?></td>
                    <td><span class="badge badge-<?php echo $status_hari; ?>"><?php echo $label_hari; ?></span></td>

                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                Belum ada data absensi untuk <?php echo "$nama_bulan $filter_tahun"; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab: Jadwal -->
    <div id="tab-jadwal" class="tab-panel">
        <div class="section-card">
            <h3 class="section-title"><i class="fas fa-calendar-alt"></i> Jadwal Pelajaran Kelas <?php echo htmlspecialchars($nama_kelas); ?></h3>
            <?php foreach($hari_urut as $hari): ?>
            <?php if(!empty($jadwal_per_hari[$hari])): ?>
            <div class="hari-block">
                <div class="hari-label"><i class="fas fa-calendar-day"></i> <?php echo $hari; ?></div>
                <?php foreach($jadwal_per_hari[$hari] as $j): ?>
                <div class="jadwal-row">
                    <span class="jam-badge">
                        <?php echo substr($j['jam_mulai'],0,5); ?> – <?php echo substr($j['jam_selesai'],0,5); ?>
                    </span>
                    <span class="mapel-name"><?php echo htmlspecialchars($j['mata_pelajaran']); ?></span>
                    <span class="guru-name"><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($j['nama_guru']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<script>
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}
</script>

</body>
</html>