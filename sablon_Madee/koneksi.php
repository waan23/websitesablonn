<?php
// ============================================================
// koneksi.php - Koneksi ke Database MySQL
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================

// Mulai session di sini agar tersedia di semua halaman
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi database — sesuaikan jika perlu
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Username MySQL Anda
define('DB_PASS', '');           // Password MySQL Anda (kosong untuk XAMPP default)
define('DB_NAME', 'sablon_madee');

// Koneksi MySQLi
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$koneksi) {
    die('<div style="font-family:sans-serif;background:#1a1a1a;color:#ff6b35;padding:40px;text-align:center;">
        <h2>⚠️ Koneksi Database Gagal</h2>
        <p>' . mysqli_connect_error() . '</p>
        <p>Pastikan XAMPP MySQL sudah berjalan dan database <strong>' . DB_NAME . '</strong> sudah dibuat.</p>
        <p><a href="setup.php" style="color:#ff6b35;">▶ Klik di sini untuk membuat database otomatis</a></p>
    </div>');
}

mysqli_set_charset($koneksi, 'utf8mb4');

// ============================================================
// FUNGSI HELPER
// ============================================================

function escape($koneksi, $string) {
    return mysqli_real_escape_string($koneksi, trim($string));
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function generateInvoice($koneksi) {
    $date   = date('Ymd');
    $prefix = 'MUD-' . $date . '-';
    $query  = "SELECT invoice_number FROM transactions WHERE invoice_number LIKE '$prefix%' ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($koneksi, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row    = mysqli_fetch_assoc($result);
        $lastNum = (int) substr($row['invoice_number'], -4);
        $newNum  = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $newNum = '0001';
    }
    return $prefix . $newNum;
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}
?>
