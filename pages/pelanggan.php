<div class="content-header pelanggan-header">
    <div>
        <h1>Data Pelanggan</h1>
        <p>Kelola informasi pelanggan rental kamera.</p>
    </div>

    <button type="button" class="btn-primary" id="btnTambahPelanggan">
        <span>+</span> Tambah Pelanggan
    </button>
</div>

<div class="pelanggan-search">
    <span>⌕</span>
    <input type="text" id="searchPelanggan"
           placeholder="Cari nama atau nomor telepon..." autocomplete="off">
</div>

<div class="pelanggan-card">
    <div class="pelanggan-card-header">
        <h2>Daftar pelanggan</h2>
        <span id="jumlahPelanggan">0 pelanggan</span>
    </div>

    <div class="table-wrapper">
        <table class="pelanggan-table">
            <thead>
                <tr>
                    <th>PELANGGAN</th>
                    <th>NOMOR TELEPON</th>
                    <th>ALAMAT</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody id="tabelPelanggan">
                <tr class="table-message"><td colspan="4">Memuat data...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="pelanggan-pager" id="pagerWrapper" style="display:none">
        <div id="pagerPelanggan"></div>
    </div>
</div>

<!-- Menu titik tiga -->
<div id="menuAksi" style="width:150px">
    <div data-options="name:'edit',iconCls:'icon-edit'">Edit</div>
    <div data-options="name:'hapus',iconCls:'icon-remove'">Hapus</div>
</div>

<!-- Dialog tambah / edit -->
<div id="dlgPelanggan" style="padding:22px 24px">
    <form id="formPelanggan" method="post" autocomplete="off" novalidate>
        <input type="hidden" name="id" id="idPelanggan" value="">

        <div class="form-row">
            <label for="fNama">Nama pelanggan</label>
            <input id="fNama" name="nama" class="easyui-textbox"
                   data-options="required:true,prompt:'Contoh: Cantika',validType:'length[1,100]'"
                   style="width:100%;height:36px">
        </div>

        <div class="form-row">
            <label for="fTelepon">Nomor telepon</label>
            <input id="fTelepon" name="telepon" class="easyui-textbox"
                   data-options="required:true,prompt:'Contoh: 0812-3456-7890',validType:'telepon'"
                   style="width:100%;height:36px">
        </div>

        <div class="form-row">
            <label for="fAlamat">Alamat</label>
            <input id="fAlamat" name="alamat" class="easyui-textbox"
                   data-options="required:true,multiline:true,prompt:'Contoh: Madiun, Jawa Timur',validType:'length[1,255]'"
                   style="width:100%;height:80px">
        </div>
    </form>
</div>