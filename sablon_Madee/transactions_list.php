<?php
// ============================================================
// transactions_list.php - Riwayat & Daftar Semua Pesanan
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'transactions_list';
$pageTitle  = 'Riwayat Pesanan';

// ============================================================
// FILTER
// ============================================================
$tgl_dari   = escape($koneksi, $_GET['tgl_dari']   ?? '');
$tgl_sampai = escape($koneksi, $_GET['tgl_sampai'] ?? '');
$cari       = escape($koneksi, $_GET['cari']        ?? '');
$status     = escape($koneksi, $_GET['status']      ?? '');

$where = "WHERE 1=1";
if ($tgl_dari)   $where .= " AND DATE(t.created_at) >= '$tgl_dari'";
if ($tgl_sampai) $where .= " AND DATE(t.created_at) <= '$tgl_sampai'";
if ($cari)       $where .= " AND (t.invoice_number LIKE '%$cari%' OR c.name LIKE '%$cari%')";
if ($status && in_array($status, ['paid','pending','cancel'])) $where .= " AND t.status='$status'";

// ============================================================
// AMBIL DATA
// ============================================================
$transactions = mysqli_query($koneksi,
    "SELECT t.*, c.name as customer_name, u.name as kasir_name
     FROM transactions t
     LEFT JOIN customers c ON t.customer_id = c.id
     LEFT JOIN users u ON t.user_id = u.id
     $where
     ORDER BY t.created_at DESC");

$total = $transactions ? mysqli_num_rows($transactions) : 0;

$sumRow     = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT SUM(t.total) as grand FROM transactions t
     LEFT JOIN customers c ON t.customer_id=c.id
     $where AND t.status='paid'"));
$grandTotal = $sumRow['grand'] ?? 0;

include 'header.php';
?>

<!-- FILTER -->
<div class="card">
    <div class="card-header">
        <span class="card-title">🔍 Filter Pesanan</span>
        <a href="transactions.php" class="btn btn-primary btn-sm">+ Pesanan Baru</a>
    </div>
    <div class="card-body" style="padding:16px 22px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div>
                <div class="form-label" style="margin-bottom:5px;">Dari Tanggal</div>
                <input type="date" name="tgl_dari" class="form-control" style="width:160px;"
                       value="<?= htmlspecialchars($tgl_dari) ?>">
            </div>
            <div>
                <div class="form-label" style="margin-bottom:5px;">Sampai Tanggal</div>
                <input type="date" name="tgl_sampai" class="form-control" style="width:160px;"
                       value="<?= htmlspecialchars($tgl_sampai) ?>">
            </div>
            <div>
                <div class="form-label" style="margin-bottom:5px;">Cari Invoice / Customer</div>
                <input type="text" name="cari" class="form-control" style="width:200px;"
                       placeholder="Invoice atau nama..." value="<?= htmlspecialchars($cari) ?>">
            </div>
            <div>
                <div class="form-label" style="margin-bottom:5px;">Status</div>
                <select name="status" class="form-control" style="width:130px;">
                    <option value="">Semua</option>
                    <option value="paid"    <?= $status==='paid'   ?'selected':'' ?>>Paid</option>
                    <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option>
                    <option value="cancel"  <?= $status==='cancel' ?'selected':'' ?>>Cancel</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="submit" class="btn btn-primary">🔍 Filter</button>
                <a href="transactions_list.php" class="btn btn-secondary">✕ Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- RINGKASAN -->
<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-icon">🛒</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($total) ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon" style="background:rgba(39,174,96,0.15);">💰</div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:18px;"><?= rupiah($grandTotal) ?></div>
            <div class="stat-label">Pendapatan (Paid)</div>
        </div>
    </div>
</div>

<!-- TABEL -->
<div class="card">
    <div class="card-header">
        <span class="card-title">📋 Daftar Pesanan
            <span style="color:var(--gray-mid);font-size:14px;font-weight:400;">(<?= $total ?>)</span>
        </span>
    </div>
    <div class="table-responsive">
        <?php if ($total > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Kasir</th>
                    <th>Total</th>
                    <th>Bayar</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($t = mysqli_fetch_assoc($transactions)): ?>
            <tr>
                <td style="color:var(--gray-mid);"><?= $no++ ?></td>
                <td style="font-weight:700;color:var(--orange);"><?= htmlspecialchars($t['invoice_number']) ?></td>
                <td style="color:var(--white);"><?= htmlspecialchars($t['customer_name'] ?? '—') ?></td>
                <td style="color:var(--gray-mid);font-size:13px;"><?= htmlspecialchars($t['kasir_name'] ?? '—') ?></td>
                <td style="font-weight:700;"><?= rupiah($t['total']) ?></td>
                <td>
                    <span class="badge <?= $t['payment_method']==='cash'?'badge-green':'badge-blue' ?>">
                        <?= strtoupper($t['payment_method']) ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?= $t['status']==='paid'?'badge-green':($t['status']==='cancel'?'badge-red':'badge-orange') ?>">
                        <?= ucfirst($t['status']) ?>
                    </span>
                </td>
                <td style="color:var(--gray-mid);font-size:12px;white-space:nowrap;">
                    <?= date('d M Y H:i', strtotime($t['created_at'])) ?>
                </td>
                <td>
                    <div style="display:flex;gap:5px;">
                        <a href="struk.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-info" target="_blank">🖨️</a>
                        <?php if ($t['status'] !== 'cancel'): ?>
                        <button onclick="batalkanOrder(<?= $t['id'] ?>, '<?= addslashes($t['invoice_number']) ?>')"
                                class="btn btn-sm btn-danger">✕</button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🛒</div>
            <p>Tidak ada pesanan ditemukan.</p>
            <a href="transactions.php" class="btn btn-primary">+ Pesanan Baru</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function batalkanOrder(id, invoice) {
    if (confirm('Batalkan pesanan ' + invoice + '?\nAksi ini tidak dapat dibatalkan.')) {
        window.location.href = 'cancel_order.php?id=' + id;
    }
}
</script>

<?php include 'footer.php'; ?>
