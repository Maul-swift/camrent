<?php
require_once __DIR__ . '/config/database.php';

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

    <!-- CSS UTAMA -->
    <link rel="stylesheet" href="assets/css/layout.css">

    <!-- CSS KHUSUS DATA KAMERA -->
    <?php if ($currentPage === 'kamera'): ?>
        <link rel="stylesheet" href="assets/css/kamera.css?v=1">
    <?php endif; ?>

    <!-- CSS KHUSUS DATA PELANGGAN (EasyUI dimuat dulu agar bisa di-override) -->
    <?php if ($currentPage === 'pelanggan'): ?>
        <link rel="stylesheet" href="assets/easyui/themes/default/easyui.css">
        <link rel="stylesheet" href="assets/easyui/themes/icon.css">
        <link rel="stylesheet" href="assets/css/pelanggan.css?v=1">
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

    <!-- JAVASCRIPT UTAMA -->
    <script src="assets/js/app.js"></script>

    <!-- JAVASCRIPT KHUSUS DATA KAMERA -->
    <?php if ($currentPage === 'kamera'): ?>
        <script src="assets/js/kamera.js?v=1"></script>
    <?php endif; ?>

    <!-- JAVASCRIPT KHUSUS DATA PELANGGAN (jQuery harus sebelum EasyUI) -->
    <?php if ($currentPage === 'pelanggan'): ?>
        <script src="assets/jquery/jquery.min.js"></script>
        <script src="assets/easyui/jquery.easyui.min.js"></script>
        <script src="assets/js/pelanggan.js?v=1"></script>
    <?php endif; ?>

</body>
</html>