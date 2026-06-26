<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

if(!isset($_SESSION['username'])){
    header("location:login.php");
    exit;
}

$data = $conn->query("
    SELECT jadwal.*, guru.nama_guru, kelas.nama_kelas
    FROM jadwal
    JOIN guru ON jadwal.guru_id = guru.id_guru
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    ORDER BY FIELD(jadwal.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jadwal.jam_mulai
");
?>
<!DOCTYPE html>
<html>
<head>
<title>Jadwal Mengajar</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">
    <div class="top-bar">
        <h2><i class="fas fa-calendar-alt"></i> Jadwal Mengajar</h2>
    </div>

    <table>
        <thead>
            <tr>
                <th>Guru</th>
                <th>Kelas</th>
                <th>Hari</th>
                <th>Jam</th>
            </tr>
        </thead>
        <tbody>
        <?php if($data->num_rows == 0): ?>
            <tr>
                <td colspan="4">
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        Belum ada jadwal
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php while($d = $data->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($d['nama_guru']); ?></td>
                <td><span class="badge-mapel"><?php echo htmlspecialchars($d['nama_kelas']); ?></span></td>
                <td><span class="badge-hari"><?php echo htmlspecialchars($d['hari']); ?></span></td>
                <td>
                    <span class="badge-jam">
                        <i class="fas fa-clock"></i>
                        <?php echo htmlspecialchars($d['jam_mulai']); ?> - <?php echo htmlspecialchars($d['jam_selesai']); ?>
                    </span>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>