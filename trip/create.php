<?php
// trip/create.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_trip = trim($_POST['nama_trip'] ?? '');
    $tujuan = trim($_POST['tujuan'] ?? '');
    $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($nama_trip) || empty($tujuan) || empty($tanggal_mulai) || empty($tanggal_selesai)) {
        $error = 'Nama trip, tujuan, dan rentang tanggal wajib diisi!';
    } elseif ($tanggal_selesai < $tanggal_mulai) {
        $error = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai!';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO trip (id_pengguna, nama_trip, tujuan, tanggal_mulai, tanggal_selesai, deskripsi)
            VALUES (:id_pengguna, :nama_trip, :tujuan, :tanggal_mulai, :tanggal_selesai, :deskripsi)
        ");
        $stmt->execute([
            ':id_pengguna'    => $user_id,
            ':nama_trip'       => $nama_trip,
            ':tujuan'          => $tujuan,
            ':tanggal_mulai'   => $tanggal_mulai,
            ':tanggal_selesai' => $tanggal_selesai,
            ':deskripsi'       => $deskripsi
        ]);

        $new_id = $pdo->lastInsertId();

        // Otomatis tambahkan nama pembuat trip sebagai peserta pertama
        $stmt_user = $pdo->prepare("SELECT nama FROM pengguna WHERE id_pengguna = :id");
        $stmt_user->execute([':id' => $user_id]);
        $u = $stmt_user->fetch();
        if ($u) {
            $stmt_peserta = $pdo->prepare("INSERT INTO peserta (id_trip, nama_peserta) VALUES (:id_trip, :nama)");
            $stmt_peserta->execute([
                ':id_trip' => $new_id,
                ':nama'    => $u['nama'] . ' (Koordinator)'
            ]);
        }

        $_SESSION['flash_sukses'] = 'Trip baru berhasil dibuat! Anda dapat mulai menambahkan peserta dan pengeluaran.';
        header("Location: detail.php?id=" . $new_id);
        exit;
    }
}

$page_title = 'Buat Trip Baru';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="d-flex align-items-center mb-3">
            <a href="../index.php" class="btn btn-light btn-sm rounded-circle me-2"><i class="bi bi-arrow-left"></i></a>
            <h4 class="fw-bold mb-0">Tambah Rencana Trip</h4>
        </div>

        <div class="card p-4 shadow-sm border-0">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Trip / Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_trip" class="form-control" placeholder="Contoh: Liburan Akhir Tahun ke Bali" value="<?= sanitize($_POST['nama_trip'] ?? '') ?>" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Destinasi / Kota Tujuan <span class="text-danger">*</span></label>
                    <input type="text" name="tujuan" class="form-control" placeholder="Contoh: Denpasar & Ubud, Bali" value="<?= sanitize($_POST['tujuan'] ?? '') ?>" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= sanitize($_POST['tanggal_mulai'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_selesai" class="form-control" value="<?= sanitize($_POST['tanggal_selesai'] ?? date('Y-m-d', strtotime('+3 days'))) ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi / Catatan Tambahan</label>
                    <textarea name="deskripsi" class="form-control" rows="3" placeholder="Tuliskan catatan penting tentang trip ini..."><?= sanitize($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2">
                    <a href="../index.php" class="btn btn-light px-3">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-check2 me-1"></i> Simpan Trip
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
