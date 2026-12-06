<?php
// trip/detail.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();
$trip_id = (int)($_GET['id'] ?? 0);

// 1. Ambil Data Trip
$stmt = $pdo->prepare("SELECT * FROM trip WHERE id_trip = :id AND id_pengguna = :user_id LIMIT 1");
$stmt->execute([':id' => $trip_id, ':user_id' => $user_id]);
$trip = $stmt->fetch();

if (!$trip) {
    $_SESSION['flash_error'] = 'Trip tidak ditemukan atau Anda tidak memiliki akses.';
    header("Location: ../index.php");
    exit;
}

// 2. Ambil Peserta
$stmt_peserta = $pdo->prepare("SELECT * FROM peserta WHERE id_trip = :id ORDER BY id_peserta ASC");
$stmt_peserta->execute([':id' => $trip_id]);
$peserta_list = $stmt_peserta->fetchAll();

// 3. Ambil Kategori untuk dropdown form pengeluaran
$stmt_kat = $pdo->query("SELECT * FROM kategori ORDER BY id_kategori ASC");
$kategori_list = $stmt_kat->fetchAll();

// 4. Ambil Daftar Pengeluaran beserta pembayar & kategori
$stmt_pengeluaran = $pdo->prepare("
    SELECT p.*, k.nama_kategori, k.ikon, pes.nama_peserta as pembayar
    FROM pengeluaran p
    JOIN kategori k ON p.id_kategori = k.id_kategori
    JOIN peserta pes ON p.id_pembayar = pes.id_peserta
    WHERE p.id_trip = :id
    ORDER BY p.tanggal DESC, p.id_pengeluaran DESC
");
$stmt_pengeluaran->execute([':id' => $trip_id]);
$pengeluaran_list = $stmt_pengeluaran->fetchAll();

// Ambil data penanggung per pengeluaran
$pembagian_map = [];
if (!empty($pengeluaran_list)) {
    $stmt_pembagian = $pdo->prepare("
        SELECT pb.*, pes.nama_peserta 
        FROM pembagian_biaya pb
        JOIN peserta pes ON pb.id_peserta = pes.id_peserta
        WHERE pb.id_pengeluaran IN (" . implode(',', array_column($pengeluaran_list, 'id_pengeluaran')) . ")
    ");
    $stmt_pembagian->execute();
    while ($row = $stmt_pembagian->fetch()) {
        $pembagian_map[$row['id_pengeluaran']][] = $row;
    }
}

// 5. Ambil Pelunasan
$stmt_pelunasan = $pdo->prepare("
    SELECT pl.*, p_dari.nama_peserta as dari_nama, p_ke.nama_peserta as ke_nama
    FROM pelunasan pl
    JOIN peserta p_dari ON pl.id_dari = p_dari.id_peserta
    JOIN peserta p_ke ON pl.id_ke = p_ke.id_peserta
    WHERE pl.id_trip = :id
    ORDER BY pl.tanggal DESC, pl.id_pelunasan DESC
");
$stmt_pelunasan->execute([':id' => $trip_id]);
$pelunasan_list = $stmt_pelunasan->fetchAll();

// 6. Ambil Itinerary
$stmt_itinerary = $pdo->prepare("SELECT * FROM itinerary WHERE id_trip = :id ORDER BY tanggal ASC, waktu ASC");
$stmt_itinerary->execute([':id' => $trip_id]);
$itinerary_list = $stmt_itinerary->fetchAll();

// 7. PERHITUNGAN SALDO PATUNGAN (SPLIT BILL CALCULATION)
$total_pengeluaran = 0;
$saldo_peserta = [];

foreach ($peserta_list as $p) {
    $pid = $p['id_peserta'];
    $saldo_peserta[$pid] = [
        'id' => $pid,
        'nama' => $p['nama_peserta'],
        'dibayar' => 0,
        'tanggungan' => 0,
        'pelunasan_diterima' => 0,
        'pelunasan_dibayar' => 0,
        'saldo_bersih' => 0
    ];
}

foreach ($pengeluaran_list as $peng) {
    $total_pengeluaran += (float)$peng['jumlah'];
    if (isset($saldo_peserta[$peng['id_pembayar']])) {
        $saldo_peserta[$peng['id_pembayar']]['dibayar'] += (float)$peng['jumlah'];
    }
}

if (!empty($pembagian_map)) {
    foreach ($pembagian_map as $exp_id => $items) {
        foreach ($items as $item) {
            if (isset($saldo_peserta[$item['id_peserta']])) {
                $saldo_peserta[$item['id_peserta']]['tanggungan'] += (float)$item['jumlah_tanggungan'];
            }
        }
    }
}

foreach ($pelunasan_list as $pel) {
    $dari = $pel['id_dari'];
    $ke = $pel['id_ke'];
    $jml = (float)$pel['jumlah'];
    if (isset($saldo_peserta[$dari])) {
        $saldo_peserta[$dari]['pelunasan_dibayar'] += $jml;
    }
    if (isset($saldo_peserta[$ke])) {
        $saldo_peserta[$ke]['pelunasan_diterima'] += $jml;
    }
}

// Hitung Saldo Bersih untuk tiap peserta
// Saldo = (Total yang dibayarkan - Total tanggungan) + (Pelunasan Diterima - Pelunasan Dibayar)
// Jika bernilai positif (+) -> berhak menerima uang
// Jika bernilai negatif (-) -> masih harus membayar / berutang
foreach ($saldo_peserta as $pid => &$data) {
    $data['saldo_bersih'] = ($data['dibayar'] - $data['tanggungan']) + ($data['pelunasan_dibayar'] - $data['pelunasan_diterima']);
}
unset($data);

$active_tab = $_GET['tab'] ?? 'saldo';

$page_title = $trip['nama_trip'];
include __DIR__ . '/../includes/header.php';
?>

<!-- Trip Header Banner -->
<div class="card bg-white border-0 shadow-sm p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <a href="../index.php" class="btn btn-sm btn-light rounded-circle"><i class="bi bi-arrow-left"></i></a>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill">
                    <i class="bi bi-geo-alt-fill me-1"></i> <?= sanitize($trip['tujuan']) ?>
                </span>
                <span class="badge bg-light text-muted border px-2 py-1 rounded-pill small">
                    <i class="bi bi-calendar3 me-1"></i> <?= format_tanggal($trip['tanggal_mulai']) ?> - <?= format_tanggal($trip['tanggal_selesai']) ?>
                </span>
            </div>
            <h2 class="fw-bold text-dark mb-1"><?= sanitize($trip['nama_trip']) ?></h2>
            <p class="text-muted small mb-0"><?= sanitize($trip['deskripsi'] ?: 'Tidak ada catatan deskripsi tambahan.') ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="edit.php?id=<?= $trip_id ?>" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">
                <i class="bi bi-pencil me-1"></i> Edit Trip
            </a>
            <a href="delete.php?id=<?= $trip_id ?>" class="btn btn-outline-danger btn-sm px-3 rounded-pill" onclick="return confirm('Hapus seluruh trip ini beserta pengeluaran dan peserta?');">
                <i class="bi bi-trash me-1"></i> Hapus
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="row g-3 mt-3 pt-3 border-top">
        <div class="col-sm-4">
            <div class="p-3 bg-light rounded-3">
                <span class="text-muted small d-block mb-1"><i class="bi bi-cash-stack me-1"></i> Total Biaya Trip</span>
                <h4 class="fw-bold text-primary mb-0"><?= format_rupiah($total_pengeluaran) ?></h4>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="p-3 bg-light rounded-3">
                <span class="text-muted small d-block mb-1"><i class="bi bi-people me-1"></i> Jumlah Peserta</span>
                <h4 class="fw-bold text-dark mb-0"><?= count($peserta_list) ?> Orang</h4>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="p-3 bg-light rounded-3">
                <span class="text-muted small d-block mb-1"><i class="bi bi-pie-chart me-1"></i> Rata-rata per Orang</span>
                <h4 class="fw-bold text-secondary mb-0">
                    <?= count($peserta_list) > 0 ? format_rupiah($total_pengeluaran / count($peserta_list)) : 'Rp 0' ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<!-- Navigasi Tab Fitur Utama -->
<ul class="nav nav-pills nav-fill bg-white p-2 rounded-3 shadow-sm border mb-4" id="tripTab" role="tablist">
    <li class="nav-item">
        <button class="nav-link fw-semibold <?= $active_tab === 'saldo' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-saldo">
            <i class="bi bi-wallet2 me-1"></i> Ringkasan & Saldo Patungan
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold <?= $active_tab === 'pengeluaran' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-pengeluaran">
            <i class="bi bi-receipt me-1"></i> Pengeluaran (<?= count($pengeluaran_list) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold <?= $active_tab === 'peserta' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-peserta">
            <i class="bi bi-people me-1"></i> Peserta (<?= count($peserta_list) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold <?= $active_tab === 'pelunasan' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-pelunasan">
            <i class="bi bi-arrow-left-right me-1"></i> Pelunasan (<?= count($pelunasan_list) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold <?= $active_tab === 'itinerary' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-itinerary">
            <i class="bi bi-map me-1"></i> Itinerary (<?= count($itinerary_list) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- ==================== TAB 1: SALDO PATUNGAN ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'saldo' ? 'show active' : '' ?>" id="tab-saldo">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-calculator me-2 text-primary"></i>Status Saldo Tiap Peserta</h5>
                        <span class="badge bg-light text-muted border">Otomatis Terhitung</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted">
                                    <th>Nama Peserta</th>
                                    <th class="text-end">Total Menalangi</th>
                                    <th class="text-end">Tanggungan</th>
                                    <th class="text-center">Status / Saldo Bersih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($saldo_peserta)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Belum ada peserta terdaftar.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($saldo_peserta as $s): ?>
                                        <tr>
                                            <td class="fw-semibold">
                                                <i class="bi bi-person-fill text-secondary me-1"></i> <?= sanitize($s['nama']) ?>
                                            </td>
                                            <td class="text-end"><?= format_rupiah($s['dibayar']) ?></td>
                                            <td class="text-end text-muted"><?= format_rupiah($s['tanggungan']) ?></td>
                                            <td class="text-center">
                                                <?php if ($s['saldo_bersih'] > 10): ?>
                                                    <span class="badge badge-positive px-3 py-2 rounded-pill">
                                                        <i class="bi bi-arrow-down-left me-1"></i> Menerima <?= format_rupiah($s['saldo_bersih']) ?>
                                                    </span>
                                                <?php elseif ($s['saldo_bersih'] < -10): ?>
                                                    <span class="badge badge-negative px-3 py-2 rounded-pill">
                                                        <i class="bi bi-arrow-up-right me-1"></i> Berutang <?= format_rupiah(abs($s['saldo_bersih'])) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary bg-opacity-25 text-dark px-3 py-2 rounded-pill">
                                                        <i class="bi bi-check2-all me-1"></i> Impas / Lunas
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Panduan Perhitungan Saldo -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 bg-primary bg-opacity-10">
                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-info-circle-fill me-1"></i> Rumus Perhitungan Saldo</h6>
                    <p class="small text-dark mb-2">
                        Perhitungan menggunakan formula relasional:
                    </p>
                    <div class="bg-white p-2 rounded border small mb-3 font-monospace">
                        Saldo = (Total Talangan - Tanggungan) + (Pelunasan Dibayar - Pelunasan Diterima)
                    </div>
                    <ul class="small text-muted ps-3 mb-0">
                        <li><strong>Menerima (+):</strong> Orang tersebut sudah menalangi lebih banyak daripada kewajibannya.</li>
                        <li><strong>Berutang (-):</strong> Orang tersebut menikmati fasilitas tetapi belum membayar talangan teman.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 2: PENGELUARAN ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'pengeluaran' ? 'show active' : '' ?>" id="tab-pengeluaran">
        <div class="card border-0 shadow-sm p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h5 class="fw-bold mb-1"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Riwayat Pengeluaran</h5>
                    <p class="text-muted small mb-0">Catat semua transaksi seperti villa, bensin, tiket, dan makan bersama.</p>
                </div>
                <button type="button" class="btn btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTambahPengeluaran" <?= empty($peserta_list) ? 'disabled' : '' ?>>
                    <i class="bi bi-plus-circle me-1"></i> Catat Pengeluaran
                </button>
            </div>

            <?php if (empty($peserta_list)): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i> Tambahkan minimal 1 peserta terlebih dahulu di tab <strong>Peserta</strong> sebelum mencatat pengeluaran.
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Tanggal & Kategori</th>
                            <th>Deskripsi</th>
                            <th>Dibayar Oleh</th>
                            <th>Ditanggung Oleh</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-center" style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pengeluaran_list)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada pengeluaran dicatat. Klik tombol "Catat Pengeluaran" di atas.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pengeluaran_list as $peng): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-primary border p-2 rounded-circle">
                                                <i class="bi <?= sanitize($peng['ikon']) ?>"></i>
                                            </span>
                                            <div>
                                                <div class="fw-semibold small"><?= sanitize($peng['nama_kategori']) ?></div>
                                                <div class="text-muted small" style="font-size: 0.75rem;"><?= format_tanggal($peng['tanggal']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-semibold">
                                        <?= sanitize($peng['deskripsi']) ?>
                                        <?php if (!empty($peng['catatan'])): ?>
                                            <div class="text-muted small fw-normal mt-1">
                                                <i class="bi bi-chat-left-text me-1 text-primary"></i><?= sanitize($peng['catatan']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-success bg-opacity-10 text-success px-2 py-1 rounded">
                                            <?= sanitize($peng['pembayar']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small text-muted">
                                            <?php 
                                            $tanggungan_names = [];
                                            if (isset($pembagian_map[$peng['id_pengeluaran']])) {
                                                foreach ($pembagian_map[$peng['id_pengeluaran']] as $pbg) {
                                                    $tanggungan_names[] = sanitize($pbg['nama_peserta']) . ' (' . format_rupiah($pbg['jumlah_tanggungan']) . ')';
                                                }
                                            }
                                            echo implode(', ', $tanggungan_names);
                                            ?>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-primary"><?= format_rupiah($peng['jumlah']) ?></td>
                                    <td class="text-center" style="white-space: nowrap;">
                                        <a href="../pengeluaran/edit.php?id=<?= $peng['id_pengeluaran'] ?>&trip_id=<?= $trip_id ?>" class="btn btn-outline-warning btn-sm rounded-circle me-1" title="Edit Pengeluaran">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="../pengeluaran/hapus.php?id=<?= $peng['id_pengeluaran'] ?>&trip_id=<?= $trip_id ?>" class="btn btn-outline-danger btn-sm rounded-circle" onclick="return confirm('Hapus transaksi ini? Perhitungan saldo akan disesuaikan otomatis.');" title="Hapus Pengeluaran">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 3: PESERTA ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'peserta' ? 'show active' : '' ?>" id="tab-peserta">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Peserta Baru</h5>
                    <form action="../peserta/tambah.php" method="POST">
                        <input type="hidden" name="id_trip" value="<?= $trip_id ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Peserta / Teman <span class="text-danger">*</span></label>
                            <input type="text" name="nama_peserta" class="form-control" placeholder="Contoh: Budi Santoso" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nomor WhatsApp / Kontak (Opsional)</label>
                            <input type="text" name="no_telepon" class="form-control" placeholder="08xxxxxxxxxx">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i> Simpan Peserta
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-people-fill me-2 text-primary"></i>Daftar Peserta Trip</h5>
                    <div class="list-group list-group-flush">
                        <?php if (empty($peserta_list)): ?>
                            <div class="text-center py-4 text-muted">Belum ada peserta. Tambahkan di form sebelah kiri.</div>
                        <?php else: ?>
                            <?php foreach ($peserta_list as $p): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="bi bi-person fs-5"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-semibold"><?= sanitize($p['nama_peserta']) ?></h6>
                                            <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= sanitize($p['no_telepon'] ?: 'Tidak ada kontak') ?></small>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="../peserta/hapus.php?id=<?= $p['id_peserta'] ?>&trip_id=<?= $trip_id ?>" class="btn btn-outline-danger btn-sm rounded-circle" onclick="return confirm('Hapus peserta ini? Seluruh tanggungan terkait peserta ini juga akan ikut terhapus.');" title="Hapus Peserta">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 4: PELUNASAN ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'pelunasan' ? 'show active' : '' ?>" id="tab-pelunasan">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-cash-coin me-2 text-primary"></i>Catat Pelunasan / Transfer</h5>
                    <form action="../pelunasan/tambah.php" method="POST">
                        <input type="hidden" name="id_trip" value="<?= $trip_id ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Yang Membayar / Transfer <span class="text-danger">*</span></label>
                            <select name="id_dari" class="form-select" required>
                                <option value="">-- Pilih Peserta --</option>
                                <?php foreach ($peserta_list as $p): ?>
                                    <option value="<?= $p['id_peserta'] ?>"><?= sanitize($p['nama_peserta']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ditransfer Kepada <span class="text-danger">*</span></label>
                            <select name="id_ke" class="form-select" required>
                                <option value="">-- Pilih Peserta --</option>
                                <?php foreach ($peserta_list as $p): ?>
                                    <option value="<?= $p['id_peserta'] ?>"><?= sanitize($p['nama_peserta']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jumlah Pelunasan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="jumlah" class="form-control" placeholder="Contoh: 100000" min="1" step="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal Transfer <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Catatan / Keterangan (Opsional)</label>
                            <input type="text" name="catatan" class="form-control" placeholder="Contoh: Transfer via QRIS / BCA">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Pelunasan
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Pembayaran Pelunasan</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted">
                                    <th>Tanggal</th>
                                    <th>Dari</th>
                                    <th>Ke</th>
                                    <th class="text-end">Jumlah</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pelunasan_list)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan transfer pelunasan.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pelunasan_list as $pel): ?>
                                        <tr>
                                            <td class="small"><?= format_tanggal($pel['tanggal']) ?></td>
                                            <td class="fw-semibold text-danger"><?= sanitize($pel['dari_nama']) ?></td>
                                            <td class="fw-semibold text-success"><?= sanitize($pel['ke_nama']) ?></td>
                                            <td class="text-end fw-bold"><?= format_rupiah($pel['jumlah']) ?></td>
                                            <td class="text-center">
                                                <a href="../pelunasan/hapus.php?id=<?= $pel['id_pelunasan'] ?>&trip_id=<?= $trip_id ?>" class="btn btn-outline-danger btn-sm rounded-circle" onclick="return confirm('Hapus catatan pelunasan ini?');" title="Hapus Pelunasan">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 5: ITINERARY ==================== -->
    <div class="tab-pane fade <?= $active_tab === 'itinerary' ? 'show active' : '' ?>" id="tab-itinerary">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-calendar-plus me-2 text-primary"></i>Tambah Agenda Kegiatan</h5>
                    <form action="../itinerary/tambah.php" method="POST">
                        <input type="hidden" name="id_trip" value="<?= $trip_id ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" class="form-control" value="<?= $trip['tanggal_mulai'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Waktu / Jam <span class="text-danger">*</span></label>
                            <input type="time" name="waktu" class="form-control" value="09:00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="kegiatan" class="form-control" placeholder="Contoh: Berangkat ke Destinasi" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Lokasi <span class="text-danger">*</span></label>
                            <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Lembang Park & Zoo" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i> Simpan Agenda
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Timeline Jadwal Perjalanan</h5>
                    <?php if (empty($itinerary_list)): ?>
                        <div class="text-center py-4 text-muted">Belum ada jadwal kegiatan yang disusun.</div>
                    <?php else: ?>
                        <div class="position-relative ps-4 border-start border-2 border-primary ms-2 my-2">
                            <?php foreach ($itinerary_list as $it): ?>
                                <div class="mb-4 position-relative">
                                    <span class="position-absolute top-0 start-0 translate-middle p-2 bg-primary border border-light rounded-circle" style="left: -25px !important;"></span>
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="badge bg-light text-primary border mb-1">
                                                <i class="bi bi-clock me-1"></i> <?= substr($it['waktu'], 0, 5) ?> WIB &bull; <?= format_tanggal($it['tanggal']) ?>
                                            </span>
                                            <h6 class="fw-bold mb-1"><?= sanitize($it['kegiatan']) ?></h6>
                                            <p class="small text-muted mb-0"><i class="bi bi-geo-alt me-1 text-danger"></i> <?= sanitize($it['lokasi']) ?></p>
                                        </div>
                                        <a href="../itinerary/hapus.php?id=<?= $it['id_itinerary'] ?>&trip_id=<?= $trip_id ?>" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('Hapus agenda ini?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH PENGELUARAN -->
<div class="modal fade" id="modalTambahPengeluaran" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Catat Pengeluaran Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../pengeluaran/tambah.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_trip" value="<?= $trip_id ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Deskripsi Pengeluaran <span class="text-danger">*</span></label>
                        <input type="text" name="deskripsi" class="form-control" placeholder="Contoh: Sewa Villa 2 Malam" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Jumlah Total (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="jumlah" class="form-control" placeholder="600000" min="1" step="1" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Tanggal Transaksi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select name="id_kategori" class="form-select" required>
                                <?php foreach ($kategori_list as $kat): ?>
                                    <option value="<?= $kat['id_kategori'] ?>"><?= sanitize($kat['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Dibayar Oleh Siapa? <span class="text-danger">*</span></label>
                            <select name="id_pembayar" class="form-select" required>
                                <?php foreach ($peserta_list as $p): ?>
                                    <option value="<?= $p['id_peserta'] ?>"><?= sanitize($p['nama_peserta']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan / Detail Tambahan (Opsional)</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Nomor invoice, detail menu, atau fasilitas khusus..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-block">Siapa Saja yang Menanggung Biaya Ini? <span class="text-danger">*</span></label>
                        <div class="p-3 bg-light rounded border">
                            <div class="form-check mb-2 pb-2 border-bottom">
                                <input class="form-check-input" type="checkbox" id="checkAllPeserta" checked>
                                <label class="form-check-label fw-semibold small" for="checkAllPeserta">Pilih Semua Peserta (Bagi Rata)</label>
                            </div>
                            <?php foreach ($peserta_list as $p): ?>
                                <div class="form-check">
                                    <input class="form-check-input peserta-checkbox" type="checkbox" name="penanggung[]" value="<?= $p['id_peserta'] ?>" id="peserta_<?= $p['id_peserta'] ?>" checked>
                                    <label class="form-check-label small" for="peserta_<?= $p['id_peserta'] ?>">
                                        <?= sanitize($p['nama_peserta']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small class="text-muted">Biaya total akan otomatis dibagi rata secara adil kepada setiap peserta yang dicentang.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-save me-1"></i> Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Checkbox select all logic
document.getElementById('checkAllPeserta')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.peserta-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
