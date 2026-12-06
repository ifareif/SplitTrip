<?php
// pelunasan/tambah.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

cek_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_trip = (int)($_POST['id_trip'] ?? 0);
    $id_dari = (int)($_POST['id_dari'] ?? 0);
    $id_ke = (int)($_POST['id_ke'] ?? 0);
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    // Validasi kepemilikan trip
    $stmt_trip = $pdo->prepare("SELECT id_trip FROM trip WHERE id_trip = :id AND id_pengguna = :user_id");
    $stmt_trip->execute([':id' => $id_trip, ':user_id' => $user_id]);

    if (!$stmt_trip->fetch()) {
        $_SESSION['flash_error'] = 'Akses ditolak.';
        header("Location: ../index.php");
        exit;
    }

    if ($id_dari === $id_ke) {
        $_SESSION['flash_error'] = 'Peserta pengirim dan penerima transfer tidak boleh sama!';
        header("Location: ../trip/detail.php?id={$id_trip}&tab=pelunasan");
        exit;
    }

    if ($jumlah <= 0 || empty($tanggal)) {
        $_SESSION['flash_error'] = 'Jumlah transfer dan tanggal wajib diisi dengan benar!';
        header("Location: ../trip/detail.php?id={$id_trip}&tab=pelunasan");
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO pelunasan (id_trip, id_dari, id_ke, jumlah, tanggal, catatan)
        VALUES (:id_trip, :id_dari, :id_ke, :jumlah, :tanggal, :catatan)
    ");
    $stmt->execute([
        ':id_trip' => $id_trip,
        ':id_dari' => $id_dari,
        ':id_ke'   => $id_ke,
        ':jumlah'  => $jumlah,
        ':tanggal' => $tanggal,
        ':catatan' => $catatan
    ]);

    $_SESSION['flash_sukses'] = 'Catatan pelunasan berhasil disimpan dan saldo diperbarui.';
    header("Location: ../trip/detail.php?id={$id_trip}&tab=pelunasan");
    exit;
}
header("Location: ../index.php");
exit;
