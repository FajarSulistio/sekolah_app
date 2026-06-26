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

// Nama bulan
$bulan_list = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret',
    '04'=>'April','05'=>'Mei','06'=>'Juni',
    '07'=>'Juli','08'=>'Agustus','09'=>'September',
    '10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$nama_bulan = $bulan_list[$filter_bulan] ?? $filter_bulan;

// Ambil nama guru
$stmt_guru = $conn->prepare("SELECT nama_guru FROM guru WHERE id_guru = ?");
$stmt_guru->bind_param("s", $id_guru);
$stmt_guru->execute();
$guru = $stmt_guru->get_result()->fetch_assoc();
$nama_guru = $guru['nama_guru'] ?? $id_guru;

// Ambil semua kelas yang diajar guru ini
$stmt_kelas = $conn->prepare("
    SELECT DISTINCT kelas.id_kelas, kelas.nama_kelas
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    WHERE jadwal.guru_id = ?
    ORDER BY kelas.nama_kelas
");
$stmt_kelas->bind_param("s", $id_guru);
$stmt_kelas->execute();
$kelas_rows = $stmt_kelas->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil semua siswa untuk semua kelas sekaligus
$kelas_ids = array_column($kelas_rows, 'id_kelas');
$siswa_per_kelas = [];
if (!empty($kelas_ids)) {
    $placeholders = implode(',', array_fill(0, count($kelas_ids), '?'));
    $types = str_repeat('s', count($kelas_ids));
    $stmt_siswa = $conn->prepare("
        SELECT id_siswa, nama_siswa, kelas_id FROM siswa
        WHERE kelas_id IN ($placeholders)
        ORDER BY kelas_id, nama_siswa
    ");
    $stmt_siswa->bind_param($types, ...$kelas_ids);
    $stmt_siswa->execute();
    $res_siswa = $stmt_siswa->get_result();
    while ($row = $res_siswa->fetch_assoc()) {
        $siswa_per_kelas[$row['kelas_id']][] = $row;
    }
}

// Ambil rekap absensi
$stmt = $conn->prepare("
    SELECT
        absensi.siswa_id,
        absensi.status,
        COUNT(*) as total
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

// Set header untuk download Excel
$filename = "Rekap_Absensi_{$nama_bulan}_{$filter_tahun}.xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// BOM untuk UTF-8 supaya Excel tidak salah encode
echo "\xEF\xBB\xBF";
?>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="UTF-8">
<style>
    body { font-family: Arial, sans-serif; font-size: 11pt; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #aaa; padding: 5px 10px; }
    th { background: #2c3e50; color: white; text-align: center; }
    .section-header { background: #3498db; color: white; font-weight: bold; }
    .hadir { background: #eafaf1; color: #27ae60; text-align: center; font-weight: bold; }
    .izin  { background: #fef9e7; color: #e67e22; text-align: center; font-weight: bold; }
    .sakit { background: #eaf4ff; color: #2980b9; text-align: center; font-weight: bold; }
    .alfa  { background: #fdecea; color: #e74c3c; text-align: center; font-weight: bold; }
    .total { background: #f0f0f0; text-align: center; font-weight: bold; }
    .info  { margin-bottom: 10px; font-size: 12pt; }
    .title { font-size: 16pt; font-weight: bold; margin-bottom: 4px; }
</style>
</head>
<body>

<p class="title">REKAP ABSENSI SISWA</p>
<table style="border:none; width:auto;">
    <tr><td style="border:none; padding:2px 6px;">Guru</td><td style="border:none;">: <?php echo htmlspecialchars($nama_guru); ?></td></tr>
    <tr><td style="border:none; padding:2px 6px;">Periode</td><td style="border:none;">: <?php echo "$nama_bulan $filter_tahun"; ?></td></tr>
    <tr><td style="border:none; padding:2px 6px;">Tanggal Cetak</td><td style="border:none;">: <?php echo date('d F Y'); ?></td></tr>
</table>

<br>

<?php
$no_kelas = 1;
foreach($kelas_rows as $kelas):
    $nama_kelas = htmlspecialchars($kelas['nama_kelas']);
?>
<p style="font-weight:bold; font-size:13pt;">Kelas <?php echo $nama_kelas; ?></p>
<table>
    <thead>
        <tr>
            <th style="width:40px;">No</th>
            <th style="min-width:200px; text-align:left;">Nama Siswa</th>
            <th style="width:70px;">Hadir</th>
            <th style="width:70px;">Izin</th>
            <th style="width:70px;">Sakit</th>
            <th style="width:70px;">Alfa</th>
            <th style="width:70px;">Total</th>
        </tr>
    </thead>
    <tbody>
    <?php
    $no = 1;
    foreach($siswa_per_kelas[$kelas['id_kelas']] ?? [] as $s):
        $stat = array_merge(
            ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0],
            $rekap_all[$s['id_siswa']] ?? []
        );
        $total = array_sum($stat);
    ?>
    <tr>
        <td style="text-align:center;"><?php echo $no++; ?></td>
        <td><?php echo htmlspecialchars($s['nama_siswa']); ?></td>
        <td class="hadir"><?php echo $stat['hadir']; ?></td>
        <td class="izin"><?php echo $stat['izin']; ?></td>
        <td class="sakit"><?php echo $stat['sakit']; ?></td>
        <td class="alfa"><?php echo $stat['alfa']; ?></td>
        <td class="total"><?php echo $total; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<br>
<?php $no_kelas++; endforeach; ?>

</body>
</html>