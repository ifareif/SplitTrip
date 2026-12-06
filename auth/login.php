<?php
// auth/login.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi!';
    } else {
        // Query menggunakan PDO Prepared Statement untuk keamanan kueri
        $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Verifikasi password hash
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id_pengguna'];
            $_SESSION['user_name'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['flash_sukses'] = 'Selamat datang kembali, ' . $user['nama'] . '!';
            header("Location: ../index.php");
            exit;
        } else {
            $error = 'Email atau password yang Anda masukkan salah.';
        }
    }
}

$page_title = 'Masuk ke Akun';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-5 col-lg-4">
        <div class="card p-4 shadow-sm border-0">
            <div class="text-center mb-4">
                <div class="mb-2">
                    <img src="<?= base_url('assets/img/logo.png') ?>" alt="SplitTrip Logo" height="52">
                </div>
                <h4 class="fw-bold">Masuk SplitTrip</h4>
                <p class="text-muted small">Kelola dan bagi pengeluaran liburan bersama teman.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi (Password)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                </button>
            </form>

            <div class="card-footer bg-transparent text-center border-0 pt-4 pb-0">
                <span class="small text-muted">Belum punya akun? <a href="register.php" class="text-primary fw-semibold text-decoration-none">Daftar di sini</a></span>
                <div class="mt-3 p-2 bg-light rounded text-start small text-muted">
                    <strong class="d-block text-dark">Akun Demo Pengujian:</strong>
                    Email: <code>arif@gmail.com</code><br>
                    Password: <code>patungan123</code>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
