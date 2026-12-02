
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: riwayat_pesanan.php');
    exit;
}

$pdo = require __DIR__ . '/database.php';

$userId = (int) $_SESSION['user_id'];
$orderId = (int) ($_POST['order_id'] ?? 0);

if ($orderId < 1) {
    header('Location: riwayat_pesanan.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Memastikan pesanan milik pengguna dan masih Diproses
    $stmt = $pdo->prepare(
        "SELECT id FROM orders
         WHERE id = :order_id
         AND user_id = :user_id
         AND status = 'Diproses'
         FOR UPDATE"
    );

    $stmt->execute(array(
        ':order_id' => $orderId,
        ':user_id' => $userId
    ));

    $order = $stmt->fetch();

    if (!$order) {
        $pdo->rollBack();
        header('Location: riwayat_pesanan.php');
        exit;
    }

    // Menghapus detail produk terlebih dahulu
    $deleteItems = $pdo->prepare(
        "DELETE FROM order_items
         WHERE order_id = :order_id"
    );

    $deleteItems->execute(array(
        ':order_id' => $orderId
    ));

    // Menghapus data pesanan
    $deleteOrder = $pdo->prepare(
        "DELETE FROM orders
         WHERE id = :order_id
         AND user_id = :user_id"
    );

    $deleteOrder->execute(array(
        ':order_id' => $orderId,
        ':user_id' => $userId
    ));

    $pdo->commit();

    header('Location: riwayat_pesanan.php');
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die('Pesanan gagal dibatalkan. Silakan coba kembali.');
}
?>
