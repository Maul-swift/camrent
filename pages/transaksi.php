<?php
// Halaman Transaksi Sewa CAMRENT. Data pelanggan/kamera/riwayat berasal dari API database.
?>
<link rel="stylesheet" href="assets/easyui/themes/material-blue/easyui.css">
<link rel="stylesheet" href="assets/easyui/themes/icon.css">
<link rel="stylesheet" href="assets/css/transaksi.css">

<div class="content-header transaction-heading">
    <div>
        <h1>Transaksi Sewa</h1>
        <p>Kelola transaksi penyewaan kamera, pilih pelanggan, tentukan kamera yang disewa, dan catat pembayaran.</p>
    </div>
    <div class="heading-actions">
        <span class="transaction-status"><i></i> Transaksi baru</span>
        <button type="button" id="resetTransaction" class="secondary-button">Reset Form</button>
    </div>
</div>

<div class="transaction-page">
    <!-- CARD 1: PELANGGAN -->
    <section class="transaction-card customer-card">
        <div class="card-heading">
            <div class="card-icon customer-icon">01</div>
            <div><h2>Informasi Pelanggan</h2><p>Pilih pelanggan yang melakukan penyewaan.</p></div>
        </div>
        <div class="field-block">
            <label for="customerSelect">Cari pelanggan <span class="required">*</span></label>
            <input id="customerSelect" class="easyui-combobox" style="width:100%;height:42px"
                   data-options="
                     valueField:'id_pelanggan',
                     textField:'nama_pelanggan',
                     prompt:'Cari nama atau ID pelanggan...',
                     mode:'remote',
                     method:'get',
                     url:'api/transaksi/customers.php',
                     delay:300,
                     queryParams:{},
                     loadFilter:function(response){return response && response.success ? response.data : [];},
                     filter:function(q,row){return true;},
                     panelHeight:220,
                     onSelect:window.CamrentTransaction && window.CamrentTransaction.customerSelected
                   ">
            <small class="field-hint">Ketik nama, ID pelanggan, atau nomor telepon.</small>
        </div>
        <div id="customerInfo" class="customer-info empty-info">
            <div class="info-placeholder">Pilih pelanggan untuk menampilkan informasi pelanggan.</div>
        </div>
    </section>

    <!-- CARD 2: KAMERA -->
    <section class="transaction-card camera-card">
        <div class="card-heading">
            <div class="card-icon camera-icon">02</div>
            <div><h2>Pilih Kamera</h2><p>Cari kamera yang tersedia pada tanggal penyewaan.</p></div>
        </div>
        <div class="camera-search-row">
            <input id="cameraSearch" class="easyui-textbox" style="width:100%;height:40px"
                   data-options="prompt:'Cari nama atau ID kamera...',iconCls:'icon-search',iconAlign:'left'">
            <span id="cameraResultCount" class="result-count">0 kamera</span>
        </div>
        <div id="cameraList" class="camera-grid">
            <div class="loading-state"><span class="spinner"></span> Memuat data kamera...</div>
        </div>
    </section>

    <!-- CARD 3: DETAIL PENYEWAAN -->
    <section class="transaction-card rental-card">
        <div class="card-heading">
            <div class="card-icon rental-icon">03</div>
            <div><h2>Detail Penyewaan</h2><p>Tentukan jadwal dan periksa rincian kamera yang disewa.</p></div>
        </div>
        <div class="date-fields">
            <div class="field-block">
                <label for="rentalDate">Tanggal mulai sewa <span class="required">*</span></label>
                <input id="rentalDate" class="easyui-datebox" style="width:100%;height:40px"
                       data-options="editable:false,formatter:window.CamrentTransaction && window.CamrentTransaction.formatDate,parser:window.CamrentTransaction && window.CamrentTransaction.parseDate">
            </div>
            <div class="field-block">
                <label for="returnDate">Tanggal rencana pengembalian <span class="required">*</span></label>
                <input id="returnDate" class="easyui-datebox" style="width:100%;height:40px"
                       data-options="editable:false,formatter:window.CamrentTransaction && window.CamrentTransaction.formatDate,parser:window.CamrentTransaction && window.CamrentTransaction.parseDate">
            </div>
        </div>
        <div class="duration-banner">
            <span>Durasi penyewaan</span>
            <strong id="durationValue">— hari</strong>
        </div>
        <div class="selected-heading">
            <h3>Kamera yang disewa</h3>
            <span id="selectedCount">0 jenis kamera</span>
        </div>
        <table id="selectedGrid" class="easyui-datagrid" style="width:100%;min-height:110px"
               data-options="fitColumns:true,singleSelect:true,rownumbers:false,border:false,striped:false,nowrap:false,emptyMsg:'Belum ada kamera yang dipilih.',onClickCell:window.CamrentTransaction && window.CamrentTransaction.beginQuantityEdit,onAfterEdit:window.CamrentTransaction && window.CamrentTransaction.quantityEdited">
            <thead>
                <tr>
                    <th data-options="field:'nama_kamera',width:190">Kamera</th>
                    <th data-options="field:'jumlah',width:75,align:'center',editor:{type:'numberbox',options:{min:1,precision:0}}">Jumlah</th>
                    <th data-options="field:'harga_sewa_harian',width:110,align:'right',formatter:window.CamrentTransaction && window.CamrentTransaction.formatCurrency">Harga / hari</th>
                    <th data-options="field:'subtotal',width:110,align:'right',formatter:window.CamrentTransaction && window.CamrentTransaction.formatCurrency">Subtotal</th>
                    <th data-options="field:'aksi',width:65,align:'center',formatter:window.CamrentTransaction && window.CamrentTransaction.removeButton">Aksi</th>
                </tr>
            </thead>
        </table>
        <div class="rental-total-row">
            <div><span>Total biaya penyewaan</span><small id="calculationNote">Pilih kamera dan tanggal penyewaan.</small></div>
            <strong id="rentalTotal">Rp0</strong>
        </div>
    </section>

    <!-- CARD 4: PEMBAYARAN -->
    <section class="transaction-card payment-card">
        <div class="card-heading">
            <div class="card-icon payment-icon">04</div>
            <div><h2>Informasi Pembayaran</h2><p>Catat pembayaran biaya sewa sesuai data yang diterima.</p></div>
        </div>
        <div class="payment-summary">
            <div class="payment-line"><span>Total biaya sewa</span><strong id="paymentRentalTotal">Rp0</strong></div>
            <div class="payment-line deposit-line">
                <label for="depositInput">Uang jaminan</label>
                <input id="depositInput" class="easyui-numberbox" style="width:150px;height:34px"
                       data-options="min:0,precision:0,groupSeparator:'.',decimalSeparator:','">
            </div>
            <div class="payment-line"><span>Total tagihan termasuk jaminan</span><strong id="totalBill">Rp0</strong></div>
        </div>
        <div class="payment-fields">
            <div class="field-block">
                <label for="paymentAmount">Jumlah pembayaran biaya sewa</label>
                <input id="paymentAmount" class="easyui-numberbox" style="width:100%;height:40px"
                       data-options="min:0,precision:0,groupSeparator:'.',decimalSeparator:','">
                <small class="field-hint">Nominal ini dicatat sebagai pembayaran sewa, bukan pembayaran jaminan.</small>
            </div>
            <div class="payment-pair">
                <div class="field-block">
                    <label for="paymentMethod">Metode pembayaran</label>
                    <select id="paymentMethod" class="easyui-combobox" style="width:100%;height:40px"
                            data-options="editable:false,panelHeight:'auto'">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                        <option value="qris">QRIS</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="field-block">
                    <label for="paymentStatus">Status pembayaran</label>
                    <select id="paymentStatus" class="easyui-combobox" style="width:100%;height:40px"
                            data-options="editable:false,panelHeight:'auto'">
                        <option value="menunggu" selected>Menunggu</option>
                        <option value="berhasil">Berhasil</option>
                        <option value="gagal">Gagal</option>
                    </select>
                </div>
            </div>
            <div class="balance-banner">
                <span>Sisa biaya sewa</span><strong id="remainingAmount">Rp0</strong>
            </div>
        </div>
        <div class="payment-footnote">Pilihan metode dan status mengikuti nilai ENUM pada tabel <code>pembayaran</code>. Uang jaminan dicatat pada kolom <code>penyewaan.uang_jaminan</code>.</div>
    </section>
