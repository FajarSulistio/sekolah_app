<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'guru'){
    header("location:login.php");
    exit;
}

$id_guru = $_SESSION['username'];

// ambil semua kelas yang diajar guru ini
$kelas_list = mysqli_query($conn,"
    SELECT DISTINCT kelas.id_kelas, kelas.nama_kelas
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE jadwal.guru_id='$id_guru'
    ORDER BY kelas.nama_kelas
");

$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
?>

<!DOCTYPE html>
<html>
<head>
<title>Rekap Absensi</title>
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

    .filter-bar label {
        font-size: 14px;
        font-weight: bold;
        color: #555;
    }

    .filter-bar select {
        padding: 8px 12px;
        border-radius: 6px;
        border: 1px solid #ddd;
        font-size: 14px;
    }

    .filter-bar button {
        padding: 8px 16px;
        background: #3498db;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
    }

    .rekap-section {
        margin-bottom: 40px;
    }

    .section-title {
        font-size: 16px;
        font-weight: bold;
        color: #2c3e50;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .badge-hadir { background:#eafaf1; color:#2ecc71; padding:3px 10px; border-radius:20px; font-size:12px; }
    .badge-izin  { background:#fef9e7; color:#e67e22; padding:3px 10px; border-radius:20px; font-size:12px; }
    .badge-sakit { background:#eaf4ff; color:#3498db; padding:3px 10px; border-radius:20px; font-size:12px; }
    .badge-alpha { background:#fdecea; color:#e74c3c; padding:3px 10px; border-radius:20px; font-size:12px; }

    .stat-mini {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
</style>
</head>

<body class="staff-bg">

<div class="navbar">
    <a href="guru.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>
    <div class="navbar-menu">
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

    <!-- Rekap per Kelas -->
    <?php while($kelas = mysqli_fetch_array($kelas_list)): ?>
    <div class="rekap-section">
        <div class="section-title">
            <i class="fas fa-users"></i> Kelas <?php echo $kelas['nama_kelas']; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nama Siswa</th>
                    <th>Hadir</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Alpha</th>
                    <th>Total Pertemuan</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $siswa_list = mysqli_query($conn,"
                SELECT * FROM siswa
                WHERE kelas_id='{$kelas['id_kelas']}'
                ORDER BY nama_siswa
            ");

            while($s = mysqli_fetch_array($siswa_list)):
                // hitung per status
                $rekap = mysqli_query($conn,"
                    SELECT status, COUNT(*) as total
                    FROM absensi
                    JOIN jadwal ON absensi.jadwal_id = jadwal.id_jadwal
                    WHERE absensi.siswa_id='{$s['id_siswa']}'
                    AND jadwal.guru_id='$id_guru'
                    AND MONTH(absensi.tanggal)='$filter_bulan'
                    AND YEAR(absensi.tanggal)='$filter_tahun'
                    GROUP BY status
                ");

                $stat = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
                while($r = mysqli_fetch_array($rekap)){
                    $stat[$r['status']] = $r['total'];
                }
                $total = array_sum($stat);
            ?>
            <tr>
                <td><?php echo $s['nama_siswa']; ?></td>
                <td><span class="badge-hadir"><?php echo $stat['hadir']; ?></span></td>
                <td><span class="badge-izin"><?php echo $stat['izin']; ?></span></td>
                <td><span class="badge-sakit"><?php echo $stat['sakit']; ?></span></td>
                <td><span class="badge-alpha"><?php echo $stat['alpha']; ?></span></td>
                <td><span class="badge-id"><?php echo $total; ?>x</span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endwhile; ?>

</div>

</body>
</html>