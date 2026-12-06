<?php
// index.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Jika belum login, alihkan ke login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$search = trim($_GET['search'] ?? '');

// Query mengambil daftar trip milik pengguna yang sedang login
if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT t.*, 
            (SELECT COUNT(*) FROM peserta p WHERE p.id_trip = t.id_trip) as total_peserta,
            (SELECT COALESCE(SUM(peng.jumlah), 0) FROM pengeluaran peng WHERE peng.id_trip = t.id_trip) as total_pengeluaran
        FROM trip t
        WHERE t.id_pengguna = :id_pengguna AND (t.nama_trip LIKE :kw OR t.tujuan LIKE :kw)
        ORDER BY t.tanggal_mulai DESC
    ");
    $stmt->execute([
        ':id_pengguna' => $user_id,
        ':kw' => "%{$search}%"
    ]);
} else {
    $stmt = $pdo->prepare("
        SELECT t.*, 
            (SELECT COUNT(*) FROM peserta p WHERE p.id_trip = t.id_trip) as total_peserta,
            (SELECT COALESCE(SUM(peng.jumlah), 0) FROM pengeluaran peng WHERE peng.id_trip = t.id_trip) as total_pengeluaran
        FROM trip t
        WHERE t.id_pengguna = :id_pengguna
        ORDER BY t.tanggal_mulai DESC
    ");
    $stmt->execute([':id_pengguna' => $user_id]);
}

$trips = $stmt->fetchAll();

$page_title = 'Daftar Trip Liburan';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-airplane me-2 text-primary"></i>Daftar Trip Saya</h3>
        <p class="text-muted mb-0">Kelola rencana perjalanan dan pencatatan patungan biaya bersama Keluarga dan juga teman.</p>
    </div>
    <div>
        <a href="trip/create.php" class="btn btn-primary px-3 py-2 fw-semibold rounded-pill shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Buat Trip Baru
        </a>
    </div>
</div>

<!-- Pencarian dan Filter -->
<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body p-3">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-9 col-lg-10">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Cari berdasarkan nama trip atau tujuan..." value="<?= sanitize($search) ?>">
                </div>
            </div>
            <div class="col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <?php if (!empty($search)): ?>
                    <a href="index.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Kartu Trip -->
<?php if (empty($trips)): ?>
    <div class="text-center py-5 bg-white rounded-3 shadow-sm border">
        <div class="display-6 text-muted mb-3"><i class="bi bi-geo-alt"></i></div>
        <h5 class="fw-semibold">Belum Ada Trip Ditemukan</h5>
        <p class="text-muted small mb-3">
            <?= !empty($search) ? 'Tidak ada trip yang sesuai dengan kata kunci pencarian Anda.' : 'Anda belum memiliki rencana perjalanan. Mulai dengan membuat trip pertama!' ?>
        </p>
        <a href="trip/create.php" class="btn btn-primary btn-sm rounded-pill px-4">
            <i class="bi bi-plus-lg me-1"></i> Tambah Trip Sekarang
        </a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($trips as $t): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 position-relative hover-shadow transition">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill small">
                                <i class="bi bi-geo-alt-fill me-1"></i> <?= sanitize($t['tujuan']) ?>
                            </span>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light rounded-circle" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    <li><a class="dropdown-menu-item dropdown-item small" href="trip/edit.php?id=<?= $t['id_trip'] ?>"><i class="bi bi-pencil me-2 text-warning"></i>Edit Trip</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-menu-item dropdown-item small text-danger" href="trip/delete.php?id=<?= $t['id_trip'] ?>" onclick="return confirm('Yakin ingin menghapus trip ini beserta seluruh datanya?');"><i class="bi bi-trash me-2"></i>Hapus Trip</a></li>
                                </ul>
                            </div>
                        </div>

                        <h5 class="card-title fw-bold text-dark mb-1">
                            <a href="trip/detail.php?id=<?= $t['id_trip'] ?>" class="text-decoration-none text-dark stretched-link-target">
                                <?= sanitize($t['nama_trip']) ?>
                            </a>
                        </h5>

                        <p class="text-muted small mb-3 flex-grow-1">
                            <?= sanitize($t['deskripsi'] ? mb_strimwidth($t['deskripsi'], 0, 90, '...') : 'Tidak ada catatan deskripsi.') ?>
                        </p>

                        <div class="border-top pt-3 mt-auto">
                            <div class="d-flex justify-content-between text-muted small mb-2">
                                <span><i class="bi bi-calendar-event me-1"></i> <?= format_tanggal($t['tanggal_mulai']) ?></span>
                                <span><i class="bi bi-people-fill me-1"></i> <?= (int)$t['total_peserta'] ?> Peserta</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                                <span class="small text-muted">Total Biaya:</span>
                                <strong class="text-primary"><?= format_rupiah($t['total_pengeluaran']) ?></strong>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-0 pt-0 pb-3">
                        <a href="trip/detail.php?id=<?= $t['id_trip'] ?>" class="btn btn-outline-primary btn-sm w-100 rounded-pill">
                            <i class="bi bi-calculator me-1"></i> Buka Split Bill & Detail
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
