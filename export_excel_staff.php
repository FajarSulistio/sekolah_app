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

// Ambil semua kelas
$kelas_rows = [];
$res_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas");
while ($row = mysqli_fetch_assoc($res_kelas)) {
    $kelas_rows[] = $row;
}

// Ambil semua siswa per kelas
$siswa_per_kelas = [];
$res_siswa = mysqli_query($conn, "SELECT id_siswa, nama_siswa, kelas_id FROM siswa ORDER BY kelas_id, nama_siswa");
while ($row = mysqli_fetch_assoc($res_siswa)) {
    $siswa_per_kelas[$row['kelas_id']][] = $row;
}

// Jumlah hari dalam bulan yang dipilih
$filter_bulan_int = (int)$filter_bulan;
$jumlah_hari = (int)date('t', mktime(0, 0, 0, $filter_bulan_int, 1, $filter_tahun));

// Mapping status -> kode singkat yang ditampilkan di grid harian
$status_kode = [
    'hadir' => 'H',
    'izin'  => 'I',
    'sakit' => 'S',
    'alfa'  => 'A',
    'alpha' => 'A',
];

// Ambil absensi per tanggal (dari absensi_kelas) untuk bulan/tahun ini
$stmt = $conn->prepare("
    SELECT siswa_id, tanggal, status
    FROM absensi_kelas
    WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?
");
$stmt->bind_param("ii", $filter_bulan_int, $filter_tahun);
$stmt->execute();
$result = $stmt->get_result();

// $absensi_harian[siswa_id][tanggal_ke] = 'hadir'/'izin'/'sakit'/'alfa'
// $rekap_all[siswa_id][status] = total (untuk kolom rekap di akhir)
$absensi_harian = [];
$rekap_all = [];
while ($r = $result->fetch_assoc()) {
    $st = trim($r['status']);
    if ($st === 'alpha') $st = 'alfa';
    $tgl = (int)date('j', strtotime($r['tanggal']));

    $absensi_harian[$r['siswa_id']][$tgl] = $st;

    if (!isset($rekap_all[$r['siswa_id']][$st])) {
        $rekap_all[$r['siswa_id']][$st] = 0;
    }
    $rekap_all[$r['siswa_id']][$st]++;
}

// Set header download Excel
$filename = "Absensi_Harian_{$nama_bulan}_{$filter_tahun}.xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// BOM UTF-8
echo "\xEF\xBB\xBF";
?>
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, sans-serif; font-size: 11pt; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #aaa; padding: 5px 10px; }
    th { background: #2c3e50; color: white; text-align: center; }
    .hadir { background: #eafaf1; color: #27ae60; text-align: center; font-weight: bold; }
    .izin  { background: #fef9e7; color: #e67e22; text-align: center; font-weight: bold; }
    .sakit { background: #eaf4ff; color: #2980b9; text-align: center; font-weight: bold; }
    .alfa  { background: #fdecea; color: #e74c3c; text-align: center; font-weight: bold; }
    .total { background: #f0f0f0; text-align: center; font-weight: bold; }
    .title { font-size: 16pt; font-weight: bold; margin-bottom: 4px; }
</style>
</head>
<body>

<p class="title">REKAP ABSENSI HARIAN SISWA</p>
<table style="border:none; width:auto;">
    <tr><td style="border:none; padding:2px 6px;">Periode</td><td style="border:none;">: <?php echo "$nama_bulan $filter_tahun"; ?></td></tr>
    <tr><td style="border:none; padding:2px 6px;">Tanggal Cetak</td><td style="border:none;">: <?php echo date('d F Y'); ?></td></tr>
    <tr><td style="border:none; padding:2px 6px;">Diekstrak oleh</td><td style="border:none;">: Staff (<?php echo htmlspecialchars($_SESSION['username']); ?>)</td></tr>
</table>
<br>

<?php foreach ($kelas_rows as $kelas): ?>
<p style="font-weight:bold; font-size:13pt;">Kelas <?php echo htmlspecialchars($kelas['nama_kelas']); ?></p>
<table>
    <thead>
        <tr>
            <th style="width:40px;">No</th>
            <th style="min-width:180px; text-align:left;">Nama Siswa</th>
            <?php for ($d = 1; $d <= $jumlah_hari; $d++): ?>
                <th style="width:26px;"><?php echo $d; ?></th>
            <?php endfor; ?>
            <th style="width:60px;">Hadir</th>
            <th style="width:60px;">Izin</th>
            <th style="width:60px;">Sakit</th>
            <th style="width:60px;">Alfa</th>
            <th style="width:60px;">Total</th>
        </tr>
    </thead>
    <tbody>
    <?php
    $no = 1;
    foreach ($siswa_per_kelas[$kelas['id_kelas']] ?? [] as $s):
        $harian = $absensi_harian[$s['id_siswa']] ?? [];
        $stat = array_merge(
            ['hadir'=>0,'izin'=>0,'sakit'=>0,'alfa'=>0],
            $rekap_all[$s['id_siswa']] ?? []
        );
        $total = array_sum($stat);
    ?>
    <tr>
        <td style="text-align:center;"><?php echo $no++; ?></td>
        <td><?php echo htmlspecialchars($s['nama_siswa']); ?></td>
        <?php for ($d = 1; $d <= $jumlah_hari; $d++):
            $st_hari = $harian[$d] ?? null;
            $kode = $st_hari ? ($status_kode[$st_hari] ?? '') : '';
            $kelas_css = $st_hari ?? '';
        ?>
            <td class="<?php echo $kelas_css; ?>"><?php echo $kode; ?></td>
        <?php endfor; ?>
        <td class="hadir"><?php echo $stat['hadir']; ?></td>
        <td class="izin"><?php echo $stat['izin']; ?></td>
        <td class="sakit"><?php echo $stat['sakit']; ?></td>
        <td class="alfa"><?php echo $stat['alfa']; ?></td>
        <td class="total"><?php echo $total; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p style="font-size:9pt; color:#555;">Keterangan: H = Hadir, I = Izin, S = Sakit, A = Alfa</p>
<br>
<?php endforeach; ?>

</body>
</html>