-- Hapus semua akun orangtua lama lalu generate ulang dengan format baru

-- 1. Hapus dari users
DELETE FROM users WHERE role = 'orangtua';

-- 2. Hapus dari tabel orangtua
DELETE FROM orangtua;

-- 3. Insert akun login orangtua ke tabel users
INSERT INTO users (username, password, role)
SELECT 
    CONCAT('wm_', nama_siswa),
    nama_siswa,
    'orangtua'
FROM siswa;

-- 4. Insert ke tabel orangtua
INSERT INTO orangtua (nama_orangtua, no_hp, siswa_id, username_ortu)
SELECT 
    nama_siswa,
    '',
    id_siswa,
    CONCAT('wm_', nama_siswa)
FROM siswa;
