<?php
// trip/edit.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();
$trip_id = (int)($_GET['id'] ?? 0);

// Ambil data trip milik user aktif
$stmt = $pdo->prepare("SELECT * FROM trip WHERE id_trip = :id AND id_pengguna = :user_id LIMIT 1");
$stmt->execute([':id' => $trip_id, ':user_id' => $user_id]);
$trip = $stmt->fetch();

if (!$trip) {
    $_SESSION['flash_error'] = 'Trip tidak ditemukan atau Anda tidak memiliki akses.';
    header("Location: ../index.php");
    exit;
}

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
        $stmt_update = $pdo->prepare("
            UPDATE trip 
            SET nama_trip = :nama_trip, tujuan = :tujuan, tanggal_mulai = :tanggal_mulai, 
                tanggal_selesai = :tanggal_selesai, deskripsi = :deskripsi
            WHERE id_trip = :id AND id_pengguna = :user_id
        ");
        $stmt_update->execute([
            ':nama_trip'       => $nama_trip,
            ':tujuan'          => $tujuan,
            ':tanggal_mulai'   => $tanggal_mulai,
            ':tanggal_selesai' => $tanggal_selesai,
            ':deskripsi'       => $deskripsi,
            ':id'              => $trip_id,
            ':user_id'         => $user_id
        ]);

        $_SESSION['flash_sukses'] = 'Informasi trip berhasil diperbarui!';
        header("Location: detail.php?id=" . $trip_id);
        exit;
    }
}

$page_title = 'Edit Trip - ' . $trip['nama_trip'];
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="d-flex align-items-center mb-3">
            <a href="detail.php?id=<?= $trip_id ?>" class="btn btn-light btn-sm rounded-circle me-2"><i class="bi bi-arrow-left"></i></a>
            <h4 class="fw-bold mb-0">Ubah Data Trip</h4>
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
                    <input type="text" name="nama_trip" class="form-control" value="<?= sanitize($_POST['nama_trip'] ?? $trip['nama_trip']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Destinasi / Kota Tujuan <span class="text-danger">*</span></label>
                    <input type="text" name="tujuan" class="form-control" value="<?= sanitize($_POST['tujuan'] ?? $trip['tujuan']) ?>" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= sanitize($_POST['tanggal_mulai'] ?? $trip['tanggal_mulai']) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_selesai" class="form-control" value="<?= sanitize($_POST['tanggal_selesai'] ?? $trip['tanggal_selesai']) ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi / Catatan</label>
                    <textarea name="deskripsi" class="form-control" rows="3"><?= sanitize($_POST['deskripsi'] ?? $trip['deskripsi']) ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2">
                    <a href="detail.php?id=<?= $trip_id ?>" class="btn btn-light px-3">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
