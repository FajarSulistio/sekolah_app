<?php
session_start();
include "config/koneksi.php";
require 'auth.php';

$data = mysqli_query($conn,"
SELECT jadwal.*, guru.nama_guru, kelas.nama_kelas
FROM jadwal
JOIN guru ON jadwal.guru_id = guru.id_guru
JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Data Jadwal</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">

    <div class="top-bar">
        <h2>Data Jadwal</h2>
        <a href="tambah_jadwal.php" class="btn-tambah">
            <i class="fas fa-plus"></i> Tambah Jadwal
        </a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Guru</th>
                <th>Kelas</th>
                <th>Hari</th>
                <th>Jam</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if(mysqli_num_rows($data) == 0): ?>
            <tr>
                <td colspan="5">
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        Belum ada data jadwal
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php while($d = mysqli_fetch_array($data)): ?>
            <tr>
                <td data-label="Guru"><?php echo $d['nama_guru']; ?></td>
                <td data-label="Kelas">
                    <span class="badge-mapel"><?php echo $d['nama_kelas']; ?></span>
                </td>
                <td data-label="Hari">
                    <span class="badge-hari"><?php echo $d['hari']; ?></span>
                </td>
                <td data-label="Jam">
                    <span class="badge-jam">
                        <i class="fas fa-clock"></i>
                        <?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?>
                    </span>
                </td>
                <td data-label="Aksi">
                    <a href="jadwal/edit_jadwal.php?id=<?php echo $d['id_jadwal']; ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <form method="POST" action="jadwal/hapus_jadwal.php" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $d['id_jadwal']; ?>">
                        <button type="submit" class="btn-hapus"
                                onclick="return confirm('Yakin hapus jadwal ini?')">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>