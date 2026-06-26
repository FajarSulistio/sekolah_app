-- Generate akun orangtua untuk semua siswa yang belum punya akun orangtua
-- Jalankan di phpMyAdmin atau terminal MySQL

-- 1. Insert ke tabel users (akun login orangtua)
INSERT INTO users (username, password, role)
SELECT 
    CONCAT('wm_', s.nama_siswa),
    s.nama_siswa,
    'orangtua'
FROM siswa s
WHERE NOT EXISTS (
    SELECT 1 FROM orangtua o WHERE o.siswa_id = s.id_siswa
);

-- 2. Insert ke tabel orangtua
INSERT INTO orangtua (nama_orangtua, no_hp, siswa_id, username_ortu)
SELECT 
    s.nama_siswa,
    '',
    s.id_siswa,
    CONCAT('wm_', s.nama_siswa)
FROM siswa s
WHERE NOT EXISTS (
    SELECT 1 FROM orangtua o WHERE o.siswa_id = s.id_siswa
);
