<?php
// ============================================================
// header.php - Komponen Header & Sidebar Bersama
// ============================================================
require_once 'koneksi.php'; // sudah include session_start()

$activePage = $activePage ?? '';
$pageTitle  = $pageTitle  ?? 'MADE U DESAIN';
$userName   = $_SESSION['user_name'] ?? 'Tamu';
$userRole   = $_SESSION['user_role'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | MADE U DESAIN</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👕</text></svg>">
</head>
<body>

<div class="page-wrapper">
    <!-- ===== SIDEBAR ===== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <?php if (file_exists('assets/logo.png')): ?>
                <img src="foto.jpeg" alt="Logo MADE U DESAIN">
            <?php else: ?>
                <img src="foto.jpeg" alt="Logo MADE U DESAIN">
            <?php endif; ?>
            <div class="logo-text">
                <div class="brand">MADE U DESIGN</div>
                <span class="tagline">Desain &amp; Sablon</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">Utama</div>
            <ul>
                <li class="nav-item">
                    <a href="index.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
                        <span class="nav-icon">📊</span> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="transactions.php" class="<?= $activePage === 'transactions' ? 'active' : '' ?>">
                        <span class="nav-icon">🛒</span> Pesanan Baru
                    </a>
                </li>
                <li class="nav-item">
                    <a href="transactions_list.php" class="<?= $activePage === 'transactions_list' ? 'active' : '' ?>">
                        <span class="nav-icon">📋</span> Riwayat Pesanan
                    </a>
                </li>
            </ul>

            <div class="nav-section" style="margin-top:10px;">Data Master</div>
            <ul>
                <li class="nav-item">
                    <a href="customers.php" class="<?= $activePage === 'customers' ? 'active' : '' ?>">
                        <span class="nav-icon">👥</span> Customer
                    </a>
                </li>
                <li class="nav-item">
                    <a href="products.php" class="<?= $activePage === 'products' ? 'active' : '' ?>">
                        <span class="nav-icon">👕</span> Produk
                    </a>
                </li>
                <li class="nav-item">
                    <a href="designs.php" class="<?= $activePage === 'designs' ? 'active' : '' ?>">
                        <span class="nav-icon">🎨</span> Desain Sablon
                    </a>
                </li>
                <li class="nav-item">
                    <a href="categories.php" class="<?= $activePage === 'categories' ? 'active' : '' ?>">
                        <span class="nav-icon">🏷️</span> Kategori
                    </a>
                </li>
            </ul>

            <?php if ($userRole === 'admin'): ?>
            <div class="nav-section" style="margin-top:10px;">Admin</div>
            <ul>
                <li class="nav-item">
                    <a href="landing.php" target="_blank">
                        <span class="nav-icon">🏠</span> Halaman Depan
                    </a>
                </li>
            </ul>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <?php if (isLoggedIn()): ?>
            <a href="profile.php" style="text-decoration:none;display:block;" title="Klik untuk edit profil & ganti password">
            <div class="user-info" style="cursor:pointer;">
                <div class="avatar">👤</div>
                <div class="user-detail">
                    <div class="user-name"><?= htmlspecialchars($userName) ?></div>
                    <div class="user-role"><?= htmlspecialchars($userRole) ?> &nbsp;✏️</div>
                </div>
            </div>
            </a>
            <div style="display:flex;gap:8px;margin-top:4px;">
                <a href="profile.php" class="btn-logout" style="flex:1;text-align:center;background:#2a2a3a;color:#7eb5ff;border:1px solid #3a3a5a;">🔑 Profil</a>
                <a href="logout.php"  class="btn-logout" style="flex:1;text-align:center;">🚪 Logout</a>
            </div>
            <?php else: ?>
            <a href="login.php" class="btn btn-primary btn-block">🔐 Login</a>
            <?php endif; ?>
        </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeSidebar()"></div>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
                <span class="page-title"><?= htmlspecialchars($pageTitle) ?></span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date">📅 <?= date('d M Y') ?></span>
            </div>
        </div>

        <div class="page-body">

<?php if (isset($_SESSION['msg_success'])): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($_SESSION['msg_success']) ?></div>
    <?php unset($_SESSION['msg_success']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['msg_error'])): ?>
    <div class="alert alert-danger">❌ <?= htmlspecialchars($_SESSION['msg_error']) ?></div>
    <?php unset($_SESSION['msg_error']); ?>
<?php endif; ?>
