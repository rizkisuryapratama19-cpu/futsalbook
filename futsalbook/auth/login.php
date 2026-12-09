
<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['user_id'])) {

    redirect('../dashboard.php');

}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT id, nama, username, password
         FROM users
         WHERE username = ?
         LIMIT 1"
    );

    $stmt->execute([$username]);

    $user = $stmt->fetch();

    if (
        $user &&
        password_verify($password, $user['password'])
    ) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];

        redirect('../dashboard.php');

    } else {

        $error = 'Username atau password tidak sesuai.';

    }

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login FutsalBook</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link href="../assets/css/style.css" rel="stylesheet">

</head>

<body class="login-page">

<div class="login-card">

    <div class="login-brand">

        <h1>FutsalBook</h1>

        <p>
            Sistem Manajemen Penyewaan Lapangan Futsal
        </p>

    </div>

    <hr>

    <h5 class="mb-2">
        Login Administrator
    </h5>

    <p class="text-secondary small mb-4">
        Masuk untuk mengelola pelanggan,
        lapangan, dan pemesanan.
    </p>

    <?php if ($error): ?>

        <div class="alert alert-danger py-2 small">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="mb-3">

            <label class="form-label">
                Username
            </label>

            <input
                type="text"
                name="username"
                class="form-control"
                placeholder="Masukkan username"
                required
                autofocus
            >

        </div>

        <div class="mb-4">

            <label class="form-label">
                Password
            </label>

            <div class="password-wrap">

                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    required
                >

                <button
                    type="button"
                    id="togglePassword"
                >
                    Tampilkan
                </button>

            </div>

        </div>

        <button class="btn btn-primary w-100">
            Login
        </button>

    </form>

    <p class="text-center text-secondary small mt-4">
        FutsalBook - Pengelolaan Lapangan Futsal
    </p>

</div>

<script>

document.getElementById('togglePassword')
.addEventListener('click', function() {

    const p = document.getElementById('password');

    p.type = p.type === 'password'
        ? 'text'
        : 'password';

    this.textContent = p.type === 'password'
        ? 'Tampilkan'
        : 'Sembunyikan';

});

</script>

</body>
</html>
