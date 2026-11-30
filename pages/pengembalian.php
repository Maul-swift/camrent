
<?php
$asset = static function (string $path): string {
    $file = __DIR__ . '/../' . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
};
?>

<link rel="stylesheet" href="<?= $asset('assets/easyui/themes/default/easyui.css') ?>">
<link rel="stylesheet" href="<?= $asset('assets/css/pengembalian.css') ?>">

<div class="pg-pengembalian" id="pgPengembalian">

    <div class="content-header pg-header">
        <h1>Pengembalian</h1>
        <p>Periksa penyewaan dan catat kondisi kamera yang dikembalikan.</p>
    </div>

    <div class="pg-grid">

        <!-- DETAIL PENYEWAAN -->
        <section class="pg-card pg-card-enter">

            <h2 class="pg-card-title">Detail penyewaan</h2>

            <div class="pg-search">
                <input type="text" id="pg-search" placeholder="Cari ID transaksi / pelanggan...">
            </div>

            <div class="pg-results">

                <div id="pg-loading" class="pg-loading" hidden>
                    <span class="pg-spinner"></span>
                    Memuat transaksi...
                </div>

                <div id="pg-empty" class="pg-empty" hidden></div>

                <div id="pg-list" class="pg-list"></div>

            </div>

        </section>

        <!-- INFORMASI PENGEMBALIAN -->
        <section class="pg-card pg-card-enter pg-card-delay">

            <h2 class="pg-card-title">Informasi pengembalian</h2>

            <form id="formKembali" autocomplete="off">

                <div class="pg-form-grid">

                    <!-- TANGGAL KEMBALI -->
                    <div class="pg-field" data-field="tanggal">
                        <label for="pg-tanggal">Tanggal kembali</label>
                        <input
                            type="text"
                            id="pg-tanggal"
                            value="<?= date('d/m/Y') ?>"
                            readonly
                        >
                        <div class="pg-error"></div>
                    </div>

                    <!-- KONDISI KAMERA -->
                    <div class="pg-field" data-field="kondisi">
                        <label for="pg-kondisi">Kondisi kamera</label>

                        <select id="pg-kondisi" name="kondisi">
                            <option value="Baik">Baik / tidak ada kerusakan</option>
                            <option value="Rusak ringan">Rusak ringan</option>
                            <option value="Rusak berat">Rusak berat</option>
                            <option value="Tidak dapat digunakan">Tidak dapat digunakan</option>
                        </select>

                        <div class="pg-error"></div>
                    </div>

                </div>

                <!-- DENDA -->
                <div class="pg-field" data-field="denda">
                    <label for="pg-denda">Denda (jika ada)</label>
                    <input type="text" id="pg-denda">
                    <div class="pg-error"></div>
                </div>

                <p id="pg-late-info" class="pg-hint">
                    Pilih transaksi untuk melihat informasi keterlambatan.
                </p>

                <!-- CATATAN -->
                <div class="pg-field" data-field="catatan">
                    <label for="pg-catatan">Catatan</label>
                    <input
                        type="text"
                        id="pg-catatan"
                        placeholder="Tambahkan catatan kondisi..."
                    >
                    <div class="pg-error"></div>
                </div>

                <!-- TOMBOL -->
                <div class="pg-actions">
                    <button type="button" id="pg-submit" class="pg-btn">
                        <span class="pg-btn-spinner"></span>
                        <span class="pg-btn-label">Konfirmasi Pengembalian</span>
                    </button>
                </div>

            </form>

        </section>

    </div>
</div>

<!-- DIALOG KONFIRMASI -->
<div id="pg-dialog" style="display:none">
    <div class="dlg-body">
        <p class="dlg-lead">
            Periksa kembali data berikut sebelum disimpan.
            Pengembalian yang sudah dikonfirmasi tidak dapat diproses ulang.
        </p>

        <div id="pg-summary" class="pg-summary"></div>
    </div>
</div>

<!-- LIBRARY -->
<script src="<?= $asset('assets/jquery/jquery.min.js') ?>"></script>
<script src="<?= $asset('assets/easyui/jquery.easyui.min.js') ?>"></script>
<script src="<?= $asset('assets/js/pengembalian.js') ?>"></script>
