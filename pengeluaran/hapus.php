<?php
// pengeluaran/hapus.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

$id_pengeluaran = (int)($_GET['id'] ?? 0);
$id_trip = (int)($_GET['trip_id'] ?? 0);

if ($id_pengeluaran > 0 && $id_trip > 0) {
    // Validasi kepemilikan trip
    $stmt_trip = $pdo->prepare("SELECT id_trip FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);

    if ($stmt_trip->fetch()) {
        // Otomatis menghapus pembagian_biaya karena FK ON DELETE CASCADE
        $stmt = $pdo->prepare("DELETE FROM pengeluaran WHERE id_pengeluaran = :id AND id_trip = :trip_id");
        $stmt->execute([':id' => $id_pengeluaran, ':trip_id' => $id_trip]);
        $_SESSION['flash_sukses'] = 'Pengeluaran berhasil dihapus dan saldo diperbarui.';
    } else {
        $_SESSION['flash_error'] = 'Akses ditolak atau data tidak ditemukan.';
    }
}

header("Location: ../trip/detail.php?id={$id_trip}&tab=pengeluaran");
exit;
