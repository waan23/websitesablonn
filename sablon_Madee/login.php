<?php
// ============================================================
// login.php - Halaman Login
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php'; // sudah ada session_start()

if (isLoggedIn()) {
    $redirect = $_GET['redirect'] ?? 'index.php';
    redirect($redirect);
}

$error    = '';
$redirect = $_GET['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = escape($koneksi, $_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $query  = "SELECT * FROM users WHERE email = '$email' LIMIT 1";
        $result = mysqli_query($koneksi, $query);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_role']  = $user['role'];
                $_SESSION['user_email'] = $user['email'];

                $target = $_POST['redirect'] ?? 'index.php';
                redirect($target);
            } else {
                $error = 'Password salah. Coba lagi.';
            }
        } else {
            $error = 'Email tidak ditemukan.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | MADE U DESAIN</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👕</text></svg>">
    <style>
        body { display:flex; justify-content:center; align-items:center; min-height:100vh; background:var(--bg-dark,#141414); }
        .login-box { background:var(--bg-card,#1e1e1e); border:1px solid var(--border,#2a2a2a); border-radius:14px;
                     padding:40px 36px; width:100%; max-width:400px; }
        .login-logo { text-align:center; margin-bottom:28px; }
        .login-logo .big { font-size:48px; }
        .login-logo h1 { font-size:22px; color:var(--orange,#ff6b35); margin:8px 0 4px; }
        .login-logo p  { color:var(--gray-mid,#888); font-size:13px; }
        .form-group { margin-bottom:18px; }
        .form-group label { display:block; margin-bottom:6px; font-size:14px; color:var(--gray-light,#ccc); }
        .form-group input { width:100%; box-sizing:border-box; padding:11px 14px; border-radius:8px;
                            border:1px solid var(--border,#2a2a2a); background:var(--bg-dark,#141414);
                            color:var(--white,#f0f0f0); font-size:15px; }
        .form-group input:focus { outline:none; border-color:var(--orange,#ff6b35); }
        .btn-login { width:100%; padding:13px; background:var(--orange,#ff6b35); color:#fff;
                     border:none; border-radius:8px; font-size:16px; font-weight:700; cursor:pointer; }
        .btn-login:hover { background:var(--orange-dark,#e05a28); }
        .alert-error { background:#2d1010; border:1px solid #c0392b; color:#e74c3c;
                       padding:12px 16px; border-radius:8px; margin-bottom:16px; font-size:14px; }
        .setup-link { text-align:center; margin-top:16px; font-size:13px; color:var(--gray-mid,#888); }
        .setup-link a { color:var(--orange,#ff6b35); }
    </style>
</head>
<body>
<div class="login-box">
    <div class="login-logo">
        <div class="big">👕</div>
        <h1>MADE U DESAIN</h1>
        <p>Sistem Informasi Sablon</p>
    </div>

    <?php if ($error): ?>
    <div class="alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="admin@madee.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-login">🔐 Masuk</button>
    </form>

    <div class="setup-link">
        Belum punya database? <a href="setup.php">Jalankan Setup</a>
    </div>
</div>
</body>
</html>
