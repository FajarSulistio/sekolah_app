<?php
$base = "";
if(
    strpos($_SERVER['PHP_SELF'], '/guru/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/siswa/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/jadwal/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/staff/') !== false
){
    $base = "../";
}

$role = $_SESSION['role'] ?? '';
?>
<div class="navbar">
    <a href="<?php echo $base; ?>staff.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>

    <!-- Tombol burger (hanya muncul di mobile) -->
    <button class="navbar-burger" id="navBurger" onclick="toggleNavMobile()" aria-label="Menu">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <div class="navbar-menu" id="navMenu">
        <a href="<?php echo $base; ?>staff.php"><i class="fas fa-home"></i> Dashboard</a>
        <?php if($role == 'staff'): ?>
        <a href="<?php echo $base; ?>kelola_libur.php">
            <i class="fas fa-calendar-times"></i> Hari Libur
        </a>
        <a href="<?php echo $base; ?>sekretaris_kelas.php">
            <i class="fas fa-user-edit"></i> Sekretaris Kelas
        </a>
        <?php endif; ?>
        <a href="<?php echo $base; ?>kelola_orangtua.php">
            <i class="fas fa-user-friends"></i> Akun Orang Tua
        </a>
        <a href="<?php echo $base; ?>logout.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<script>
function toggleNavMobile() {
    var menu = document.getElementById('navMenu');
    var burger = document.getElementById('navBurger');
    menu.classList.toggle('open');
    burger.classList.toggle('active');
}
// Tutup menu kalau klik di luar navbar
document.addEventListener('click', function(e) {
    var navbar = document.querySelector('.navbar');
    if (!navbar.contains(e.target)) {
        document.getElementById('navMenu').classList.remove('open');
        document.getElementById('navBurger').classList.remove('active');
    }
});
</script>