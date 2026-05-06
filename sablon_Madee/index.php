<?php
// ============================================================
// index.php - Dashboard Utama
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'dashboard';
$pageTitle  = 'Dashboard';

// ============================================================
// STATISTIK
// ============================================================
$totalCustomer  = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM customers"))['c'];
$totalProduk    = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM products"))['c'];
$totalPesanan   = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM transactions"))['c'];
$totalTerjual   = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(qty) as c FROM transaction_items"))['c'] ?? 0);
$totalPendapatan= (float)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(total) as c FROM transactions WHERE status='paid'"))['c'] ?? 0);
$bulanIni       = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM transactions WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())"))['c'];

$pesananTerbaru = mysqli_query($koneksi,
    "SELECT t.*, c.name as customer_name
     FROM transactions t
     LEFT JOIN customers c ON t.customer_id = c.id
     ORDER BY t.created_at DESC LIMIT 5");

$stokRendah = mysqli_query($koneksi,
    "SELECT p.*, cat.name as cat_name FROM products p
     LEFT JOIN categories cat ON p.category_id = cat.id
     WHERE p.stock < 10 ORDER BY p.stock ASC LIMIT 5");

// Grafik 7 hari
$grafikData = [];
for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-$i days"));
    $label   = date('d/m', strtotime("-$i days"));
    $jumlah  = (int)mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT COUNT(*) as c FROM transactions WHERE DATE(created_at)='$tanggal'"))['c'];
    $grafikData[] = ['label' => $label, 'jumlah' => $jumlah];
}

include 'header.php';
?>

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalCustomer) ?></div>
            <div class="stat-label">Customer</div>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon" style="background:rgba(41,128,185,0.15);">👕</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalProduk) ?></div>
            <div class="stat-label">Produk</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon" style="background:rgba(39,174,96,0.15);">🛒</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalPesanan) ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon" style="background:rgba(142,68,173,0.15);">📦</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalTerjual) ?></div>
            <div class="stat-label">Produk Terjual</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:18px;"><?= rupiah($totalPendapatan) ?></div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon" style="background:rgba(41,128,185,0.15);">📅</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($bulanIni) ?></div>
            <div class="stat-label">Pesanan Bulan Ini</div>
        </div>
    </div>
</div>

<!-- GRAFIK + STOK RENDAH -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px;" class="dashboard-middle">
    <div class="card">
        <div class="card-header">
            <span class="card-title">📈 Pesanan 7 Hari Terakhir</span>
        </div>
        <div class="card-body">
            <?php
            $maxVal = max(array_column($grafikData, 'jumlah') ?: [1]);
            $maxVal = max($maxVal, 1);
            ?>
            <div style="display:flex;align-items:flex-end;gap:8px;height:140px;">
                <?php foreach ($grafikData as $g):
                    $h = max(8, round(($g['jumlah'] / $maxVal) * 120)); ?>
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;">
                    <span style="font-size:11px;color:var(--orange);font-weight:700;"><?= $g['jumlah'] ?></span>
                    <div style="width:100%;height:<?= $h ?>px;background:linear-gradient(180deg,var(--orange),var(--orange-dark));border-radius:4px 4px 0 0;"></div>
                    <span style="font-size:10px;color:var(--gray-mid);"><?= $g['label'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">⚠️ Stok Rendah</span>
            <a href="products.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if ($stokRendah && mysqli_num_rows($stokRendah) > 0): ?>
            <table>
                <thead><tr><th>Produk</th><th>Stok</th></tr></thead>
                <tbody>
                <?php while ($s = mysqli_fetch_assoc($stokRendah)): ?>
                <tr>
                    <td>
                        <div style="font-size:13px;font-weight:600;color:var(--white);"><?= htmlspecialchars($s['name']) ?></div>
                        <div style="font-size:11px;color:var(--gray-mid);"><?= htmlspecialchars($s['cat_name'] ?? '-') ?></div>
                    </td>
                    <td>
                        <span class="badge <?= $s['stock'] == 0 ? 'badge-red' : 'badge-orange' ?>">
                            <?= $s['stock'] ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state" style="padding:30px 20px;">
                <div class="empty-icon">✅</div>
                <p>Semua stok aman</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- PESANAN TERBARU -->
<div class="card">
    <div class="card-header">
        <span class="card-title">🛒 Pesanan Terbaru</span>
        <div style="display:flex;gap:8px;">
            <a href="transactions.php" class="btn btn-primary btn-sm">+ Pesanan Baru</a>
            <a href="transactions_list.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </div>
    </div>
    <div class="table-responsive">
        <?php if ($pesananTerbaru && mysqli_num_rows($pesananTerbaru) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Bayar</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($p = mysqli_fetch_assoc($pesananTerbaru)): ?>
            <tr>
                <td style="font-weight:600;color:var(--orange);"><?= htmlspecialchars($p['invoice_number']) ?></td>
                <td><?= htmlspecialchars($p['customer_name'] ?? '—') ?></td>
                <td style="font-weight:600;"><?= rupiah($p['total']) ?></td>
                <td>
                    <span class="badge <?= $p['payment_method']=='cash'?'badge-green':'badge-blue' ?>">
                        <?= strtoupper($p['payment_method']) ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?= $p['status']=='paid'?'badge-green':($p['status']=='cancel'?'badge-red':'badge-orange') ?>">
                        <?= ucfirst($p['status']) ?>
                    </span>
                </td>
                <td style="color:var(--gray-mid);font-size:13px;"><?= date('d M Y H:i', strtotime($p['created_at'])) ?></td>
                <td>
                    <a href="struk.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-info" target="_blank">🖨️ Struk</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🛒</div>
            <p>Belum ada pesanan. <a href="transactions.php">Buat pesanan pertama</a>.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
@media(max-width:700px){ .dashboard-middle { grid-template-columns:1fr !important; } }
</style>

<?php include 'footer.php'; ?>