</div>

<div class="transaction-actions">
    <span id="formFeedback" class="form-feedback" role="status"></span>
    <div>
        <button type="button" id="resetTransactionBottom" class="secondary-button">Reset Form</button>
        <button type="button" id="saveTransaction" class="primary-button"><span class="button-label">Simpan Transaksi</span><span class="button-arrow">→</span></button>
    </div>
</div>

<section class="transaction-card history-card">
    <div class="history-heading">
        <div><h2>Riwayat Transaksi Terbaru</h2><p>Transaksi penyewaan yang sudah tersimpan di database.</p></div>
        <button type="button" id="refreshHistory" class="link-button">Muat ulang</button>
    </div>
    <table id="historyGrid" class="easyui-datagrid" style="width:100%;height:300px"
           data-options="url:'api/transaksi/read.php',method:'get',pagination:true,rownumbers:true,singleSelect:true,fitColumns:true,border:false,striped:true,loadMsg:'Memuat riwayat...',emptyMsg:'Belum ada transaksi.',remoteSort:false">
        <thead>
            <tr>
                <th data-options="field:'kode_sewa',width:120">ID Transaksi</th>
                <th data-options="field:'nama_pelanggan',width:130">Pelanggan</th>
                <th data-options="field:'daftar_kamera',width:210">Kamera</th>
                <th data-options="field:'tanggal_sewa',width:100">Tanggal Sewa</th>
                <th data-options="field:'total_biaya_sewa',width:110,align:'right',formatter:window.CamrentTransaction && window.CamrentTransaction.formatCurrency">Total Biaya</th>
                <th data-options="field:'status',width:90,align:'center',formatter:window.CamrentTransaction && window.CamrentTransaction.statusBadge">Status</th>
            </tr>
        </thead>
    </table>
</section>

<div id="confirmTransactionDialog" class="easyui-dialog" title="Konfirmasi Transaksi"
     style="width:min(560px,94vw);padding:0"
     data-options="closed:true,modal:true,draggable:false,resizable:false,shadow:true">
    <div class="confirm-dialog-body">
        <p>Periksa kembali informasi berikut sebelum menyimpan transaksi.</p>
        <div id="confirmationSummary"></div>
        <div class="dialog-actions">
            <button type="button" id="cancelConfirmation" class="secondary-button">Periksa Kembali</button>
            <button type="button" id="confirmSave" class="primary-button">Ya, Simpan Transaksi</button>
        </div>
    </div>
</div>

<script src="assets/jquery/jquery.min.js"></script>
<script src="assets/easyui/jquery.easyui.min.js"></script>
<script src="assets/js/transaksi.js"></script>
