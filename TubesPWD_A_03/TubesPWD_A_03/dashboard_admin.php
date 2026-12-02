
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$pdo = require __DIR__ . '/database.php';

$pesan = '';
$jenisPesan = '';

$statusList = array(
    'Diproses',
    'Sedang Disiapkan',
    'Menuju Lokasi',
    'Selesai'
);

$statusPembayaranList = array(
    'Belum Dibayar',
    'Menunggu Konfirmasi',
    'Lunas',
    'Gagal'
);

// Proses penyimpanan status pesanan dan pembayaran sekaligus
// Proses hapus pesanan
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['hapus_pesanan'])
) {
    $orderId = isset($_POST['order_id'])
        ? (int) $_POST['order_id']
        : 0;

    if ($orderId > 0) {
        try {
            $pdo->beginTransaction();

            // Pastikan pesanan tersedia
            $cek = $pdo->prepare(
                "SELECT id FROM orders WHERE id = :id"
            );
            $cek->execute(array(':id' => $orderId));

            if ($cek->fetch()) {

                // Hapus detail produk terlebih dahulu
                $hapusDetail = $pdo->prepare(
                    "DELETE FROM order_items WHERE order_id = :id"
                );
                $hapusDetail->execute(array(':id' => $orderId));

                // Hapus pesanan
                $hapusPesanan = $pdo->prepare(
                    "DELETE FROM orders WHERE id = :id"
                );
                $hapusPesanan->execute(array(':id' => $orderId));

                $pdo->commit();

                $pesan = 'Pesanan berhasil dihapus!';
                $jenisPesan = 'success';

            } else {
                $pdo->rollBack();

                $pesan = 'Pesanan tidak ditemukan.';
                $jenisPesan = 'error';
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $pesan = 'Gagal menghapus pesanan. Periksa apakah masih ada data lain yang terhubung.';
            $jenisPesan = 'error';
        }

    } else {
        $pesan = 'ID pesanan tidak valid.';
        $jenisPesan = 'error';
    }
}
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['simpan_perubahan'])
) {
    $orderId = isset($_POST['order_id'])
        ? (int) $_POST['order_id']
        : 0;

    $status = $_POST['status'] ?? '';
    $statusPembayaran = $_POST['status_pembayaran'] ?? '';

    if (
        $orderId > 0 &&
        in_array($status, $statusList, true) &&
        in_array($statusPembayaran, $statusPembayaranList, true)
    ) {
        try {
            $pdo->beginTransaction();

            if ($statusPembayaran === 'Lunas') {
                $update = $pdo->prepare(
                    "UPDATE orders
                     SET status = :status,
                         status_pembayaran = :status_pembayaran,
                         waktu_pembayaran = COALESCE(waktu_pembayaran, NOW())
                     WHERE id = :id"
                );
            } else {
                $update = $pdo->prepare(
                    "UPDATE orders
                     SET status = :status,
                         status_pembayaran = :status_pembayaran,
                         waktu_pembayaran = NULL
                     WHERE id = :id"
                );
            }

            $update->execute(array(
                ':status' => $status,
                ':status_pembayaran' => $statusPembayaran,
                ':id' => $orderId
            ));

            $cek = $pdo->prepare(
                "SELECT id FROM orders WHERE id = :id"
            );

            $cek->execute(array(':id' => $orderId));

            if ($cek->fetch()) {
                $pdo->commit();
                $pesan = 'Status pesanan dan pembayaran berhasil diperbarui!';
                $jenisPesan = 'success';
            } else {
                $pdo->rollBack();
                $pesan = 'Pesanan tidak ditemukan.';
                $jenisPesan = 'error';
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $pesan = 'Gagal memperbarui data pesanan.';
            $jenisPesan = 'error';
        }

    } else {
        $pesan = 'Data perubahan tidak valid.';
        $jenisPesan = 'error';
    }
}

// Menghitung total pelanggan
$totalUsers = $pdo->query(
    "SELECT COUNT(DISTINCT user_id) FROM orders"
)->fetchColumn();

// Menghitung total pesanan
$totalOrders = $pdo->query(
    "SELECT COUNT(*) FROM orders"
)->fetchColumn();

// Menghitung total pendapatan
$totalPendapatan = $pdo->query(
    "SELECT COALESCE(SUM(total_harga), 0) FROM orders"
)->fetchColumn();

// Mengambil daftar pesanan
$query = $pdo->query(
    "SELECT orders.*, users.full_name
     FROM orders
     JOIN users ON orders.user_id = users.id
     ORDER BY orders.created_at DESC"
);

$pesanan = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | Sweet Crumbs</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .location-link {
            display: inline-block;
            padding: 8px 12px;
            background: #f5e6d8;
            color: #9b6038;
            border-radius: 7px;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .location-link:hover {
            background: #ead2bd;
        }

        .location-unavailable {
            color: #999;
            font-size: 12px;
        }

        .payment-method {
            font-weight: 600;
            color: var(--brown);
        }

        .payment-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 7px;
            font-size: 12px;
            background: #f5e6d8;
            color: #9b6038;
            white-space: nowrap;
        }

        .payment-status.paid {
            background: #e2f3e5;
            color: #287a3d;
        }

        .payment-time {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
        }

        .admin-table select {
            min-width: 145px;
            padding: 9px 10px;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: white;
            color: var(--brown);
            font-family: inherit;
            font-size: 12px;
        }

        .admin-save-button {
            display: inline-block;
            width: 100%;
            margin-top: 8px;
            padding: 10px 12px;
            border: none;
            border-radius: 7px;
            background: var(--orange);
            color: white;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .admin-save-button:hover {
            background: var(--orange-dark);
        }

        .status-control {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 150px;
        }

        .status-control label {
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
        }

        .save-cell {
            min-width: 155px;
        }

/* ===== TAMPILAN TABEL ADMIN ===== */

.admin-orders {
    overflow: hidden;
}

.admin-table-wrapper {
    width: 100%;
    overflow-x: auto;
    margin-top: 22px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #ffffff;
}

.admin-table {
    width: 100%;
    min-width: 1100px;
    border-collapse: separate;
    border-spacing: 0;
    background: #ffffff;
}

.admin-table th {
    padding: 17px 15px;
    background: #fff8f0;
    color: var(--brown);
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    white-space: nowrap;
    border-bottom: 1px solid var(--line);
}

.admin-table td {
    padding: 20px 15px;
    color: #6f5a4b;
    font-size: 13px;
    vertical-align: middle;
    border-bottom: 1px solid #f0e7df;
}

.admin-table tbody tr {
    transition: background 0.2s ease;
}

.admin-table tbody tr:hover {
    background: #fffcf8;
}

.admin-table tbody tr:last-child td {
    border-bottom: none;
}

/* Harga pesanan */
.admin-table .order-price {
    color: var(--orange-dark);
    font-weight: 700;
    white-space: nowrap;
}

/* Status pesanan */
.status-label {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    background: #f7eadb;
    color: #a76638;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* Metode pembayaran */
.payment-method {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 8px;
    background: #f8f3ed;
    color: var(--brown);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

/* Status pembayaran */
.payment-status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    background: #f8eadb;
    color: #a76638;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.payment-status.paid {
    background: #e5f4e8;
    color: #32804a;
}

/* Form pilihan status */
.status-form,
.payment-confirm-form {
    display: flex;
    flex-direction: column;
    gap: 9px;
    min-width: 145px;
}

.admin-table select {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #e7d8ca;
    border-radius: 9px;
    background: #fffdfb;
    color: var(--brown);
    font-family: inherit;
    font-size: 12px;
    outline: none;
    cursor: pointer;
    transition: border-color 0.2s ease;
}

.admin-table select:focus {
    border-color: var(--orange);
}

/* Tombol simpan perubahan */
.admin-save-button {
    width: 100%;
    padding: 11px 13px;
    border: none;
    border-radius: 9px;
    background: var(--orange);
    color: white;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.2s ease;
}

.admin-save-button:hover {
    background: var(--orange-dark);
    transform: translateY(-1px);
}

/* Tombol lokasi */
.location-link {
    display: inline-block;
    padding: 9px 13px;
    border-radius: 9px;
    background: #f7eadb;
    color: #a76638;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    transition: 0.2s ease;
}

.location-link:hover {
    background: #ead2bd;
}

.location-unavailable {
    color: #aaa;
    font-size: 12px;
}

/* Waktu pembayaran */
.payment-time {
    display: block;
    margin-top: 9px;
    color: var(--muted);
    font-size: 11px;
    white-space: nowrap;
}

/* Notifikasi */
.admin-orders .alert {
    padding: 14px 18px;
    margin: 18px 0;
    border-radius: 10px;
    font-size: 13px;
}

/* Tampilan layar kecil */
@media (max-width: 768px) {
    .admin-table-wrapper {
        border-radius: 10px;
    }

    .admin-table {
        min-width: 1100px;
    }

    .admin-table th,
    .admin-table td {
        padding: 14px 12px;
    }
}
/* Kolom tanggal pesanan */
.admin-table th:nth-child(7),
.admin-table td:nth-child(7) {
    min-width: 145px;
    width: 145px;
    white-space: nowrap;
    text-align: center;
}

.admin-table td:nth-child(7) {
    font-size: 13px;
    color: var(--muted);
}
.order-date {
    white-space: nowrap;
    min-width: 145px;
    text-align: center;
    font-size: 13px;
    color: var(--muted);
}
    </style>
</head>

<body class="admin-page">

<nav class="navbar">
    <div class="container nav-content">

        <a href="dashboard_admin.php" class="brand">
            Sweet Crumbs<span>.</span>
        </a>

        <div class="nav-links">
            <span class="admin-label">Administrator</span>
            <a href="tambah_admin.php">Kelola Admin</a>
            <a href="logout_admin.php" class="logout-button">
                Logout
            </a>
        </div>

    </div>
</nav>

<main class="container admin-container">

    <section class="admin-heading">
        <div>
            <p class="eyebrow">SWEET CRUMBS BAKERY</p>

            <h1>Dashboard Admin</h1>

            <p class="admin-welcome">
                Selamat datang,
                <strong>
                    <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
                </strong>!
                Kelola toko dan pantau pesanan pelanggan di sini.
            </p>
        </div>
    </section>

    <section class="admin-summary">

        <div class="admin-stat-card">
            <div class="admin-stat-icon">👥</div>
            <div>
                <p>Total Pelanggan</p>
                <h2><?= number_format($totalUsers, 0, ',', '.') ?></h2>
            </div>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-icon">🛍️</div>
            <div>
                <p>Total Pesanan</p>
                <h2><?= number_format($totalOrders, 0, ',', '.') ?></h2>
            </div>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-icon">💰</div>
            <div>
                <p>Total Pendapatan</p>
                <h2>
                    Rp <?= number_format($totalPendapatan, 0, ',', '.') ?>
                </h2>
            </div>
        </div>

    </section>

    <section class="admin-orders">

        <div class="admin-section-heading">
            <div>
                <p class="eyebrow">MANAJEMEN TOKO</p>
                <h2>Daftar Pesanan</h2>
                <p>Pantau pesanan, pembayaran, dan lokasi pelanggan.</p>
            </div>

            <span class="order-count">
                <?= number_format($totalOrders, 0, ',', '.') ?> Pesanan
            </span>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="alert <?= htmlspecialchars($jenisPesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <div class="admin-table-wrapper">

            <table class="admin-table">

                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Nama Pelanggan</th>
                        <th>Total Harga</th>
                        <th>Status Pesanan</th>
                        <th>Metode Pembayaran</th>
                        <th>Status Pembayaran</th>
                        <th>Tanggal</th>
                        <th>Lokasi Pelanggan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($pesanan)): ?>

                    <tr>
                        <td colspan="9" class="empty-orders">
                            <div>🥐</div>
                            <strong>Belum ada pesanan</strong>
                            <p>Pesanan pelanggan akan muncul di sini.</p>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($pesanan as $item): ?>

                        <?php
                        $formId = 'form-pesanan-' . (int) $item['id'];
                        $statusBayar = $item['status_pembayaran'] ?? 'Belum Dibayar';
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    #<?= (int) $item['id'] ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($item['full_name']) ?>
                            </td>

                            <td class="order-price">
                                Rp <?= number_format($item['total_harga'], 0, ',', '.') ?>
                            </td>

                            <!-- Status Pesanan -->
                            <td>
                                <div class="status-control">

                                    <label>Status Pesanan</label>

                                    <select name="status"
                                        form="<?= $formId ?>"
                                        required>

                                        <?php foreach ($statusList as $statusOption): ?>

                                            <option
                                                value="<?= htmlspecialchars($statusOption) ?>"
                                                <?= $item['status'] === $statusOption ? 'selected' : '' ?>
                                            >
                                                <?= htmlspecialchars($statusOption) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>
                            </td>

                            <!-- Metode Pembayaran -->
                            <td>
                                <span class="payment-method">
                                    <?= htmlspecialchars($item['metode_pembayaran'] ?? 'COD') ?>
                                </span>
                            </td>

                            <!-- Status Pembayaran -->
                            <td>
                                <div class="status-control">

                                    <label>Status Pembayaran</label>

                                    <span class="payment-status <?= $statusBayar === 'Lunas' ? 'paid' : '' ?>">
                                        <?= htmlspecialchars($statusBayar) ?>
                                    </span>

                                    <select name="status_pembayaran"
                                        form="<?= $formId ?>"
                                        required>

                                        <?php foreach ($statusPembayaranList as $statusBayarOption): ?>

                                            <option
                                                value="<?= htmlspecialchars($statusBayarOption) ?>"
                                                <?= $statusBayar === $statusBayarOption ? 'selected' : '' ?>
                                            >
                                                <?= htmlspecialchars($statusBayarOption) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <?php if (!empty($item['waktu_pembayaran'])): ?>
                                        <span class="payment-time">
                                            <?= date('d-m-Y H:i', strtotime($item['waktu_pembayaran'])) ?>
                                        </span>
                                    <?php endif; ?>

                                </div>
                            </td>

                            <!-- Tanggal -->
                            <td class="order-date">
                                <?= date('d-m-Y H:i', strtotime($item['created_at'])) ?>
                            </td>

                            <!-- Lokasi Pelanggan -->
                            <td>
                                <?php
                                $lat = $item['latitude'];
                                $lng = $item['longitude'];
                                ?>

                                <?php if (
                                    $lat !== null &&
                                    $lng !== null &&
                                    is_numeric($lat) &&
                                    is_numeric($lng)
                                ): ?>

                                    <a
                                        class="location-link"
                                        href="https://www.openstreetmap.org/?mlat=<?= urlencode((string) $lat) ?>&mlon=<?= urlencode((string) $lng) ?>#map=17/<?= urlencode((string) $lat) ?>/<?= urlencode((string) $lng) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Lihat Lokasi
                                    </a>

                                <?php else: ?>

                                    <span class="location-unavailable">
                                        Belum tersedia
                                    </span>

                                <?php endif; ?>
                            </td>

                            <!-- Satu Tombol Simpan -->
                            <!-- Aksi Pesanan -->
<td class="save-cell">

    <!-- Form Simpan Status -->
    <form
        id="<?= $formId ?>"
        method="POST"
        action="dashboard_admin.php"
    >

        <input
            type="hidden"
            name="order_id"
            value="<?= (int) $item['id'] ?>"
        >

        <button
            type="submit"
            name="simpan_perubahan"
            class="admin-save-button"
        >
            Simpan Perubahan
        </button>

    </form>

    <!-- Form Hapus Pesanan -->
    <form
        method="POST"
        action="dashboard_admin.php"
    >

        <input
            type="hidden"
            name="order_id"
            value="<?= (int) $item['id'] ?>"
        >

        <button
            type="submit"
            name="hapus_pesanan"
            class="admin-delete-button"
        >
            Hapus Pesanan
        </button>

    </form>

</td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<div class="footer">
    <p>Sweet Crumbs Bakery &#169; 2026</p>
</div>

</body>
</html>
