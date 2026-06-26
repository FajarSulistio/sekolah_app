<?php
session_start();
include "config/koneksi.php";
require 'auth.php';
?>

<!DOCTYPE html>
<html>
<head>
<title>Data Siswa</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<?php include "config/navbar.php"; ?>

<div class="container">

    <div class="top-bar">
        <h2>Data Siswa</h2>
        <a href="tambah_siswa.php" class="btn-tambah">
            <i class="fas fa-plus"></i> Tambah Siswa
        </a>
    </div>

    <?php
    $kelas_list = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas");

    while($kelas = mysqli_fetch_array($kelas_list)):
        $id_kelas   = $kelas['id_kelas'];
        $nama_kelas = $kelas['nama_kelas'];

        // JOIN users untuk ambil password
        $siswa = mysqli_query($conn,"
            SELECT siswa.*, kelas.nama_kelas, users.password
            FROM siswa
            JOIN kelas ON siswa.kelas_id = kelas.id_kelas
            LEFT JOIN users ON siswa.id_siswa = users.username
            WHERE siswa.kelas_id = '$id_kelas'
            ORDER BY siswa.nama_siswa
        ");
        $jumlah = mysqli_num_rows($siswa);
    ?>

    <div style="margin-bottom: 40px;">
        <h3 style="margin-bottom: 12px;">
            <i class="fas fa-users"></i> Kelas <?php echo $nama_kelas; ?>
            <span class="badge-id" style="font-size:12px; margin-left:8px;">
                <?php echo $jumlah; ?> siswa
            </span>
        </h3>

        <table>
            <thead>
                <tr>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kata Sandi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if($jumlah == 0): ?>
                <tr>
                    <td colspan="4">
                        <div class="empty-state" style="padding: 20px;">
                            <i class="fas fa-user-slash"></i>
                            Belum ada siswa di kelas ini
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php while($d = mysqli_fetch_array($siswa)): ?>
                <tr>
                    <td data-label="NIS">
                        <span class="badge-id"><?php echo $d['id_siswa']; ?></span>
                    </td>
                    <td data-label="Nama Siswa"><?php echo $d['nama_siswa']; ?></td>
                    <td data-label="Kata Sandi">
                        <span class="badge-jam">
                            <i class="fas fa-key"></i> <?php echo $d['password']; ?>
                        </span>
                    </td>
                    <td data-label="Aksi">
                        <a href="siswa/edit_siswa.php?id=<?php echo $d['id_siswa']; ?>" class="btn-edit">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form method="POST" action="siswa/hapus_siswa.php" style="display:inline;"><?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $d['id_siswa']; ?>">
                            <button type="submit" class="btn-hapus"
                                    onclick="return confirm('Yakin hapus siswa <?php echo $d['nama_siswa']; ?>?')">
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

    <?php endwhile; ?>

</div>

</body>
</html>