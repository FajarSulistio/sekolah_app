<?php
session_start();
include "config/koneksi.php";
include "config/absensi_helper.php";
require 'auth.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'siswa') {
    header("location:login.php");
    exit;
}

// Ambil id_siswa dari session (NIS)
$id_sekretaris = $_SESSION['id_siswa'] ?? null;
if (!$id_sekretaris) {
    $nama_user = $_SESSION['username'];
    $cari = $conn->prepare("SELECT id_siswa FROM siswa WHERE nama_siswa = ? LIMIT 1");
    $cari->bind_param("s", $nama_user);
    $cari->execute();
    $row_cari = $cari->get_result()->fetch_assoc();
    $id_sekretaris = $row_cari['id_siswa'] ?? null;
    if ($id_sekretaris) $_SESSION['id_siswa'] = $id_sekretaris;
}

// ── Cek apakah siswa ini adalah sekretaris kelas ─────────────
$cek_sek = $conn->prepare("
    SELECT kelas.id_kelas, kelas.nama_kelas
    FROM kelas
    WHERE kelas.sekretaris_id = ?
");
$cek_sek->bind_param("s", $id_sekretaris);
$cek_sek->execute();
$kelas_info = $cek_sek->get_result()->fetch_assoc();

if (!$kelas_info) {
    // Bukan sekretaris, redirect ke dashboard murid
    header("location:murid.php");
    exit;
}

$kelas_id   = $kelas_info['id_kelas'];
$nama_kelas = $kelas_info['nama_kelas'];

// Info diri sekretaris
$info_sek = $conn->prepare("SELECT nama_siswa FROM siswa WHERE id_siswa = ?");
$info_sek->bind_param("s", $id_sekretaris);
$info_sek->execute();
$nama_sekretaris = $info_sek->get_result()->fetch_assoc()['nama_siswa'];

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$mode    = $_GET['mode'] ?? 'lihat';
$pesan   = '';

// ── Cek hari libur ────────────────────────────────────────────
$cek_libur = $conn->prepare("SELECT keterangan, jenis FROM hari_libur WHERE tanggal = ?");
$cek_libur->bind_param("s", $tanggal);
$cek_libur->execute();
$info_libur = $cek_libur->get_result()->fetch_assoc();

// ── Hari ini / validasi weekend ──────────────────────────────
$day_num = (int) date('N', strtotime($tanggal)); // 1=Sen, 7=Min
$adalah_weekend = ($day_num >= 6);

// ── Cek sudah absen hari ini? ─────────────────────────────────
$cek_sudah = $conn->prepare("SELECT COUNT(*) as total FROM absensi_kelas WHERE kelas_id = ? AND tanggal = ?");
$cek_sudah->bind_param("is", $kelas_id, $tanggal);
$cek_sudah->execute();
$sudah_absen = $cek_sudah->get_result()->fetch_assoc()['total'] > 0;

// ── SIMPAN absensi kelas ──────────────────────────────────────
if (isset($_POST['simpan']) && !$sudah_absen && !$info_libur && !$adalah_weekend) {
    csrf_verify();
    $tgl       = $_POST['tanggal'];
    $siswa_ids = $_POST['siswa_id'];
    $statuses  = $_POST['status'];

    $ins = $conn->prepare("
        INSERT INTO absensi_kelas (kelas_id, siswa_id, tanggal, status, dicatat_oleh)
        VALUES (?, ?, ?, ?, ?)
    ");
    for ($i = 0; $i < count($siswa_ids); $i++) {
        $ins->bind_param("issss", $kelas_id, $siswa_ids[$i], $tgl, $statuses[$i], $id_sekretaris);
        $ins->execute();
    }
    $sudah_absen = true;
    $pesan = 'success';
    $mode  = 'lihat';
    $tanggal = $tgl;
}

// ── UPDATE absensi kelas ──────────────────────────────────────
if (isset($_POST['update'])) {
    csrf_verify();
    $tgl       = $_POST['tanggal'];
    $siswa_ids = $_POST['siswa_id'];
    $statuses  = $_POST['status'];

    $upd = $conn->prepare("
        UPDATE absensi_kelas SET status = ?, dicatat_oleh = ?
        WHERE kelas_id = ? AND siswa_id = ? AND tanggal = ?
    ");
    for ($i = 0; $i < count($siswa_ids); $i++) {
        $upd->bind_param("ssiis", $statuses[$i], $id_sekretaris, $kelas_id, $siswa_ids[$i], $tgl);

        // gunakan siswa_id string
        $upd2 = $conn->prepare("
            UPDATE absensi_kelas SET status = ?, dicatat_oleh = ?
            WHERE kelas_id = ? AND siswa_id = ? AND tanggal = ?
        ");
        $upd2->bind_param("ssiss", $statuses[$i], $id_sekretaris, $kelas_id, $siswa_ids[$i], $tgl);
        $upd2->execute();
    }
    $pesan = 'updated';
    $mode  = 'lihat';
}

// ── Ambil status tersimpan ────────────────────────────────────
$status_map = [];
if ($sudah_absen) {
    $sm = $conn->prepare("SELECT siswa_id, status FROM absensi_kelas WHERE kelas_id = ? AND tanggal = ?");
    $sm->bind_param("is", $kelas_id, $tanggal);
    $sm->execute();
    $res = $sm->get_result();
    while ($r = $res->fetch_assoc()) {
        $status_map[$r['siswa_id']] = $r['status'];
    }
}

// ── Daftar siswa kelas ────────────────────────────────────────
$stmt_siswa = $conn->prepare("SELECT id_siswa, nama_siswa FROM siswa WHERE kelas_id = ? ORDER BY nama_siswa");
$stmt_siswa->bind_param("i", $kelas_id);
$stmt_siswa->execute();
$daftar_siswa = $stmt_siswa->get_result()->fetch_all(MYSQLI_ASSOC);

// ── Riwayat absensi kelas ─────────────────────────────────────
$riwayat_stmt = $conn->prepare("
    SELECT tanggal, COUNT(*) as jumlah
    FROM absensi_kelas WHERE kelas_id = ?
    GROUP BY tanggal ORDER BY tanggal DESC
    LIMIT 20
");
$riwayat_stmt->bind_param("i", $kelas_id);
$riwayat_stmt->execute();
$riwayat_rows = $riwayat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$adalah_hari_ini = ($tanggal === date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<title>Absensi Kelas</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.info-sek{background:linear-gradient(135deg,#2c3e50,#34495e);color:white;border-radius:14px;padding:18px 22px;margin-bottom:20px;display:flex;align-items:center;gap:14px;}
.info-sek .icon{font-size:28px;opacity:.9;}
.info-sek h3{margin:0 0 3px;font-size:16px;}
.info-sek p{margin:0;font-size:13px;opacity:.8;}
.tanggal-bar{background:white;border-radius:12px;padding:16px 20px;margin-bottom:20px;box-shadow:0 3px 10px rgba(0,0,0,.08);display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
.tanggal-bar label{font-weight:bold;font-size:14px;color:#555;}
.tanggal-bar input[type="date"]{padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px;}
.tanggal-bar button{padding:8px 16px;background:#3498db;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px;}
.live-clock{margin-left:auto;font-size:13px;color:#2c3e50;display:flex;align-items:center;gap:6px;background:#eaf4ff;padding:5px 14px;border-radius:20px;}
.live-clock i{color:#2980b9;}
#clock{font-weight:bold;font-size:14px;color:#1a5276;}
.sudah-absen{background:#eafaf1;border:1px solid #2ecc71;color:#27ae60;padding:14px 20px;border-radius:10px;margin-bottom:20px;font-size:14px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.alert-success{background:#2ecc71;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;}
.alert-updated{background:#3498db;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;}
.alert-libur{background:#f39c12;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
.alert-weekend{background:#95a5a6;color:white;padding:14px 20px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
.nama-siswa{font-weight:500;color:#2c3e50;}
.no-col{color:#aaa;font-size:13px;}
.btn-edit-absen{background:#f39c12;color:white;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px;}
.btn-edit-absen:hover{background:#e67e22;}
.btn-batal{background:none;color:#888;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px;border:1px solid #ddd;margin-left:8px;}
.action-bar{display:flex;gap:10px;margin-top:15px;}
.status-group{display:flex;gap:6px;flex-wrap:wrap;}
.status-label{padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600;border:2px solid #ddd;cursor:pointer;background:white;color:#888;}
.status-btn.aktif[data-val="hadir"]{background:#eafaf1;color:#27ae60;border-color:#27ae60;}
.status-btn.aktif[data-val="izin"]{background:#fef9e7;color:#e67e22;border-color:#e67e22;}
.status-btn.aktif[data-val="sakit"]{background:#eaf4ff;color:#2980b9;border-color:#2980b9;}
.status-btn.aktif[data-val="alfa"]{background:#fdecea;color:#e74c3c;border-color:#e74c3c;}
.status-label:hover{background:#f5f5f5;border-color:#bbb;}
.badge-hadir{background:#eafaf1;color:#27ae60;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold;}
.badge-izin{background:#fef9e7;color:#e67e22;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold;}
.badge-sakit{background:#eaf4ff;color:#2980b9;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold;}
.badge-alfa{background:#fdecea;color:#e74c3c;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:bold;}
.riwayat-section{margin-top:30px;}
.section-title{font-size:15px;font-weight:bold;color:#2c3e50;margin-bottom:12px;display:flex;align-items:center;gap:8px;}
.riwayat-list{background:white;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);overflow:hidden;}
.riwayat-item{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #f0f0f0;font-size:14px;flex-wrap:wrap;gap:8px;}
.riwayat-item:last-child{border-bottom:none;}
.riwayat-item:hover{background:#f8f9fa;}
.btn-absen-semua{background:#27ae60;color:white;padding:7px 14px;border:none;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;}
.btn-absen-semua:hover{background:#1e8449;}
</style>
</head>
<body class="staff-bg">

<div class="navbar">
    <a href="murid.php" class="navbar-brand"><i class="fas fa-school"></i><span>Sistem Sekolah</span></a>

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
        <a href="murid.php"><i class="fas fa-arrow-left"></i> Kembali</a>
        <a href="logout.php" class="navbar-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="container">
    <div class="top-bar">
        <h2><i class="fas fa-clipboard-check"></i> Absensi Kelas</h2>
    </div>

    <!-- Info Sekretaris -->
    <div class="info-sek">
        <div class="icon"><i class="fas fa-user-edit"></i></div>
        <div>
            <h3><?= htmlspecialchars($nama_sekretaris) ?></h3>
            <p>Sekretaris Kelas <?= htmlspecialchars($nama_kelas) ?> · <?= count($daftar_siswa) ?> siswa</p>
        </div>
    </div>

    <!-- Pilih tanggal -->
    <form method="GET" class="tanggal-bar">
        <label><i class="fas fa-calendar-day"></i> Tanggal:</label>
        <input type="date" name="tanggal" value="<?= $tanggal ?>" max="<?= date('Y-m-d') ?>">
        <button type="submit"><i class="fas fa-search"></i> Lihat</button>
        <?php if ($adalah_hari_ini): ?>
        <div class="live-clock"><i class="fas fa-clock"></i> <span id="clock">--:--:--</span></div>
        <?php else: ?>
        <span style="margin-left:auto;font-size:13px;color:#888;"><?= date('l, d F Y', strtotime($tanggal)) ?></span>
        <?php endif; ?>
    </form>

    <?php if ($info_libur): ?>
    <div class="alert-libur">
        <i class="fas fa-calendar-times" style="font-size:20px;"></i>
        <div>
            <strong>Hari Libur — <?= htmlspecialchars($info_libur['keterangan']) ?></strong><br>
            <small>Absensi tidak dapat diisi pada hari libur.</small>
        </div>
    </div>
    <?php elseif ($adalah_weekend): ?>
    <div class="alert-weekend">
        <i class="fas fa-umbrella-beach" style="font-size:20px;"></i>
        <div><strong>Hari <?= namaHari($tanggal) ?></strong> — Tidak ada sekolah di hari Sabtu/Minggu.</div>
    </div>
    <?php elseif ($pesan === 'success'): ?>
    <div class="alert-success"><i class="fas fa-check-circle"></i> Absensi kelas tanggal <?= date('d F Y', strtotime($tanggal)) ?> berhasil disimpan!</div>
    <?php elseif ($pesan === 'updated'): ?>
    <div class="alert-updated"><i class="fas fa-check-circle"></i> Absensi kelas berhasil diperbarui!</div>
    <?php endif; ?>

    <?php if ($sudah_absen && $mode === 'lihat' && !$info_libur): ?>
    <div class="sudah-absen">
        <span><i class="fas fa-info-circle"></i> Absensi tanggal <?= date('d F Y', strtotime($tanggal)) ?> sudah diisi.</span>
        <a href="absensi_kelas.php?tanggal=<?= $tanggal ?>&mode=edit" class="btn-edit-absen"><i class="fas fa-edit"></i> Edit</a>
    </div>
    <?php endif; ?>

    <?php
    $boleh_tampil = !$info_libur && !$adalah_weekend;
    if ($boleh_tampil): ?>
    <form method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="tanggal" value="<?= $tanggal ?>">

        <?php if (!$sudah_absen && $mode !== 'edit'): ?>
        <!-- Tombol cepat: hadir semua -->
        <div style="margin-bottom:10px;display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn-absen-semua" onclick="setSemuaStatus('hadir')">
                <i class="fas fa-check-double"></i> Semua Hadir
            </button>
            <button type="button" class="btn-absen-semua" style="background:#e74c3c;" onclick="setSemuaStatus('alfa')">
                <i class="fas fa-times-circle"></i> Semua Alfa
            </button>
        </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th style="width:40px">No</th>
                    <th>Nama Siswa</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; foreach ($daftar_siswa as $s):
                $status_tersimpan = $status_map[$s['id_siswa']] ?? 'hadir';
            ?>
            <tr>
                <td class="no-col"><?= $no++ ?></td>
                <td>
                    <span class="nama-siswa"><?= htmlspecialchars($s['nama_siswa']) ?></span>
                    <input type="hidden" name="siswa_id[]" value="<?= htmlspecialchars($s['id_siswa']) ?>">
                </td>
                <td>
                    <?php if ($sudah_absen && $mode === 'lihat'): ?>
                        <span class="badge-<?= $status_tersimpan ?>"><?= ucfirst($status_tersimpan) ?></span>
                    <?php else: ?>
                        <div class="status-group" id="grp_<?= $s['id_siswa'] ?>">
                            <?php foreach (['hadir','izin','sakit','alfa'] as $opt): ?>
                            <button type="button"
                                    class="status-label status-btn <?= $opt === $status_tersimpan ? 'aktif' : '' ?>"
                                    data-siswa="<?= $s['id_siswa'] ?>"
                                    data-val="<?= $opt ?>"
                                    onclick="pilihStatus(this)">
                                <?= ucfirst($opt) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="status[]" id="hid_<?= $s['id_siswa'] ?>" value="<?= $status_tersimpan ?>">
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="action-bar">
            <?php if (!$sudah_absen && !$info_libur && !$adalah_weekend): ?>
            <button type="submit" name="simpan" class="btn" style="width:auto;padding:10px 24px;">
                <i class="fas fa-save"></i> Simpan Absensi Kelas
            </button>
            <?php elseif ($mode === 'edit'): ?>
            <button type="submit" name="update" class="btn" style="width:auto;padding:10px 24px;">
                <i class="fas fa-save"></i> Update Absensi
            </button>
            <a href="absensi_kelas.php?tanggal=<?= $tanggal ?>" class="btn-batal">Batal</a>
            <?php endif; ?>
        </div>
    </form>
    <?php endif; ?>

    <!-- Riwayat -->
    <div class="riwayat-section">
        <div class="section-title"><i class="fas fa-history"></i> Riwayat Absensi Kelas (<?= count($riwayat_rows) ?> hari terakhir)</div>
        <div class="riwayat-list">
        <?php if (empty($riwayat_rows)): ?>
            <div class="riwayat-item" style="color:#aaa;"><i class="fas fa-inbox"></i> Belum ada riwayat absensi kelas.</div>
        <?php else: foreach ($riwayat_rows as $r): ?>
            <div class="riwayat-item">
                <span style="font-weight:500;color:#2c3e50;min-width:140px;">
                    <i class="fas fa-calendar-check" style="color:#3498db;margin-right:6px;"></i>
                    <?= date('d F Y', strtotime($r['tanggal'])) ?>
                </span>
                <span style="color:#888;font-size:12px;"><?= namaHari($r['tanggal']) ?></span>
                <span style="font-size:12px;color:#888;"><?= $r['jumlah'] ?> siswa</span>
                <a href="absensi_kelas.php?tanggal=<?= $r['tanggal'] ?>" class="btn-edit-absen" style="font-size:12px;padding:4px 12px;">
                    <i class="fas fa-eye"></i> Lihat
                </a>
            </div>
        <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<script>
function updateClock() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2,'0');
    const mm = String(now.getMinutes()).padStart(2,'0');
    const ss = String(now.getSeconds()).padStart(2,'0');
    const el = document.getElementById('clock');
    if (el) el.textContent = `${hh}:${mm}:${ss}`;
}
updateClock();
setInterval(updateClock, 1000);

function pilihStatus(btn) {
    const siswaId = btn.dataset.siswa;
    const val     = btn.dataset.val;
    document.querySelectorAll(`#grp_${siswaId} .status-btn`).forEach(b => b.classList.remove('aktif'));
    btn.classList.add('aktif');
    document.getElementById('hid_' + siswaId).value = val;
}

function setSemuaStatus(val) {
    document.querySelectorAll('.status-btn').forEach(btn => {
        if (btn.dataset.val === val) {
            pilihStatus(btn);
        }
    });
}
</script>
</body>
</html>