<?php
// config/database.php
// Konfigurasi koneksi database MySQL menggunakan PDO

$host = '127.0.0.1';
$port = '3306';
$dbname = 'splittrip';
$username = 'root';
$password = ''; // Default XAMPP / Laragon (kosong jika XAMPP, 'root' jika Laragon tertentu)

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Auto-migration: pastikan kolom catatan tersedia pada tabel pengeluaran
    $checkCol = $pdo->query("SHOW COLUMNS FROM `pengeluaran` LIKE 'catatan'")->fetch();
    if (!$checkCol) {
        $pdo->exec("ALTER TABLE `pengeluaran` ADD COLUMN `catatan` TEXT NULL AFTER `tanggal`");
    }
} catch (PDOException $e) {
    // Penanganan galat jika gagal terkoneksi ke database
    die("Koneksi Database Gagal: " . $e->getMessage() . "<br><small>Pastikan MySQL di XAMPP/Laragon sudah dijalankan dan database 'splittrip' sudah di-import.</small>");
}
