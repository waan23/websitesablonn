<?php
// ============================================================
// categories.php - CRUD Kategori Produk
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'categories';
$pageTitle  = 'Kategori Produk';

$action   = $_GET['action'] ?? 'list';
$id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editData = null;

// ----- TAMBAH -----
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = escape($koneksi, $_POST['nama'] ?? '');
    $desc = escape($koneksi, $_POST['deskripsi'] ?? '');

    if (empty($nama)) {
        $_SESSION['msg_error'] = 'Nama kategori wajib diisi.';
    } else {
        // Cek duplikat
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id FROM categories WHERE name='$nama' LIMIT 1"));
        if ($cek) {
            $_SESSION['msg_error'] = "Kategori '$nama' sudah ada.";
        } else {
            mysqli_query($koneksi, "INSERT INTO categories (name, description) VALUES ('$nama','$desc')");
            $_SESSION['msg_success'] = "Kategori '$nama' berhasil ditambahkan.";
        }
    }
    redirect('categories.php');
}

// ----- AMBIL DATA EDIT -----
if ($action === 'edit' && $id > 0) {
    $editData = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM categories WHERE id=$id"));
    if (!$editData) {
        $_SESSION['msg_error'] = 'Kategori tidak ditemukan.';
        redirect('categories.php');
    }
}

// ----- UPDATE -----
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)$_POST['id'];
    $nama = escape($koneksi, $_POST['nama'] ?? '');
    $desc = escape($koneksi, $_POST['deskripsi'] ?? '');

    if (empty($nama)) {
        $_SESSION['msg_error'] = 'Nama kategori wajib diisi.';
        redirect("categories.php?action=edit&id=$id");
    } else {
        mysqli_query($koneksi, "UPDATE categories SET name='$nama', description='$desc' WHERE id=$id");
        $_SESSION['msg_success'] = "Kategori '$nama' berhasil diperbarui.";
        redirect('categories.php');
    }
}

// ----- HAPUS -----
if ($action === 'delete' && $id > 0) {
    // Cek apakah ada produk yang memakai kategori ini
    $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM products WHERE category_id=$id"));
    if ((int)$cek['c'] > 0) {
        $_SESSION['msg_error'] = 'Tidak bisa dihapus — ada ' . $cek['c'] . ' produk yang menggunakan kategori ini.';
    } else {
        $row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT name FROM categories WHERE id=$id"));
        if ($row) {
            mysqli_query($koneksi, "DELETE FROM categories WHERE id=$id");
            $_SESSION['msg_success'] = "Kategori '{$row['name']}' berhasil dihapus.";
        }
    }
    redirect('categories.php');
}

// ============================================================
// AMBIL SEMUA KATEGORI + JUMLAH PRODUK
// ============================================================
$cari  = escape($koneksi, $_GET['cari'] ?? '');
$where = $cari ? "WHERE cat.name LIKE '%$cari%'" : '';

