<?php
// pengeluaran/tambah.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_trip = (int)($_POST['id_trip'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $id_pembayar = (int)($_POST['id_pembayar'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $penanggung = $_POST['penanggung'] ?? [];

    // Validasi kepemilikan trip
    $stmt_trip = $pdo->prepare("SELECT id_trip FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);

    if (!$stmt_trip->fetch()) {
        $_SESSION['flash_error'] = 'Akses ditolak.';
        header("Location: ../index.php");
        exit;
    }

    if (empty($deskripsi) || $jumlah <= 0 || empty($tanggal) || empty($penanggung)) {
        $_SESSION['flash_error'] = 'Semua field wajib diisi dan minimal 1 orang penanggung dipilih!';
        header("Location: ../trip/detail.php?id={$id_trip}&tab=pengeluaran");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Simpan ke tabel pengeluaran
        $stmt = $pdo->prepare("
            INSERT INTO pengeluaran (id_trip, id_kategori, id_pembayar, deskripsi, jumlah, tanggal, catatan)
            VALUES (:id_trip, :id_kategori, :id_pembayar, :deskripsi, :jumlah, :tanggal, :catatan)
        ");
        $stmt->execute([
            ':id_trip' => $id_trip,
            ':id_kategori' => $id_kategori,
            ':id_pembayar' => $id_pembayar,
            ':deskripsi' => $deskripsi,
            ':jumlah' => $jumlah,
            ':tanggal' => $tanggal,
            ':catatan' => $catatan
        ]);
        $id_pengeluaran = $pdo->lastInsertId();

        // 2. Bagi rata pengeluaran ke seluruh penanggung terpilih
        $total_penanggung = count($penanggung);
        $tanggungan_per_orang = round($jumlah / $total_penanggung, 2);

        $stmt_pembagian = $pdo->prepare("
            INSERT INTO pembagian_biaya (id_pengeluaran, id_peserta, jumlah_tanggungan)
            VALUES (:id_pengeluaran, :id_peserta, :jumlah_tanggungan)
        ");

        foreach ($penanggung as $pid) {
            $stmt_pembagian->execute([
                ':id_pengeluaran' => $id_pengeluaran,
                ':id_peserta' => (int)$pid,
                ':jumlah_tanggungan' => $tanggungan_per_orang
            ]);
        }

        $pdo->commit();
        $_SESSION['flash_sukses'] = "Pengeluaran '{$deskripsi}' berhasil dicatat dan dibagi rata.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
    }

    header("Location: ../trip/detail.php?id={$id_trip}&tab=pengeluaran");
    exit;
}
header("Location: ../index.php");
exit;
