
$(document).ready(function () {

    const $root = $('#kameraPage');

    // Hentikan jika halaman Data Kamera tidak sedang dibuka.
    if (!$root.length) return;

    const API = 'api/kamera/';

    const $tableBody = $('#kameraTableBody');
    const $searchInput = $('#kameraSearch');
    const $categorySelect = $('#kategoriKamera');

    const $modal = $('#kameraModal');
    const $form = $('#kameraForm');

    const $modalTitle = $('#kameraModalTitle');
    const $modalError = $('#kameraModalError');
    const $alertBox = $('#kameraAlert');

    const $btnTambah = $('#btnTambahKamera');
    const $btnSimpan = $('#kameraBtnSimpan');

    let cameraCache = [];
    let categories = [];
    let selectedCategoryId = '';
    let searchTimer;

    // ==================================
    // REQUEST API MENGGUNAKAN AJAX
    // ==================================

    function requestAPI(url, options = {}) {

        return $.ajax({
            url: url,
            method: options.method || 'GET',
            data: options.data || null,
            processData: options.processData ?? true,
            contentType: options.contentType ?? 'application/x-www-form-urlencoded; charset=UTF-8',
            dataType: 'json'
        }).then(function (result) {

            if (!result.success) {
                return $.Deferred().reject({
                    responseJSON: result
                }).promise();
            }

            return result;

        }).catch(function (xhr) {

            const message =
                xhr.responseJSON?.message ||
                'Terjadi kesalahan saat menghubungi server.';

            return $.Deferred().reject(
                new Error(message)
            ).promise();

        });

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

        $alertBox
            .text(message)
            .toggleClass('error', isError)
            .prop('hidden', false);

    }

    function hideAlert() {

        $alertBox.prop('hidden', true);

    }

    // ==================================
    // MEMUAT KATEGORI
    // ==================================

    async function loadCategories() {

        const result = await requestAPI(
            API + 'categories.php'
        );

        categories = result.data || [];

        $categorySelect.empty();

        $categorySelect.append(
            $('<option>', {
                value: '',
                text: 'Pilih Kategori'
            })
        );

        $.each(categories, function (index, category) {

            $categorySelect.append(
                $('<option>', {
                    value: category.id_kategori,
                    text: category.nama_kategori
                })
            );

        });

    }

    // ==================================
    // MEMUAT DATA KAMERA
    // ==================================

    async function loadCameras() {

        $tableBody.html(`
            <tr>
                <td colspan="5" class="kamera-kosong">
                    Memuat data kamera...
                </td>
            </tr>
        `);

        try {

            const keyword = $searchInput.val().trim();

            const params = {
                keyword: keyword,
                id_kategori: selectedCategoryId
            };

            const result = await requestAPI(
                API + 'read.php',
                {
                    data: params
                }
            );

            cameraCache = result.data || [];

            renderCameras();

        } catch (error) {

            $tableBody.html(`
                <tr>
                    <td colspan="5" class="kamera-kosong">
                        ${escapeHTML(error.message)}
                    </td>
                </tr>
            `);

        }

    }

    // ==================================
    // MENAMPILKAN DATA KAMERA
    // ==================================

    function renderCameras() {

        if (cameraCache.length === 0) {

            $tableBody.html(`
                <tr>
                    <td colspan="5" class="kamera-kosong">
                        Data kamera tidak ditemukan.
                    </td>
                </tr>
            `);

            return;
        }

        const rows = cameraCache.map(function (kamera) {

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

                                <button
                                    type="button"
                                    data-action="edit"
                                    data-id="${id}"
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    class="kamera-delete-action"
                                    data-action="delete"
                                    data-id="${id}"
                                >
                                    Hapus
                                </button>

                            </div>

                        </div>

                    </td>

                </tr>
            `;

        }).join('');

        $tableBody.html(rows);

    }

    // ==================================
    // FILTER KATEGORI
    // ==================================

    $root.on('click', '[data-filter]', function () {

        const $button = $(this);

        const filter = $button.data('filter');

        let categoryId = '';

        if (filter !== 'all') {

            const category = categories.find(function (item) {

                return item.nama_kategori.toLowerCase() ===
                    String(filter).toLowerCase();

            });

            if (!category) {

                showAlert(
                    'Kategori ' + filter + ' belum tersedia.',
                    true
                );

                return;
            }

            categoryId = category.id_kategori;

        }

        selectedCategoryId = categoryId;

        $root.find('[data-filter]').removeClass('active');

        $button.addClass('active');

        hideAlert();

        loadCameras();

    });

    // ==================================
    // PENCARIAN KAMERA
    // ==================================

    $searchInput.on('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {

            loadCameras();

        }, 300);

    });

    // ==================================
    // MEMBUKA MODAL TAMBAH / EDIT
    // ==================================

    function openModal(kamera = null) {

        $form[0].reset();

        $modalError
            .text('')
            .prop('hidden', true);

        $('#kameraId').val(
            kamera ? kamera.id_kamera : ''
        );

        if (kamera) {

            $modalTitle.text('Edit Kamera');

            $btnSimpan.text('Simpan Perubahan');

            $('#namaKamera').val(kamera.nama_kamera);

            $('#merekKamera').val(kamera.merek);

            $categorySelect.val(kamera.id_kategori);

            $('#hargaKamera').val(kamera.harga_sewa_harian);

            $('#stokKamera').val(kamera.stok_total);

            $('#kondisiKamera').val(kamera.kondisi);

        } else {

            $modalTitle.text('Tambah Kamera');

            $btnSimpan.text('Simpan Kamera');

        }

        $modal.prop('hidden', false);

    }

    // Tombol tambah kamera
    $btnTambah.on('click', function () {

        openModal();

    });

    // Tombol tutup dan batal
    $(document).on('click', '[data-modal-close]', function () {

        $modal.prop('hidden', true);

    });

    // Klik area luar modal
    $modal.on('click', function (event) {

        if (event.target === this) {

            $modal.prop('hidden', true);

        }

    });

    // ==================================
    // SIMPAN DAN UPDATE KAMERA
    // ==================================

    $form.on('submit', async function (event) {

        event.preventDefault();

        const id = $('#kameraId').val();

        const endpoint = id ? 'update.php' : 'create.php';

        const formData = new FormData($form[0]);

        $btnSimpan
            .prop('disabled', true)
            .text('Menyimpan...');

        $modalError
            .text('')
            .prop('hidden', true);

        try {

            const result = await requestAPI(
                API + endpoint,
                {
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                }
            );

            $modal.prop('hidden', true);

            showAlert(result.message);

            await loadCameras();

        } catch (error) {

            $modalError
                .text(error.message)
                .prop('hidden', false);

        } finally {

            $btnSimpan
                .prop('disabled', false)
                .text(
                    id ? 'Simpan Perubahan' : 'Simpan Kamera'
                );

        }

    });

    // ==================================
    // AKSI EDIT DAN HAPUS
    // ==================================

    $tableBody.on('click', '[data-menu-toggle]', function (event) {

        event.stopPropagation();

        const $menu = $(this).closest('.kamera-action-menu');

        $('.kamera-action-menu.open')
            .not($menu)
            .removeClass('open');

        $menu.toggleClass('open');

    });

    $tableBody.on('click', '[data-action]', async function (event) {

        event.stopPropagation();

        const $button = $(this);

        const id = Number($button.data('id'));

        const action = $button.data('action');

        const kamera = cameraCache.find(function (item) {

            return Number(item.id_kamera) === id;

        });

        if (!kamera) return;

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
                        data: formData,
                        processData: false,
                        contentType: false
                    }
                );

                showAlert(result.message);

                await loadCameras();

            } catch (error) {

                showAlert(error.message, true);

            }

        }

    });

    // ==================================
    // MENUTUP DROPDOWN JIKA KLIK DI LUAR
    // ==================================

    $(document).on('click', function (event) {

        if (!$(event.target).closest('.kamera-action-menu').length) {

            $('.kamera-action-menu.open').removeClass('open');

        }

    });

    // ==================================
    // MENUTUP MODAL DENGAN ESCAPE
    // ==================================

    $(document).on('keydown', function (event) {

        if (event.key === 'Escape') {

            $modal.prop('hidden', true);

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

            $tableBody.html(`
                <tr>
                    <td colspan="5" class="kamera-kosong">
                        ${escapeHTML(error.message)}
                    </td>
                </tr>
            `);

        }

    }

    init();

});
