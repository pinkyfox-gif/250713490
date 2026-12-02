<?php
session_start();


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: katalog.php');
    exit;
}

$pdo = require __DIR__ . '/database.php';

$userId = (int)$_SESSION['user_id'];
$orderId = (int)($_POST['order_id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$komentar = trim($_POST['komentar'] ?? '');

$productMap = array(
    1 => 'Butter Croissant',
    2 => 'Chocolate Danish',
    3 => 'Classic Sourdough',
    4 => 'Milk Bread',
    5 => 'Strawberry Shortcake',
    6 => 'Chocolate Brownies',
    7 => 'Cinnamon Roll',
    8 => 'Cheese Bun'
);

if (
    $orderId < 1 ||
    !isset($productMap[$productId]) ||
    $rating < 1 ||
    $rating > 5 ||
    $komentar === ''
) {
    die('Data rating tidak valid.');
}

// Memastikan pesanan milik pelanggan dan sudah selesai
$stmt = $pdo->prepare(
    "SELECT id FROM orders
     WHERE id = :order_id
     AND user_id = :user_id
     AND status = 'Selesai'"
);

$stmt->execute(array(
    ':order_id' => $orderId,
    ':user_id' => $userId
));

$order = $stmt->fetch();

if (!$order) {
    die('Pesanan belum selesai atau tidak ditemukan.');
}

// Memastikan produk benar-benar ada dalam pesanan
$stmtItem = $pdo->prepare(
    "SELECT COUNT(*)
     FROM order_items
     WHERE order_id = :order_id
     AND nama_produk = :nama_produk"
);

$stmtItem->execute(array(
    ':order_id' => $orderId,
    ':nama_produk' => $productMap[$productId]
));

if ($stmtItem->fetchColumn() < 1) {
    die('Produk tidak ditemukan dalam pesanan.');
}

// Menyimpan review
try {
    $insert = $pdo->prepare(
        "INSERT INTO reviews
        (user_id, product_id, rating, komentar)
        VALUES
        (:user_id, :product_id, :rating, :komentar)"
    );

    $insert->execute(array(
        ':user_id' => $userId,
        ':product_id' => $productId,
        ':rating' => $rating,
        ':komentar' => $komentar
    ));

    header('Location: status_pesanan.php?id=' . $orderId);
    exit;

} catch (PDOException $e) {

    if ($e->getCode() == '23000') {
        die('Kamu sudah memberikan review untuk produk ini.');
    }

    throw $e;
}
