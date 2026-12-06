<?php
// auth/register.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Semua field wajib diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sesuai!';
    } else {
        // Cek apakah email sudah terdaftar
        $stmt = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $error = 'Alamat email sudah digunakan. Silakan gunakan email lain atau masuk.';
        } else {
            // Hash password dengan algoritma BCRYPT aman
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            $insert = $pdo->prepare("INSERT INTO pengguna (nama, email, password) VALUES (:nama, :email, :password)");
            $insert->execute([
                ':nama' => $nama,
                ':email' => $email,
                ':password' => $hashed_password
            ]);

            $_SESSION['flash_sukses'] = 'Pendaftaran akun berhasil! Silakan masuk dengan akun baru Anda.';
            header("Location: login.php");
            exit;
        }
    }
}

$page_title = 'Daftar Akun Baru';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center mt-3">
    <div class="col-md-5 col-lg-4">
        <div class="card p-4 shadow-sm border-0">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle p-3 mb-2">
                    <i class="bi bi-person-plus fs-2"></i>
                </div>
                <h4 class="fw-bold">Buat Akun Baru</h4>
                <p class="text-muted small">Mulai kelola patungan liburan secara transparan.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: Syahrul Hidayat" value="<?= sanitize($_POST['nama'] ?? '') ?>" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi (Min. 6 Karakter)</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
                    <input type="password" name="konfirmasi_password" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-2">
                    <i class="bi bi-check2-circle me-1"></i> Daftar Sekarang
                </button>
            </form>

            <div class="card-footer bg-transparent text-center border-0 pt-4 pb-0">
                <span class="small text-muted">Sudah punya akun? <a href="login.php" class="text-primary fw-semibold text-decoration-none">Masuk di sini</a></span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
