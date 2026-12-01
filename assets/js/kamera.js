document.addEventListener('DOMContentLoaded', function () {

    const root = document.getElementById('kameraPage');

    if (!root) return;

    const API = 'api/kamera/';

    const tableBody = document.getElementById('kameraTableBody');
    const searchInput = document.getElementById('kameraSearch');
    const categorySelect = document.getElementById('kategoriKamera');

    const modal = document.getElementById('kameraModal');
    const form = document.getElementById('kameraForm');

    const modalTitle = document.getElementById('kameraModalTitle');
    const modalError = document.getElementById('kameraModalError');
    const alertBox = document.getElementById('kameraAlert');

    const btnTambah = document.getElementById('btnTambahKamera');
    const btnSimpan = document.getElementById('kameraBtnSimpan');

    let cameraCache = [];
    let categories = [];
    let selectedCategoryId = '';
    let searchTimer;

    // ==================================
    // REQUEST API
    // ==================================

    async function requestAPI(url, options = {}) {

        const response = await fetch(url, options);

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error('Respons server tidak valid.');
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Terjadi kesalahan.');
        }

        return result;
    }

    // ==================================
    // ESCAPE HTML
    // ==================================

    function escapeHTML(value) {

        return String(value ?? '').replace(/[&<>"']/g, function (char) {

            const entities = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };

            return entities[char];

        });

    }

    // ==================================
    // FORMAT RUPIAH
    // ==================================

    function formatRupiah(value) {

        return 'Rp' + Number(value).toLocaleString('id-ID', {
            maximumFractionDigits: 0
        });

    }

    // ==================================
    // NOTIFIKASI
    // ==================================

    function showAlert(message, isError = false) {

        alertBox.textContent = message;

        alertBox.classList.toggle('error', isError);

        alertBox.hidden = false;

    }

    function hideAlert() {

        alertBox.hidden = true;

    }

    // ==================================
    // MENGAMBIL KATEGORI
    // ==================================

    async function loadCategories() {

        const result = await requestAPI(
            API + 'categories.php'
        );

        categories = result.data || [];

        categorySelect.innerHTML =
            '<option value="">Pilih Kategori</option>';

        categories.forEach(function (category) {

            const option = document.createElement('option');

            option.value = category.id_kategori;

            option.textContent = category.nama_kategori;

            categorySelect.appendChild(option);

        });

    }

    // ==================================
    // MENGAMBIL DATA KAMERA
    // ==================================

    async function loadCameras() {

        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="kamera-kosong">
                    Memuat data kamera...
                </td>
            </tr>
        `;

        try {

            const params = new URLSearchParams();

            const keyword = searchInput.value.trim();

            if (keyword !== '') {
                params.set('keyword', keyword);
            }

            if (selectedCategoryId !== '') {
                params.set('id_kategori', selectedCategoryId);
            }

            const result = await requestAPI(
                API + 'read.php?' + params.toString()
            );

            cameraCache = result.data || [];

            renderCameras();

        } catch (error) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="kamera-kosong">
                        ${escapeHTML(error.message)}
                    </td>
                </tr>
            `;

        }

    }

    // ==================================
    // MENAMPILKAN DATA KAMERA
    // ==================================

    function renderCameras() {

        if (cameraCache.length === 0) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="kamera-kosong">
                        Data kamera tidak ditemukan.
                    </td>
                </tr>
            `;

            return;
        }

        tableBody.innerHTML = cameraCache.map(function (kamera) {

            const id = Number(kamera.id_kamera);
            const stok = Number(kamera.stok_total);

            const kondisi = escapeHTML(kamera.kondisi);

            return `
                <tr>

                    <td>
                        <div class="kamera-identitas">

                            <div class="kamera-thumbnail">

                                <svg viewBox="0 0 48 48"
                                     xmlns="http://www.w3.org/2000/svg">

                                    <path
                                        d="M5 15h9l3-4h14l3 4h9a2 2 0 0 1 2 2v19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V17a2 2 0 0 1 2-2z"
                                        fill="#263A5B"/>

                                    <circle cx="24" cy="25"
                                            r="9" fill="#F3F6FB"/>

                                    <circle cx="24" cy="25"
                                            r="6" fill="#263A5B"/>

                                </svg>

                            </div>

                            <strong>
                                ${escapeHTML(kamera.nama_kamera)}
                            </strong>

                        </div>
                    </td>

                    <td>
                        ${escapeHTML(kamera.merek)}
                        <span class="kamera-dot">•</span>
                        ${escapeHTML(kamera.nama_kategori)}
                    </td>

                    <td>
                        <div class="kamera-harga">

                            <strong>
                                ${formatRupiah(kamera.harga_sewa_harian)}
                            </strong>

                            <small>per hari</small>

                        </div>
                    </td>

                    <td>

                        <span class="kamera-stok ${stok > 0 ? 'tersedia' : 'habis'}">

                            Stok ${stok}

                            ${stok > 0 ? ' • ' + kondisi : ''}

                        </span>

                    </td>

                    <td>

                        <div class="kamera-action-menu">

                            <button
                                type="button"
                                class="kamera-action-toggle"
                                data-menu-toggle
                                aria-label="Aksi kamera"
                            >
                                ...
                            </button>

                            <div class="kamera-action-dropdown">

                                <button type="button"
                                        data-action="edit"
                                        data-id="${id}">
                                    Edit
                                </button>

                                <button type="button"
                                        class="kamera-delete-action"
                                        data-action="delete"
                                        data-id="${id}">
                                    Hapus
                                </button>

                            </div>

                        </div>

                    </td>

                </tr>
            `;

        }).join('');

    }

    // ==================================
    // FILTER KATEGORI
    // ==================================

    document.querySelectorAll(
        '#kameraPage [data-filter]'
    ).forEach(function (button) {

        button.addEventListener('click', function () {

            document.querySelectorAll(
                '#kameraPage [data-filter]'
            ).forEach(function (item) {

                item.classList.remove('active');

            });

            button.classList.add('active');

            const filter = button.dataset.filter;

            if (filter === 'all') {

                selectedCategoryId = '';

            } else {

                const category = categories.find(function (item) {

                    return item.nama_kategori.toLowerCase() ===
                        filter.toLowerCase();

                });

                if (!category) {

                    showAlert(
                        'Kategori ' + filter + ' belum tersedia.',
                        true
                    );

                    return;
                }

                selectedCategoryId = category.id_kategori;

            }

            hideAlert();

            loadCameras();

        });

    });

    // ==================================
    // PENCARIAN KAMERA
    // ==================================

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {

            loadCameras();

        }, 300);

    });

    // ==================================
    // MEMBUKA MODAL
    // ==================================

    function openModal(kamera = null) {

        form.reset();

        modalError.hidden = true;

        document.getElementById('kameraId').value =
            kamera ? kamera.id_kamera : '';

        if (kamera) {

            modalTitle.textContent = 'Edit Kamera';

            btnSimpan.textContent = 'Simpan Perubahan';

            document.getElementById('namaKamera').value =
                kamera.nama_kamera;

            document.getElementById('merekKamera').value =
                kamera.merek;

            categorySelect.value = kamera.id_kategori;

            document.getElementById('hargaKamera').value =
                kamera.harga_sewa_harian;

            document.getElementById('stokKamera').value =
                kamera.stok_total;

            document.getElementById('kondisiKamera').value =
                kamera.kondisi;

        } else {

            modalTitle.textContent = 'Tambah Kamera';

            btnSimpan.textContent = 'Simpan Kamera';

        }

        modal.hidden = false;

    }

    // Tombol tambah
    btnTambah.addEventListener('click', function () {

        openModal();

    });

    // Tombol tutup dan batal
    document.querySelectorAll('[data-modal-close]').forEach(
        function (button) {

            button.addEventListener('click', function () {

                modal.hidden = true;

            });

        }
    );

    // Klik area luar modal
    modal.addEventListener('click', function (event) {

        if (event.target === modal) {

            modal.hidden = true;

        }

    });

    // ==================================
    // SIMPAN DAN UPDATE KAMERA
    // ==================================

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        const id = document.getElementById('kameraId').value;

        const endpoint = id ? 'update.php' : 'create.php';

        const formData = new FormData(form);

        btnSimpan.disabled = true;

        btnSimpan.textContent = 'Menyimpan...';

        modalError.hidden = true;

        try {

            const result = await requestAPI(
                API + endpoint,
                {
                    method: 'POST',
                    body: formData
                }
            );

            modal.hidden = true;

            showAlert(result.message);

            await loadCameras();

        } catch (error) {

            modalError.textContent = error.message;

            modalError.hidden = false;

        } finally {

            btnSimpan.disabled = false;

            btnSimpan.textContent = id
                ? 'Simpan Perubahan'
                : 'Simpan Kamera';

        }

    });

    // ==================================
    // AKSI EDIT DAN HAPUS
    // ==================================

    tableBody.addEventListener('click', async function (event) {

        const toggle = event.target.closest('[data-menu-toggle]');

        if (toggle) {

            const menu = toggle.closest('.kamera-action-menu');

            document.querySelectorAll(
                '.kamera-action-menu.open'
            ).forEach(function (item) {

                if (item !== menu) {
                    item.classList.remove('open');
                }

            });

            menu.classList.toggle('open');

            return;

        }

        const actionButton = event.target.closest('[data-action]');

        if (!actionButton) return;

        const id = Number(actionButton.dataset.id);

        const kamera = cameraCache.find(function (item) {

            return Number(item.id_kamera) === id;

        });

        if (!kamera) return;

        const action = actionButton.dataset.action;

        if (action === 'edit') {

            openModal(kamera);

            return;

        }

        if (action === 'delete') {

            const yakin = confirm(
                'Apakah kamu yakin ingin menghapus kamera ' +
                kamera.nama_kamera + '?'
            );

            if (!yakin) return;

            const formData = new FormData();

            formData.append('id_kamera', id);

            try {

                const result = await requestAPI(
                    API + 'delete.php',
                    {
                        method: 'POST',
                        body: formData
                    }
                );

                showAlert(result.message);

                await loadCameras();

            } catch (error) {

                showAlert(error.message, true);

            }

        }

    });

    // Menutup dropdown jika klik di luar
    document.addEventListener('click', function (event) {

        if (!event.target.closest('.kamera-action-menu')) {

            document.querySelectorAll(
                '.kamera-action-menu.open'
            ).forEach(function (menu) {

                menu.classList.remove('open');

            });

        }

    });

    // Tutup modal menggunakan Escape
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {

            modal.hidden = true;

        }

    });

    // ==================================
    // INISIALISASI
    // ==================================

    async function init() {

        try {

            await loadCategories();

            await loadCameras();

        } catch (error) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="kamera-kosong">
                        ${escapeHTML(error.message)}
                    </td>
                </tr>
            `;

        }

    }

    init();

});
