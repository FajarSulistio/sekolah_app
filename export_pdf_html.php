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

$bulan_list = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret',
    '04'=>'April','05'=>'Mei','06'=>'Juni',
    '07'=>'Juli','08'=>'Agustus','09'=>'September',
    '10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$nama_bulan = $bulan_list[$filter_bulan] ?? $filter_bulan;

$stmt_guru = $conn->prepare("SELECT nama_guru FROM guru WHERE id_guru = ?");
$stmt_guru->bind_param("s", $id_guru);
$stmt_guru->execute();
$guru_data = $stmt_guru->get_result()->fetch_assoc();
$nama_guru = $guru_data['nama_guru'] ?? $id_guru;

$kelas_list = mysqli_query($conn,"
    SELECT DISTINCT kelas.id_kelas, kelas.nama_kelas
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE jadwal.guru_id='$id_guru'
    ORDER BY kelas.nama_kelas
");

$stmt = $conn->prepare("
    SELECT absensi.siswa_id, absensi.status, COUNT(*) as total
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

$rekap_all = [];
while($r = $result->fetch_assoc()){
    $rekap_all[$r['siswa_id']][$r['status']] = $r['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Absensi - <?php echo "$nama_bulan $filter_tahun"; ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    @media print {
        .no-print { display: none !important; }
        body { margin: 0; }
        @page { margin: 15mm; }
    }

    body {
        font-family: Arial, sans-serif;
        font-size: 11pt;
        color: #222;
        background: #f4f6f9;
        padding: 20px;
    }

    .print-container {
        max-width: 800px;
        margin: 0 auto;
        background: white;
        padding: 30px 35px;
        box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        border-radius: 8px;
    }

    .header-section {
        text-align: center;
        border-bottom: 2px solid #2c3e50;
        padding-bottom: 14px;
        margin-bottom: 20px;
    }

    .header-section h1 {
        font-size: 18pt;
        margin: 0 0 6px 0;
        color: #2c3e50;
    }

    .header-section p {
        margin: 3px 0;
        color: #555;
        font-size: 10pt;
    }

    .kelas-section { margin-bottom: 30px; }

    .kelas-title {
        background: #2c3e50;
        color: white;
        padding: 7px 14px;
        font-size: 12pt;
        font-weight: bold;
        border-radius: 4px 4px 0 0;
        margin-bottom: 0;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10pt;
    }

    th {
        background: #3498db;
        color: white;
        padding: 7px 8px;
        text-align: center;
        border: 1px solid #2980b9;
    }

    th.left { text-align: left; }

    td {
        padding: 6px 8px;
        border: 1px solid #ddd;
        vertical-align: middle;
    }

    tr:nth-child(even) td { background: #f7f9fb; }

    .col-no    { width: 35px; text-align: center; }
    .col-nama  { text-align: left; }
    .col-stat  { width: 60px; text-align: center; font-weight: bold; }
    .col-total { width: 60px; text-align: center; font-weight: bold; background: #ecf0f1; }

    .hadir { color: #27ae60; }
    .izin  { color: #e67e22; }
    .sakit { color: #2980b9; }
    .alfa  { color: #e74c3c; }

    .action-bar {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
        align-items: center;
    }

    .btn-print {
        background: #e74c3c;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
    }

    .btn-print:hover { background: #c0392b; }

    .btn-back {
        background: #7f8c8d;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
    }

    .btn-back:hover { background: #636e72; }

    .tip {
        background: #eaf4ff;
        border: 1px solid #3498db;
        border-radius: 6px;
        padding: 10px 14px;
        font-size: 10pt;
        color: #2c3e50;
        margin-bottom: 16px;
    }
</style>
</head>
<body>

<div class="no-print action-bar">
    <a href="rekap_absensi.php?bulan=<?php echo $filter_bulan; ?>&tahun=<?php echo $filter_tahun; ?>" class="btn-back">
        &#8592; Kembali
    </a>
    <button class="btn-print" onclick="window.print()">
        &#128438; Simpan / Cetak PDF
    </button>
</div>

<div class="no-print tip">
    <strong>Cara simpan sebagai PDF:</strong> Klik tombol "Simpan / Cetak PDF" di atas &rarr; pilih <em>Save as PDF</em> (Chrome/Edge) atau <em>Print to PDF</em> (Firefox) sebagai printer.
</div>

<div class="print-container">

    <div class="header-section">
        <h1>REKAP ABSENSI SISWA</h1>
        <p><strong>Guru:</strong> <?php echo htmlspecialchars($nama_guru); ?></p>
        <p><strong>Periode:</strong> <?php echo "$nama_bulan $filter_tahun"; ?></p>
        <p><strong>Tanggal Cetak:</strong> <?php echo date('d F Y'); ?></p>
    </div>

    <?php while($kelas = mysqli_fetch_array($kelas_list)): ?>
    <div class="kelas-section">
        <div class="kelas-title">Kelas <?php echo htmlspecialchars($kelas['nama_kelas']); ?></div>
        <table>
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="left col-nama">Nama Siswa</th>
                    <th class="col-stat">Hadir</th>
                    <th class="col-stat">Izin</th>
                    <th class="col-stat">Sakit</th>
                    <th class="col-stat">Alfa</th>
                    <th class="col-total">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $siswa_list = mysqli_query($conn,"
                SELECT id_siswa, nama_siswa FROM siswa
                WHERE kelas_id='{$kelas['id_kelas']}'
                ORDER BY nama_siswa
            ");
            $no = 1;
            while($s = mysqli_fetch_array($siswa_list)):
                $stat = array_merge(
                    ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0],
                    $rekap_all[$s['id_siswa']] ?? []
                );
                $total = array_sum($stat);
            ?>
            <tr>
                <td class="col-no"><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($s['nama_siswa']); ?></td>
                <td class="col-stat hadir"><?php echo $stat['hadir']; ?></td>
                <td class="col-stat izin"><?php echo $stat['izin']; ?></td>
                <td class="col-stat sakit"><?php echo $stat['sakit']; ?></td>
                <td class="col-stat alfa"><?php echo $stat['alfa']; ?></td>
                <td class="col-total"><?php echo $total; ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endwhile; ?>

</div>

</body>
</html>