$categories = mysqli_query($koneksi,
    "SELECT cat.*, COUNT(p.id) as jumlah_produk
     FROM categories cat
     LEFT JOIN products p ON p.category_id = cat.id
     $where
     GROUP BY cat.id
     ORDER BY cat.name ASC");

include 'header.php';
?>

<!-- ============================================================
     TOOLBAR
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title">🏷️ Data Kategori</span>
        <button class="btn btn-primary" onclick="toggleForm('formTambah')">+ Tambah Kategori</button>
    </div>

    <!-- FORM CARI -->
    <div class="card-body" style="padding:14px 22px;border-bottom:1px solid var(--border);">
        <form method="GET" style="display:flex;gap:10px;align-items:center;">
            <input type="text" name="cari" class="form-control" style="width:240px;"
                   placeholder="🔍 Cari nama kategori..." value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn btn-secondary">Cari</button>
            <?php if ($cari): ?>
            <a href="categories.php" class="btn btn-secondary">✕ Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- ============================================================
     FORM TAMBAH (hidden by default)
     ============================================================ -->
<div class="card" id="formTambah" style="display:<?= ($action==='add'||isset($_SESSION['show_add']))?'block':'none' ?>;">
    <div class="card-header">
        <span class="card-title">➕ Tambah Kategori Baru</span>
        <button class="btn btn-secondary btn-sm" onclick="toggleForm('formTambah')">✕ Tutup</button>
    </div>
    <div class="card-body">
        <form method="POST" action="categories.php?action=add">
            <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                <div>
                    <label class="form-label">Nama Kategori <span style="color:var(--orange)">*</span></label>
                    <input type="text" name="nama" class="form-control" placeholder="mis. Kaos, Hoodie..."
                           maxlength="100" required>
                </div>
                <div>
                    <label class="form-label">Deskripsi (opsional)</label>
                    <input type="text" name="deskripsi" class="form-control"
                           placeholder="Deskripsi singkat kategori ini..." maxlength="255">
                </div>
            </div>
            <div style="margin-top:16px;">
                <button type="submit" class="btn btn-primary">💾 Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================
     FORM EDIT (tampil jika action=edit)
     ============================================================ -->
<?php if ($action === 'edit' && $editData): ?>
<div class="card">
    <div class="card-header">
        <span class="card-title">✏️ Edit Kategori</span>
        <a href="categories.php" class="btn btn-secondary btn-sm">✕ Batal</a>
    </div>
    <div class="card-body">
        <form method="POST" action="categories.php?action=update">
            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
            <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                <div>
                    <label class="form-label">Nama Kategori <span style="color:var(--orange)">*</span></label>
                    <input type="text" name="nama" class="form-control"
                           value="<?= htmlspecialchars($editData['name']) ?>" maxlength="100" required>
                </div>
                <div>
                    <label class="form-label">Deskripsi (opsional)</label>
                    <input type="text" name="deskripsi" class="form-control"
                           value="<?= htmlspecialchars($editData['description'] ?? '') ?>" maxlength="255">
                </div>
            </div>
            <div style="margin-top:16px;">
                <button type="submit" class="btn btn-primary">💾 Perbarui</button>
                <a href="categories.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ============================================================
     TABEL KATEGORI
     ============================================================ -->
<div class="card">
    <div class="table-responsive">
        <?php if ($categories && mysqli_num_rows($categories) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th style="text-align:center;">Jumlah Produk</th>
                    <th>Dibuat</th>
                    <th style="text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($cat = mysqli_fetch_assoc($categories)): ?>
            <tr>
                <td style="color:var(--gray-mid);"><?= $no++ ?></td>
                <td>
                    <div style="font-weight:700;color:var(--white);">
                        🏷️ <?= htmlspecialchars($cat['name']) ?>
                    </div>
                </td>
                <td style="color:var(--gray-mid);font-size:13px;">
                    <?= htmlspecialchars($cat['description'] ?? '—') ?>
                </td>
                <td style="text-align:center;">
                    <span class="badge <?= $cat['jumlah_produk'] > 0 ? 'badge-green' : 'badge-orange' ?>">
                        <?= $cat['jumlah_produk'] ?> produk
                    </span>
                </td>
                <td style="color:var(--gray-mid);font-size:12px;">
                    <?= date('d M Y', strtotime($cat['created_at'])) ?>
                </td>
                <td>
                    <div style="display:flex;gap:6px;justify-content:center;">
                        <a href="categories.php?action=edit&id=<?= $cat['id'] ?>"
                           class="btn btn-sm btn-secondary">✏️ Edit</a>
                        <?php if ($cat['jumlah_produk'] == 0): ?>
                        <button onclick="konfirmasiHapus('categories.php?action=delete&id=<?= $cat['id'] ?>','<?= addslashes($cat['name']) ?>')"
                                class="btn btn-sm btn-danger">🗑️ Hapus</button>
                        <?php else: ?>
                        <button class="btn btn-sm btn-danger" disabled
                                title="Tidak bisa dihapus — ada produk yang menggunakan kategori ini"
                                style="opacity:0.4;cursor:not-allowed;">🗑️ Hapus</button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🏷️</div>
            <p>
                <?= $cari ? "Tidak ada kategori yang cocok dengan pencarian \"$cari\"." : 'Belum ada kategori. Tambahkan kategori pertama Anda.' ?>
            </p>
            <?php if (!$cari): ?>
            <button class="btn btn-primary" onclick="toggleForm('formTambah')">+ Tambah Kategori</button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleForm(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') el.querySelector('input[type="text"]')?.focus();
}
</script>

<?php include 'footer.php'; ?>
