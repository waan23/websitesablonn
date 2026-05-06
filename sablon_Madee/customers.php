<?php
// ============================================================
// customers.php - CRUD Data Customer
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'customers';
$pageTitle  = 'Data Customer';

// ============================================================
// PROSES TAMBAH / EDIT / HAPUS
// ============================================================
$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editData = null;

// ----- TAMBAH -----
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = escape($koneksi, $_POST['nama'] ?? '');
    $telepon = escape($koneksi, $_POST['telepon'] ?? '');
    $alamat  = escape($koneksi, $_POST['alamat'] ?? '');

    if (empty($nama)) {
        $_SESSION['msg_error'] = 'Nama customer wajib diisi.';
    } else {
        mysqli_query($koneksi,
            "INSERT INTO customers (name, phone, address) VALUES ('$nama','$telepon','$alamat')");
        $_SESSION['msg_success'] = "Customer '$nama' berhasil ditambahkan.";
    }
    redirect('customers.php');
}

// ----- EDIT (GET: ambil data) -----
if ($action === 'edit' && $id > 0) {
    $res = mysqli_query($koneksi, "SELECT * FROM customers WHERE id=$id");
    $editData = mysqli_fetch_assoc($res);
    if (!$editData) { $_SESSION['msg_error'] = 'Data tidak ditemukan.'; redirect('customers.php'); }
}

// ----- UPDATE -----
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)$_POST['id'];
    $nama    = escape($koneksi, $_POST['nama'] ?? '');
    $telepon = escape($koneksi, $_POST['telepon'] ?? '');
    $alamat  = escape($koneksi, $_POST['alamat'] ?? '');

    if (empty($nama)) {
        $_SESSION['msg_error'] = 'Nama customer wajib diisi.';
    } else {
        mysqli_query($koneksi,
            "UPDATE customers SET name='$nama', phone='$telepon', address='$alamat' WHERE id=$id");
        $_SESSION['msg_success'] = "Customer '$nama' berhasil diperbarui.";
    }
    redirect('customers.php');
}

// ----- HAPUS -----
if ($action === 'delete' && $id > 0) {
    $row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT name FROM customers WHERE id=$id"));
    mysqli_query($koneksi, "DELETE FROM customers WHERE id=$id");
    $_SESSION['msg_success'] = "Customer '{$row['name']}' berhasil dihapus.";
    redirect('customers.php');
}

// ============================================================
// AMBIL DAFTAR CUSTOMER (dengan pencarian)
// ============================================================
$search = escape($koneksi, $_GET['search'] ?? '');
$where  = $search ? "WHERE name LIKE '%$search%' OR phone LIKE '%$search%'" : '';
$customers = mysqli_query($koneksi,
    "SELECT * FROM customers $where ORDER BY name ASC");
$total = mysqli_num_rows($customers);

include 'header.php';
?>

<!-- ============================================================
     FORM TAMBAH / EDIT
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><?= $editData ? '✏️ Edit Customer' : '➕ Tambah Customer' ?></span>
        <?php if ($editData): ?>
            <a href="customers.php" class="btn btn-secondary btn-sm">← Batal</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST" action="customers.php?action=<?= $editData ? 'update' : 'add' ?>">
            <?php if ($editData): ?>
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">👤 Nama Customer <span style="color:var(--orange);">*</span></label>
                    <input type="text" name="nama" class="form-control"
                        placeholder="Contoh: Budi Santoso"
                        value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">📱 Nomor Telepon / WA</label>
                    <input type="text" name="telepon" class="form-control"
                        placeholder="08xxxxxxxxxx"
                        value="<?= htmlspecialchars($editData['phone'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">📍 Alamat</label>
                <textarea name="alamat" class="form-control" rows="2"
                    placeholder="Jl. Contoh No. 1, Kota"><?= htmlspecialchars($editData['address'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <?= $editData ? '💾 Simpan Perubahan' : '➕ Tambah Customer' ?>
            </button>
        </form>
    </div>
</div>

<!-- ============================================================
     DAFTAR CUSTOMER
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title">👥 Daftar Customer <span style="color:var(--gray-mid);font-size:14px;font-weight:400;">(<?= $total ?>)</span></span>
        <!-- Search -->
        <form method="GET" style="display:flex;gap:8px;align-items:center;">
            <input type="text" name="search" class="form-control" style="width:200px;padding:8px 12px;"
                placeholder="🔍 Cari nama / telepon..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            <?php if ($search): ?>
                <a href="customers.php" class="btn btn-sm btn-secondary">✕</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <?php if ($total > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama</th>
                    <th>Telepon / WA</th>
                    <th>Alamat</th>
                    <th>Terdaftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($c = mysqli_fetch_assoc($customers)): ?>
            <tr>
                <td style="color:var(--gray-mid);"><?= $no++ ?></td>
                <td>
                    <strong style="color:var(--white);"><?= htmlspecialchars($c['name']) ?></strong>
                </td>
                <td>
                    <?php if ($c['phone']): ?>
                    <a href="https://wa.me/62<?= ltrim($c['phone'], '0') ?>" target="_blank"
                       style="color:var(--gray-light);">
                        📱 <?= htmlspecialchars($c['phone']) ?>
                    </a>
                    <?php else: ?>
                    <span style="color:var(--gray);">—</span>
                    <?php endif; ?>
                </td>
                <td style="color:var(--gray-mid);font-size:13px;max-width:200px;">
                    <?= $c['address'] ? htmlspecialchars(substr($c['address'], 0, 60)) . (strlen($c['address'])>60?'…':'') : '—' ?>
                </td>
                <td style="color:var(--gray-mid);font-size:12px;"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="customers.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-info">✏️ Edit</a>
                        <button onclick="konfirmasiHapus('customers.php?action=delete&id=<?= $c['id'] ?>','<?= addslashes($c['name']) ?>')"
                            class="btn btn-sm btn-danger">🗑️ Hapus</button>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">👥</div>
            <p><?= $search ? "Tidak ada customer dengan kata kunci \"$search\"." : 'Belum ada data customer.' ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
