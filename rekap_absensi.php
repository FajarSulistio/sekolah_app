<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'guru'){
    header("location:login.php");
    exit;
}

$id_guru      = $_SESSION['username'];
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Ambil semua kelas yang diajar guru ini
$stmt_kelas = $conn->prepare("
    SELECT DISTINCT kelas.id_kelas, kelas.nama_kelas
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE jadwal.guru_id = ?
    ORDER BY kelas.nama_kelas
");
$stmt_kelas->bind_param("s", $id_guru);
$stmt_kelas->execute();
$kelas_rows = $stmt_kelas->get_result()->fetch_all(MYSQLI_ASSOC);

// Satu query untuk semua rekap absensi
$stmt = $conn->prepare("
    SELECT
        absensi.siswa_id,
        absensi.status,
        COUNT(*) as total
    FROM absensi
    JOIN jadwal ON absensi.jadwal_id = jadwal.id_jadwal
    WHERE jadwal.guru_id = ?
    AND MONTH(absensi.tanggal) = ?
    AND YEAR(absensi.tanggal)  = ?
    GROUP BY absensi.siswa_id, absensi.status
");
$stmt->bind_param("sss", $id_guru, $filter_bulan, $filter_tahun);
$stmt->execute();
$result = $stmt->get_result();

// Susun ke array [ siswa_id => [ status => total ] ]
$rekap_all = [];
while($r = $result->fetch_assoc()){
    $rekap_all[$r['siswa_id']][$r['status']] = $r['total'];
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Rekap Absensi</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .filter-bar {
        background: white;
        padding: 16px 20px;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        margin-bottom: 24px;
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
    }
    .filter-bar label { font-size: 14px; font-weight: bold; color: #555; }
    .filter-bar select { padding: 8px 12px; border-radius: 6px; border: 1px solid #ddd; font-size: 14px; }
    .filter-bar button { padding: 8px 16px; background: #3498db; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; }
    .filter-bar button:hover { background: #2980b9; }

    .rekap-section { margin-bottom: 40px; }

    .section-title {
        font-size: 16px;
        font-weight: bold;
        color: #2c3e50;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .badge-hadir { background:#eafaf1; color:#27ae60; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    .badge-izin  { background:#fef9e7; color:#e67e22; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    .badge-sakit { background:#eaf4ff; color:#2980b9; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    /* FIX: konsisten pakai 'alfa' sesuai database */
    .badge-alfa  { background:#fdecea; color:#e74c3c; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    .export-buttons { display:flex; gap:10px; margin-bottom:24px; flex-wrap:wrap; }
    .btn-export { display:inline-flex; align-items:center; gap:7px; padding:9px 18px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; transition:all 0.2s; box-shadow:0 2px 6px rgba(0,0,0,0.12); }
    .btn-excel { background:#1e7e34; color:white; }
    .btn-excel:hover { background:#145a27; color:white; }
    .btn-pdf   { background:#c0392b; color:white; }
    .btn-pdf:hover { background:#96281b; color:white; }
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
        <a href="guru.php"><i class="fas fa-arrow-left"></i> Kembali</a>
        <a href="logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="container">

    <div class="top-bar">
        <h2><i class="fas fa-chart-bar"></i> Rekap Absensi</h2>
    </div>

    <!-- Filter Bulan -->
    <form method="GET" class="filter-bar">
        <label>Bulan:</label>
        <select name="bulan">
            <?php
            $bulan_list = [
                '01'=>'Januari','02'=>'Februari','03'=>'Maret',
                '04'=>'April','05'=>'Mei','06'=>'Juni',
                '07'=>'Juli','08'=>'Agustus','09'=>'September',
                '10'=>'Oktober','11'=>'November','12'=>'Desember'
            ];
            foreach($bulan_list as $val => $label):
            ?>
            <option value="<?php echo $val; ?>" <?php if($val == $filter_bulan) echo 'selected'; ?>>
                <?php echo $label; ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label>Tahun:</label>
        <select name="tahun">
            <?php for($y = date('Y'); $y >= date('Y')-2; $y--): ?>
            <option value="<?php echo $y; ?>" <?php if($y == $filter_tahun) echo 'selected'; ?>>
                <?php echo $y; ?>
            </option>
            <?php endfor; ?>
        </select>

        <button type="submit"><i class="fas fa-filter"></i> Filter</button>
    </form>

    <!-- Tombol Export -->
    <div class="export-buttons">
        <a href="export_excel.php?bulan=<?php echo $filter_bulan; ?>&tahun=<?php echo $filter_tahun; ?>" class="btn-export btn-excel">
            <i class="fas fa-file-excel"></i> Export Excel
        </a>
        <a href="export_pdf_html.php?bulan=<?php echo $filter_bulan; ?>&tahun=<?php echo $filter_tahun; ?>" class="btn-export btn-pdf" target="_blank">
            <i class="fas fa-file-pdf"></i> Export PDF
        </a>
    </div>

<?php
// Ambil semua siswa untuk kelas-kelas yang diajar guru ini sekaligus
$kelas_ids = array_column($kelas_rows, 'id_kelas');
$siswa_per_kelas = [];
if (!empty($kelas_ids)) {
    $placeholders = implode(',', array_fill(0, count($kelas_ids), '?'));
    $types = str_repeat('s', count($kelas_ids));
    $stmt_siswa = $conn->prepare("
        SELECT id_siswa, nama_siswa, kelas_id FROM siswa
        WHERE kelas_id IN ($placeholders)
        ORDER BY kelas_id, nama_siswa
    ");
    $stmt_siswa->bind_param($types, ...$kelas_ids);
    $stmt_siswa->execute();
    $res_siswa = $stmt_siswa->get_result();
    while ($row = $res_siswa->fetch_assoc()) {
        $siswa_per_kelas[$row['kelas_id']][] = $row;
    }
}
?>

    <!-- Rekap per Kelas -->
    <?php foreach($kelas_rows as $kelas): ?>
    <div class="rekap-section">
        <div class="section-title">
            <i class="fas fa-users"></i> Kelas <?php echo htmlspecialchars($kelas['nama_kelas']); ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nama Siswa</th>
                    <th>Hadir</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Alfa</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($siswa_per_kelas[$kelas['id_kelas']] ?? [] as $s):
                $stat = array_merge(
                    ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0],
                    $rekap_all[$s['id_siswa']] ?? []
                );
                $total = array_sum($stat);
            ?>
            <tr>
                <td><?php echo htmlspecialchars($s['nama_siswa']); ?></td>
                <td><span class="badge-hadir"><?php echo $stat['hadir']; ?></span></td>
                <td><span class="badge-izin"><?php echo $stat['izin']; ?></span></td>
                <td><span class="badge-sakit"><?php echo $stat['sakit']; ?></span></td>
                <td><span class="badge-alfa"><?php echo $stat['alfa']; ?></span></td>
                <td><span class="badge-id"><?php echo $total; ?>x</span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>

</div>

</body>
</html>