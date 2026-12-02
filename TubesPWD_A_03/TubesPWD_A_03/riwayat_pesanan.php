
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pdo = require __DIR__ . '/database.php';
$userId = $_SESSION['user_id'];

// Daftar gambar produk
$productImageMap = array(
    'Butter Croissant' => 'images/croissant.jpg',
    'Chocolate Danish' => 'images/Danish.jpg',
    'Classic Sourdough' => 'images/Sourdough.jpg',
    'Milk Bread' => 'images/Milk Bread.jpg',
    'Strawberry Shortcake' => 'images/Shortcake.jpg',
    'Chocolate Brownies' => 'images/Chocolate Brownies.jpg',
    'Cinnamon Roll' => 'images/Cinnamon Roll.jpg',
    'Cheese Bun' => 'images/Cheese Bun.jpg'
);

// Mengambil data pesanan, produk, dan review
$query = $pdo->prepare(
    "SELECT
        o.*,
        oi.nama_produk,
        oi.qty,
        r.id AS review_id
     FROM orders o
     LEFT JOIN order_items oi
        ON o.id = oi.order_id
     LEFT JOIN reviews r
        ON r.user_id = o.user_id
        AND r.product_id = CASE oi.nama_produk
            WHEN 'Butter Croissant' THEN 1
            WHEN 'Chocolate Danish' THEN 2
            WHEN 'Classic Sourdough' THEN 3
            WHEN 'Milk Bread' THEN 4
            WHEN 'Strawberry Shortcake' THEN 5
            WHEN 'Chocolate Brownies' THEN 6
            WHEN 'Cinnamon Roll' THEN 7
            WHEN 'Cheese Bun' THEN 8
            ELSE 0
        END
     WHERE o.user_id = :user_id
     ORDER BY o.created_at DESC"
);

$query->execute(array(
    ':user_id' => $userId
));

$dataPesanan = $query->fetchAll();

// Mengelompokkan produk berdasarkan pesanan
$pesanan = array();

