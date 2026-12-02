<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Pastikan halaman ini hanya bisa diakses admin.
// Sesuaikan pengecekan role dengan sistem login admin kamu.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard_admin.php');
    exit;
}

$pdo = require __DIR__ . '/database.php';

$orderId = isset($_POST['order_id'])
    ? (int) $_POST['order_id']
    : 0;

if ($orderId < 1) {
    header('Location: dashboard_admin.php');
    exit;
}

$stmt = $pdo->prepare(
    "UPDATE orders
     SET status_pembayaran = 'Lunas',
         waktu_pembayaran = NOW()
     WHERE id = :id
       AND status_pembayaran = 'Menunggu Konfirmasi'"
);

$stmt->execute(array(
    ':id' => $orderId
));

header('Location: dashboard_admin.php');
exit;
?>