<?php
// ============================================================
// transactions.php - Pesanan Baru
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'transactions';
$pageTitle  = 'Pesanan Baru';

$error = '';

// ============================================================
// PROSES SIMPAN PESANAN BARU
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_order'])) {
    $customer_id    = (int)($_POST['customer_id'] ?? 0);
    $payment_method = in_array($_POST['payment_method'] ?? '', ['cash','transfer']) ? $_POST['payment_method'] : 'cash';
    $status         = in_array($_POST['status'] ?? '', ['paid','pending']) ? $_POST['status'] : 'paid';
    $note           = escape($koneksi, $_POST['note'] ?? '');
    $product_ids    = $_POST['product_id'] ?? [];
    $design_ids     = $_POST['design_id']  ?? [];
    $sizes          = $_POST['size']        ?? [];
    $qtys           = $_POST['qty']         ?? [];

    if (!$customer_id) {
        $error = 'Pilih customer terlebih dahulu!';
    } elseif (empty($product_ids)) {
        $error = 'Tambahkan minimal satu item pesanan!';
    } else {
        $total       = 0;
        $items       = [];
        $stockErrors = [];

        foreach ($product_ids as $i => $pid) {
            $pid  = (int)$pid;
            $did  = (int)($design_ids[$i] ?? 0);
            $size = in_array($sizes[$i] ?? '', ['S','M','L','XL','XXL','XXXL']) ? $sizes[$i] : 'M';
            $qty  = max(1, (int)($qtys[$i] ?? 1));

            $prod = mysqli_fetch_assoc(mysqli_query($koneksi,
                "SELECT name, price, stock FROM products WHERE id=$pid"));
            if (!$prod) continue;

            if ($prod['stock'] < $qty) {
                $stockErrors[] = "Stok '{$prod['name']}' tidak cukup! (Tersedia: {$prod['stock']}, Diminta: $qty)";
                continue;
            }

            $extraPrice = 0;
            if ($did > 0) {
                $design = mysqli_fetch_assoc(mysqli_query($koneksi,
                    "SELECT extra_price FROM designs WHERE id=$did"));
                $extraPrice = $design ? (float)$design['extra_price'] : 0;
            }

            $price    = (float)$prod['price'] + $extraPrice;
            $subtotal = $price * $qty;
            $total   += $subtotal;

            $items[] = [
                'product_id' => $pid,
                'design_id'  => $did > 0 ? $did : null,
                'size'       => $size,
                'qty'        => $qty,
                'price'      => $price,
                'subtotal'   => $subtotal,
                'prod_name'  => $prod['name'],
            ];
        }

        if (!empty($stockErrors)) {
            $error = implode('<br>', $stockErrors);
        } elseif (empty($items)) {
            $error = 'Tidak ada item yang valid. Periksa kembali stok produk.';
        } else {
            $invoiceNo = generateInvoice($koneksi);
            $userId    = (int)$_SESSION['user_id'];

            // Simpan transaksi
            $totalSafe = (float)$total;
            mysqli_query($koneksi,
                "INSERT INTO transactions (invoice_number, user_id, customer_id, total, payment_method, status, note)
                 VALUES ('$invoiceNo',$userId,$customer_id,$totalSafe,'$payment_method','$status','$note')");
            $transId = mysqli_insert_id($koneksi);

            // Simpan items
            foreach ($items as $item) {
                $pid     = $item['product_id'];
                $did     = $item['design_id'] ? $item['design_id'] : 'NULL';
                $sz      = escape($koneksi, $item['size']);
                $iq      = $item['qty'];
                $ip      = (float)$item['price'];
                $is      = (float)$item['subtotal'];

                mysqli_query($koneksi,
                    "INSERT INTO transaction_items (transaction_id, product_id, design_id, size, qty, price, subtotal)
                     VALUES ($transId,$pid,$did,'$sz',$iq,$ip,$is)");

                // Kurangi stok
                mysqli_query($koneksi,
                    "UPDATE products SET stock = stock - $iq WHERE id = $pid");

                // Log stok
                $note2 = escape($koneksi, "Pesanan $invoiceNo");
                mysqli_query($koneksi,
                    "INSERT INTO stock_logs (product_id, type, qty, note) VALUES ($pid,'out',$iq,'$note2')");
            }

            $_SESSION['msg_success'] = "Pesanan $invoiceNo berhasil disimpan!";
            redirect("struk.php?id=$transId");
        }
    }
}

// ============================================================
// DATA UNTUK FORM
// ============================================================
$customers = mysqli_query($koneksi, "SELECT * FROM customers ORDER BY name ASC");
$products  = mysqli_query($koneksi,
    "SELECT p.*, cat.name as category_name
     FROM products p
     LEFT JOIN categories cat ON p.category_id = cat.id
     WHERE p.stock > 0
     ORDER BY p.name ASC");
$designs   = mysqli_query($koneksi, "SELECT * FROM designs ORDER BY name ASC");

// Array untuk JavaScript
$prodArr = [];
$tmpProd = $products;
while ($r = mysqli_fetch_assoc($tmpProd)) {
    $prodArr[] = ['id' => $r['id'], 'name' => $r['name'], 'price' => (float)$r['price'], 'stock' => $r['stock']];
}
// Reset pointer untuk form
if ($products) mysqli_data_seek($products, 0);

$desArr = [];
$tmpDes = $designs;
while ($r = mysqli_fetch_assoc($tmpDes)) {
    $desArr[] = ['id' => $r['id'], 'name' => $r['name'], 'extra_price' => (float)$r['extra_price']];
}
if ($designs) mysqli_data_seek($designs, 0);

include 'header.php';
?>

<?php if ($error): ?>
<div class="alert alert-danger">❌ <?= $error ?></div>
<?php endif; ?>

<form method="POST" id="orderForm">
<input type="hidden" name="save_order" value="1">

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;" class="order-top-grid">

    <!-- CUSTOMER & PEMBAYARAN -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">👥 Informasi Pesanan</span>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Customer <span style="color:var(--orange)">*</span></label>
                <div style="display:flex;gap:8px;">
                    <select name="customer_id" id="customerSelect" class="form-control" required>
                        <option value="">-- Pilih Customer --</option>
                        <?php while ($c = mysqli_fetch_assoc($customers)): ?>
                        <option value="<?= $c['id'] ?>" <?= ((int)($_POST['customer_id']??0)==$c['id'])?'selected':'' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                            <?= $c['phone'] ? '(' . htmlspecialchars($c['phone']) . ')' : '' ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <a href="customers.php?action=add_quick" class="btn btn-secondary btn-sm"
                       title="Tambah customer baru" target="_blank">+ Baru</a>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Metode Pembayaran</label>
                <div style="display:flex;gap:12px;margin-top:6px;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="payment_method" value="cash"
                               <?= ($_POST['payment_method']??'cash')==='cash'?'checked':'' ?>>
                        💵 Cash
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="payment_method" value="transfer"
                               <?= ($_POST['payment_method']??'')==='transfer'?'checked':'' ?>>
                        🏦 Transfer
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Status Pesanan</label>
                <div style="display:flex;gap:12px;margin-top:6px;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="status" value="paid"
                               <?= ($_POST['status']??'paid')==='paid'?'checked':'' ?>>
                        ✅ Lunas
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="status" value="pending"
                               <?= ($_POST['status']??'')==='pending'?'checked':'' ?>>
                        ⏳ Pending (DP/Belum Lunas)
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan (opsional)</label>
                <textarea name="note" class="form-control" rows="2"
                          placeholder="Catatan tambahan, warna, spesifikasi khusus..."><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- RINGKASAN TOTAL -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">💰 Ringkasan Total</span>
        </div>
        <div class="card-body" style="display:flex;flex-direction:column;justify-content:center;align-items:center;min-height:160px;">
            <div style="font-size:13px;color:var(--gray-mid);margin-bottom:8px;">Total Pembayaran</div>
            <div id="grandTotal" style="font-size:36px;font-weight:800;color:var(--orange);">Rp 0</div>
            <div style="font-size:12px;color:var(--gray-mid);margin-top:8px;" id="itemCount">0 item</div>
            <button type="submit" class="btn btn-primary" style="margin-top:24px;width:100%;padding:14px;font-size:16px;"
                    id="btnSimpan" disabled>
                💾 Simpan Pesanan
            </button>
        </div>
    </div>
</div>

<!-- ============================================================
     DAFTAR ITEM PESANAN
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title">🧾 Item Pesanan</span>
        <button type="button" class="btn btn-primary btn-sm" onclick="addItem()">+ Tambah Item</button>
    </div>
    <div class="card-body" id="itemsContainer">
        <!-- Item pertama sudah ada -->
    </div>
    <div class="card-body" style="border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:12px;">
        <button type="button" class="btn btn-secondary" onclick="addItem()">+ Tambah Item Lagi</button>
        <button type="submit" class="btn btn-primary" style="padding:10px 28px;">💾 Simpan Pesanan</button>
    </div>
</div>

</form>

<!-- ============================================================
     TEMPLATE ITEM (hidden)
     ============================================================ -->
<template id="itemTemplate">
    <div class="order-item" id="item-__IDX__" style="border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:12px;background:var(--bg-dark);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <span style="font-weight:700;color:var(--orange);">Item #__NUM__</span>
            <button type="button" onclick="removeItem(__IDX__)" class="btn btn-sm btn-danger"
                    style="display:none;">✕ Hapus</button>
        </div>
        <div style="display:grid;grid-template-columns:2fr 2fr 1fr 1fr;gap:12px;" class="item-grid">
            <div>
                <label class="form-label">Produk <span style="color:var(--orange)">*</span></label>
                <select name="product_id[]" class="form-control product-select" onchange="updateTotal()" required>
                    <option value="">-- Pilih Produk --</option>
                    __PROD_OPTIONS__
                </select>
            </div>
            <div>
                <label class="form-label">Desain Sablon</label>
                <select name="design_id[]" class="form-control design-select" onchange="updateTotal()">
                    <option value="">-- Tanpa Desain --</option>
                    __DES_OPTIONS__
                </select>
            </div>
            <div>
                <label class="form-label">Ukuran</label>
                <select name="size[]" class="form-control">
                    <option value="S">S</option>
                    <option value="M" selected>M</option>
                    <option value="L">L</option>
                    <option value="XL">XL</option>
                    <option value="XXL">XXL</option>
                    <option value="XXXL">XXXL</option>
                </select>
            </div>
            <div>
                <label class="form-label">Qty</label>
                <input type="number" name="qty[]" min="1" value="1"
                       class="form-control qty-input" onchange="updateTotal()">
            </div>
        </div>
        <div style="margin-top:10px;text-align:right;">
            <span style="font-size:13px;color:var(--gray-mid);">Subtotal: </span>
            <span class="subtotal-display" style="font-weight:700;color:var(--white);">Rp 0</span>
        </div>
    </div>
</template>

<script>
// ============================================================
// Data dari PHP
// ============================================================
const productsData = <?= json_encode($prodArr) ?>;
const designsData  = <?= json_encode($desArr)  ?>;

let itemCount = 0;

function formatRp(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function buildProdOptions() {
    return productsData.map(p =>
        `<option value="${p.id}" data-price="${p.price}" data-stock="${p.stock}">
            ${p.name} — ${formatRp(p.price)} (Stok: ${p.stock})
         </option>`
    ).join('');
}

function buildDesOptions() {
    return designsData.map(d =>
        `<option value="${d.id}" data-extra="${d.extra_price}">
            ${d.name} ${d.extra_price > 0 ? '(+' + formatRp(d.extra_price) + ')' : '(Gratis)'}
         </option>`
    ).join('');
}

function addItem() {
    const tpl = document.getElementById('itemTemplate');
    if (!tpl) return;

    const idx  = ++itemCount;
    let html   = tpl.innerHTML
        .replace(/__IDX__/g, idx)
        .replace(/__NUM__/g, idx)
        .replace('__PROD_OPTIONS__', buildProdOptions())
        .replace('__DES_OPTIONS__',  buildDesOptions());

    const wrap = document.createElement('div');
    wrap.innerHTML = html;
    document.getElementById('itemsContainer').appendChild(wrap.firstElementChild);

    // Tampilkan tombol hapus jika lebih dari 1
    refreshRemoveButtons();
    updateTotal();
}

function removeItem(idx) {
    const el = document.getElementById('item-' + idx);
    if (el) el.remove();
    refreshRemoveButtons();
    updateTotal();
}

function refreshRemoveButtons() {
    const items = document.querySelectorAll('.order-item');
    items.forEach(function(el) {
        const btn = el.querySelector('.btn-danger');
        if (btn) btn.style.display = items.length > 1 ? 'inline-block' : 'none';
    });
}

function updateTotal() {
    const items = document.querySelectorAll('.order-item');
    let grand   = 0;
    let count   = 0;

    items.forEach(function(item) {
        const prodSel  = item.querySelector('.product-select');
        const desSel   = item.querySelector('.design-select');
        const qtyInput = item.querySelector('.qty-input');
        const subEl    = item.querySelector('.subtotal-display');

        if (!prodSel || !qtyInput) return;

        const prodOpt = prodSel.options[prodSel.selectedIndex];
        const desOpt  = desSel ? desSel.options[desSel.selectedIndex] : null;
        const price   = prodOpt ? parseFloat(prodOpt.dataset.price || 0) : 0;
        const extra   = desOpt  ? parseFloat(desOpt.dataset.extra  || 0) : 0;
        const qty     = parseInt(qtyInput.value) || 1;
        const sub     = (price + extra) * qty;

        if (subEl) subEl.textContent = formatRp(sub);
        if (price > 0) { grand += sub; count += qty; }
    });

    const grandEl = document.getElementById('grandTotal');
    const countEl = document.getElementById('itemCount');
    const btnSave = document.getElementById('btnSimpan');

    if (grandEl) grandEl.textContent = formatRp(grand);
    if (countEl) countEl.textContent = count + ' item';
    if (btnSave) btnSave.disabled = (grand <= 0);
}

// Tambah item pertama saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    addItem();
});
</script>

<style>
@media(max-width:700px) {
    .order-top-grid { grid-template-columns:1fr !important; }
    .item-grid      { grid-template-columns:1fr 1fr !important; }
}
</style>

<?php include 'footer.php'; ?>
