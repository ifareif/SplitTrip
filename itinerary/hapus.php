<?php
// itinerary/hapus.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

$id_itinerary = (int)($_GET['id'] ?? 0);
$id_trip = (int)($_GET['trip_id'] ?? 0);

if ($id_itinerary > 0 && $id_trip > 0) {
    // Validasi kepemilikan trip
    $stmt_trip = $pdo->prepare("SELECT id_trip FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);

    if ($stmt_trip->fetch()) {
        $stmt = $pdo->prepare("DELETE FROM itinerary WHERE id_itinerary = :id AND id_trip = :trip_id");
        $stmt->execute([':id' => $id_itinerary, ':trip_id' => $id_trip]);
        $_SESSION['flash_sukses'] = 'Agenda kegiatan berhasil dihapus.';
    } else {
        $_SESSION['flash_error'] = 'Akses ditolak atau data tidak ditemukan.';
    }
}

header("Location: ../trip/detail.php?id={$id_trip}&tab=itinerary");
exit;
