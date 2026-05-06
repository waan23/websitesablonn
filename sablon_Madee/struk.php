<?php
// ============================================================
// struk.php - Halaman Struk / Cetak
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirect('transactions_list.php');
}

$trans = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT t.*, c.name as customer_name, c.phone as customer_phone,
            c.address as customer_address, u.name as user_name
     FROM transactions t
     LEFT JOIN customers c ON t.customer_id = c.id
     LEFT JOIN users u ON t.user_id = u.id
     WHERE t.id = $id LIMIT 1"));

if (!$trans) {
    $_SESSION['msg_error'] = 'Transaksi tidak ditemukan.';
    redirect('transactions_list.php');
}

$items = mysqli_query($koneksi,
    "SELECT ti.*, p.name as product_name, d.name as design_name,
            cat.name as category_name
     FROM transaction_items ti
     LEFT JOIN products p ON ti.product_id = p.id
     LEFT JOIN designs d ON ti.design_id = d.id
     LEFT JOIN categories cat ON p.category_id = cat.id
     WHERE ti.transaction_id = $id ORDER BY ti.id");

$activePage = 'transactions_list';
$pageTitle  = 'Struk #' . $trans['invoice_number'];

include 'header.php';
?>

<div style="max-width:720px;margin:0 auto;">
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;padding:16px;">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak Struk</button>
            <a href="transactions_list.php" class="btn btn-secondary">📋 Riwayat Pesanan</a>
            <a href="transactions.php" class="btn btn-secondary">➕ Pesanan Baru</a>
            <a href="index.php" class="btn btn-secondary">📊 Dashboard</a>
        </div>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title">🧾 Detail Transaksi</span>
            <span class="badge <?= $trans['status']==='paid'?'badge-green':($trans['status']==='cancel'?'badge-red':'badge-orange') ?>">
                <?= strtoupper($trans['status']) ?>
            </span>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div>
                    <div style="font-size:12px;color:var(--gray-mid);margin-bottom:4px;">No. Invoice</div>
                    <div style="font-weight:700;color:var(--orange);font-size:16px;"><?= htmlspecialchars($trans['invoice_number']) ?></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--gray-mid);margin-bottom:4px;">Tanggal</div>
                    <div style="font-weight:600;"><?= date('d F Y, H:i', strtotime($trans['created_at'])) ?></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--gray-mid);margin-bottom:4px;">Customer</div>
                    <div style="font-weight:600;"><?= htmlspecialchars($trans['customer_name'] ?? '-') ?></div>
                    <?php if ($trans['customer_phone']): ?>
                    <div style="font-size:13px;color:var(--gray-mid);">📱 <?= htmlspecialchars($trans['customer_phone']) ?></div>
                    <?php endif; ?>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--gray-mid);margin-bottom:4px;">Kasir</div>
                    <div style="font-weight:600;"><?= htmlspecialchars($trans['user_name'] ?? '-') ?></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--gray-mid);margin-bottom:4px;">Metode Bayar</div>
                    <span class="badge <?= $trans['payment_method']==='cash'?'badge-green':'badge-blue' ?>">
                        <?= $trans['payment_method']==='cash'?'💵 Cash':'🏦 Transfer' ?>
                    </span>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--gray-mid);margin-bottom:4px;">Total</div>
                    <div style="font-weight:800;color:var(--orange);font-size:22px;"><?= rupiah($trans['total']) ?></div>
                </div>
            </div>
            <?php if (!empty($trans['note'])): ?>
            <div style="margin-top:12px;padding:10px;background:var(--bg-dark);border-radius:6px;font-size:13px;color:var(--gray-mid);">
                📝 <strong>Catatan:</strong> <?= htmlspecialchars($trans['note']) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header"><span class="card-title">📦 Item Pesanan</span></div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Produk</th><th>Desain</th>
                        <th>Ukuran</th><th>Qty</th><th>Harga</th><th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($item = mysqli_fetch_assoc($items)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($item['product_name'] ?? '-') ?></div>
                        <div style="font-size:12px;color:var(--gray-mid);"><?= htmlspecialchars($item['category_name'] ?? '') ?></div>
                    </td>
                    <td>
                        <?php if ($item['design_name']): ?>
                        <span class="badge badge-orange"><?= htmlspecialchars($item['design_name']) ?></span>
                        <?php else: ?><span style="color:var(--gray-mid);">—</span><?php endif; ?>
                    </td>
                    <td><span class="badge badge-blue"><?= htmlspecialchars($item['size']) ?></span></td>
                    <td style="font-weight:700;"><?= $item['qty'] ?>x</td>
                    <td><?= rupiah($item['price']) ?></td>
                    <td style="font-weight:700;color:var(--orange);"><?= rupiah($item['subtotal']) ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" style="text-align:right;font-weight:700;padding:14px 16px;">TOTAL</td>
                        <td style="font-weight:800;color:var(--orange);font-size:16px;"><?= rupiah($trans['total']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar,.topbar,.btn,nav,.sidebar-backdrop { display:none !important; }
    body { background:#fff; }
}
</style>

<?php include 'footer.php'; ?>
