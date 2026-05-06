        </div><!-- /.page-body -->
    </main><!-- /.main-content -->
</div><!-- /.page-wrapper -->

<!-- ============================================================
     JavaScript Umum
     ============================================================ -->
<script>
// Toggle sidebar (untuk mobile)
function toggleSidebar() {
    var sidebar  = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    sidebar.classList.toggle('open');
    backdrop.classList.toggle('active');
}

function closeSidebar() {
    var sidebar  = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    sidebar.classList.remove('open');
    backdrop.classList.remove('active');
}

// Konfirmasi hapus
function konfirmasiHapus(url, nama) {
    if (confirm('Hapus data "' + nama + '"?\nTindakan ini tidak dapat dibatalkan.')) {
        window.location.href = url;
    }
}

// Auto-dismiss alert setelah 4 detik
document.addEventListener('DOMContentLoaded', function () {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        }, 4000);
    });
});

// Format angka jadi Rupiah (dipakai di form transaksi)
function formatRupiah(angka) {
    return 'Rp ' + parseInt(angka || 0).toLocaleString('id-ID');
}
</script>
</body>
</html>
