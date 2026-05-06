<?php
// ============================================================
// cancel_order.php - Batalkan Pesanan
// ============================================================
require_once 'koneksi.php';
requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $order = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT * FROM transactions WHERE id=$id"));

    if ($order && $order['status'] !== 'cancel') {
        mysqli_query($koneksi,
            "UPDATE transactions SET status='cancel' WHERE id=$id");
        $_SESSION['msg_success'] = "Pesanan {$order['invoice_number']} berhasil dibatalkan.";
    } elseif (!$order) {
        $_SESSION['msg_error'] = 'Pesanan tidak ditemukan.';
    } else {
        $_SESSION['msg_error'] = 'Pesanan sudah dibatalkan sebelumnya.';
    }
}

redirect('transactions_list.php');
