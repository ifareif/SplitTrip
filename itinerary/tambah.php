<?php
// itinerary/tambah.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_trip = (int)($_POST['id_trip'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $waktu = $_POST['waktu'] ?? '';
    $kegiatan = trim($_POST['kegiatan'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');

    // Validasi kepemilikan trip
    $stmt_trip = $pdo->prepare("SELECT id_trip FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);

    if ($stmt_trip->fetch() && !empty($kegiatan) && !empty($lokasi) && !empty($tanggal)) {
        $stmt = $pdo->prepare("
            INSERT INTO itinerary (id_trip, tanggal, waktu, kegiatan, lokasi)
            VALUES (:id_trip, :tanggal, :waktu, :kegiatan, :lokasi)
        ");
        $stmt->execute([
            ':id_trip'  => $id_trip,
            ':tanggal'  => $tanggal,
            ':waktu'    => $waktu,
            ':kegiatan' => $kegiatan,
            ':lokasi'   => $lokasi
        ]);
        $_SESSION['flash_sukses'] = 'Agenda kegiatan berhasil ditambahkan ke itinerary.';
    } else {
        $_SESSION['flash_error'] = 'Gagal menambahkan agenda kegiatan. Pastikan semua field terisi.';
    }

    header("Location: ../trip/detail.php?id={$id_trip}&tab=itinerary");
    exit;
}
header("Location: ../index.php");
exit;
