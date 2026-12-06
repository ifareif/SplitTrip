<?php
// pengeluaran/edit.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

$id_pengeluaran = (int)($_GET['id'] ?? 0);
$id_trip = (int)($_GET['trip_id'] ?? 0);

// Validasi akses trip milik user
$stmt_trip = $pdo->prepare("SELECT * FROM trip WHERE id_trip = :id AND id_pengguna = :user_id LIMIT 1");
$stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);
$trip = $stmt_trip->fetch();

if (!$trip) {
    $_SESSION['flash_error'] = 'Trip tidak ditemukan atau akses ditolak.';
    header("Location: ../index.php");
    exit;
}

// Ambil data pengeluaran
$stmt_exp = $pdo->prepare("SELECT * FROM pengeluaran WHERE id_pengeluaran = :id AND id_trip = :id_trip LIMIT 1");
$stmt_exp->execute([':id' => $id_pengeluaran, ':id_trip' => $id_trip]);
$pengeluaran = $stmt_exp->fetch();

if (!$pengeluaran) {
    $_SESSION['flash_error'] = 'Data pengeluaran tidak ditemukan.';
    header("Location: ../trip/detail.php?id={$id_trip}&tab=pengeluaran");
    exit;
}

// Ambil daftar peserta trip
$stmt_peserta = $pdo->prepare("SELECT * FROM peserta WHERE id_trip = :id ORDER BY id_peserta ASC");
$stmt_peserta->execute([':id' => $id_trip]);
$peserta_list = $stmt_peserta->fetchAll();

// Ambil daftar kategori
$stmt_kat = $pdo->query("SELECT * FROM kategori ORDER BY id_kategori ASC");
$kategori_list = $stmt_kat->fetchAll();

