
<?php
$currentPage = $_GET['page'] ?? 'dashboard';

$menus = [
    'dashboard'    => 'Dashboard',
    'kamera'       => 'Data Kamera',
    'pelanggan'    => 'Data Pelanggan',
    'transaksi'    => 'Transaksi Sewa',
    'pengembalian' => 'Pengembalian'
];
?>

<aside class="sidebar">

    <div class="sidebar-brand">
        <h2>CAMRENT</h2>
        <span>ADMINISTRASI RENTAL</span>
    </div>

    <nav class="sidebar-navigation">

        <div class="menu-group">
            <?php foreach ($menus as $key => $label): ?>
                <a href="index.php?page=<?= $key ?>"
                   class="sidebar-link <?= $currentPage === $key ? 'active' : '' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="sidebar-bottom">
            <span class="menu-heading">AKUN</span>

            <a href="#" class="sidebar-link">Profil</a>
            <a href="#" class="sidebar-link">Lainnya</a>
        </div>

    </nav>

    <div class="sidebar-footer">
        CAMRENT · Admin
    </div>

</aside>