foreach ($dataPesanan as $item) {

    $id = $item['id'];

    if (!isset($pesanan[$id])) {
        $pesanan[$id] = array(
            'id' => $item['id'],
            'created_at' => $item['created_at'],
            'status' => $item['status'],
            'total_harga' => $item['total_harga'],
            'produk' => array()
        );
    }

    if ($item['nama_produk'] !== null) {

        $namaProduk = $item['nama_produk'];

        $pesanan[$id]['produk'][] = array(
            'nama' => $namaProduk,
            'qty' => $item['qty'],
            'gambar' => $productImageMap[$namaProduk] ?? '',
            'sudah_review' => !empty($item['review_id'])
        );
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Pesanan | Sweet Crumbs</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        /* Kartu produk */
        .history-product {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid var(--line);
        }

        /* Gambar produk */
        .history-product-image {
            width: 75px;
            height: 75px;
            min-width: 75px;
            border-radius: 10px;
            overflow: hidden;
            background: var(--peach);
        }

        .history-product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* Informasi produk */
        .history-product-info {
            flex: 1;
            min-width: 0;
        }

        .history-product-info strong {
            display: block;
            color: var(--brown);
            margin-bottom: 5px;
        }

        .history-product-info small {
            color: var(--muted);
        }

        /* Bagian rating */
        .history-product-action {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
        }

        .history-no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 5px;
            color: var(--muted);
            font-size: 10px;
        }

        .history-no-product {
            margin-top: 15px;
            color: var(--muted);
            font-size: 13px;
        }

        .history-product:last-child {
            border-bottom: none;
        }

        /* Tampilan HP */
        @media (max-width: 480px) {
            .history-product {
                gap: 10px;
            }

            .history-product-image {
                width: 60px;
                height: 60px;
                min-width: 60px;
            }

            .history-product-action {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <div class="navbar">
        <div class="container nav-content">

            <a class="brand" href="index.php">
                Sweet Crumbs<span>.</span>
            </a>

            <div class="nav-links">
                <a href="index.php">Beranda</a>
                <a href="katalog.php">Katalog</a>
                <a href="pemesanan.php">Keranjang</a>
                <a href="riwayat_pesanan.php" class="active">Riwayat</a>
                <a href="profil.php">Profil</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>

        </div>
    </div>

    <!-- Konten Riwayat -->
    <div class="container history-container">

        <div class="history-heading">
            <p class="eyebrow">YOUR ORDERS</p>
            <h1>Riwayat Pesanan</h1>
            <p>Lihat pesanan dan ulasan produkmu.</p>
        </div>

        <?php if (empty($pesanan)): ?>

            <div class="history-empty">
                <h3>Belum Ada Pesanan</h3>
                <p>Kamu belum memiliki riwayat pesanan.</p>
                <a href="katalog.php">Mulai Belanja</a>
            </div>

        <?php else: ?>

            <?php foreach ($pesanan as $p): ?>

                <div class="history-card">

                    <!-- Informasi Pesanan -->
                    <div class="history-top">

                        <strong>
                            #BKY-<?= str_pad(
                                $p['id'],
                                4,
                                '0',
                                STR_PAD_LEFT
                            ) ?>
                        </strong>

                        <span class="history-status">
                            <?= htmlspecialchars($p['status']) ?>
                        </span>

                    </div>

                    <p>
                        <?= date(
                            'd-m-Y H:i',
                            strtotime($p['created_at'])
                        ) ?>
                    </p>

                    <!-- Daftar Produk -->
                    <div class="history-products">

                        <strong>Produk Pesanan:</strong>

                        <?php if (!empty($p['produk'])): ?>

                            <?php foreach ($p['produk'] as $produk): ?>

                                <?php
                                $gambarAda = !empty($produk['gambar'])
                                    && file_exists(
                                        __DIR__ . '/' . $produk['gambar']
                                    );
                                ?>

                                <div class="history-product">

                                    <!-- Gambar -->
                                    <div class="history-product-image">

                                        <?php if ($gambarAda): ?>

                                            <img
                                                src="<?= htmlspecialchars($produk['gambar']) ?>"
                                                alt="<?= htmlspecialchars($produk['nama']) ?>"
                                            >

                                        <?php else: ?>

                                            <div class="history-no-image">
                                                Gambar tidak tersedia
                                            </div>

                                        <?php endif; ?>

                                    </div>

                                    <!-- Nama dan Jumlah -->
                                    <div class="history-product-info">

                                        <strong>
                                            <?= htmlspecialchars($produk['nama']) ?>
                                        </strong>

                                        <small>
                                            Jumlah:
                                            <?= (int) $produk['qty'] ?>
                                            produk
                                        </small>

                                    </div>

                                    <!-- Status Review -->
                                    <div class="history-product-action">

                                        <?php if ($p['status'] === 'Selesai'): ?>

                                            <?php if ($produk['sudah_review']): ?>

                                                <span class="review-done">
                                                    ★ Sudah Direview
                                                </span>

                                            <?php else: ?>

                                                <a
                                                    class="history-review-link"
                                                    href="status_pesanan.php?id=<?= (int) $p['id'] ?>"
                                                >
                                                    Beri Rating
                                                </a>

                                            <?php endif; ?>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p class="history-no-product">
                                Detail produk pesanan tidak ditemukan.
                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- Total Harga -->
                    <div class="history-bottom">

                        <span>Total Pesanan</span>

                        <strong>
                            Rp <?= number_format(
                                $p['total_harga'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </strong>

                    </div>

                    <!-- Detail Pesanan -->
                    <a
                        class="history-detail"
                        href="status_pesanan.php?id=<?= (int) $p['id'] ?>"
                    >
                        Lihat Detail Pesanan →
                    </a>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <!-- Footer -->
    <div class="footer">
        <p>Sweet Crumbs Bakery &copy; 2026</p>
    </div>

</body>
</html>