// Ambil ID peserta yang saat ini menanggung biaya ini
$stmt_pbg = $pdo->prepare("SELECT id_peserta FROM pembagian_biaya WHERE id_pengeluaran = :id");
$stmt_pbg->execute([':id' => $id_pengeluaran]);
$current_penanggung = $stmt_pbg->fetchAll(PDO::FETCH_COLUMN);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $id_pembayar = (int)($_POST['id_pembayar'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $penanggung = $_POST['penanggung'] ?? [];

    if (empty($deskripsi) || $jumlah <= 0 || empty($tanggal) || empty($penanggung)) {
        $error = 'Semua field wajib diisi dan minimal 1 orang penanggung dipilih!';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Perbarui data di tabel pengeluaran
            $stmt_update = $pdo->prepare("
                UPDATE pengeluaran 
                SET id_kategori = :id_kategori,
                    id_pembayar = :id_pembayar,
                    deskripsi = :deskripsi,
                    jumlah = :jumlah,
                    tanggal = :tanggal,
                    catatan = :catatan
                WHERE id_pengeluaran = :id_pengeluaran AND id_trip = :id_trip
            ");
            $stmt_update->execute([
                ':id_kategori'   => $id_kategori,
                ':id_pembayar'   => $id_pembayar,
                ':deskripsi'     => $deskripsi,
                ':jumlah'        => $jumlah,
                ':tanggal'       => $tanggal,
                ':catatan'       => $catatan,
                ':id_pengeluaran'=> $id_pengeluaran,
                ':id_trip'       => $id_trip
            ]);

            // 2. Hapus pembagian biaya lama
            $stmt_del = $pdo->prepare("DELETE FROM pembagian_biaya WHERE id_pengeluaran = :id");
            $stmt_del->execute([':id' => $id_pengeluaran]);

            // 3. Masukkan pembagian biaya baru yang dihitung ulang
            $total_penanggung = count($penanggung);
            $tanggungan_per_orang = round($jumlah / $total_penanggung, 2);

            $stmt_ins = $pdo->prepare("
                INSERT INTO pembagian_biaya (id_pengeluaran, id_peserta, jumlah_tanggungan)
                VALUES (:id_pengeluaran, :id_peserta, :jumlah_tanggungan)
            ");

            foreach ($penanggung as $pid) {
                $stmt_ins->execute([
                    ':id_pengeluaran'    => $id_pengeluaran,
                    ':id_peserta'        => (int)$pid,
                    ':jumlah_tanggungan' => $tanggungan_per_orang
                ]);
            }

            $pdo->commit();
            $_SESSION['flash_sukses'] = "Pengeluaran '{$deskripsi}' berhasil diperbarui dan saldo dihitung ulang.";
            header("Location: ../trip/detail.php?id={$id_trip}&tab=pengeluaran");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Pengeluaran - ' . $pengeluaran['deskripsi'];
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="d-flex align-items-center mb-3">
            <a href="../trip/detail.php?id=<?= $id_trip ?>&tab=pengeluaran" class="btn btn-light btn-sm rounded-circle me-2">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0">Ubah Data Pengeluaran</h4>
                <small class="text-muted">Trip: <?= sanitize($trip['nama_trip']) ?></small>
            </div>
        </div>

        <div class="card p-4 shadow-sm border-0">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Pengeluaran <span class="text-danger">*</span></label>
                    <input type="text" name="deskripsi" class="form-control" value="<?= sanitize($_POST['deskripsi'] ?? $pengeluaran['deskripsi']) ?>" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Jumlah Total (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" class="form-control" value="<?= (int)($_POST['jumlah'] ?? $pengeluaran['jumlah']) ?>" min="1" step="1" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tanggal Transaksi <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= sanitize($_POST['tanggal'] ?? $pengeluaran['tanggal']) ?>" required>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="id_kategori" class="form-select" required>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat['id_kategori'] ?>" <?= ($kat['id_kategori'] == ($pengeluaran['id_kategori'])) ? 'selected' : '' ?>>
                                    <?= sanitize($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Dibayar Oleh Siapa? <span class="text-danger">*</span></label>
                        <select name="id_pembayar" class="form-select" required>
                            <?php foreach ($peserta_list as $p): ?>
                                <option value="<?= $p['id_peserta'] ?>" <?= ($p['id_peserta'] == ($pengeluaran['id_pembayar'])) ? 'selected' : '' ?>>
                                    <?= sanitize($p['nama_peserta']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan / Detail Tambahan (Opsional)</label>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Nomor invoice, detail menu, atau fasilitas khusus..."><?= sanitize($_POST['catatan'] ?? ($pengeluaran['catatan'] ?? '')) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block">Siapa Saja yang Menanggung Biaya Ini? <span class="text-danger">*</span></label>
                    <div class="p-3 bg-light rounded border">
                        <div class="form-check mb-2 pb-2 border-bottom">
                            <input class="form-check-input" type="checkbox" id="checkAllPeserta">
                            <label class="form-check-label fw-semibold small" for="checkAllPeserta">Pilih Semua Peserta</label>
                        </div>
                        <?php 
                        $selected_penanggung = isset($_POST['penanggung']) ? $_POST['penanggung'] : $current_penanggung;
                        foreach ($peserta_list as $p): 
                            $is_checked = in_array($p['id_peserta'], $selected_penanggung);
                        ?>
                            <div class="form-check">
                                <input class="form-check-input peserta-checkbox" type="checkbox" name="penanggung[]" value="<?= $p['id_peserta'] ?>" id="peserta_<?= $p['id_peserta'] ?>" <?= $is_checked ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="peserta_<?= $p['id_peserta'] ?>">
                                    <?= sanitize($p['nama_peserta']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <small class="text-muted">Biaya total akan otomatis dibagi rata secara adil kepada setiap peserta yang dicentang.</small>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2">
                    <a href="../trip/detail.php?id=<?= $id_trip ?>&tab=pengeluaran" class="btn btn-light px-3">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('checkAllPeserta')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.peserta-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
