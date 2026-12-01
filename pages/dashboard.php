<!-- Library jEasyUI (Pastikan jika sudah ada di includes/header.php, baris link & script ini tidak perlu didobel) -->
<link rel="stylesheet" type="text/css" href="assets/easyui/themes/default/easyui.css">
<link rel="stylesheet" type="text/css" href="assets/easyui/themes/icon.css">
<link rel="stylesheet" href="assets/css/dashboard.css">

<script type="text/javascript" src="assets/jquery/jquery.min.js"></script>
<script type="text/javascript" src="assets/easyui/jquery.easyui.min.js"></script>

<div class="dashboard-container">
    <!-- Header Judul -->
    <div class="dashboard-header">
        <h1 class="dashboard-title">Dashboard</h1>
        <p class="dashboard-subtitle">Selamat datang kembali, Admin!</p>
    </div>

    <!-- 5 Kartu Statistik -->
    <div class="stats-grid">
        <div class="stat-card stat-card-highlight">
            <span class="stat-label">Total pendapatan hari ini</span>
            <h2 class="stat-value-primary" id="stat-pendapatan">Rp0</h2>
        </div>

        <div class="stat-card">
            <h2 class="stat-value" id="stat-total-kamera">0</h2>
            <span class="stat-label">Total kamera</span>
        </div>

        <div class="stat-card">
            <h2 class="stat-value" id="stat-tersedia">0</h2>
            <span class="stat-label">Tersedia</span>
        </div>

        <div class="stat-card">
            <h2 class="stat-value" id="stat-disewa">0</h2>
            <span class="stat-label">Sedang disewa</span>
        </div>

        <div class="stat-card">
            <h2 class="stat-value" id="stat-pelanggan">0</h2>
            <span class="stat-label">Pelanggan</span>
        </div>
    </div>

    <!-- Kartu Transaksi Terbaru dengan jEasyUI DataGrid -->
    <div class="recent-transactions-card">
        <div class="card-header">
            <h3 class="card-title">Transaksi terbaru</h3>
            <a href="?page=transaksi" class="view-all-link">Lihat semua</a>
        </div>

        <table id="dg-transaksi-terbaru" class="easyui-datagrid" style="width:100%; height:260px;"
               data-options="
                   singleSelect: true,
                   fitColumns: true,
                   border: false,
                   striped: false,
                   nowrap: true
               ">
            <thead>
                <tr>
                    <th data-options="field:'kode_sewa', width:25, formatter:formatKode">ID TRANSAKSI</th>
                    <th data-options="field:'pelanggan_kamera', width:55, formatter:formatDetail">PELANGGAN / KAMERA</th>
                    <th data-options="field:'total_biaya_sewa', width:20, align:'right', formatter:formatTotal">TOTAL</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<script>
// Formatter kolom jEasyUI agar teks tebal & format Rupiah sesuai desain
function formatKode(val, row) {
    return `<span class="trx-id">${val}</span>`;
}

function formatDetail(val, row) {
    const kamera = row.daftar_kamera ? row.daftar_kamera : '-';
    return `<span class="trx-detail">${row.nama_pelanggan} &bull; ${kamera}</span>`;
}

function formatTotal(val, row) {
    return `<span class="trx-total">Rp${Number(val || 0).toLocaleString('id-ID')}</span>`;
}

$(document).ready(function() {
    $.ajax({
        url: 'api/dashboard/index.php',
        type: 'GET',
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                const d = res.data;
                $('#stat-pendapatan').text('Rp' + Number(d.pendapatan_hari_ini || 0).toLocaleString('id-ID'));
                $('#stat-total-kamera').text(d.total_kamera);
                $('#stat-tersedia').text(d.tersedia);
                $('#stat-disewa').text(d.sedang_disewa);
                $('#stat-pelanggan').text(d.total_pelanggan);

                // Masukkan data transaksi ke dalam jEasyUI DataGrid
                $('#dg-transaksi-terbaru').datagrid('loadData', {
                    total: d.transaksi_terbaru.length,
                    rows: d.transaksi_terbaru
                });
            }
        },
        error: function(err) {
            console.error('Gagal memuat data dashboard:', err);
        }
    });
});
</script>