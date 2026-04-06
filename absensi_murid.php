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

function getSemester($tanggal){
    $bulan = (int) date('m', strtotime($tanggal));
    return ($bulan >= 7) ? 'ganjil' : 'genap';
}

$max_pertemuan = 19;

// ambil jadwal urut hari dan jam
$jadwal_query = "
    SELECT jadwal.*, guru.nama_guru, guru.mapel
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE jadwal.kelas_id='{$siswa['kelas_id']}'
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat'), jadwal.jam_mulai ASC
";

$jadwal_list = mysqli_query($conn, $jadwal_query);

$absensi_data = [];
$jadwal_info  = [];

while($j = mysqli_fetch_array($jadwal_list)){
    $jid = $j['id_jadwal'];
    $jadwal_info[$jid] = $j;

    $abs = mysqli_query($conn,"
        SELECT * FROM absensi
        WHERE siswa_id='$id_siswa'
        AND jadwal_id='$jid'
        ORDER BY tanggal ASC
    ");

    $absensi_data[$jid] = ['ganjil'=>[], 'genap'=>[]];

    while($a = mysqli_fetch_array($abs)){
        $sem = getSemester($a['tanggal']);
        $absensi_data[$jid][$sem][] = $a['status'];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Absensi Saya</title>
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

    .tabel-absensi thead tr {
        background: #f4f6f9;
    }

    .tabel-absensi th {
        padding: 10px 12px;
        text-align: center;
        color: #555;
        font-weight: bold;
        border-bottom: 2px solid #e0e0e0;
        border-right: 1px solid #eee;
        white-space: nowrap;
    }

    .tabel-absensi th.col-no      { width: 40px; }
    .tabel-absensi th.col-hari    { width: 80px; }
    .tabel-absensi th.col-mapel   { text-align: left; min-width: 150px; }
    .tabel-absensi th.col-guru    { text-align: left; min-width: 150px; }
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

    /* hari separator */
    .tabel-absensi tr.hari-row td {
        background: #eaf4ff;
        color: #2980b9;
        font-weight: bold;
        font-size: 12px;
        padding: 6px 12px;
        text-align: left;
        border-bottom: 1px solid #d0e8f8;
    }

    /* status */
    .st-hadir  { background:#eafaf1; color:#27ae60; font-weight:bold; border-radius:4px; }
    .st-izin   { background:#fef9e7; color:#e67e22; font-weight:bold; border-radius:4px; }
    .st-sakit  { background:#eaf4ff; color:#2980b9; font-weight:bold; border-radius:4px; }
    .st-alpha  { background:#fdecea; color:#e74c3c; font-weight:bold; border-radius:4px; }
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
    <a href="siswa.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>
    <div class="navbar-menu">
        <a href="siswa.php"><i class="fas fa-arrow-left"></i> Kembali</a>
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
                <?php echo $siswa['nama_siswa']; ?> — Kelas <?php echo $siswa['nama_kelas']; ?>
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

        foreach($jadwal_info as $jid => $j):
            $pertemuan = $absensi_data[$jid][$sem];
            $stat = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
            foreach($pertemuan as $s){ if(isset($stat[$s])) $stat[$s]++; }

            // tampilkan separator hari
            if($j['hari'] != $hari_sebelumnya):
                $hari_sebelumnya = $j['hari'];
                $total_cols = 4 + $max_pertemuan + 1;
        ?>
        <tr class="hari-row">
            <td colspan="<?php echo $total_cols; ?>">
                <i class="fas fa-calendar-day"></i> <?php echo $j['hari']; ?>
            </td>
        </tr>
        <?php endif; ?>

        <tr>
            <td><?php echo $no++; ?></td>
            <td>
                <span class="badge-hari" style="font-size:11px;">
                    <?php echo $j['hari']; ?>
                </span>
            </td>
            <td class="col-mapel"><?php echo $j['mapel']; ?></td>
            <td class="col-guru"><?php echo $j['nama_guru']; ?></td>

            <?php for($p = 1; $p <= $max_pertemuan; $p++): ?>
            <?php
            $status   = isset($pertemuan[$p-1]) ? $pertemuan[$p-1] : null;
            $kelas_st = $status ? 'st-'.$status : 'st-kosong';
            $label_st = $status ? strtoupper(substr($status,0,1)) : '·';
            ?>
            <td class="<?php echo $kelas_st; ?>"><?php echo $label_st; ?></td>
            <?php endfor; ?>

            <td class="rekap-cell">
                <span class="st-hadir"><?php echo $stat['hadir']; ?>H</span>
                <span class="st-izin"><?php echo $stat['izin']; ?>I</span>
                <span class="st-sakit"><?php echo $stat['sakit']; ?>S</span>
                <span class="st-alpha"><?php echo $stat['alpha']; ?>A</span>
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