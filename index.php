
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

    <link rel="stylesheet" href="assets/css/layout.css">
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

    <script src="assets/js/app.js"></script>

</body>
</html>
