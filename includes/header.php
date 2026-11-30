
<?php
$pageTitles = [
    'dashboard' => 'Dashboard',
    'kamera' => 'Data Kamera',
    'pelanggan' => 'Data Pelanggan',
    'transaksi' => 'Transaksi Sewa',
    'pembayaran' => 'Pembayaran',
    'pengembalian' => 'Pengembalian'
];

$pageTitle = $pageTitles[$currentPage] ?? 'Dashboard';
?>

<header class="topbar">

    <div class="breadcrumb">
        <span>Workspace</span>
        <span class="breadcrumb-separator">/</span>
        <strong><?= htmlspecialchars($pageTitle) ?></strong>
    </div>

    <div class="topbar-user">

        <div class="user-avatar">A</div>

        <div class="user-information">
            <strong>Admin</strong>
            <span>Administrator</span>
        </div>

    </div>

</header>
