
<?php
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identity === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } else {
        try {
            $pdo = require __DIR__ . '/database.php';

            // Periksa akun admin
            $queryAdmin = $pdo->prepare(
                'SELECT id, username, password_hash
                 FROM admins
                 WHERE username = :identity
                 LIMIT 1'
            );

            $queryAdmin->execute(array(
                ':identity' => $identity
            ));

            $admin = $queryAdmin->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {

                $_SESSION = array();
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];

                header('Location: dashboard_admin.php');
                exit;
            }

            // Periksa akun pelanggan
            $queryUser = $pdo->prepare(
                'SELECT id, username, email, full_name, password_hash
                 FROM users
                 WHERE username = :username OR email = :email
                 LIMIT 1'
            );

            $queryUser->execute(array(
                ':username' => $identity,
                ':email' => $identity
            ));

            $user = $queryUser->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {

                $_SESSION = array();
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];

                header('Location: index.php');
                exit;
            }

            $error = 'Username/email atau password salah.';

        } catch (PDOException $e) {
            $error = 'Login gagal karena terjadi masalah pada database.';
        }
    }
}

require __DIR__ . '/login.xhtml';
?>