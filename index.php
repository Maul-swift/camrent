
<?php

require_once __DIR__ . '/config/database.php';

/*
|--------------------------------------------------------------------------
| DAFTAR HALAMAN YANG DIIZINKAN
|--------------------------------------------------------------------------
*/

$allowedPages = [
    'dashboard',
    'kamera',
    'pelanggan',
    'transaksi',
    'pengembalian'
];

/*
|--------------------------------------------------------------------------
| MENENTUKAN HALAMAN AKTIF
|--------------------------------------------------------------------------
*/

$currentPage = $_GET['page'] ?? 'dashboard';

if (!in_array($currentPage, $allowedPages, true)) {
    $currentPage = 'dashboard';
}

/*
|--------------------------------------------------------------------------
| JUDUL HALAMAN
|--------------------------------------------------------------------------
*/

$pageTitles = [
    'dashboard'   => 'Dashboard',
    'kamera'      => 'Data Kamera',
    'pelanggan'   => 'Data Pelanggan',
    'transaksi'   => 'Transaksi & Pembayaran',
    'pengembalian' => 'Pengembalian'
];

$pageTitle = $pageTitles[$currentPage];

/*
|--------------------------------------------------------------------------
| FILE HALAMAN
|--------------------------------------------------------------------------
*/

$pageFile = __DIR__ . "/pages/{$currentPage}.php";

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - CAMRENT
    </title>

    <!-- =====================================================
         CSS UTAMA
    ====================================================== -->

    <link rel="stylesheet" href="assets/css/layout.css">

    <!-- =====================================================
         CSS JQUERY EASYUI
    ====================================================== -->

    <link rel="stylesheet" href="assets/easyui/themes/default/easyui.css">
    <link rel="stylesheet" href="assets/easyui/themes/icon.css">

    <!-- =====================================================
         CSS KHUSUS HALAMAN KAMERA
    ====================================================== -->

    <?php if ($currentPage === 'kamera'): ?>

        <link rel="stylesheet" href="assets/css/kamera.css?v=1">

    <?php endif; ?>

    <!-- =====================================================
         CSS KHUSUS HALAMAN PELANGGAN
    ====================================================== -->

    <?php if ($currentPage === 'pelanggan'): ?>

        <link rel="stylesheet" href="assets/css/pelanggan.css?v=1">

    <?php endif; ?>

</head>

<body>

    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <div class="main-wrapper">

        <!-- =================================================
             HEADER
        ================================================== -->

        <?php include __DIR__ . '/includes/header.php'; ?>


        <!-- =================================================
             KONTEN UTAMA
        ================================================== -->

        <main class="main-content">

            <section class="page-content">

                <?php

                if (file_exists($pageFile)) {

                    include $pageFile;

                } else {

                    echo '<div class="alert alert-danger">';
                    echo 'Halaman tidak ditemukan.';
                    echo '</div>';

                }

                ?>

            </section>

        </main>


        <!-- =================================================
             FOOTER
        ================================================== -->

        <?php include __DIR__ . '/includes/footer.php'; ?>

    </div>


    <!-- =====================================================
         JAVASCRIPT GLOBAL
    ====================================================== -->

    <!-- 1. JQUERY -->
    <script src="assets/jquery/jquery.min.js"></script>

    <!-- 2. JQUERY EASYUI -->
    <script src="assets/easyui/jquery.easyui.min.js"></script>

    <!-- 3. BAHASA EASYUI INDONESIA -->
    <script src="assets/easyui/locale/easyui-lang-id.js"></script>

    <!-- 4. JAVASCRIPT UTAMA -->
    <script src="assets/js/app.js"></script>


    <!-- =====================================================
         JAVASCRIPT KHUSUS HALAMAN
    ====================================================== -->

    <!-- HALAMAN KAMERA -->
    <?php if ($currentPage === 'kamera'): ?>

        <script src="assets/js/kamera.js?v=1"></script>

    <?php endif; ?>


    <!-- HALAMAN PELANGGAN -->
    <?php if ($currentPage === 'pelanggan'): ?>

        <script src="assets/js/pelanggan.js?v=1"></script>

    <?php endif; ?>


    <!-- HALAMAN TRANSAKSI -->
    <?php if ($currentPage === 'transaksi'): ?>

        <script src="assets/js/transaksi.js"></script>

    <?php endif; ?>


    <!-- HALAMAN PENGEMBALIAN -->
    <?php if ($currentPage === 'pengembalian'): ?>

        <script src="assets/js/pengembalian.js"></script>

    <?php endif; ?>

</body>

</html>
