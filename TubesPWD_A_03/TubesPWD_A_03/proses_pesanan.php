<?php
session_start();

// Memastikan pelanggan sudah login dan keranjang tidak kosong
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header('Location: pemesanan.php');
    exit;
}

$latitude = $_POST['latitude'] ?? '';
$longitude = $_POST['longitude'] ?? '';

if (
    $latitude === '' ||
    $longitude === '' ||
    !is_numeric($latitude) ||
    !is_numeric($longitude) ||
    (float) $latitude < -90 ||
    (float) $latitude > 90 ||
    (float) $longitude < -180 ||
    (float) $longitude > 180
) {
    header('Location: checkout.php');
    exit;
}

$latitude = (float) $latitude;
$longitude = (float) $longitude;


$metodePembayaran = $_POST['metode_pembayaran'] ?? '';

$metodeValid = array(
    'COD',
    'Transfer Bank',
    'QRIS'
);

if (!in_array($metodePembayaran, $metodeValid, true)) {
    die('Metode pembayaran tidak valid.');
}


if ($metodePembayaran === 'COD') {
    $statusPembayaran = 'Belum Dibayar';
} else {
    $statusPembayaran = 'Menunggu Konfirmasi';
}

$pdo = require __DIR__ . '/database.php';
$userId = $_SESSION['user_id'];


$produk = array(
    array('id' => 1, 'nama' => 'Butter Croissant', 'harga' => 18000),
    array('id' => 2, 'nama' => 'Chocolate Danish', 'harga' => 22000),
    array('id' => 3, 'nama' => 'Classic Sourdough', 'harga' => 35000),
    array('id' => 4, 'nama' => 'Milk Bread', 'harga' => 28000),
    array('id' => 5, 'nama' => 'Strawberry Shortcake', 'harga' => 42000),
    array('id' => 6, 'nama' => 'Chocolate Brownies', 'harga' => 30000),
    array('id' => 7, 'nama' => 'Cinnamon Roll', 'harga' => 25000),
    array('id' => 8, 'nama' => 'Cheese Bun', 'harga' => 20000)
);


$totalHarga = 0;
$itemsToInsert = array();

foreach ($_SESSION['cart'] as $id => $qty) {

    $qty = (int) $qty;

    if ($qty < 1) {
        continue;
    }

    foreach ($produk as $p) {

        if ((int) $p['id'] === (int) $id) {

            $totalHarga += $p['harga'] * $qty;

            $itemsToInsert[] = array(
                'nama' => $p['nama'],
                'harga' => $p['harga'],
                'qty' => $qty
            );

            break;
        }
    }
}

// Memastikan ada produk yang valid
if (empty($itemsToInsert) || $totalHarga <= 0) {
    die('Keranjang tidak memiliki produk yang valid.');
}

// =====================================
// MENYIMPAN PESANAN
// =====================================

try {

    $pdo->beginTransaction();

    // Menyimpan data utama pesanan
    $stmtOrder = $pdo->prepare(
        "INSERT INTO orders
        (
            user_id,
            total_harga,
            status,
            latitude,
            longitude,
            metode_pembayaran,
            status_pembayaran
        )
        VALUES
        (
            :user_id,
            :total,
            'Diproses',
            :latitude,
            :longitude,
            :metode,
            :status_pembayaran
        )"
    );

    $stmtOrder->execute(array(
        ':user_id' => $userId,
        ':total' => $totalHarga,
        ':latitude' => $latitude,
        ':longitude' => $longitude,
        ':metode' => $metodePembayaran,
        ':status_pembayaran' => $statusPembayaran
    ));


    $orderId = $pdo->lastInsertId();


    $stmtItem = $pdo->prepare(
        "INSERT INTO order_items
        (
            order_id,
            nama_produk,
            harga,
            qty
        )
        VALUES
        (
            :order_id,
            :nama,
            :harga,
            :qty
        )"
    );

    foreach ($itemsToInsert as $item) {

        $stmtItem->execute(array(
            ':order_id' => $orderId,
            ':nama' => $item['nama'],
            ':harga' => $item['harga'],
            ':qty' => $item['qty']
        ));
    }

    // Menyimpan seluruh perubahan
    $pdo->commit();

    // Mengosongkan keranjang setelah berhasil
    unset($_SESSION['cart']);

    // Menuju halaman status pesanan
    header('Location: status_pesanan.php?id=' . $orderId);
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die('Gagal memproses pesanan: ' . $e->getMessage());
}
?>
