<?php
// peserta/tambah.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_trip = (int)($_POST['id_trip'] ?? 0);
    $nama_peserta = trim($_POST['nama_peserta'] ?? '');
    $no_telepon = trim($_POST['no_telepon'] ?? '');

    // Pastikan trip milik pengguna yang sedang login
    $stmt_trip = $pdo->prepare("SELECT id_trip FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);

    if ($stmt_trip->fetch() && !empty($nama_peserta)) {
        $stmt = $pdo->prepare("INSERT INTO peserta (id_trip, nama_peserta, no_telepon) VALUES (:id_trip, :nama, :no_telepon)");
        $stmt->execute([
            ':id_trip' => $id_trip,
            ':nama' => $nama_peserta,
            ':no_telepon' => $no_telepon
        ]);
        $_SESSION['flash_sukses'] = "Peserta '{$nama_peserta}' berhasil ditambahkan.";
    } else {
        $_SESSION['flash_error'] = 'Gagal menambahkan peserta atau data tidak valid.';
    }

    header("Location: ../trip/detail.php?id={$id_trip}&tab=peserta");
    exit;
}
header("Location: ../index.php");
exit;
