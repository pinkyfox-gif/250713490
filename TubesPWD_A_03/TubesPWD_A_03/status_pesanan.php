
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pdo = require __DIR__ . '/database.php';

$userId = $_SESSION['user_id'];
$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil data pesanan
$stmt = $pdo->prepare(
    "SELECT *
     FROM orders
     WHERE id = :id AND user_id = :user_id"
);

$stmt->execute(array(
    ':id' => $orderId,
    ':user_id' => $userId
));

$order = $stmt->fetch();

if (!$order) {
    die('Pesanan tidak ditemukan.');
}

// Mengambil detail produk pesanan
$stmtItems = $pdo->prepare(
    "SELECT *
     FROM order_items
     WHERE order_id = :order_id"
);

$stmtItems->execute(array(':order_id' => $orderId));
$items = $stmtItems->fetchAll();

// Daftar ID produk berdasarkan nama
$productMap = array(
    'Butter Croissant' => 1,
    'Chocolate Danish' => 2,
    'Classic Sourdough' => 3,
    'Milk Bread' => 4,
    'Strawberry Shortcake' => 5,
    'Chocolate Brownies' => 6,
    'Cinnamon Roll' => 7,
    'Cheese Bun' => 8
);

// Mengambil produk yang sudah direview
$stmtReview = $pdo->prepare(
    "SELECT product_id
     FROM reviews
     WHERE user_id = :user_id"
);

$stmtReview->execute(array(':user_id' => $userId));
$reviewedProducts = $stmtReview->fetchAll(PDO::FETCH_COLUMN);

// Daftar status pesanan
$statusList = array(
    'Diproses',
    'Sedang Disiapkan',
    'Menuju Lokasi',
    'Selesai'
);

$currentStatusIndex = array_search($order['status'], $statusList, true);

// Koordinat toko Sweet Crumbs Bakery
$tokoLatitude = -7.77991;
$tokoLongitude = 110.41508;

// Koordinat pelanggan
$userLatitude = $order['latitude'];
$userLongitude = $order['longitude'];

$lokasiTersedia = (
    $userLatitude !== null &&
    $userLongitude !== null &&
    is_numeric($userLatitude) &&
    is_numeric($userLongitude)
);

