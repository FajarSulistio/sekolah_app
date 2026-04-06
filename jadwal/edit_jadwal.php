<?php
include "../config/koneksi.php";

$id = $_GET['id'];
$data = mysqli_query($conn,"SELECT * FROM jadwal WHERE id_jadwal='$id'");
$d = mysqli_fetch_array($data);

$guru_list = mysqli_query($conn,"SELECT * FROM guru");
$kelas_list = mysqli_query($conn,"SELECT * FROM kelas");

if(isset($_POST['update'])){
    $id = $_POST['id'];
    $guru = $_POST['guru'];
    $kelas = $_POST['kelas'];
    $hari = $_POST['hari'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];

    mysqli_query($conn,"
        UPDATE jadwal 
        SET guru_id='$guru', kelas_id='$kelas', hari='$hari',
        jam_mulai='$jam_mulai', jam_selesai='$jam_selesai'
        WHERE id_jadwal='$id'
    ");
    header("location:../data_jadwal.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Jadwal</title>
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="staff-bg">

<div class="navbar">
    <h3>Sistem Sekolah</h3>
    <div>
        <a href="../staff.php">Dashboard</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
<div class="form-card">

    <h2><i class="fas fa-calendar-alt"></i> Edit Jadwal</h2>

    <form method="POST">
        <input type="hidden" name="id" value="<?php echo $d['id_jadwal']; ?>">

        <div class="form-group">
            <label>Guru</label>
            <select name="guru">
                <?php
                // reset pointer
                $guru_list = mysqli_query($conn,"SELECT * FROM guru");
                while($g = mysqli_fetch_array($guru_list)): ?>
                <option value="<?php echo $g['id_guru']; ?>"
                    <?php if($g['id_guru'] == $d['guru_id']) echo 'selected'; ?>>
                    <?php echo $g['nama_guru']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas">
                <?php
                $kelas_list = mysqli_query($conn,"SELECT * FROM kelas");
                while($k = mysqli_fetch_array($kelas_list)): ?>
                <option value="<?php echo $k['id_kelas']; ?>"
                    <?php if($k['id_kelas'] == $d['kelas_id']) echo 'selected'; ?>>
                    <?php echo $k['nama_kelas']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Hari</label>
            <select name="hari">
                <?php
                $hari_list = ['Senin','Selasa','Rabu','Kamis','Jumat'];
                foreach($hari_list as $h): ?>
                <option value="<?php echo $h; ?>"
                    <?php if($h == $d['hari']) echo 'selected'; ?>>
                    <?php echo $h; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Jam Mulai</label>
            <input type="time" name="jam_mulai" value="<?php echo $d['jam_mulai']; ?>" required>
        </div>

        <div class="form-group">
            <label>Jam Selesai</label>
            <input type="time" name="jam_selesai" value="<?php echo $d['jam_selesai']; ?>" required>
        </div>

        <button type="submit" name="update" class="btn">
            <i class="fas fa-save"></i> Update
        </button>

        <a href="../data_jadwal.php" style="display:block; text-align:center; margin-top:12px; color:#888; font-size:14px;">
            Batal
        </a>
    </form>

</div>
</div>

</body>
</html>