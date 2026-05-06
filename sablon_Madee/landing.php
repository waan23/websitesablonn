<?php
// ============================================================
// landing.php - Halaman Utama Publik (Tanpa Login)
// MADE U DESAIN - Sistem Informasi Sablon
// ============================================================
require_once 'koneksi.php';

// Ambil statistik sederhana untuk ditampilkan di hero
$totalProduk    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM products"))['c'];
$totalPesanan   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM transactions"))['c'];
$totalCustomer  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM customers"))['c'];
$totalDesain    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM designs"))['c'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MADE U DESAIN - Sablon & Custom Apparel Manado</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👕</text></svg>">
</head>
<body>
<div class="landing-page">

    <!-- ===== NAVBAR ===== -->
    <nav class="landing-nav">
        <div class="nav-brand">
            <?php if (file_exists('assets/logo.png')): ?>
                <img src="assets/logo.png" alt="Logo" style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid var(--orange);">
            <?php else: ?>
                <div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--orange),var(--orange-dark));display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-size:18px;color:white;">M</div>
            <?php endif; ?>
            <div>
                <div class="brand-text">MADE U DESIGN</div>
                <span class="brand-sub">Sablon & Custom Apparel</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="#layanan">Layanan</a>
            <a href="#kontak">Kontak</a>
            <a href="index.php" class="btn btn-primary btn-sm">🖥️ Dashboard</a>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <section class="hero" id="home">
        <div class="hero-grid">
            <!-- Kiri: Teks -->
            <div class="hero-content">
                <div class="hero-eyebrow">
                    <span>✨</span> Premium Custom Sablon
                </div>
                <h1 class="hero-title">
                    MADE U<br><span>DESIGN</span>
                </h1>
                <p class="hero-subtitle">
                   Made U Design melayani jasa sablon kaos, bordir seragam, custom seragam, custom lanyard, custom ID card, souvenir, dan lainnya.
                </p>
                <div class="hero-actions">
                    <a href="#kontak" class="btn-hero btn-hero-primary">📞 Hubungi Kami</a>
                    <a href="index.php" class="btn-hero btn-hero-outline">🖥️ Masuk Sistem</a>
                </div>
            </div>

            <!-- Kanan: Mockup Statistik -->
            <div class="hero-visual">
                <div class="hero-mockup">
                    <div style="font-size:11px;color:var(--orange);text-transform:uppercase;letter-spacing:2px;margin-bottom:18px;">📊 Statistik Usaha</div>
                    <div class="mockup-stats">
                        <div class="mockup-stat">
                            <div class="mockup-stat-val"><?= $totalProduk ?>+</div>
                            <div class="mockup-stat-lbl">Produk Tersedia</div>
                        </div>
                        <div class="mockup-stat">
                            <div class="mockup-stat-val"><?= $totalPesanan ?>+</div>
                            <div class="mockup-stat-lbl">Total Pesanan</div>
                        </div>
                        <div class="mockup-stat">
                            <div class="mockup-stat-val"><?= $totalCustomer ?>+</div>
                            <div class="mockup-stat-lbl">Customer</div>
                        </div>
                        <div class="mockup-stat">
                            <div class="mockup-stat-val"><?= $totalDesain ?>+</div>
                            <div class="mockup-stat-lbl">Desain</div>
                        </div>
                    </div>
                    <!-- Preview produk -->
                    <div style="margin-top:18px;padding-top:18px;border-top:1px solid var(--border);">
                        <div style="font-size:11px;color:var(--gray-mid);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:12px;">Produk Terbaru</div>
                        <?php
                        $produk = mysqli_query($koneksi, "SELECT p.name, p.price, c.name as cat FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.id DESC LIMIT 3");
                        while ($r = mysqli_fetch_assoc($produk)):
                        ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px;">
                            <span style="color:var(--white);">👕 <?= htmlspecialchars($r['name']) ?></span>
                            <span style="color:var(--orange);font-weight:600;"><?= rupiah($r['price']) ?></span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== LAYANAN ===== -->
    <section id="layanan" style="padding:60px 32px;background:var(--black-2);border-top:1px solid var(--border);">
        <div style="max-width:1200px;margin:0 auto;">
            <div style="text-align:center;margin-bottom:40px;">
                <div style="font-size:12px;color:var(--orange);text-transform:uppercase;letter-spacing:3px;margin-bottom:8px;">Apa yang kami buat?</div>
                <h2 style="font-family:var(--font-display);font-size:40px;color:var(--white);letter-spacing:2px;">LAYANAN KAMI</h2>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;">
                <?php
                $layanan = [
                    ['icon'=>'👕','nama'=>'Kaos Custom','desc'=>'Cotton combed 30s & 24s, sablon full color'],
                    ['icon'=>'🧥','nama'=>'Jaket','desc'=>'Fleece premium, bahan distro berkualitas'],
                    ['icon'=>'🎽','nama'=>'Lanyard','desc'=>'Sublimasi full color, tali neck strap'],
                    ['icon'=>'🎨','nama'=>'Desain Custom','desc'=>'Tim desainer siap wujudkan idemu'],
                    ['icon'=>'📦','nama'=>'Order Massal','desc'=>'Harga spesial untuk jumlah banyak'],
                ];
                foreach ($layanan as $l):
                ?>
                <div style="background:var(--black-3);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;text-align:center;transition:var(--transition);" onmouseover="this.style.borderColor='var(--orange)'" onmouseout="this.style.borderColor='var(--border)'">
                    <div style="font-size:36px;margin-bottom:12px;"><?= $l['icon'] ?></div>
                    <div style="font-family:var(--font-heading);font-size:17px;font-weight:700;color:var(--white);margin-bottom:6px;"><?= $l['nama'] ?></div>
                    <div style="font-size:13px;color:var(--gray-mid);"><?= $l['desc'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ===== KONTAK & MAPS ===== -->
    <section class="contact-section" id="kontak">
        <div class="contact-inner">
            <div class="contact-title">HUBUNGI KAMI</div>
            <p class="contact-sub">Siap melayani pesanan Anda — online maupun langsung ke lokasi.</p>

            <div class="contact-grid">
                <!-- Info Kontak -->
                <div class="contact-info-list">
                    <!-- Alamat -->
                    <div class="contact-item">
                        <div class="contact-icon">📍</div>
                        <div class="contact-detail">
                            <div class="label">Alamat</div>
                            <div class="value">Sablon Kaos Manado, Tingkulu, Kec. Wanea, Kota Manado,<br> Sulawesi Utara 95115</div>
                        </div>
                    </div>

                    <!-- WhatsApp -->
                    <div class="contact-item">
                        <div class="contact-icon">📱</div>
                        <div class="contact-detail">
                            <div class="label">WhatsApp / Telepon</div>
                            <div class="value">
                                <a href="https://wa.me/62815-4313-4178" target="_blank" style="color:var(--white);">+62 815-4313-4178</a>
                            </div>
                        </div>
                    </div>

                    <!-- Instagram -->
                    <div class="contact-item">
                        <div class="contact-icon" style="background:rgba(225,48,108,0.15);border-color:rgba(225,48,108,0.3);">📸</div>
                        <div class="contact-detail">
                            <div class="label">Instagram</div>
                            <div class="value">
                                <a href="https://www.instagram.com/madeudesign?igsh=MTVsb28yajRpdXp3MA==" target="_blank" style="color:var(--white);">@madeudesign</a>
                            </div>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="contact-item">
                        <div class="contact-icon" style="background:rgba(41,128,185,0.15);border-color:rgba(41,128,185,0.3);">✉️</div>
                        <div class="contact-detail">
                            <div class="label">Email</div>
                            <div class="value">
                                <a href="mailto:info@madeudesain.com" style="color:var(--white);">info@madeudesain.com</a>
                            </div>
                        </div>
                    </div>

                    <!-- Jam Operasional -->
                    <div class="contact-item">
                        <div class="contact-icon">🕐</div>
                        <div class="contact-detail">
                            <div class="label">Jam Operasional</div>
                            <div class="value">Senin – Jumat: 10.00 – 22.00 WITA<br>Sabtu: 10.00 – 16.00 WITA<br>Minggu & Hari Libur: Tutup</div>
                        </div>
                    </div>

                    <!-- Tombol aksi -->
                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;">
                        <a href="https://wa.me/6281543134178" target="_blank" class="btn btn-success">
                            📱 Chat WhatsApp
                        </a>
                        <a href="mailto:info@madeudesain.com" class="btn btn-info">
                            ✉️ Kirim Email
                        </a>
                        <a href="https://www.instagram.com/madeudesign?igsh=MTVsb28yajRpdXp3MA==" target="_blank" class="btn btn-secondary">
                            📸 Follow IG
                        </a>
                    </div>
                </div>

                <!-- Maps -->
                <div>
                    <div class="map-container">
                        <!--
                            GANTI src di bawah dengan embed link Google Maps lokasi Anda:
                            1. Buka Google Maps → cari lokasi → klik Share → Embed a map
                            2. Copy src dari tag <iframe> yang diberikan
                        -->
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31927.32820617697!2d124.8257875!3d1.4748412!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3287535f56a0d38f%3A0x7d28f80bd5745bfa!2sManado%2C%20North%20Sulawesi!5e0!3m2!1sen!2sid!4v1700000000000!5m2!1sen!2sid"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                        <a class="map-link" href="https://maps.app.goo.gl/HC2TjX5NVyFhg7Ae8?g_st=ac" target="_blank">
                            📍 Buka di Google Maps →
                        </a>
                    </div>
                    <div style="margin-top:14px;background:var(--black-3);border:1px solid var(--border);border-radius:var(--radius);padding:16px;font-size:13px;color:var(--gray-mid);line-height:1.7;">
                        💡 <strong style="color:var(--white);">Cara ke sini:</strong><br>
                        Terletak di Jl. Maengket, mudah dijangkau dari pusat kota Manado. Parkir tersedia di depan toko.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <footer class="footer">
        <p>© <?= date('Y') ?> <span>MADE U DESIGN</span> — Sablon & Custom Apparel Manado. All rights reserved.</p>
        <p style="margin-top:6px;font-size:12px;">
            <a href="index.php" style="color:var(--orange);">🖥️ Dashboard Admin</a> |
            <a href="https://wa.me/6281543134178" target="_blank" style="color:var(--orange);">📱 WhatsApp</a> |
            <a href="https://www.instagram.com/madeudesign?igsh=MTVsb28yajRpdXp3MA==" target="_blank" style="color:var(--orange);">📸 Instagram</a>
        </p>
    </footer>

</div><!-- /.landing-page -->
</body>
</html>
