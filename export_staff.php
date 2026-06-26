<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'staff') {
    header("location:login.php");
    exit;
}

$filter_bulan = isset($_GET['bulan']) ? str_pad((int)$_GET['bulan'], 2, '0', STR_PAD_LEFT) : date('m');
$filter_tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

$bulan_list = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret',
    '04'=>'April','05'=>'Mei','06'=>'Juni',
    '07'=>'Juli','08'=>'Agustus','09'=>'September',
    '10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$nama_bulan = $bulan_list[$filter_bulan] ?? $filter_bulan;
?>
<!DOCTYPE html>
<html>
<head>
<title>Ekstrak Absensi Harian</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.export-card {
    background: white;
    border-radius: 14px;
    box-shadow: 0 3px 14px rgba(0,0,0,0.10);
    padding: 32px 28px;
    max-width: 480px;
    margin: 0 auto 30px auto;
}
.export-card h3 {
    margin: 0 0 6px 0;
    color: #2c3e50;
    font-size: 17px;
    display: flex;
    align-items: center;
    gap: 9px;
}
.export-card p {
    color: #888;
    font-size: 13px;
    margin: 0 0 22px 0;
}
.filter-row {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.filter-row label { font-size: 14px; font-weight: bold; color: #555; }
.filter-row select {
    padding: 8px 12px;
    border-radius: 7px;
    border: 1px solid #ddd;
    font-size: 14px;
    background: #f8f9fa;
}
.btn-filter {
    padding: 8px 16px;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
}
.btn-filter:hover { background: #2980b9; }
.btn-download {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 11px 24px;
    background: #27ae60;
    color: white;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(39,174,96,0.25);
    transition: background 0.2s;
}
.btn-download:hover { background: #1e8449; color: white; }
.info-box {
    background: #eaf4ff;
    border: 1px solid #aed6f1;
    border-radius: 9px;
    padding: 11px 15px;
    font-size: 13px;
    color: #2980b9;
    margin-top: 18px;
    display: flex;
    align-items: flex-start;
    gap: 8px;
}
</style>
</head>
<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">
    <div class="top-bar">
        <h2><i class="fas fa-file-excel"></i> Ekstrak Absensi Harian</h2>
    </div>

    <div class="export-card">
        <h3><i class="fas fa-filter" style="color:#3498db;"></i> Pilih Periode</h3>
        <p>Pilih bulan dan tahun, lalu klik tombol Download untuk mengunduh file Excel absensi harian semua kelas.</p>

        <form method="GET" class="filter-row">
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

            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Pilih</button>
        </form>

        <a href="export_excel_staff.php?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>" class="btn-download">
            <i class="fas fa-file-excel"></i> Download Excel — <?= $nama_bulan ?> <?= $filter_tahun ?>
        </a>

        <div class="info-box">
            <i class="fas fa-info-circle" style="margin-top:2px;flex-shrink:0;"></i>
            <span>File yang diunduh berisi rekap absensi harian (hadir, izin, sakit, alfa) untuk semua kelas pada periode yang dipilih.</span>
        </div>
    </div>
</div>

</body>
</html>
