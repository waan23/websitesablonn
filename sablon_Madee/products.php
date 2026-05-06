<?php
// ============================================================
// products.php - CRUD Data Produk Sablon
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'products';
$pageTitle  = 'Data Produk';

$action   = $_GET['action'] ?? 'list';
$id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editData = null;

// ----- TAMBAH -----
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $katId = (int)$_POST['kategori_id'];
    $nama  = escape($koneksi, $_POST['nama']);
    $harga = (int)str_replace(['.','Rp ',' '], '', $_POST['harga']);
    $stok  = (int)$_POST['stok'];

    if (empty($nama) || $harga < 0) {
        $_SESSION['msg_error'] = 'Nama dan harga produk wajib diisi.';
    } else {
        mysqli_query($koneksi,
            "INSERT INTO products (category_id, name, price, stock) VALUES ($katId,'$nama',$harga,$stok)");
        $newId = mysqli_insert_id($koneksi);
        // Catat stok awal di stock_logs
        if ($stok > 0) {
            mysqli_query($koneksi,
                "INSERT INTO stock_logs (product_id, type, qty, note) VALUES ($newId,'in',$stok,'Stok awal produk baru')");
        }
        $_SESSION['msg_success'] = "Produk '$nama' berhasil ditambahkan.";
    }
    redirect('products.php');
}

// ----- EDIT (GET) -----
if ($action === 'edit' && $id > 0) {
    $editData = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM products WHERE id=$id"));
    if (!$editData) { $_SESSION['msg_error'] = 'Produk tidak ditemukan.'; redirect('products.php'); }
}

// ----- UPDATE -----
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)$_POST['id'];
    $katId = (int)$_POST['kategori_id'];
    $nama  = escape($koneksi, $_POST['nama']);
    $harga = (int)str_replace(['.','Rp ',' '], '', $_POST['harga']);
    $stok  = (int)$_POST['stok'];

    // Cek perubahan stok untuk log
    $lama = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT stock FROM products WHERE id=$id"));
    $selisih = $stok - (int)$lama['stock'];

    mysqli_query($koneksi,
        "UPDATE products SET category_id=$katId, name='$nama', price=$harga, stock=$stok WHERE id=$id");

    if ($selisih != 0) {
        $type  = $selisih > 0 ? 'in' : 'out';
        $qty   = abs($selisih);
        $note  = escape($koneksi, "Penyesuaian stok manual oleh admin");
        mysqli_query($koneksi,
            "INSERT INTO stock_logs (product_id, type, qty, note) VALUES ($id,'$type',$qty,'$note')");
    }

    $_SESSION['msg_success'] = "Produk '$nama' berhasil diperbarui.";
    redirect('products.php');
}

// ----- HAPUS -----
if ($action === 'delete' && $id > 0) {
    $row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT name FROM products WHERE id=$id"));
    mysqli_query($koneksi, "DELETE FROM products WHERE id=$id");
    $_SESSION['msg_success'] = "Produk '{$row['name']}' berhasil dihapus.";
    redirect('products.php');
}

// ============================================================
// DATA KATEGORI (untuk dropdown)
// ============================================================
$kategoriList = mysqli_query($koneksi, "SELECT * FROM categories ORDER BY name");

// ============================================================
// DAFTAR PRODUK
// ============================================================
$search = escape($koneksi, $_GET['search'] ?? '');
$filter_kat = isset($_GET['kat']) ? (int)$_GET['kat'] : 0;

$where = "WHERE 1=1";
if ($search)     $where .= " AND p.name LIKE '%$search%'";
if ($filter_kat) $where .= " AND p.category_id = $filter_kat";

$products = mysqli_query($koneksi,
    "SELECT p.*, c.name as cat_name FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     $where ORDER BY p.name ASC");
$total = mysqli_num_rows($products);

include 'header.php';
?>

