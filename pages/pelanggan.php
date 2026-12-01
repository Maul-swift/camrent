
<div class="content-header pelanggan-header">
    <div>
        <h1>Data Pelanggan</h1>
        <p>Kelola informasi pelanggan rental kamera.</p>
    </div>

    <button class="btn-primary" id="btnTambahPelanggan">
        <span>+</span> Tambah Pelanggan
    </button>
</div>

<div class="pelanggan-search">
    <span>⌕</span>
    <input
        type="text"
        id="searchPelanggan"
        placeholder="Cari nama atau nomor telepon..."
    >
</div>

<div class="pelanggan-card">
    <div class="pelanggan-card-header">
        <h2>Daftar pelanggan</h2>
        <span id="jumlahPelanggan">4 pelanggan</span>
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
                <tr>
                    <td>
                        <div class="customer-name">
                            <span class="customer-avatar">CA</span>
                            <strong>Cantika</strong>
                        </div>
                    </td>
                    <td>0812-3456-7890</td>
                    <td>Mojokerto, Jawa Timur</td>
                    <td><button class="btn-action">•••</button></td>
                </tr>

                <tr>
                    <td>
                        <div class="customer-name">
                            <span class="customer-avatar">MA</span>
                            <strong>Maulana</strong>
                        </div>
                    </td>
                    <td>0857-1234-5678</td>
                    <td>Yogyakarta, Jawa Timur</td>
                    <td><button class="btn-action">•••</button></td>
                </tr>

                <tr>
                    <td>
                        <div class="customer-name">
                            <span class="customer-avatar">ME</span>
                            <strong>Meylia</strong>
                        </div>
                    </td>
                    <td>0821-9876-5432</td>
                    <td>Madiun, Jawa Timur</td>
                    <td><button class="btn-action">•••</button></td>
                </tr>

                <tr>
                    <td>
                        <div class="customer-name">
                            <span class="customer-avatar">SY</span>
                            <strong>Syafira</strong>
                        </div>
                    </td>
                    <td>0813-5555-1212</td>
                    <td>Bekasi, Jawa Timur</td>
                    <td><button class="btn-action">•••</button></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
