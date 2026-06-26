<?php
/**
 * absensi_helper.php
 * Fungsi-fungsi pembantu untuk sistem absensi
 */

/**
 * Hitung status absensi harian dari kumpulan status mapel pada satu hari.
 * Logika:
 *   - Ada minimal 1 "hadir"  → Hadir
 *   - Semua "alfa"           → Alfa
 *   - Tidak ada hadir, ada "izin" → Izin
 *   - Tidak ada hadir, ada "sakit" → Sakit
 *   - Tidak ada data         → null
 */
function hitungStatusHarian(array $statusList): ?string
{
    if (empty($statusList)) return null;

    if (in_array('hadir', $statusList)) return 'hadir';
    if (in_array('izin',  $statusList)) return 'izin';
    if (in_array('sakit', $statusList)) return 'sakit';
    return 'alfa';
}

/**
 * Ambil semua tanggal libur dalam rentang bulan/tahun tertentu.
 * Return: [ 'Y-m-d' => ['keterangan'=>..., 'jenis'=>...], ... ]
 */
function getHariLiburBulan($conn, int $bulan, int $tahun): array
{
    $libur = [];
    $stmt = $conn->prepare("
        SELECT tanggal, keterangan, jenis
        FROM hari_libur
        WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?
    ");
    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $libur[$r['tanggal']] = ['keterangan' => $r['keterangan'], 'jenis' => $r['jenis']];
    }
    return $libur;
}

/**
 * Hitung jumlah hari efektif (tidak termasuk Sabtu/Minggu dan hari libur)
 * dalam sebulan.
 */
function hitungHariEfektif(int $bulan, int $tahun, array $hariLibur): int
{
    $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
    $efektif = 0;
    for ($d = 1; $d <= $jumlahHari; $d++) {
        $tgl   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
        $dayow = date('N', strtotime($tgl)); // 1=Sen ... 7=Min
        if ($dayow >= 6) continue;           // skip Sabtu & Minggu
        if (isset($hariLibur[$tgl])) continue;
        $efektif++;
    }
    return $efektif;
}

/**
 * Hitung persentase kehadiran.
 * $hadir  = jumlah hari hadir
 * $total  = jumlah hari efektif
 */
function hitungPersen(int $hadir, int $total): float
{
    if ($total === 0) return 0;
    return round(($hadir / $total) * 100, 1);
}

/**
 * Warna badge berdasarkan status.
 */
function badgeStatus(string $status): string
{
    return match($status) {
        'hadir' => 'badge-hadir',
        'izin'  => 'badge-izin',
        'sakit' => 'badge-sakit',
        'alfa'  => 'badge-alfa',
        default => 'badge-abu',
    };
}

/**
 * Label singkat status (1 huruf).
 */
function labelStatusSingkat(?string $status): string
{
    return match($status) {
        'hadir' => 'H',
        'izin'  => 'I',
        'sakit' => 'S',
        'alfa'  => 'A',
        default => '·',
    };
}

/**
 * Nama bulan Indonesia.
 */
function namaBulan(int $bulan): string
{
    $list = [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
        5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
        9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
    ];
    return $list[$bulan] ?? '';
}

/**
 * Nama hari Indonesia dari tanggal 'Y-m-d'.
 */
function namaHari(string $tanggal): string
{
    $map = [
        'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu',
        'Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu','Sunday'=>'Minggu'
    ];
    return $map[date('l', strtotime($tanggal))] ?? '';
}