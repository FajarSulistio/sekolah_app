<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa'){
    header("location:login.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];

// Ambil info siswa
$stmt = $conn->prepare("
    SELECT siswa.*, kelas.nama_kelas, kelas.id_kelas
    FROM siswa
    JOIN kelas ON siswa.kelas_id = kelas.id_kelas
    WHERE id_siswa = ?
");
$stmt->bind_param("s", $id_siswa);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

function getSemester($tanggal){
    $bulan = (int) date('m', strtotime($tanggal));
    return ($bulan >= 7) ? 'ganjil' : 'genap';
}

$max_pertemuan = 1; // akan dihitung ulang setelah data absensi terkumpul

// Ambil semua jadwal kelas siswa ini
$jadwal_stmt = $conn->prepare("
    SELECT jadwal.*, guru.nama_guru, guru.mapel
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id = ?
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jadwal.jam_mulai ASC
");
$jadwal_stmt->bind_param("s", $siswa['id_kelas']);
$jadwal_stmt->execute();
$jadwal_result = $jadwal_stmt->get_result();

$jadwal_info = [];
while($j = $jadwal_result->fetch_assoc()){
    $jadwal_info[$j['id_jadwal']] = $j;
}

// Satu query untuk semua absensi siswa ini — gantikan N+1
$abs_stmt = $conn->prepare("
    SELECT jadwal_id, tanggal, status
    FROM absensi
    WHERE siswa_id = ?
    ORDER BY tanggal ASC
");
$abs_stmt->bind_param("s", $id_siswa);
$abs_stmt->execute();
$abs_result = $abs_stmt->get_result();

// Susun ke array [ jadwal_id => [ semester => [ status, ... ] ] ]
$absensi_data = [];
while($a = $abs_result->fetch_assoc()){
    $jid = $a['jadwal_id'];
    $sem = getSemester($a['tanggal']);
    if(!isset($absensi_data[$jid])){
        $absensi_data[$jid] = ['ganjil' => [], 'genap' => []];
    }
    $absensi_data[$jid][$sem][] = $a['status'];
}

// Hitung max_pertemuan dinamis: kolom tabel menyesuaikan data aktual
foreach ($absensi_data as $jid => $semesters) {
    foreach ($semesters as $list) {
        $max_pertemuan = max($max_pertemuan, count($list));
    }
}
// Minimal 5 kolom supaya tabel tidak terlalu sempit saat data masih sedikit
$max_pertemuan = max($max_pertemuan, 5);
?>

<!DOCTYPE html>
<html>
<head>
<title>Absensi Saya</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .semester-title {
        font-size: 17px;
        font-weight: bold;
        color: white;
        padding: 12px 20px;
        border-radius: 10px 10px 0 0;
        margin-top: 30px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .semester-ganjil { background: linear-gradient(90deg, #2c3e50, #34495e); }
    .semester-genap  { background: linear-gradient(90deg, #1a5276, #2980b9); }

    .tabel-absensi-wrapper {
        overflow-x: auto;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        margin-bottom: 10px;
    }

    .tabel-absensi {
        width: 100%;
        border-collapse: collapse;
        background: white;
        font-size: 13px;
        min-width: 900px;
    }

    .tabel-absensi thead tr { background: #f4f6f9; }

    .tabel-absensi th {
        padding: 10px 12px;
        text-align: center;
        color: #555;
        font-weight: bold;
        border-bottom: 2px solid #e0e0e0;
        border-right: 1px solid #eee;
        white-space: nowrap;
    }

    .tabel-absensi th.col-no       { width: 40px; }
    .tabel-absensi th.col-hari     { width: 80px; }
    .tabel-absensi th.col-mapel    { text-align: left; min-width: 150px; }
    .tabel-absensi th.col-guru     { text-align: left; min-width: 150px; }
    .tabel-absensi th.col-pertemuan { width: 34px; font-size: 12px; }

    .tabel-absensi td {
        padding: 10px 8px;
        text-align: center;
        border-bottom: 1px solid #f0f0f0;
        border-right: 1px solid #f0f0f0;
        color: #333;
    }

    .tabel-absensi td.col-mapel,
    .tabel-absensi td.col-guru { text-align: left; padding-left: 12px; }

    .tabel-absensi tbody tr:hover { background: #f8f9fa; }

    .tabel-absensi tr.hari-row td {
        background: #eaf4ff;
        color: #2980b9;
        font-weight: bold;
        font-size: 12px;
        padding: 6px 12px;
        text-align: left;
        border-bottom: 1px solid #d0e8f8;
    }

    .st-hadir  { background:#eafaf1; color:#27ae60; font-weight:bold; border-radius:4px; }
    .st-izin   { background:#fef9e7; color:#e67e22; font-weight:bold; border-radius:4px; }
    .st-sakit  { background:#eaf4ff; color:#2980b9; font-weight:bold; border-radius:4px; }
    .st-alfa  { background:#fdecea; color:#e74c3c; font-weight:bold; border-radius:4px; }
    .st-kosong { color:#ddd; }

    .rekap-cell {
        text-align: left !important;
        min-width: 90px;
        padding: 6px 8px !important;
    }

    .rekap-cell span {
        display: inline-block;
        padding: 1px 5px;
        border-radius: 10px;
        margin: 1px;
        font-size: 11px;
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
            <h2><i class="fas fa-clipboard-list"></i> Rekap Absensi</h2>
            <p style="color:#888; margin:0; font-size:14px;">
                <?php echo htmlspecialchars($siswa['nama_siswa']); ?> — Kelas <?php echo htmlspecialchars($siswa['nama_kelas']); ?>
            </p>
        </div>
    </div>

    <?php foreach(['ganjil'=>'Semester Ganjil (Juli - Desember)', 'genap'=>'Semester Genap (Januari - Juni)'] as $sem => $label): ?>

    <div class="semester-title semester-<?php echo $sem; ?>">
        <i class="fas fa-book-open"></i> <?php echo $label; ?>
    </div>

    <div class="tabel-absensi-wrapper">
    <table class="tabel-absensi">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-hari">Hari</th>
                <th class="col-mapel">Mata Pelajaran</th>
                <th class="col-guru">Guru</th>
                <?php for($p = 1; $p <= $max_pertemuan; $p++): ?>
                <th class="col-pertemuan"><?php echo $p; ?></th>
                <?php endfor; ?>
                <th>Rekap</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $no = 1;
        $hari_sebelumnya = '';
        $total_cols = 4 + $max_pertemuan + 1;

        foreach($jadwal_info as $jid => $j):
            // Ambil dari array — tidak ada query di sini
            $pertemuan = $absensi_data[$jid][$sem] ?? [];
            $stat = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0];
            foreach($pertemuan as $s){ if(isset($stat[$s])) $stat[$s]++; }

            if($j['hari'] != $hari_sebelumnya):
                $hari_sebelumnya = $j['hari'];
        ?>
        <tr class="hari-row">
            <td colspan="<?php echo $total_cols; ?>">
                <i class="fas fa-calendar-day"></i> <?php echo htmlspecialchars($j['hari']); ?>
            </td>
        </tr>
        <?php endif; ?>

        <tr>
            <td><?php echo $no++; ?></td>
            <td>
                <span class="badge-hari" style="font-size:11px;">
                    <?php echo htmlspecialchars($j['hari']); ?>
                </span>
            </td>
            <td class="col-mapel"><?php echo htmlspecialchars($j['mapel']); ?></td>
            <td class="col-guru"><?php echo htmlspecialchars($j['nama_guru']); ?></td>

            <?php for($p = 1; $p <= $max_pertemuan; $p++): ?>
            <?php
            $status   = $pertemuan[$p-1] ?? null;
            $kelas_st = $status ? 'st-'.$status : 'st-kosong';
            $label_st = $status ? strtoupper(substr($status,0,1)) : '·';
            ?>
            <td class="<?php echo $kelas_st; ?>"><?php echo $label_st; ?></td>
            <?php endfor; ?>

            <td class="rekap-cell">
                <span class="st-hadir"><?php echo $stat['hadir']; ?>H</span>
                <span class="st-izin"><?php echo $stat['izin']; ?>I</span>
                <span class="st-sakit"><?php echo $stat['sakit']; ?>S</span>
                <span class="st-alfa"><?php echo $stat['alfa']; ?>A</span>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php endforeach; ?>

</div>

</body>
</html>