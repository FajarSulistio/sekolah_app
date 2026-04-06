<?php
session_start();
include "config/koneksi.php";

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'guru'){
    header("location:login.php");
    exit;
}

$id_jadwal = $_GET['id'];
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'lihat';

// tanggal — default hari ini, bisa dipilih manual
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// ambil info jadwal
$jadwal = mysqli_query($conn,"
    SELECT jadwal.*, kelas.nama_kelas, guru.nama_guru
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    JOIN guru ON jadwal.guru_id = guru.id_guru
    WHERE id_jadwal='$id_jadwal'
");
$j = mysqli_fetch_array($jadwal);
$kelas_id = $j['kelas_id'];

// cek apakah sudah absen di tanggal yang dipilih
$cek_absen = mysqli_query($conn,"
    SELECT * FROM absensi
    WHERE jadwal_id='$id_jadwal'
    AND tanggal='$tanggal'
    LIMIT 1
");
$sudah_absen = mysqli_num_rows($cek_absen) > 0;

$pesan = "";

// SIMPAN absensi baru
if(isset($_POST['simpan']) && !$sudah_absen){
    $tgl      = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $siswa_id = $_POST['siswa_id'];
    $status   = $_POST['status'];

    for($i = 0; $i < count($siswa_id); $i++){
        $id_siswa = mysqli_real_escape_string($conn, $siswa_id[$i]);
        $st       = mysqli_real_escape_string($conn, $status[$i]);

        mysqli_query($conn,"
            INSERT INTO absensi (siswa_id, jadwal_id, tanggal, status)
            VALUES ('$id_siswa', '$id_jadwal', '$tgl', '$st')
        ");
    }

    $sudah_absen = true;
    $pesan = "success";
    $mode = "lihat";
    $tanggal = $tgl;
}

// UPDATE absensi
if(isset($_POST['update'])){
    $tgl      = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $siswa_id = $_POST['siswa_id'];
    $status   = $_POST['status'];

    for($i = 0; $i < count($siswa_id); $i++){
        $id_siswa = mysqli_real_escape_string($conn, $siswa_id[$i]);
        $st       = mysqli_real_escape_string($conn, $status[$i]);

        mysqli_query($conn,"
            UPDATE absensi
            SET status='$st'
            WHERE siswa_id='$id_siswa'
            AND jadwal_id='$id_jadwal'
            AND tanggal='$tgl'
        ");
    }

    $pesan = "updated";
    $mode = "lihat";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Absensi Siswa</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .info-jadwal {
        background: white;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        align-items: center;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: #555;
    }

    .info-item i { color: #3498db; width: 16px; }
    .info-item strong { color: #2c3e50; }

    .tanggal-bar {
        background: white;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .tanggal-bar label {
        font-weight: bold;
        font-size: 14px;
        color: #555;
        white-space: nowrap;
    }

    .tanggal-bar input[type="date"] {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
    }

    .tanggal-bar button {
        padding: 8px 16px;
        background: #3498db;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
    }

    .tanggal-bar button:hover { background: #2980b9; }

    .info-tanggal-dipilih {
        margin-left: auto;
        font-size: 13px;
        color: #888;
    }

    .status-select {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #ddd;
        font-size: 13px;
        cursor: pointer;
    }

    .sudah-absen {
        background: #eafaf1;
        border: 1px solid #2ecc71;
        color: #27ae60;
        padding: 14px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .alert-success {
        background: #2ecc71;
        color: white;
        padding: 14px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .alert-updated {
        background: #3498db;
        color: white;
        padding: 14px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .nama-siswa { font-weight: 500; color: #2c3e50; }
    .no-col { color: #aaa; font-size: 13px; width: 40px; }

    .btn-edit-absen {
        background: #f39c12;
        color: white;
        padding: 8px 16px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
    }

    .btn-edit-absen:hover { background: #e67e22; }

    .btn-batal {
        background: none;
        color: #888;
        padding: 8px 16px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
        border: 1px solid #ddd;
        margin-left: 8px;
    }

    .btn-batal:hover { background: #f4f6f9; }

    .action-bar {
        display: flex;
        gap: 10px;
        margin-top: 15px;
    }

    /* riwayat absensi */
    .riwayat-section {
        margin-top: 30px;
    }

    .section-title {
        font-size: 15px;
        font-weight: bold;
        color: #2c3e50;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .riwayat-list {
        background: white;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        overflow: hidden;
    }

    .riwayat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 18px;
        border-bottom: 1px solid #f0f0f0;
        font-size: 14px;
        flex-wrap: wrap;
        gap: 8px;
    }

    .riwayat-item:last-child { border-bottom: none; }

    .riwayat-item:hover { background: #f8f9fa; }

    .riwayat-tgl {
        font-weight: 500;
        color: #2c3e50;
        min-width: 130px;
    }

    .riwayat-pertemuan {
        color: #aaa;
        font-size: 12px;
    }

    .btn-riwayat-edit {
        background: none;
        border: 1px solid #f39c12;
        color: #f39c12;
        padding: 4px 12px;
        border-radius: 6px;
        font-size: 12px;
        text-decoration: none;
        cursor: pointer;
    }

    .btn-riwayat-edit:hover {
        background: #f39c12;
        color: white;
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
        <h2><i class="fas fa-clipboard-check"></i> Absensi Siswa</h2>
    </div>

    <!-- Info Jadwal -->
    <div class="info-jadwal">
        <div class="info-item">
            <i class="fas fa-users"></i>
            <span>Kelas <strong><?php echo $j['nama_kelas']; ?></strong></span>
        </div>
        <div class="info-item">
            <i class="fas fa-calendar"></i>
            <span><strong><?php echo $j['hari']; ?></strong></span>
        </div>
        <div class="info-item">
            <i class="fas fa-clock"></i>
            <span><strong><?php echo $j['jam_mulai']; ?> - <?php echo $j['jam_selesai']; ?></strong></span>
        </div>
    </div>

    <!-- Pilih Tanggal -->
    <form method="GET" class="tanggal-bar">
        <input type="hidden" name="id" value="<?php echo $id_jadwal; ?>">
        <label><i class="fas fa-calendar-day"></i> Pilih Tanggal:</label>
        <input type="date" name="tanggal" value="<?php echo $tanggal; ?>" max="<?php echo date('Y-m-d'); ?>">
        <button type="submit"><i class="fas fa-search"></i> Lihat</button>
        <span class="info-tanggal-dipilih">
            <?php echo date('l, d F Y', strtotime($tanggal)); ?>
        </span>
    </form>

    <?php if($pesan == "success"): ?>
    <div class="alert-success">
        <i class="fas fa-check-circle"></i> Absensi tanggal <?php echo date('d F Y', strtotime($tanggal)); ?> berhasil disimpan!
    </div>
    <?php elseif($pesan == "updated"): ?>
    <div class="alert-updated">
        <i class="fas fa-check-circle"></i> Absensi berhasil diupdate!
    </div>
    <?php endif; ?>

    <?php if($sudah_absen && $mode == "lihat"): ?>
    <div class="sudah-absen">
        <span><i class="fas fa-info-circle"></i> Absensi tanggal <?php echo date('d F Y', strtotime($tanggal)); ?> sudah diisi.</span>
        <a href="absensi.php?id=<?php echo $id_jadwal; ?>&tanggal=<?php echo $tanggal; ?>&mode=edit" class="btn-edit-absen">
            <i class="fas fa-edit"></i> Edit Absensi
        </a>
    </div>
    <?php endif; ?>

    <!-- Form Absensi -->
    <form method="POST">
    <input type="hidden" name="tanggal" value="<?php echo $tanggal; ?>">
    <table>
        <thead>
            <tr>
                <th style="width:40px">No</th>
                <th>Nama Siswa</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $no = 1;
        $siswa_list = mysqli_query($conn,"SELECT * FROM siswa WHERE kelas_id='$kelas_id' ORDER BY nama_siswa");
        $warna = [
            'hadir' => 'badge-mapel',
            'izin'  => 'badge-hari',
            'sakit' => 'badge-jam',
            'alpha' => 'badge-id'
        ];

        while($s = mysqli_fetch_array($siswa_list)):
            $status_tersimpan = "hadir";
            if($sudah_absen){
                $cek = mysqli_query($conn,"
                    SELECT status FROM absensi
                    WHERE siswa_id='{$s['id_siswa']}'
                    AND jadwal_id='$id_jadwal'
                    AND tanggal='$tanggal'
                ");
                if($row = mysqli_fetch_array($cek)){
                    $status_tersimpan = $row['status'];
                }
            }
        ?>
        <tr>
            <td class="no-col"><?php echo $no++; ?></td>
            <td>
                <span class="nama-siswa"><?php echo $s['nama_siswa']; ?></span>
                <input type="hidden" name="siswa_id[]" value="<?php echo $s['id_siswa']; ?>">
            </td>
            <td>
                <?php if($sudah_absen && $mode == "lihat"): ?>
                    <span class="<?php echo $warna[$status_tersimpan] ?? 'badge-id'; ?>">
                        <?php echo ucfirst($status_tersimpan); ?>
                    </span>
                <?php else: ?>
                    <select name="status[]" class="status-select">
                        <?php foreach(['hadir','izin','sakit','alpha'] as $opt): ?>
                        <option value="<?php echo $opt; ?>"
                            <?php if($opt == $status_tersimpan) echo 'selected'; ?>>
                            <?php echo ucfirst($opt); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <div class="action-bar">
        <?php if(!$sudah_absen): ?>
            <button type="submit" name="simpan" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Simpan Absensi
            </button>
        <?php elseif($mode == "edit"): ?>
            <button type="submit" name="update" class="btn" style="width:auto; padding:10px 24px;">
                <i class="fas fa-save"></i> Update Absensi
            </button>
            <a href="absensi.php?id=<?php echo $id_jadwal; ?>&tanggal=<?php echo $tanggal; ?>" class="btn-batal">
                Batal
            </a>
        <?php endif; ?>
    </div>
    </form>

    <!-- Riwayat Absensi -->
    <div class="riwayat-section">
        <div class="section-title">
            <i class="fas fa-history"></i> Riwayat Absensi
        </div>
        <?php
        $riwayat = mysqli_query($conn,"
            SELECT tanggal, COUNT(*) as jumlah_siswa
            FROM absensi
            WHERE jadwal_id='$id_jadwal'
            GROUP BY tanggal
            ORDER BY tanggal DESC
        ");
        $pertemuan_ke = mysqli_num_rows($riwayat);
        ?>
        <div class="riwayat-list">
        <?php if($pertemuan_ke == 0): ?>
            <div class="riwayat-item" style="color:#aaa;">
                <i class="fas fa-inbox"></i> Belum ada riwayat absensi
            </div>
        <?php else: ?>
            <?php
            // reset
            $riwayat = mysqli_query($conn,"
                SELECT tanggal, COUNT(*) as jumlah_siswa
                FROM absensi
                WHERE jadwal_id='$id_jadwal'
                GROUP BY tanggal
                ORDER BY tanggal ASC
            ");
            $no_pertemuan = 1;
            $rows = [];
            while($r = mysqli_fetch_array($riwayat)) $rows[] = $r;
            $rows = array_reverse($rows);
            $total = count($rows);

            foreach($rows as $r):
            ?>
            <div class="riwayat-item">
                <span class="riwayat-tgl">
                    <i class="fas fa-calendar-check" style="color:#3498db;"></i>
                    <?php echo date('d F Y', strtotime($r['tanggal'])); ?>
                </span>
                <span class="riwayat-pertemuan">
                    Pertemuan ke-<?php echo $total--; ?>
                </span>
                <span class="badge-id" style="font-size:12px;">
                    <?php echo $r['jumlah_siswa']; ?> siswa
                </span>
                <a href="absensi.php?id=<?php echo $id_jadwal; ?>&tanggal=<?php echo $r['tanggal']; ?>"
                   class="btn-riwayat-edit">
                    <i class="fas fa-eye"></i> Lihat
                </a>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>

</div>

</body>
</html>