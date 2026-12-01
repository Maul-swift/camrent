<div class="kamera-page" id="kameraPage">

    <!-- HEADER HALAMAN -->
    <div class="kamera-page-header">

        <div>
            <h1>Data Kamera</h1>
            <p>Kelola inventaris dan ketersediaan kamera.</p>
        </div>

        <button type="button"
                class="kamera-btn-tambah"
                id="btnTambahKamera">
            <span>+</span> Tambah Kamera
        </button>

    </div>

    <!-- NOTIFIKASI -->
    <div class="kamera-alert" id="kameraAlert" hidden></div>

    <!-- SEARCH DAN FILTER -->
    <div class="kamera-toolbar">

        <div class="kamera-search">
            <span class="kamera-search-icon">⌕</span>

            <input
                type="text"
                id="kameraSearch"
                placeholder="Cari nama atau merek kamera..."
                autocomplete="off"
            >
        </div>

        <div class="kamera-filter">

            <button type="button"
                    class="active"
                    data-filter="all">
                Semua
            </button>

            <button type="button"
                    data-filter="Mirrorless">
                Mirrorless
            </button>

            <button type="button"
                    data-filter="DSLR">
                DSLR
            </button>

        </div>

    </div>

    <!-- TABEL DATA -->
    <div class="kamera-table-card">

        <table class="kamera-table">

            <thead>
                <tr>
                    <th>KAMERA</th>
                    <th>MEREK / KATEGORI</th>
                    <th>HARGA SEWA</th>
                    <th>KETERSEDIAAN</th>
                    <th>AKSI</th>
                </tr>
            </thead>

            <tbody id="kameraTableBody">

                <tr>
                    <td colspan="5" class="kamera-kosong">
                        Memuat data kamera...
                    </td>
                </tr>

            </tbody>

        </table>

    </div>

</div>


<!-- MODAL TAMBAH DAN EDIT KAMERA -->

<div class="kamera-modal-overlay"
     id="kameraModal"
     hidden>

    <div class="kamera-modal">

        <div class="kamera-modal-header">

            <h2 id="kameraModalTitle">Tambah Kamera</h2>

            <button type="button"
                    class="kamera-modal-close"
                    data-modal-close>
                &times;
            </button>

        </div>

        <div class="kamera-modal-error"
             id="kameraModalError"
             hidden>
        </div>

        <form id="kameraForm">

            <input type="hidden"
                   name="id_kamera"
                   id="kameraId">

            <div class="kamera-form-group">
                <label for="namaKamera">Nama Kamera</label>

                <input
                    type="text"
                    name="nama_kamera"
                    id="namaKamera"
                    maxlength="100"
                    placeholder="Contoh: Canon EOS R50"
                    required
                >
            </div>

            <div class="kamera-form-group">
                <label for="merekKamera">Merek</label>

                <input
                    type="text"
                    name="merek"
                    id="merekKamera"
                    maxlength="50"
                    placeholder="Contoh: Canon"
                    required
                >
            </div>

            <div class="kamera-form-group">
                <label for="kategoriKamera">Kategori</label>

                <select
                    name="id_kategori"
                    id="kategoriKamera"
                    required
                >
                    <option value="">Memuat kategori...</option>
                </select>
            </div>

            <div class="kamera-form-group">
                <label for="hargaKamera">Harga Sewa per Hari</label>

                <input
                    type="number"
                    name="harga_sewa_harian"
                    id="hargaKamera"
                    min="1"
                    placeholder="150000"
                    required
                >
            </div>

            <div class="kamera-form-group">
                <label for="stokKamera">Jumlah Stok</label>

                <input
                    type="number"
                    name="stok_total"
                    id="stokKamera"
                    min="0"
                    placeholder="5"
                    required
                >
            </div>

            <div class="kamera-form-group">
                <label for="kondisiKamera">Kondisi</label>

                <select name="kondisi"
                        id="kondisiKamera"
                        required>
                    <option value="Baik">Baik</option>
                    <option value="Rusak">Rusak</option>
                </select>
            </div>

            <div class="kamera-modal-actions">

                <button type="button"
                        class="kamera-btn-batal"
                        data-modal-close>
                    Batal
                </button>

                <button type="submit"
                        class="kamera-btn-simpan"
                        id="kameraBtnSimpan">
                    Simpan Kamera
                </button>

            </div>

        </form>

    </div>

</div>
