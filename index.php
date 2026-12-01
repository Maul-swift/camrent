<?php

$allowedPages = [
    'dashboard',
    'kamera',
    'pelanggan',
    'transaksi',
    'pengembalian'
];

$currentPage = $_GET['page'] ?? 'dashboard';

if (!in_array($currentPage, $allowedPages, true)) {
    $currentPage = 'dashboard';
}

$pageTitles = [
    'dashboard' => 'Dashboard',
    'kamera' => 'Data Kamera',
    'pelanggan' => 'Data Pelanggan',
    'transaksi' => 'Transaksi & Pembayaran',
    'pengembalian' => 'Pengembalian'
];

$pageTitle = $pageTitles[$currentPage];

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?> - CAMRENT</title>

    <link rel="stylesheet" href="assets/css/layout.css">

    <?php if ($currentPage === 'pelanggan'): ?>
        <!-- EasyUI dimuat SEBELUM css halaman agar bisa di-override -->
        <link rel="stylesheet" href="assets/easyui/themes/default/easyui.css">
        <link rel="stylesheet" href="assets/easyui/themes/icon.css">
        <link rel="stylesheet" href="assets/css/pelanggan.css">
    <?php endif; ?>
</head>

<body>

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-wrapper">

        <?php include 'includes/header.php'; ?>

        <main class="main-content">
            <section class="page-content">
                <?php
                $pageFile = "pages/{$currentPage}.php";

                if (file_exists($pageFile)) {
                    include $pageFile;
                }
                ?>
            </section>
        </main>

        <?php include 'includes/footer.php'; ?>

    </div>

    <script src="assets/jquery/jquery.min.js"></script>
    <script src="assets/easyui/jquery.easyui.min.js"></script>
    <script src="assets/js/app.js"></script>

    <?php if ($currentPage === 'pelanggan'): ?>
        <script src="assets/js/pelanggan.js"></script>
    <?php endif; ?>

</body>
</html>