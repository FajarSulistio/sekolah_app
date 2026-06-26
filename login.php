<!DOCTYPE html>
<html>
<head>
<title>Login Sistem Sekolah</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="login-bg">

<div class="login-container">
    <div class="login-card">

        <div class="login-logo">
            <i class="fas fa-school"></i>
        </div>

        <h2>Sistem Sekolah</h2>
        <p class="login-subtitle">Masuk ke akun kamu</p>

        <form method="POST" action="cek_login.php">

            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Username" required>
            </div>

            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>

            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>

        </form>

    </div>
</div>

</body>
</html>