<!-- ============================================================
     FORM TAMBAH / EDIT
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><?= $editData ? '✏️ Edit Produk' : '➕ Tambah Produk' ?></span>
        <?php if ($editData): ?>
            <a href="products.php" class="btn btn-secondary btn-sm">← Batal</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST" action="products.php?action=<?= $editData ? 'update' : 'add' ?>">
            <?php if ($editData): ?>
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">🏷️ Kategori</label>
                    <select name="kategori_id" class="form-control">
                        <option value="0">-- Pilih Kategori --</option>
                        <?php
                        mysqli_data_seek($kategoriList, 0);
                        while ($k = mysqli_fetch_assoc($kategoriList)):
                        ?>
                        <option value="<?= $k['id'] ?>"
                            <?= ($editData && $editData['category_id']==$k['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">👕 Nama Produk <span style="color:var(--orange);">*</span></label>
                    <input type="text" name="nama" class="form-control"
                        placeholder="Contoh: Kaos Polos Cotton Combed 30s"
                        value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">💰 Harga Dasar (Rp)</label>
                    <input type="number" name="harga" class="form-control" min="0"
                        placeholder="45000"
                        value="<?= $editData['price'] ?? '0' ?>" required>
                    <div class="form-hint">Harga per item sebelum desain</div>
                </div>
                <div class="form-group">
                    <label class="form-label">📦 Stok</label>
                    <input type="number" name="stok" class="form-control" min="0"
                        placeholder="100"
                        value="<?= $editData['stock'] ?? '0' ?>" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <?= $editData ? '💾 Simpan Perubahan' : '➕ Tambah Produk' ?>
            </button>
        </form>
    </div>
</div>

<!-- ============================================================
     DAFTAR PRODUK
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title">👕 Daftar Produk <span style="color:var(--gray-mid);font-size:14px;font-weight:400;">(<?= $total ?>)</span></span>
    </div>

    <!-- Filter -->
    <div class="filter-bar">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="text" name="search" class="form-control" style="width:200px;"
                placeholder="🔍 Cari produk..." value="<?= htmlspecialchars($search) ?>">
            <select name="kat" class="form-control" style="width:150px;" onchange="this.form.submit()">
                <option value="0">Semua Kategori</option>
                <?php
                $kategoriList2 = mysqli_query($koneksi, "SELECT * FROM categories ORDER BY name");
                while ($k = mysqli_fetch_assoc($kategoriList2)):
                ?>
                <option value="<?= $k['id'] ?>" <?= $filter_kat==$k['id']?'selected':'' ?>>
                    <?= htmlspecialchars($k['name']) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            <?php if ($search || $filter_kat): ?>
                <a href="products.php" class="btn btn-sm btn-secondary">✕ Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <?php if ($total > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($p = mysqli_fetch_assoc($products)): ?>
            <tr>
                <td style="color:var(--gray-mid);"><?= $no++ ?></td>
                <td><strong style="color:var(--white);"><?= htmlspecialchars($p['name']) ?></strong></td>
                <td>
                    <?php if ($p['cat_name']): ?>
                    <span class="badge badge-orange"><?= htmlspecialchars($p['cat_name']) ?></span>
                    <?php else: ?>
                    <span style="color:var(--gray);">—</span>
                    <?php endif; ?>
                </td>
                <td style="font-weight:600;color:var(--orange);"><?= rupiah($p['price']) ?></td>
                <td>
                    <div class="stock-indicator">
                        <span class="stock-dot <?= $p['stock'] == 0 ? 'stock-empty' : ($p['stock'] < 10 ? 'stock-low' : 'stock-ok') ?>"></span>
                        <strong style="color:<?= $p['stock']==0?'var(--danger)':($p['stock']<10?'var(--warning)':'var(--success)') ?>">
                            <?= number_format($p['stock']) ?>
                        </strong>
                    </div>
                </td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="products.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-info">✏️ Edit</a>
                        <button onclick="konfirmasiHapus('products.php?action=delete&id=<?= $p['id'] ?>','<?= addslashes($p['name']) ?>')"
                            class="btn btn-sm btn-danger">🗑️</button>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">👕</div>
            <p>Belum ada produk. Tambahkan produk pertama.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
