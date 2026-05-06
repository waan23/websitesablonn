<?php
// ============================================================
// login_handler.php - Handler Login via AJAX
// MADE U DESAIN
// ============================================================
require_once 'koneksi.php'; // sudah ada session_start()

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email dan password wajib diisi']);
        exit;
    }

    $emailSafe = escape($koneksi, $email);
    $result    = mysqli_query($koneksi, "SELECT * FROM users WHERE email='$emailSafe' LIMIT 1");
    $user      = $result ? mysqli_fetch_assoc($result) : null;

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_name']  = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role']  = $user['role'];
        echo json_encode(['success' => true, 'message' => 'Login berhasil', 'role' => $user['role']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Email atau password salah']);
    }
    exit;
}

if (($_GET['action'] ?? '') === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Request tidak valid']);
