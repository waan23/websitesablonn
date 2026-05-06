<?php
// ============================================================
// setup.php - Instalasi & Perbaikan Database Otomatis
// MADE U DESAIN - Sistem Informasi Sablon
// Jalankan: http://localhost/sablon_madee/setup.php
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Kosong untuk XAMPP default
define('DB_NAME', 'sablon_madee');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
if (!$conn) {
    die('<div style="font-family:sans-serif;background:#1a1a1a;color:#ff6b35;padding:40px;">
        <h2>❌ Tidak bisa konek ke MySQL</h2>
        <p>' . mysqli_connect_error() . '</p>
        <p>Pastikan XAMPP/WAMP sudah berjalan dan MySQL aktif.</p>
    </div>');
}

$log = [];

function run($conn, $sql, $desc) {
    global $log;
    if (mysqli_query($conn, $sql)) {
        $log[] = ['ok', $desc];
    } else {
        $log[] = ['err', $desc . ' — ' . mysqli_error($conn)];
    }
}

mysqli_set_charset($conn, 'utf8mb4');

// Buat database
run($conn, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci", "Buat database " . DB_NAME);
run($conn, "USE `" . DB_NAME . "`", "Pilih database");

// ============================================================
// BUAT SEMUA TABEL
// ============================================================

run($conn, "CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(100) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','kasir') DEFAULT 'kasir',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel users");

run($conn, "CREATE TABLE IF NOT EXISTS `categories` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `description` TEXT,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel categories");

run($conn, "CREATE TABLE IF NOT EXISTS `customers` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `phone`      VARCHAR(20),
  `address`    TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel customers");

run($conn, "CREATE TABLE IF NOT EXISTS `designs` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(150) NOT NULL,
  `description` TEXT,
  `image_path`  VARCHAR(255),
  `extra_price` DECIMAL(12,2) DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel designs");

run($conn, "CREATE TABLE IF NOT EXISTS `products` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT,
  `name`        VARCHAR(150) NOT NULL,
  `price`       DECIMAL(12,2) NOT NULL DEFAULT 0,
  `stock`       INT NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel products");

run($conn, "CREATE TABLE IF NOT EXISTS `stock_logs` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `type`       ENUM('in','out') NOT NULL,
  `qty`        INT NOT NULL,
  `note`       VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel stock_logs");

run($conn, "CREATE TABLE IF NOT EXISTS `transactions` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(30) NOT NULL UNIQUE,
  `user_id`        INT,
  `customer_id`    INT,
  `total`          DECIMAL(14,2) NOT NULL DEFAULT 0,
  `payment_method` ENUM('cash','transfer') DEFAULT 'cash',
  `status`         ENUM('paid','pending','cancel') DEFAULT 'paid',
  `note`           TEXT,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)     ON DELETE SET NULL,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel transactions");

run($conn, "CREATE TABLE IF NOT EXISTS `transaction_items` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `transaction_id` INT NOT NULL,
  `product_id`     INT,
  `design_id`      INT,
  `size`           VARCHAR(10) DEFAULT 'M',
  `qty`            INT NOT NULL DEFAULT 1,
  `price`          DECIMAL(12,2) NOT NULL DEFAULT 0,
  `subtotal`       DECIMAL(14,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (`transaction_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`)     REFERENCES `products`(`id`)     ON DELETE SET NULL,
  FOREIGN KEY (`design_id`)      REFERENCES `designs`(`id`)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Tabel transaction_items");

// ============================================================
// DATA AWAL
// ============================================================

// === ADMIN USER (password: admin123) ===
// Hash dibuat LANGSUNG oleh PHP di sini → selalu benar
$adminPass = password_hash('admin123', PASSWORD_DEFAULT);

// Cek apakah admin sudah ada
$checkAdmin = mysqli_query($conn, "SELECT id FROM users WHERE email='admin@madee.com' LIMIT 1");
if ($checkAdmin && mysqli_num_rows($checkAdmin) > 0) {
    // Update password agar pasti benar
    $adminRow = mysqli_fetch_assoc($checkAdmin);
    $safeHash = mysqli_real_escape_string($conn, $adminPass);
    run($conn, "UPDATE `users` SET `password`='$safeHash', `name`='Administrator', `role`='admin' WHERE `email`='admin@madee.com'", "Reset password admin ke admin123");
} else {
    $safeHash = mysqli_real_escape_string($conn, $adminPass);
    run($conn, "INSERT INTO `users` (name, email, password, role) VALUES ('Administrator','admin@madee.com','$safeHash','admin')", "Buat user admin (admin123)");
}

// === KATEGORI ===
run($conn, "INSERT IGNORE INTO `categories` (id, name, description) VALUES
  (1,'Kaos',   'Produk kaos sablon'),
  (2,'Hoodie', 'Produk hoodie & sweater'),
  (3,'Polo',   'Produk polo shirt'),
  (4,'Topi',   'Produk topi & aksesoris')", "Kategori awal");

// === CUSTOMER WALK-IN ===
run($conn, "INSERT IGNORE INTO `customers` (id, name, phone, address) VALUES
  (1,'Walk-in Customer','','Tanpa alamat')", "Customer walk-in");

// === PRODUK AWAL ===
run($conn, "INSERT IGNORE INTO `products` (id, category_id, name, price, stock) VALUES
  (1,1,'Kaos Polos Cotton Combed 30s',45000,50),
  (2,1,'Kaos Distro Premium',75000,30),
  (3,2,'Hoodie Fleece Tebal',150000,20),
  (4,3,'Polo Shirt Pique',85000,25),
  (5,4,'Topi Baseball',55000,40)", "Produk awal");

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setup Database | MADE U DESAIN</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: #141414; color: #eee; min-height: 100vh;
               display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .card { background: #1e1e1e; border: 1px solid #2a2a2a; border-radius: 14px;
                padding: 40px; max-width: 560px; width: 100%; }
        h2 { color: #ff6b35; margin-bottom: 24px; font-size: 22px; }
        .log { background: #111; border-radius: 8px; padding: 20px; margin-bottom: 24px; line-height: 2.2; font-size: 14px; }
        .log-ok  { color: #2ecc71; }
        .log-err { color: #e74c3c; }
        .info-box { background: #1a2e1a; border: 1px solid #2ecc71; border-radius: 8px;
                    padding: 20px; margin-bottom: 24px; }
        .info-box strong { color: #2ecc71; display: block; margin-bottom: 10px; font-size: 15px; }
        .info-row { display: flex; justify-content: space-between; margin: 6px 0; font-size: 14px; }
        .info-row code { background: #111; padding: 3px 10px; border-radius: 5px; color: #ff6b35; }
        .btn { display: inline-block; background: #ff6b35; color: #fff; padding: 13px 32px;
               border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px;
               transition: background .2s; }
        .btn:hover { background: #e05a28; }
        .warning { background: #2d1e0a; border: 1px solid #ff6b35; border-radius: 8px;
                   padding: 14px; margin-bottom: 20px; font-size: 13px; color: #ffb380; }
    </style>
</head>
<body>
<div class="card">
    <h2>⚙️ Setup Database — MADE U DESAIN</h2>

    <div class="warning">
        ⚠️ Halaman ini membuat/memperbaiki database. Jalankan hanya sekali, lalu hapus atau amankan file ini.
    </div>

    <div class="log">
        <?php foreach ($log as [$status, $msg]): ?>
            <div class="log-<?= $status ?>">
                <?= $status === 'ok' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="info-box">
        <strong>🔑 Kredensial Login Admin</strong>
        <div class="info-row"><span>Email</span><code>admin@madee.com</code></div>
        <div class="info-row"><span>Password</span><code>admin123</code></div>
        <div style="margin-top:10px;font-size:12px;color:#999;">
            Password sudah di-hash oleh PHP secara langsung — dijamin benar.<br>
            Setelah login, segera ganti password di menu Profil.
        </div>
    </div>

    <a class="btn" href="login.php">▶ Mulai Login</a>
</div>
</body>
</html>