// Informasi pembayaran
$metodePembayaran = $order['metode_pembayaran'] ?? 'COD';
$statusPembayaran = $order['status_pembayaran'] ?? 'Belum Dibayar';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Status Pesanan | Sweet Crumbs</title>

    <link rel="stylesheet" href="css/style.css">

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        /* PETA LOKASI */

        #order-map {
            width: 100%;
            height: 350px;
            margin-top: 15px;
            border-radius: 12px;
            z-index: 1;
        }

        .location-section {
            margin: 25px 0;
        }

        .location-section p {
            margin-top: 8px;
            color: var(--muted);
            font-size: 14px;
        }

        /* REVIEW PRODUK */

        .rating-form {
            margin: 20px 0;
            padding: 22px;
            background: var(--cream);
            border: 1px solid var(--line);
            border-radius: 14px;
        }

        .rating-form h4 {
            margin-bottom: 18px;
            color: var(--brown);
            font-size: 16px;
        }

        .rating-form form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .rating-form label {
            margin-top: 5px;
            color: var(--brown);
            font-size: 13px;
            font-weight: 600;
        }

        .rating-form select,
        .rating-form textarea {
            box-sizing: border-box;
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: white;
            color: var(--brown);
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .rating-form select:focus,
        .rating-form textarea:focus {
            border-color: var(--orange);
        }

        .rating-form textarea {
            min-height: 100px;
            resize: vertical;
            line-height: 1.6;
        }

        .rating-form .btn-checkout {
            width: 100%;
            margin-top: 8px;
            padding: 13px;
            border: none;
            border-radius: 9px;
            background: var(--orange);
            color: white;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .rating-form .btn-checkout:hover {
            background: var(--orange-dark);
        }

        .review-done {
            padding: 13px 15px;
            border-radius: 9px;
            background: #eaf5e9;
            color: #39804a;
            font-size: 13px;
            line-height: 1.5;
        }

        @media (max-width: 480px) {
            .rating-form {
                padding: 16px;
            }

            #order-map {
                height: 280px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->

    <div class="navbar">
        <div class="container nav-content">

            <a class="brand" href="index.php">
                Sweet Crumbs<span>.</span>
            </a>

            <div class="nav-links">
                <a href="index.php">Beranda</a>
                <a href="katalog.php">Katalog</a>
                <a href="pemesanan.php">Keranjang</a>
                <a href="profil.php">Profil</a>
                <a href="logout.php" class="btn-logout">
                    Logout
                </a>
            </div>

        </div>
    </div>

    <!-- KONTEN STATUS PESANAN -->

    <div class="container" style="max-width: 700px; margin: 50px auto;">

        <div class="cart-box" style="position: static;">

            <div class="container">
                <a href="riwayat_pesanan.php" class="btn-kembali">
                    ← Kembali ke Riwayat Pesanan
                </a>
            </div>

            <h3 style="text-align: center;">
                Status Pesanan
            </h3>

            <p style="text-align: center; color: var(--muted);">
                ID Pesanan:
                <strong>
                    #BKY-<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?>
                </strong>
            </p>

            <!-- TIMELINE STATUS -->

            <div class="status-timeline">

                <div class="timeline-step <?= $currentStatusIndex !== false && $currentStatusIndex >= 0 ? 'active' : '' ?>">
                    <div class="timeline-icon">✓</div>

                    <div class="timeline-content">
                        <h4>Diproses</h4>
                        <p>
                            Pesananmu sudah diterima dan sedang dicek oleh tim kami.
                        </p>
                    </div>
                </div>

                <div class="timeline-step <?= $currentStatusIndex !== false && $currentStatusIndex >= 1 ? 'active' : '' ?>">
                    <div class="timeline-icon">✓</div>

                    <div class="timeline-content">
                        <h4>Sedang Disiapkan</h4>
                        <p>
                            Roti sedang dipanggang dan disiapkan dengan penuh cinta.
                        </p>
                    </div>
                </div>

                <div class="timeline-step <?= $currentStatusIndex !== false && $currentStatusIndex >= 2 ? 'active' : '' ?>">
                    <div class="timeline-icon">✓</div>

                    <div class="timeline-content">
                        <h4>Menuju Lokasi</h4>
                        <p>
                            Kurir kami sedang dalam perjalanan membawa pesananmu.
                        </p>
                    </div>
                </div>

                <div class="timeline-step <?= $currentStatusIndex !== false && $currentStatusIndex >= 3 ? 'active' : '' ?>">
                    <div class="timeline-icon">✓</div>

                    <div class="timeline-content">
                        <h4>Sampai</h4>
                        <p>
                            Pesanan sudah sampai di lokasi. Selamat menikmati!
                        </p>
                    </div>
                </div>

            </div>

            <hr style="border: 0; border-top: 1px dashed var(--line); margin: 20px 0;">

            <!-- LOKASI PESANAN -->

            <div class="location-section">

                <h4>Lokasi Pesanan</h4>

                <?php if ($lokasiTersedia): ?>

                    <p>
                        Peta menampilkan lokasi toko dan lokasi pengirimanmu.
                    </p>

                    <div id="order-map"></div>

                    <p>
                        <strong>Lokasi pelanggan:</strong><br>
                        Latitude:
                        <?= htmlspecialchars((string) $userLatitude) ?><br>

                        Longitude:
                        <?= htmlspecialchars((string) $userLongitude) ?>
                    </p>

                <?php else: ?>

                    <p>Data lokasi pelanggan tidak tersedia.</p>

                <?php endif; ?>

            </div>

            <hr style="border: 0; border-top: 1px dashed var(--line); margin: 20px 0;">

            <!-- RINGKASAN PESANAN -->

            <h4 style="margin-bottom: 15px;">
                Ringkasan Pesanan
            </h4>

            <?php foreach ($items as $item): ?>

                <?php
                $namaProduk = $item['nama_produk'];
                $productId = $productMap[$namaProduk] ?? 0;
                ?>

                <div style="display: flex; justify-content: space-between; gap: 15px; margin-bottom: 10px; font-size: 14px;">

                    <span>
                        <?= (int) $item['qty'] ?>x
                        <?= htmlspecialchars($namaProduk) ?>
                    </span>

                    <span>
                        Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?>
                    </span>

                </div>

                <!-- FORM REVIEW PRODUK -->

                <?php if ($order['status'] === 'Selesai' && $productId > 0): ?>

                    <div class="rating-form">

                        <h4>
                            ✦ Review <?= htmlspecialchars($namaProduk) ?>
                        </h4>

                        <?php if (in_array($productId, $reviewedProducts)): ?>

                            <div class="review-done">
                                ★ Kamu sudah memberikan rating untuk produk ini.
                                Terima kasih atas ulasanmu!
                            </div>

                        <?php else: ?>

                            <form action="proses_rating.php" method="POST">

                                <input
                                    type="hidden"
                                    name="order_id"
                                    value="<?= (int) $order['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int) $productId ?>"
                                >

                                <label for="rating-<?= (int) $productId ?>">
                                    Berikan Rating
                                </label>

                                <select
                                    id="rating-<?= (int) $productId ?>"
                                    name="rating"
                                    required
                                >
                                    <option value="">Pilih rating produk</option>
                                    <option value="5">★★★★★ - Sangat Baik</option>
                                    <option value="4">★★★★ - Baik</option>
                                    <option value="3">★★★ - Cukup</option>
                                    <option value="2">★★ - Kurang</option>
                                    <option value="1">★ - Sangat Kurang</option>
                                </select>

                                <label for="komentar-<?= (int) $productId ?>">
                                    Komentar
                                </label>

                                <textarea
                                    id="komentar-<?= (int) $productId ?>"
                                    name="komentar"
                                    placeholder="Bagaimana pengalamanmu dengan produk ini?"
                                    required
                                ></textarea>

                                <button type="submit" class="btn-checkout">
                                    Kirim Rating
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            <?php endforeach; ?>

            <!-- TOTAL PESANAN -->

            <div class="cart-total" style="margin-bottom: 0;">

                <span>Total:</span>

                <span>
                    Rp <?= number_format($order['total_harga'], 0, ',', '.') ?>
                </span>

            </div>

            <!-- INFORMASI PEMBAYARAN -->

            <div class="payment-detail">

                <h4>Informasi Pembayaran</h4>

                <div class="payment-detail-row">
                    <span>Metode Pembayaran</span>

                    <strong>
                        <?= htmlspecialchars($metodePembayaran) ?>
                    </strong>
                </div>

                <div class="payment-detail-row">
                    <span>Status Pembayaran</span>

                    <strong>
                        <?= htmlspecialchars($statusPembayaran) ?>
                    </strong>
                </div>

                <div class="payment-detail-row">
                    <span>Waktu Pembayaran</span>

                    <strong>
                        <?php if (!empty($order['waktu_pembayaran'])): ?>

                            <?= date('d-m-Y H:i', strtotime($order['waktu_pembayaran'])) ?>

                        <?php else: ?>

                            -

                        <?php endif; ?>
                    </strong>
                </div>

                <!-- INSTRUKSI PEMBAYARAN -->

                <?php if ($statusPembayaran !== 'Lunas'): ?>

                    <?php if ($metodePembayaran === 'Transfer Bank'): ?>

                        <div class="payment-instruction">

                            <h4>Informasi Transfer Bank</h4>

                            <p>Bank: BCA</p>
                            <p>Nomor Rekening: 1234567890</p>
                            <p>Atas Nama: Sweet Crumbs Bakery</p>
                            <p>Silakan transfer sesuai total pembayaran.</p>

                        </div>

                    <?php elseif ($metodePembayaran === 'QRIS'): ?>

                        <div class="payment-instruction">

                            <h4>Pembayaran QRIS</h4>

                            <p>
                                Silakan scan kode QRIS resmi Sweet Crumbs Bakery.
                            </p>

                            <p>
                                Pastikan nominal pembayaran sesuai total pesanan.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="payment-instruction">

                            <h4>Pembayaran COD</h4>

                            <p>
                                Silakan lakukan pembayaran ketika pesanan diterima.
                            </p>

                        </div>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

            <!-- TOMBOL PESAN LAGI -->

            <a
                href="pemesanan.php"
                class="btn-checkout"
                style="display: block; text-align: center; text-decoration: none; margin-top: 20px; background: var(--cream); color: var(--brown); border: 1px solid var(--line);"
            >
                Pesan Lagi
            </a>

            <!-- TOMBOL BATALKAN PESANAN -->

            <?php if ($order['status'] === 'Diproses'): ?>

                <form method="POST" action="batalkan_pesanan.php">

                    <input
                        type="hidden"
                        name="order_id"
                        value="<?= (int) $order['id'] ?>"
                    >

                    <button type="submit" class="btn-cancel-order">
                        Batalkan Pesanan
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>

    <!-- SCRIPT PETA -->

    <?php if ($lokasiTersedia): ?>

        <script>
            var tokoLat = <?= json_encode((float) $tokoLatitude) ?>;
            var tokoLng = <?= json_encode((float) $tokoLongitude) ?>;

            var userLat = <?= json_encode((float) $userLatitude) ?>;
            var userLng = <?= json_encode((float) $userLongitude) ?>;

            var map = L.map('order-map').setView(
                [userLat, userLng],
                15
            );

            L.tileLayer(
                'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                {
                    attribution: '&copy; OpenStreetMap contributors'
                }
            ).addTo(map);

            L.marker([tokoLat, tokoLng])
                .addTo(map)
                .bindPopup('<b>Sweet Crumbs Bakery</b><br>Kampus 3 UAJY');

            L.marker([userLat, userLng])
                .addTo(map)
                .bindPopup('<b>Lokasi Pelanggan</b>');

            var bounds = L.latLngBounds(
                [tokoLat, tokoLng],
                [userLat, userLng]
            );

            map.fitBounds(bounds, {
                padding: [40, 40]
            });
        </script>

    <?php endif; ?>

</body>
</html>
