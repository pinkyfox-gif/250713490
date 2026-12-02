
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$pdo = require __DIR__ . '/database.php';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($password) < 8) {
        $pesan = "Username wajib diisi dan password minimal 8 karakter.";
    } else {
        $cek = $pdo->prepare(
            "SELECT id FROM admins WHERE username = ?"
        );
        $cek->execute([$username]);

        if ($cek->fetch()) {
            $pesan = "Username sudah digunakan!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $query = $pdo->prepare(
                "INSERT INTO admins (username, password_hash)
                 VALUES (?, ?)"
            );

            $query->execute([$username, $hash]);

            $pesan = "Admin baru berhasil ditambahkan!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Admin</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="container form-layout">
    <div class="form-card">
        <h2>Tambah Admin Baru</h2>
        <p>Buat akun admin Sweet Crumbs Bakery.</p>

        <?php if ($pesan !== ''): ?>
            <div class="alert">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password"
                       name="password"
                       minlength="8"
                       required>
            </div>

            <button type="submit"
                    class="primary-button full-button">
                Tambahkan Admin
            </button>
        </form>

        <p>
            <a href="dashboard_admin.php">
                Kembali ke Dashboard
            </a>
        </p>
    </div>
</div>

</body>
</html>
