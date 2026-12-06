<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - ' : '' ?>SplitTrip</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --bs-primary: #2563eb;
            --bs-primary-rgb: 37, 99, 235;
            --bs-link-color: #2563eb;
            --bs-link-hover-color: #1d4ed8;
        }
        ::selection {
            background-color: rgba(37, 99, 235, 0.15);
            color: #1e293b;
        }
        body {
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .main-content {
            flex: 1;
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        .btn-primary {
            --bs-btn-bg: #2563eb;
            --bs-btn-border-color: #2563eb;
            --bs-btn-hover-bg: #1d4ed8;
            --bs-btn-hover-border-color: #1d4ed8;
            --bs-btn-active-bg: #1d4ed8;
            --bs-btn-active-border-color: #1d4ed8;
        }
        .btn-outline-primary {
            --bs-btn-color: #2563eb;
            --bs-btn-border-color: #2563eb;
            --bs-btn-hover-bg: #2563eb;
            --bs-btn-hover-border-color: #2563eb;
            --bs-btn-active-bg: #1d4ed8;
            --bs-btn-active-border-color: #1d4ed8;
        }
        .card {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .hover-shadow {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .hover-shadow:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08) !important;
        }
        .table, .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        .badge-positive {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-negative {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= base_url('index.php') ?>">
            <img src="<?= base_url('assets/img/logo.png') ?>" alt="SplitTrip Logo" height="32" class="bg-white rounded-2 p-1">
            <span>SplitTrip</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($is_logged_in): ?>
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>" href="<?= base_url('index.php') ?>">
                        <i class="bi bi-grid-fill me-1"></i> Daftar Trip
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <?php if ($is_logged_in): ?>
                    <li class="nav-item text-white-50 small me-2">
                        <i class="bi bi-person-circle text-white me-1"></i> Halo, <strong class="text-white"><?= htmlspecialchars($user_name) ?></strong>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('auth/logout.php') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="<?= base_url('auth/login.php') ?>" class="nav-link">Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('auth/register.php') ?>" class="btn btn-light btn-sm text-primary fw-semibold rounded-pill px-3">Daftar Akun</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="main-content py-4">
    <div class="container">
        <?php if (isset($_SESSION['flash_sukses'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($_SESSION['flash_sukses']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_sukses']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($_SESSION['flash_error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>
