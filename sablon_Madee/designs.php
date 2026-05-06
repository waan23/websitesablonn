<?php
// ============================================================
// designs.php - CRUD Desain Sablon (+ Upload Gambar)
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';
requireLogin();

$activePage = 'designs';
$pageTitle  = 'Desain Sablon';

// Buat folder uploads jika belum ada
if (!is_dir('uploads/designs')) {
    mkdir('uploads/designs', 0755, true);
}

$action   = $_GET['action'] ?? 'list';
$id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editData = null;

// ============================================================
// FUNGSI UPLOAD GAMBAR
// ============================================================
function uploadGambar($file, $oldImage = '') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return $oldImage; // kembalikan gambar lama jika tidak ada upload baru
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize      = 2 * 1024 * 1024; // 2 MB

    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Format file harus JPG, PNG, GIF, atau WebP.');
    }

    if ($file['size'] > $maxSize) {
        throw new Exception('Ukuran file maksimal 2 MB.');
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'desain_' . time() . '_' . rand(100, 999) . '.' . strtolower($ext);
    $dest     = 'uploads/designs/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new Exception('Gagal menyimpan file.');
    }

    // Hapus gambar lama
    if ($oldImage && file_exists('uploads/designs/' . $oldImage)) {
        unlink('uploads/designs/' . $oldImage);
    }

    return $filename;
}

// ----- TAMBAH -----
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = escape($koneksi, $_POST['nama'] ?? '');
    $extraHarga = (int)str_replace(['.','Rp ',' '], '', $_POST['extra_price'] ?? 0);

    if (empty($nama)) {
        $_SESSION['msg_error'] = 'Nama desain wajib diisi.';
        redirect('designs.php');
    }

    try {
        $gambar = uploadGambar($_FILES['gambar'] ?? null);
        $gambar = escape($koneksi, $gambar);
        mysqli_query($koneksi,
            "INSERT INTO designs (name, image, extra_price) VALUES ('$nama','$gambar',$extraHarga)");
        $_SESSION['msg_success'] = "Desain '$nama' berhasil ditambahkan.";
    } catch (Exception $e) {
        $_SESSION['msg_error'] = $e->getMessage();
    }
    redirect('designs.php');
}

// ----- EDIT (GET) -----
if ($action === 'edit' && $id > 0) {
    $editData = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM designs WHERE id=$id"));
    if (!$editData) { $_SESSION['msg_error'] = 'Desain tidak ditemukan.'; redirect('designs.php'); }
}

// ----- UPDATE -----
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = (int)$_POST['id'];
    $nama       = escape($koneksi, $_POST['nama'] ?? '');
    $extraHarga = (int)str_replace(['.','Rp ',' '], '', $_POST['extra_price'] ?? 0);
    $oldImage   = $_POST['old_image'] ?? '';

    if (empty($nama)) {
        $_SESSION['msg_error'] = 'Nama desain wajib diisi.';
        redirect('designs.php?action=edit&id=' . $id);
    }

    try {
        $gambar = uploadGambar($_FILES['gambar'] ?? null, $oldImage);
        $gambar = escape($koneksi, $gambar);
        mysqli_query($koneksi,
            "UPDATE designs SET name='$nama', image='$gambar', extra_price=$extraHarga WHERE id=$id");
        $_SESSION['msg_success'] = "Desain '$nama' berhasil diperbarui.";
    } catch (Exception $e) {
        $_SESSION['msg_error'] = $e->getMessage();
    }
    redirect('designs.php');
}

// ----- HAPUS -----
if ($action === 'delete' && $id > 0) {
    $row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT name, image FROM designs WHERE id=$id"));
    if ($row['image'] && file_exists('uploads/designs/' . $row['image'])) {
        unlink('uploads/designs/' . $row['image']);
    }
    mysqli_query($koneksi, "DELETE FROM designs WHERE id=$id");
    $_SESSION['msg_success'] = "Desain '{$row['name']}' berhasil dihapus.";
    redirect('designs.php');
}

// ============================================================
// DAFTAR DESAIN
// ============================================================
$designs = mysqli_query($koneksi, "SELECT * FROM designs ORDER BY name ASC");
$total   = mysqli_num_rows($designs);

