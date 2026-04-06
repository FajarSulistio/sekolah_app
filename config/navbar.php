<?php
$base = "";
if(
    strpos($_SERVER['PHP_SELF'], '/guru/') !== false || 
    strpos($_SERVER['PHP_SELF'], '/siswa/') !== false || 
    strpos($_SERVER['PHP_SELF'], '/jadwal/') !== false
){
    $base = "../";
}
?>
<div class="navbar">
    <a href="<?php echo $base; ?>staff.php" class="navbar-brand">
        <i class="fas fa-school"></i>
        <span>Sistem Sekolah</span>
    </a>
    <div class="navbar-menu">
        <a href="<?php echo $base; ?>staff.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="<?php echo $base; ?>login.php" class="navbar-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>