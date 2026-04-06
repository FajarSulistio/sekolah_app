<?php
include "config/koneksi.php";

$data = mysqli_query($conn,"SELECT * FROM jadwal");
?>

<h2>Jadwal Mengajar</h2>

<table border="1">

<tr>
<th>Guru</th>
<th>Kelas</th>
<th>Mapel</th>
<th>Hari</th>
<th>Jam</th>
</tr>

<?php while($d = mysqli_fetch_array($data)){ ?>

<tr>
<td><?php echo $d['guru_id']; ?></td>
<td><?php echo $d['kelas_id']; ?></td>
<td><?php echo $d['mata_pelajaran']; ?></td>
<td><?php echo $d['hari']; ?></td>
<td><?php echo $d['jam_mulai']; ?> - <?php echo $d['jam_selesai']; ?></td>
</tr>

<?php } ?>

</table>