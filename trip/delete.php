<?php
// trip/delete.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();
$trip_id = (int)($_GET['id'] ?? 0);

if ($trip_id > 0) {
    // Foreign key CASCADE di MySQL akan otomatis menghapus peserta, pengeluaran, pembagian, pelunasan, dan itinerary
    $stmt = $pdo->prepare("DELETE FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt->execute([':id' => $trip_id, ':user_id' => $user_id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash_sukses'] = 'Trip beserta seluruh riwayat pengeluaran dan peserta berhasil dihapus.';
    } else {
        $_SESSION['flash_error'] = 'Gagal menghapus trip atau trip tidak ditemukan.';
    }
}

header("Location: ../index.php");
exit;
