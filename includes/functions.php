<?php
// includes/functions.php
// Kumpulan fungsi pembantu (helper) untuk keamanan, sanitasi, dan format data

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Mencegah serangan XSS dengan membersihkan output HTML
 */
function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke mata uang Rupiah
 */
function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Format tanggal ke format lokal Indonesia
 */
function format_tanggal($tanggal) {
    if (!$tanggal || $tanggal === '0000-00-00') return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecah = explode('-', date('Y-m-d', strtotime($tanggal)));
    return (int)$pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

/**
 * Cek apakah pengguna sudah login, jika belum arahkan ke halaman login
 */
function cek_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . base_url('auth/login.php'));
        exit;
    }
}

/**
 * Mendapatkan ID pengguna yang sedang aktif login
 */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Mendapatkan base path URL proyek secara dinamis
 */
function base_url($path = '') {
    $project_root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

    $base = '';
    if ($doc_root !== '' && stripos($project_root, $doc_root) === 0) {
        $base = substr($project_root, strlen($doc_root));
    } else {
        $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = preg_replace('#/(auth|trip|peserta|pengeluaran|pelunasan|itinerary)$#', '', rtrim($script_dir, '/'));
    }

    $base = '/' . trim($base, '/');
    if ($base === '/') {
        $base = '';
    }

    $clean_path = ltrim($path, '/');
    return $clean_path === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $clean_path;
}
