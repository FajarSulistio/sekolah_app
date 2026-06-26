<?php
session_start();

include "config/koneksi.php";
require 'auth.php';
// JOIN dengan users untuk ambil password
$data = mysqli_query($conn, "
    SELECT guru.*, users.password
    FROM guru
    LEFT JOIN users ON guru.id_guru = users.username
    ORDER BY guru.id_guru
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Data Guru</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">

    <div class="top-bar">
        <h2>Data Guru</h2>
        <a href="tambah_guru.php" class="btn-tambah">
            <i class="fas fa-plus"></i> Tambah Guru
        </a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID Guru</th>
                <th>Nama Guru</th>
                <th>Mata Pelajaran</th>
                <th>Kata Sandi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if(mysqli_num_rows($data) == 0): ?>
            <tr>
                <td colspan="5">
                    <div class="empty-state">
                        <i class="fas fa-user-slash"></i>
                        Belum ada data guru
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php while($d = mysqli_fetch_array($data)): ?>
            <tr>
                <td data-label="ID Guru">
                    <span class="badge-id"><?php echo $d['id_guru']; ?></span>
                </td>
                <td data-label="Nama Guru"><?php echo $d['nama_guru']; ?></td>
                <td data-label="Mapel">
                    <span class="badge-mapel"><?php echo $d['mapel']; ?></span>
                </td>
                <td data-label="Kata Sandi">
                    <span class="badge-jam">
                        <i class="fas fa-key"></i> <?php echo $d['password']; ?>
                    </span>
                </td>
                <td data-label="Aksi">
                    <a href="guru/edit_guru.php?id=<?php echo $d['id_guru']; ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <form method="POST" action="guru/hapus_guru.php" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $d['id_guru']; ?>">
                        <button type="submit" class="btn-hapus"
                                onclick="return confirm('Yakin hapus guru <?php echo $d['nama_guru']; ?>?')">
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