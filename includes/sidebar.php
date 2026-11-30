
<?php
$currentPage = $_GET['page'] ?? 'dashboard';

$menus = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => '▦'],
    'kamera' => ['label' => 'Data Kamera', 'icon' => '📷'],
    'pelanggan' => ['label' => 'Data Pelanggan', 'icon' => '♙'],
    'transaksi' => ['label' => 'Transaksi & Pembayaran', 'icon' => '▤'],
    'pengembalian' => ['label' => 'Pengembalian', 'icon' => '↩']
];
?>

<aside class="sidebar">

    <div class="sidebar-brand">
        <h2>CAMRENT</h2>
        <span>ADMINISTRASI RENTAL</span>
    </div>

    <nav class="sidebar-navigation">
        <div class="menu-group">

            <?php foreach ($menus as $key => $menu): ?>

                <a href="index.php?page=<?= $key ?>"
                   class="sidebar-link <?= $currentPage === $key ? 'active' : '' ?>">

                    <span class="menu-icon">
                        <?= $menu['icon'] ?>
                    </span>

                    <span><?= $menu['label'] ?></span>

                </a>

            <?php endforeach; ?>

        </div>

        <div class="sidebar-bottom">

            <span class="menu-heading">AKUN</span>

            <a href="#" class="sidebar-link">
                <span class="menu-icon">♙</span>
                <span>Profil</span>
            </a>

            <a href="#" class="sidebar-link">
                <span class="menu-icon">⚙</span>
                <span>Lainnya</span>
            </a>

        </div>
    </nav>

    <div class="sidebar-footer">
        CAMRENT - Administrasi Rental
    </div>

</aside>
