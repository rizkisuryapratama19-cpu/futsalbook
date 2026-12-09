
<?php

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$base = $base ?? '';
$activeMenu = $activeMenu ?? '';
$namaAdmin = $_SESSION['nama'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?> - FutsalBook</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="<?= e($base) ?>assets/css/style.css"
        rel="stylesheet"
    >

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="brand">
            <span class="brand-mark">F</span>
            <span>FutsalBook</span>
        </div>

        <p class="sidebar-caption">MENU UTAMA</p>

        <a href="<?= e($base) ?>dashboard.php"
           class="nav-link-custom <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-dot"></span>
            Dashboard
        </a>

        <a href="<?= e($base) ?>customers/index.php"
           class="nav-link-custom <?= $activeMenu === 'customers' ? 'active' : '' ?>">
            <span class="nav-dot"></span>
            Data Pelanggan
        </a>

        <a href="<?= e($base) ?>fields/index.php"
           class="nav-link-custom <?= $activeMenu === 'fields' ? 'active' : '' ?>">
            <span class="nav-dot"></span>
            Data Lapangan
        </a>

        <a href="<?= e($base) ?>bookings/index.php"
           class="nav-link-custom <?= $activeMenu === 'bookings' ? 'active' : '' ?>">
            <span class="nav-dot"></span>
            Pemesanan
        </a>

        <a href="<?= e($base) ?>reports/index.php"
           class="nav-link-custom <?= $activeMenu === 'reports' ? 'active' : '' ?>">
            <span class="nav-dot"></span>
            Laporan
        </a>

        <div class="sidebar-bottom">

            <hr>

            <a href="<?= e($base) ?>auth/logout.php"
               class="nav-link-custom">
                Logout
            </a>

        </div>

    </aside>

    <!-- KONTEN UTAMA -->

    <div class="main-area">

        <header class="topbar">

            <div>

                <h1><?= e($pageTitle) ?></h1>

                <p>
                    Selamat datang, <?= e($namaAdmin) ?>
                </p>

            </div>

            <div class="text-secondary small">
                <?= date('d-m-Y') ?>
            </div>

        </header>

        <main class="page-content">
