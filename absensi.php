<?php
session_start();
include "config/koneksi.php";
include "config/absensi_helper.php";
require 'auth.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'guru') {
    header("location:login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("location:guru.php");
    exit;
}

$id_jadwal = $_GET['id'];
$mode      = $_GET['mode'] ?? 'lihat';
$tanggal   = $_GET['tanggal'] ?? date('Y-m-d');

// ── Cek hari libur ───────────────────────────────────────────
$cek_libur = $conn->prepare("SELECT keterangan, jenis FROM hari_libur WHERE tanggal = ?");
$cek_libur->bind_param("s", $tanggal);
$cek_libur->execute();
$info_libur = $cek_libur->get_result()->fetch_assoc();

// ── Ambil info jadwal ────────────────────────────────────────
$stmt = $conn->prepare("
    SELECT jadwal.*, kelas.nama_kelas, guru.nama_guru, jadwal.mata_pelajaran AS mapel
    FROM jadwal
    JOIN kelas ON jadwal.kelas_id = kelas.id_kelas
    JOIN guru  ON jadwal.guru_id  = guru.id_guru
    WHERE id_jadwal = ?
");
$stmt->bind_param("s", $id_jadwal);
$stmt->execute();
$j = $stmt->get_result()->fetch_assoc();

if (!$j) { header("location:guru.php"); exit; }

$kelas_id = $j['kelas_id'];

// ── VALIDASI HARI ────────────────────────────────────────────
// Cocokkan hari jadwal dengan hari dari tanggal yang dipilih
$hari_tanggal = namaHari($tanggal); // fungsi dari absensi_helper
$hari_jadwal  = $j['hari'];
$salah_hari   = ($hari_tanggal !== $hari_jadwal);

// ── Cek sudah absen? ─────────────────────────────────────────
$cek_stmt = $conn->prepare("SELECT COUNT(*) as total FROM absensi WHERE jadwal_id = ? AND tanggal = ?");
$cek_stmt->bind_param("ss", $id_jadwal, $tanggal);
$cek_stmt->execute();
$sudah_absen = $cek_stmt->get_result()->fetch_assoc()['total'] > 0;

$pesan = "";

// ── SIMPAN absensi baru ──────────────────────────────────────
if (isset($_POST['simpan']) && !$sudah_absen && !$info_libur && !$salah_hari) {
    csrf_verify();
    $tgl       = $_POST['tanggal'];
    $siswa_ids = $_POST['siswa_id'];
    $statuses  = $_POST['status'];
    $now_time  = date('H:i:s'); // jam saat guru klik simpan

    $ins = $conn->prepare("INSERT INTO absensi (siswa_id, jadwal_id, tanggal, status, jam_masuk) VALUES (?, ?, ?, ?, ?)");
    for ($i = 0; $i < count($siswa_ids); $i++) {
        $st = $statuses[$i];
        // jam_masuk hanya diisi kalau status hadir, sisanya NULL
        $jam = ($st === 'hadir') ? $now_time : null;
        $ins->bind_param("sssss", $siswa_ids[$i], $id_jadwal, $tgl, $st, $jam);
        $ins->execute();
    }
    $sudah_absen = true;
    $pesan       = "success";
    $mode        = "lihat";
    $tanggal     = $tgl;
}

// ── UPDATE absensi ───────────────────────────────────────────
if (isset($_POST['update'])) {
    csrf_verify();
    $tgl = $_POST['tanggal'];

    // Validasi: tanggal yang diedit harus sesuai hari jadwal
    $hari_tgl_update = namaHari($tgl);
    if ($hari_tgl_update !== $hari_jadwal) {
        http_response_code(400);
        die('Tanggal tidak sesuai hari jadwal. Aksi dibatalkan.');
    }
    $siswa_ids = $_POST['siswa_id'];
    $statuses  = $_POST['status'];

    $upd = $conn->prepare("UPDATE absensi SET status = ?, jam_masuk = ? WHERE siswa_id = ? AND jadwal_id = ? AND tanggal = ?");
    for ($i = 0; $i < count($siswa_ids); $i++) {
        $st = $statuses[$i];
        // Saat edit: kalau diubah ke hadir dan jam_masuk belum ada, catat sekarang
        // Kalau diubah ke selain hadir, hapus jam_masuk
        $jam = ($st === 'hadir') ? date('H:i:s') : null;

        // Tapi kalau sudah hadir dan jam_masuk sudah ada sebelumnya, pertahankan
        // (ambil jam_masuk lama)
        $cek_jam = $conn->prepare("SELECT jam_masuk FROM absensi WHERE siswa_id=? AND jadwal_id=? AND tanggal=?");
        $cek_jam->bind_param("sss", $siswa_ids[$i], $id_jadwal, $tgl);
        $cek_jam->execute();
        $lama = $cek_jam->get_result()->fetch_assoc();
        if ($st === 'hadir' && !empty($lama['jam_masuk'])) {
            $jam = $lama['jam_masuk']; // pertahankan jam masuk asli
        }

        $upd->bind_param("sssss", $st, $jam, $siswa_ids[$i], $id_jadwal, $tgl);
        $upd->execute();
    }
    $pesan = "updated";
    $mode  = "lihat";
}

// ── Ambil status tersimpan ───────────────────────────────────
$status_map    = [];
$jam_masuk_map = [];
if ($sudah_absen) {
    $sm = $conn->prepare("SELECT siswa_id, status, jam_masuk FROM absensi WHERE jadwal_id = ? AND tanggal = ?");
    $sm->bind_param("ss", $id_jadwal, $tanggal);
    $sm->execute();
    $res = $sm->get_result();
    while ($r = $res->fetch_assoc()) {
        $status_map[$r['siswa_id']]    = $r['status'];
        $jam_masuk_map[$r['siswa_id']] = $r['jam_masuk'];
    }
}

// ── Riwayat pertemuan ────────────────────────────────────────
$riwayat_stmt = $conn->prepare("
    SELECT tanggal, COUNT(*) as jumlah_siswa
    FROM absensi WHERE jadwal_id = ?
    GROUP BY tanggal ORDER BY tanggal DESC
");
$riwayat_stmt->bind_param("s", $id_jadwal);
$riwayat_stmt->execute();
$riwayat_rows    = $riwayat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$total_pertemuan = count($riwayat_rows);

// Helper tampil jam
function tampilJam(?string $jam): string {
    if (!$jam) return '-';
    return substr($jam, 0, 5); // HH:MM
}

// Apakah tanggal yang dipilih adalah hari ini?
$adalah_hari_ini = ($tanggal === date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<title>Absensi Siswa</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.info-jadwal{background:white;border-radius:12px;padding:16px 20px;margin-bottom:20px;box-shadow:0 3px 10px rgba(0,0,0,.08);display:flex;gap:20px;flex-wrap:wrap;align-items:center}
.info-item{display:flex;align-items:center;gap:8px;font-size:14px;color:#555}
.info-item i{color:#3498db;width:16px}
.info-item strong{color:#2c3e50}
.tanggal-bar{background:white;border-radius:12px;padding:16px 20px;margin-bottom:20px;box-shadow:0 3px 10px rgba(0,0,0,.08);display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.tanggal-bar label{font-weight:bold;font-size:14px;color:#555;white-space:nowrap}
.tanggal-bar input[type="date"]{padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px}
.tanggal-bar button{padding:8px 16px;background:#3498db;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px}
.tanggal-bar button:hover{background:#2980b9}
.sudah-absen{background:#eafaf1;border:1px solid #2ecc71;color:#27ae60;padding:14px 20px;border-radius:10px;margin-bottom:20px;font-size:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.alert-success{background:#2ecc71;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;font-size:14px}
.alert-updated{background:#3498db;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;font-size:14px}
.alert-libur{background:#f39c12;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;font-size:14px;display:flex;align-items:center;gap:10px}

/* Alert validasi hari */
.alert-salah-hari{
    background:#fdecea;border:1px solid #f1948a;color:#c0392b;
    padding:18px 20px;border-radius:12px;margin-bottom:20px;
    display:flex;align-items:flex-start;gap:14px;
}
.alert-salah-hari .icon{font-size:26px;flex-shrink:0;margin-top:2px;}
.alert-salah-hari h4{margin:0 0 5px;font-size:15px;}
.alert-salah-hari p{margin:0;font-size:13px;line-height:1.5;}
.alert-salah-hari .hari-chip{
    display:inline-block;background:#e74c3c;color:white;
    padding:2px 10px;border-radius:12px;font-size:13px;font-weight:bold;
}

/* Tabel absensi */
.nama-siswa{font-weight:500;color:#2c3e50}
.no-col{color:#aaa;font-size:13px;width:40px}
.btn-edit-absen{background:#f39c12;color:white;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px}
.btn-edit-absen:hover{background:#e67e22}
.btn-batal{background:none;color:#888;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px;border:1px solid #ddd;margin-left:8px}
.btn-batal:hover{background:#f4f6f9}
.action-bar{display:flex;gap:10px;margin-top:15px}
.section-title{font-size:15px;font-weight:bold;color:#2c3e50;margin-bottom:12px;display:flex;align-items:center;gap:8px}
.riwayat-section{margin-top:30px}
.riwayat-list{background:white;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);overflow:hidden}
.riwayat-item{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #f0f0f0;font-size:14px;flex-wrap:wrap;gap:8px}
.riwayat-item:last-child{border-bottom:none}
.riwayat-item:hover{background:#f8f9fa}
.riwayat-tgl{font-weight:500;color:#2c3e50;min-width:130px}
.badge-hadir{background:#eafaf1;color:#27ae60;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-izin{background:#fef9e7;color:#e67e22;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-sakit{background:#eaf4ff;color:#2980b9;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold}
.badge-alfa,.badge-alpha{background:#fdecea;color:#e74c3c;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold}

/* Jam masuk badge */
.badge-jam{
    background:#eafaf1;color:#1e8449;
    padding:3px 10px;border-radius:20px;
    font-size:12px;font-weight:bold;
    display:inline-flex;align-items:center;gap:5px;
}
.badge-jam i{font-size:11px;}

/* Status selector baru */
.status-group{display:flex;gap:6px;flex-wrap:wrap;}
.status-radio{display:none;}
.status-label{
    padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600;
    border:2px solid #ddd;cursor:pointer;transition:all 0.15s;
    background:white;color:#888;
}
.status-radio:checked + .status-label{border-color:transparent;}
.status-radio[value="hadir"]:checked + .status-label{background:#eafaf1;color:#27ae60;border-color:#27ae60;}
.status-radio[value="izin"]:checked  + .status-label{background:#fef9e7;color:#e67e22;border-color:#e67e22;}
.status-radio[value="sakit"]:checked + .status-label{background:#eaf4ff;color:#2980b9;border-color:#2980b9;}
.status-radio[value="alfa"]:checked  + .status-label{background:#fdecea;color:#e74c3c;border-color:#e74c3c;}
.status-label:hover{background:#f5f5f5;border-color:#bbb;}
/* Aktif state (via JS) */
.status-btn.aktif[data-val="hadir"]{background:#eafaf1;color:#27ae60;border-color:#27ae60;}
.status-btn.aktif[data-val="izin"] {background:#fef9e7;color:#e67e22;border-color:#e67e22;}
.status-btn.aktif[data-val="sakit"]{background:#eaf4ff;color:#2980b9;border-color:#2980b9;}
.status-btn.aktif[data-val="alfa"] {background:#fdecea;color:#e74c3c;border-color:#e74c3c;}

/* Live clock */
.live-clock{
    margin-left:auto;font-size:13px;color:#2c3e50;
    display:flex;align-items:center;gap:6px;
    background:#eaf4ff;padding:5px 14px;border-radius:20px;
}
.live-clock i{color:#2980b9;}
#clock{font-weight:bold;font-size:14px;color:#1a5276;}
</style>
</head>
<body class="staff-bg">

<div class="navbar">
    <a href="guru.php" class="navbar-brand"><i class="fas fa-school"></i><span>Sistem Sekolah</span></a>

<button class="navbar-burger" id="navBurger" onclick="toggleNavMobile()" aria-label="Menu">
    <span></span>
    <span></span>
    <span></span>
</button>
<script>
if (!window._navBurgerInit) {
    window._navBurgerInit = true;
    function toggleNavMobile() {
        document.getElementById('navMenu').classList.toggle('open');
        document.getElementById('navBurger').classList.toggle('active');
    }
    document.addEventListener('click', function(e) {
        var navbar = document.querySelector('.navbar');
        if (navbar && !navbar.contains(e.target)) {
            var m = document.getElementById('navMenu');
            var b = document.getElementById('navBurger');
            if (m) m.classList.remove('open');
            if (b) b.classList.remove('active');
        }
    });
}
</script>
    <div class="navbar-menu" id="navMenu">
        <a href="guru.php"><i class="fas fa-arrow-left"></i> Kembali</a>
        <a href="logout.php" class="navbar-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="container">
    <div class="top-bar">
        <h2><i class="fas fa-clipboard-check"></i> Absensi Siswa</h2>
    </div>

    <!-- Info jadwal -->
    <div class="info-jadwal">
        <div class="info-item"><i class="fas fa-users"></i><span>Kelas <strong><?= htmlspecialchars($j['nama_kelas']) ?></strong></span></div>
        <div class="info-item"><i class="fas fa-book"></i><span><strong><?= htmlspecialchars($j['mapel']) ?></strong></span></div>
        <div class="info-item"><i class="fas fa-calendar"></i><span>Setiap <strong><?= htmlspecialchars($j['hari']) ?></strong></span></div>
        <div class="info-item"><i class="fas fa-clock"></i><span><strong><?= substr($j['jam_mulai'],0,5) ?> – <?= substr($j['jam_selesai'],0,5) ?></strong></span></div>
    </div>

    <!-- Pilih tanggal + live clock -->
    <form method="GET" class="tanggal-bar">
        <input type="hidden" name="id" value="<?= htmlspecialchars($id_jadwal) ?>">
        <label><i class="fas fa-calendar-day"></i> Pilih Tanggal:</label>
        <input type="date" name="tanggal" value="<?= $tanggal ?>" max="<?= date('Y-m-d') ?>">
        <button type="submit"><i class="fas fa-search"></i> Lihat</button>
        <?php if($adalah_hari_ini): ?>
        <div class="live-clock">
            <i class="fas fa-clock"></i> <span id="clock">--:--:--</span>
        </div>
        <?php else: ?>
        <span style="margin-left:auto;font-size:13px;color:#888;"><?= date('l, d F Y', strtotime($tanggal)) ?></span>
        <?php endif; ?>
    </form>

    <?php
    // ── Pesan & alert ──────────────────────────────────────────
    if ($info_libur): ?>
    <div class="alert-libur">
        <i class="fas fa-calendar-times" style="font-size:20px;"></i>
        <div>
            <strong>Hari Libur — <?= htmlspecialchars($info_libur['keterangan']) ?></strong><br>
            <small>Jenis: <?= $info_libur['jenis'] == 'nasional' ? 'Libur Nasional' : 'Libur Sekolah' ?> · Absensi tidak dapat diinput pada hari libur.</small>
        </div>
    </div>

    <?php elseif ($salah_hari && !$sudah_absen): ?>
    <!-- VALIDASI HARI: Tanggal tidak cocok dengan jadwal -->
    <div class="alert-salah-hari">
        <div class="icon"><i class="fas fa-calendar-times"></i></div>
        <div>
            <h4>Tanggal Tidak Sesuai Jadwal</h4>
            <p>
                Jadwal mata pelajaran <strong><?= htmlspecialchars($j['mapel']) ?></strong> ini hanya berlangsung setiap
                <span class="hari-chip"><?= htmlspecialchars($hari_jadwal) ?></span>.
                Tanggal yang kamu pilih adalah hari <span class="hari-chip"><?= $hari_tanggal ?></span>.
            </p>
            <p style="margin-top:8px;">
                Pilih tanggal yang jatuh pada hari <strong><?= htmlspecialchars($hari_jadwal) ?></strong> untuk mengisi absensi.
            </p>
        </div>
    </div>

    <?php elseif ($pesan == "success"): ?>
    <div class="alert-success"><i class="fas fa-check-circle"></i> Absensi tanggal <?= date('d F Y', strtotime($tanggal)) ?> berhasil disimpan! Jam masuk tercatat untuk siswa yang hadir.</div>

    <?php elseif ($pesan == "updated"): ?>
    <div class="alert-updated"><i class="fas fa-check-circle"></i> Absensi berhasil diupdate!</div>
    <?php endif; ?>

    <?php if ($sudah_absen && $mode == "lihat" && !$info_libur): ?>
    <div class="sudah-absen">
        <span><i class="fas fa-info-circle"></i> Absensi tanggal <?= date('d F Y', strtotime($tanggal)) ?> sudah diisi.</span>
        <a href="absensi.php?id=<?= $id_jadwal ?>&tanggal=<?= $tanggal ?>&mode=edit" class="btn-edit-absen"><i class="fas fa-edit"></i> Edit Absensi</a>
    </div>
    <?php endif; ?>

    <?php
    // Tampilkan tabel jika: tidak libur, hari valid (atau sudah absen = lihat riwayat hari lain OK)
    $boleh_tampil = !$info_libur && (!$salah_hari || $sudah_absen);
    if ($boleh_tampil): ?>
    <form method="POST">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="tanggal" value="<?= $tanggal ?>">
    <table>
        <thead>
            <tr>
                <th style="width:40px">No</th>
                <th>Nama Siswa</th>
                <th>Status</th>
                <?php if($sudah_absen): ?>
                <th style="width:110px; text-align:center;">Jam Masuk</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php
        $no = 1;
        $siswa_list = $conn->prepare("SELECT id_siswa, nama_siswa FROM siswa WHERE kelas_id = ? ORDER BY nama_siswa");
        $siswa_list->bind_param("s", $kelas_id);
        $siswa_list->execute();
        $siswa_result = $siswa_list->get_result();

        while ($s = $siswa_result->fetch_assoc()):
            $status_tersimpan = $status_map[$s['id_siswa']] ?? 'hadir';
            $jam_tersimpan    = $jam_masuk_map[$s['id_siswa']] ?? null;
            // Normalisasi alpha → alfa
            if($status_tersimpan === 'alpha') $status_tersimpan = 'alfa';
        ?>
        <tr>
            <td class="no-col"><?= $no++ ?></td>
            <td>
                <span class="nama-siswa"><?= htmlspecialchars($s['nama_siswa']) ?></span>
                <input type="hidden" name="siswa_id[]" value="<?= htmlspecialchars($s['id_siswa']) ?>">
            </td>
            <td>
                <?php if ($sudah_absen && $mode == "lihat"): ?>
                    <?php
                    // Tampilan: hadir = jam masuk, lainnya = badge status
                    if($status_tersimpan === 'hadir'): ?>
                        <span class="badge-jam"><i class="fas fa-sign-in-alt"></i> <?= tampilJam($jam_tersimpan) ?></span>
                    <?php else: ?>
                        <span class="badge-<?= $status_tersimpan ?>"><?= ucfirst($status_tersimpan) ?></span>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Mode input: select tersembunyi + tombol visual -->
                    <div class="status-group" id="grp_<?= $s['id_siswa'] ?>">
                        <?php foreach (['hadir','izin','sakit','alfa'] as $opt):
                            $aktif = ($opt === $status_tersimpan) ? 'aktif' : '';
                            $label_text = ($opt === 'hadir') ? '<i class="fas fa-sign-in-alt"></i> Hadir (catat jam)' : ucfirst($opt);
                        ?>
                        <button type="button"
                                class="status-label status-btn <?= $aktif ?>"
                                data-siswa="<?= $s['id_siswa'] ?>"
                                data-val="<?= $opt ?>"
                                onclick="pilihStatus(this)">
                            <?= $label_text ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <!-- Hidden input yang dikirim ke PHP -->
                    <input type="hidden" name="status[]" id="hid_<?= $s['id_siswa'] ?>" value="<?= $status_tersimpan ?>">
                <?php endif; ?>
            </td>
            <?php if($sudah_absen): ?>
            <td style="text-align:center;">
                <?php if($status_tersimpan === 'hadir' && $jam_tersimpan): ?>
                    <span style="font-size:13px;color:#888;"><?= tampilJam($jam_tersimpan) ?></span>
                <?php else: ?>
                    <span style="color:#ddd;">–</span>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <?php
    // Perbaiki nama field status dari radio group
    // Radio name="status[id_siswa][]" perlu dikonversi → kita pakai name="status[]" dengan urutan
    // Tapi untuk menghindari masalah urutan, lebih aman pakai select tersembunyi + JS
    // Sebenarnya kita perlu fix struktur POST — pakai select biasa untuk mode edit, radio untuk tampilan
    ?>

    <div class="action-bar">
        <?php if (!$sudah_absen && !$salah_hari): ?>
            <button type="submit" name="simpan" class="btn" style="width:auto;padding:10px 24px;">
                <i class="fas fa-clock"></i> Simpan & Catat Jam Masuk
            </button>
        <?php elseif ($mode == "edit"): ?>
            <button type="submit" name="update" class="btn" style="width:auto;padding:10px 24px;">
                <i class="fas fa-save"></i> Update Absensi
            </button>
            <a href="absensi.php?id=<?= $id_jadwal ?>&tanggal=<?= $tanggal ?>" class="btn-batal">Batal</a>
        <?php endif; ?>
    </div>
    </form>
    <?php endif; ?>

    <!-- Riwayat pertemuan -->
    <div class="riwayat-section">
        <div class="section-title"><i class="fas fa-history"></i> Riwayat Absensi (<?= $total_pertemuan ?> Pertemuan)</div>
        <div class="riwayat-list">
        <?php if (empty($riwayat_rows)): ?>
            <div class="riwayat-item" style="color:#aaa;"><i class="fas fa-inbox"></i> Belum ada riwayat absensi</div>
        <?php else:
            $counter = $total_pertemuan;
            foreach ($riwayat_rows as $r): ?>
            <div class="riwayat-item">
                <span class="riwayat-tgl"><i class="fas fa-calendar-check" style="color:#3498db;"></i> <?= date('d F Y', strtotime($r['tanggal'])) ?></span>
                <span style="color:#aaa;font-size:12px;"><?= namaHari($r['tanggal']) ?> · Pertemuan ke-<?= $counter-- ?></span>
                <span style="font-size:12px;color:#888;"><?= $r['jumlah_siswa'] ?> siswa</span>
                <a href="absensi.php?id=<?= $id_jadwal ?>&tanggal=<?= $r['tanggal'] ?>" class="btn-edit-absen" style="font-size:12px;padding:4px 12px;"><i class="fas fa-eye"></i> Lihat</a>
            </div>
            <?php endforeach;
        endif; ?>
        </div>
    </div>
</div>

<script>
// Live clock
function updateClock() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2,'0');
    const mm = String(now.getMinutes()).padStart(2,'0');
    const ss = String(now.getSeconds()).padStart(2,'0');
    const el = document.getElementById('clock');
    if(el) el.textContent = `${hh}:${mm}:${ss}`;
}
updateClock();
setInterval(updateClock, 1000);

// Pilih status via tombol visual
function pilihStatus(btn) {
    const siswaId = btn.dataset.siswa;
    const val     = btn.dataset.val;

    // Reset semua tombol di grup ini
    document.querySelectorAll(`#grp_${siswaId} .status-btn`).forEach(b => b.classList.remove('aktif'));

    // Aktifkan tombol yang diklik
    btn.classList.add('aktif');

    // Update hidden input
    document.getElementById('hid_' + siswaId).value = val;
}
</script>
</body>
</html>