include 'header.php';
?>

<!-- ============================================================
     FORM TAMBAH / EDIT
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><?= $editData ? '✏️ Edit Desain' : '🎨 Tambah Desain Sablon' ?></span>
        <?php if ($editData): ?>
            <a href="designs.php" class="btn btn-secondary btn-sm">← Batal</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"
              action="designs.php?action=<?= $editData ? 'update' : 'add' ?>">
            <?php if ($editData): ?>
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <input type="hidden" name="old_image" value="<?= htmlspecialchars($editData['image'] ?? '') ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">🎨 Nama Desain <span style="color:var(--orange);">*</span></label>
                    <input type="text" name="nama" class="form-control"
                        placeholder="Contoh: Desain Grafis Modern"
                        value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">💰 Harga Tambahan Desain (Rp)</label>
                    <input type="number" name="extra_price" class="form-control" min="0"
                        placeholder="0 = gratis"
                        value="<?= $editData['extra_price'] ?? '0' ?>">
                    <div class="form-hint">0 = tidak ada biaya tambahan</div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">🖼️ Upload Gambar Desain (JPG/PNG, maks 2MB)</label>
                <?php if ($editData && $editData['image']): ?>
                    <div style="margin-bottom:10px;">
                        <img src="uploads/designs/<?= htmlspecialchars($editData['image']) ?>"
                             alt="Preview"
                             style="height:80px;border-radius:var(--radius);border:1px solid var(--border);">
                        <div style="font-size:12px;color:var(--gray-mid);margin-top:4px;">Gambar saat ini. Upload baru untuk mengganti.</div>
                    </div>
                <?php endif; ?>
                <input type="file" name="gambar" class="form-control" accept="image/*"
                    id="fileInput" onchange="previewImage(this)">
                <img id="imgPreview" src="" alt="Preview"
                     style="display:none;margin-top:10px;height:80px;border-radius:var(--radius);border:1px solid var(--border);">
            </div>

            <button type="submit" class="btn btn-primary">
                <?= $editData ? '💾 Simpan Perubahan' : '➕ Tambah Desain' ?>
            </button>
        </form>
    </div>
</div>

<!-- ============================================================
     GALERI DESAIN
     ============================================================ -->
<div class="card">
    <div class="card-header">
        <span class="card-title">🎨 Galeri Desain <span style="color:var(--gray-mid);font-size:14px;font-weight:400;">(<?= $total ?>)</span></span>
    </div>
    <div class="card-body">
        <?php if ($total > 0): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;">
        <?php while ($d = mysqli_fetch_assoc($designs)): ?>
            <div class="design-preview-card">
                <div class="design-img-wrap">
                    <?php if ($d['image'] && file_exists('uploads/designs/' . $d['image'])): ?>
                        <img src="uploads/designs/<?= htmlspecialchars($d['image']) ?>"
                             alt="<?= htmlspecialchars($d['name']) ?>">
                    <?php else: ?>
                        🎨
                    <?php endif; ?>
                </div>
                <div class="design-info">
                    <div class="design-name"><?= htmlspecialchars($d['name']) ?></div>
                    <div class="design-price">
                        <?= $d['extra_price'] > 0 ? '+ ' . rupiah($d['extra_price']) : '<span style="color:var(--success);">Gratis</span>' ?>
                    </div>
                    <div style="display:flex;gap:6px;margin-top:10px;">
                        <a href="designs.php?action=edit&id=<?= $d['id'] ?>"
                           class="btn btn-sm btn-info" style="flex:1;justify-content:center;">✏️</a>
                        <button onclick="konfirmasiHapus('designs.php?action=delete&id=<?= $d['id'] ?>','<?= addslashes($d['name']) ?>')"
                            class="btn btn-sm btn-danger" style="flex:1;justify-content:center;">🗑️</button>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🎨</div>
            <p>Belum ada desain. Tambahkan desain pertama.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Preview gambar sebelum upload
function previewImage(input) {
    var preview = document.getElementById('imgPreview');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'footer.php'; ?>
