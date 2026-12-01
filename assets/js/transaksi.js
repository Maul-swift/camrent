(function (window, $) {
    'use strict';

    const API = 'api/transaksi/';
    const state = {
        customers: [],
        cameras: [],
        cart: {},
        requestCode: '',
        saving: false
    };

    const $customer = $('#customerSelect');
    const $cameraList = $('#cameraList');
    const $selectedGrid = $('#selectedGrid');
    const $historyGrid = $('#historyGrid');
    const $save = $('#saveTransaction');

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function currency(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR', maximumFractionDigits: 0
        }).format(Number(value) || 0);
    }

    function localDateString(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    function formatDate(date) {
        if (!(date instanceof Date) || Number.isNaN(date.getTime())) return '';
        return localDateString(date);
    }

    function parseDate(value) {
        if (!value) return new Date();
        const parts = String(value).split('-');
        if (parts.length !== 3) return new Date();
        return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    }

    function getDateValue(selector) {
        return $(selector).datebox('getValue');
    }

    function durationDays() {
        const start = getDateValue('#rentalDate');
        const end = getDateValue('#returnDate');
        if (!start || !end) return 0;
        const startDate = parseDate(start);
        const endDate = parseDate(end);
        return Math.round((endDate.getTime() - startDate.getTime()) / 86400000);
    }

    function generateRequestCode() {
        const now = new Date();
        const date = String(now.getFullYear()).slice(-2) +
            String(now.getMonth() + 1).padStart(2, '0') +
            String(now.getDate()).padStart(2, '0');
        let random = '';
        if (window.crypto && window.crypto.getRandomValues) {
            const bytes = new Uint8Array(4);
            window.crypto.getRandomValues(bytes);
            random = Array.from(bytes).map(function (byte) {
                return byte.toString(16).padStart(2, '0');
            }).join('').toUpperCase();
        } else {
            random = Math.random().toString(16).slice(2, 10).toUpperCase();
        }
        return 'CR-' + date + '-' + random.slice(0, 8);
    }

    function notify(message, type) {
        if ($.messager && $.messager.alert) {
            $.messager.alert(type === 'error' ? 'Perhatian' : 'Informasi', escapeHtml(message), type || 'info');
        } else {
            window.alert(message);
        }
    }

    function setFeedback(message, type) {
        const $feedback = $('#formFeedback');
        $feedback.text(message || '').toggleClass('error', type === 'error');
    }

    function showCustomer(customer, emptyMessage) {
        if (!customer) {
            $('#customerInfo').addClass('empty-info').html(
                '<div class="info-placeholder">' + escapeHtml(emptyMessage || 'Pilih pelanggan untuk menampilkan informasi pelanggan.') + '</div>'
            );
            return;
        }
        $('#customerInfo').removeClass('empty-info').html(
            '<div><div class="customer-data-label">ID PELANGGAN</div><div class="customer-data-value">PL-' +
            escapeHtml(customer.id_pelanggan) + '</div></div>' +
            '<div><div class="customer-data-label">NAMA PELANGGAN</div><div class="customer-data-value">' +
            escapeHtml(customer.nama_pelanggan) + '</div></div>' +
            '<div><div class="customer-data-label">NOMOR TELEPON</div><div class="customer-data-value">' +
            escapeHtml(customer.no_telepon || '—') + '</div></div>' +
            '<div class="customer-data-address"><div class="customer-data-label">ALAMAT</div><div class="customer-data-value">' +
            escapeHtml(customer.alamat || '—') + '</div></div>'
        );
    }

    function customerSelected(record) {
        showCustomer(record);
        setFeedback('', '');
    }

    function selectedRows() {
        return Object.keys(state.cart).map(function (id) {
            const row = state.cart[id];
            const subtotal = row.harga_sewa_harian * row.jumlah * Math.max(durationDays(), 0);
            return {
                id_kamera: row.id_kamera,
                nama_kamera: row.nama_kamera,
                jumlah: row.jumlah,
                stok_tersedia: row.stok_tersedia,
                harga_sewa_harian: row.harga_sewa_harian,
                subtotal: subtotal
            };
        });
    }

    function rentalTotal() {
        return selectedRows().reduce(function (total, row) {
            return total + row.subtotal;
        }, 0);
    }

    function numberboxValue(selector) {
        const value = Number($(selector).numberbox('getValue'));
        return Number.isFinite(value) && value >= 0 ? value : 0;
    }

    function renderTotals() {
        const total = rentalTotal();
        const deposit = numberboxValue('#depositInput');
        const paid = numberboxValue('#paymentAmount');
        const paymentStatus = $('#paymentStatus').length ? $('#paymentStatus').combobox('getValue') : 'menunggu';
        const paidConfirmed = paymentStatus === 'berhasil' ? paid : 0;
        const remaining = Math.max(0, total - paidConfirmed);

        $('#rentalTotal,#paymentRentalTotal').text(currency(total));
        $('#totalBill').text(currency(total + deposit));
        $('#remainingAmount').text(currency(remaining));
        $('#durationValue').text(durationDays() > 0 ? durationDays() + ' hari' : 'Periksa tanggal');
        $('#selectedCount').text(selectedRows().length + ' jenis kamera');
        $('#calculationNote').text(durationDays() > 0
            ? 'Harga harian × jumlah unit × ' + durationDays() + ' hari.'
            : 'Tanggal kembali harus setelah tanggal mulai sewa.');

        $selectedGrid.datagrid('loadData', selectedRows());
        const valid = durationDays() > 0 && selectedRows().length > 0 && !state.saving;
        $save.prop('disabled', !valid);
    }

    function renderCameraIcon() {
        return '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">' +
            '<path d="M4.5 10.5h5l2-3h9l2 3h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-23a2 2 0 0 1-2-2v-12a2 2 0 0 1 2-2Z" fill="#26384f"/>' +
            '<circle cx="16" cy="18.5" r="6.3" fill="#91a5bf"/><circle cx="16" cy="18.5" r="3.8" fill="#354b68"/></svg>';
    }

    function loadCameras() {
        const start = getDateValue('#rentalDate');
        const end = getDateValue('#returnDate');
        if (!start || !end || durationDays() < 1) {
            state.cameras = [];
            renderCameras();
            renderTotals();
            return $.Deferred().resolve().promise();
        }

        $cameraList.html('<div class="loading-state"><span class="spinner"></span> Memeriksa ketersediaan kamera...</div>');
        return $.getJSON(API + 'cameras.php', {
            tanggal_sewa: start,
            tanggal_kembali: end,
            q: $('#cameraSearch').textbox('getValue')
        }).done(function (response) {
            if (!response.success) throw new Error(response.message || 'Data kamera tidak dapat dimuat.');
            state.cameras = response.data || [];

            Object.keys(state.cart).forEach(function (id) {
                const camera = state.cameras.find(function (item) {
                    return Number(item.id_kamera) === Number(id);
                });
                if (!camera) {
                    delete state.cart[id];
                } else {
                    state.cart[id].stok_tersedia = Number(camera.stok_tersedia);
                    state.cart[id].jumlah = Math.min(state.cart[id].jumlah, state.cart[id].stok_tersedia);
                    if (state.cart[id].jumlah < 1) delete state.cart[id];
                }
            });
            renderCameras();
            renderTotals();
        }).fail(function (xhr) {
            const message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message : 'Kamera tidak dapat dimuat dari database.';
            $cameraList.html('<div class="empty-state">' + escapeHtml(message) + '</div>');
        });
    }

    function renderCameras() {
        const rows = state.cameras;
        $('#cameraResultCount').text(rows.length + ' kamera tersedia');
        if (!rows.length) {
            $cameraList.html('<div class="empty-state">Tidak ada kamera tersedia untuk rentang tanggal tersebut.</div>');
            return;
        }

        const html = rows.map(function (camera) {
            const id = Number(camera.id_kamera);
            const selected = state.cart[id];
            const stock = Number(camera.stok_tersedia);
            const qty = selected ? selected.jumlah : 1;
            return '<article class="camera-item">' +
                '<div class="camera-picture">' + renderCameraIcon() + '</div>' +
                '<div class="camera-description">' +
                    '<strong>' + escapeHtml(camera.nama_kamera) + '</strong>' +
                    '<span>' + escapeHtml(camera.merek || 'Tanpa merek') + ' • ' + escapeHtml(camera.nama_kategori || 'Kamera') + ' · ID ' + id + '</span>' +
                    '<small>' + currency(camera.harga_sewa_harian) + ' / hari</small>' +
                    '<em class="camera-stock">Stok tersedia: ' + stock + ' unit</em>' +
                '</div>' +
                '<div class="camera-action">' +
                    '<input class="camera-qty easyui-numberbox" data-camera-qty="' + id + '" value="' + qty + '" style="width:100%;height:29px" data-options="min:1,max:' + stock + ',precision:0">' +
                    '<button type="button" class="add-camera-button" data-add-camera="' + id + '">+ Tambah</button>' +
                '</div>' +
            '</article>';
        }).join('');
        $cameraList.html(html);
        $cameraList.find('.camera-qty').each(function () {
            $(this).numberbox({
                min: 1,
                max: Number($(this).attr('data-camera-qty') ? (state.cameras.find(c => Number(c.id_kamera) === Number($(this).attr('data-camera-qty'))) || {}).stok_tersedia : 1) || 1,
                precision: 0,
                width: '100%',
                height: 29
            });
        });
    }

    function addCamera(id) {
        const camera = state.cameras.find(function (item) {
            return Number(item.id_kamera) === Number(id);
        });
        if (!camera) return;
        const $qty = $cameraList.find('[data-camera-qty="' + id + '"]');
        const quantity = Math.floor(Number($qty.numberbox('getValue')) || 0);
        const stock = Number(camera.stok_tersedia);
        if (quantity < 1 || quantity > stock) {
            notify('Jumlah unit harus lebih dari nol dan tidak boleh melebihi stok tersedia.', 'error');
            return;
        }
        if (!state.cart[id]) {
            state.cart[id] = {
                id_kamera: Number(camera.id_kamera),
                nama_kamera: camera.nama_kamera,
                harga_sewa_harian: Number(camera.harga_sewa_harian),
                stok_tersedia: stock,
                jumlah: quantity
            };
        } else {
            const next = state.cart[id].jumlah + quantity;
            if (next > stock) {
                notify('Jumlah kamera melebihi stok tersedia (' + stock + ' unit).', 'error');
                return;
            }
            state.cart[id].jumlah = next;
        }
        renderCameras();
        renderTotals();
        setFeedback('Kamera berhasil ditambahkan ke daftar penyewaan.', 'success');
    }

    function removeButton(value, row) {
        return '<button type="button" class="grid-remove" data-remove-camera="' + Number(row.id_kamera) + '" title="Hapus kamera">Hapus</button>';
    }

    function beginQuantityEdit(index, field) {
        if (field === 'jumlah') {
            const grid = $(this);
            grid.datagrid('beginEdit', index);
            const row = grid.datagrid('getRows')[index];
            const editor = grid.datagrid('getEditor', {index: index, field: 'jumlah'});
            if (editor && row) {
                $(editor.target).numberbox('options').max = Number(row.stok_tersedia);
            }
        }
    }

    function quantityEdited(index, row) {
        const id = Number(row.id_kamera);
        if (!state.cart[id]) return;
        let quantity = Math.floor(Number(row.jumlah) || 0);
        quantity = Math.max(1, Math.min(quantity, Number(row.stok_tersedia)));
        state.cart[id].jumlah = quantity;
        renderTotals();
    }

    function validateForm() {
        const customerId = $customer.combobox('getValue');
        const customer = $customer.combobox('getData').find(function (item) {
            return String(item.id_pelanggan) === String(customerId);
        });
        const start = getDateValue('#rentalDate');
        const end = getDateValue('#returnDate');
        const rows = selectedRows();
        const deposit = numberboxValue('#depositInput');
        const payment = numberboxValue('#paymentAmount');
        const status = $('#paymentStatus').combobox('getValue');
        const total = rentalTotal();

        if (!customerId || !customer) return 'Pilih pelanggan yang valid dari daftar.';
        if (!start || !end) return 'Tanggal mulai dan tanggal rencana pengembalian wajib diisi.';
        if (durationDays() < 1) return 'Tanggal rencana pengembalian harus setelah tanggal mulai sewa.';
        if (!rows.length) return 'Tambahkan minimal satu kamera ke daftar penyewaan.';
        if (rows.some(row => row.jumlah < 1 || row.jumlah > row.stok_tersedia)) return 'Jumlah unit kamera tidak valid atau melebihi stok.';
        if (deposit < 0 || payment < 0) return 'Nominal pembayaran tidak boleh negatif.';
        if (payment > total) return 'Jumlah pembayaran biaya sewa tidak boleh melebihi total biaya sewa. Uang jaminan dicatat terpisah.';
        if (!['tunai', 'transfer', 'qris', 'lainnya'].includes($('#paymentMethod').combobox('getValue'))) return 'Pilih metode pembayaran yang valid.';
        if (!['berhasil', 'menunggu', 'gagal'].includes(status)) return 'Pilih status pembayaran yang valid.';
        return null;
    }

    function buildConfirmation() {
        const customerId = $customer.combobox('getValue');
        const customer = $customer.combobox('getData').find(item => String(item.id_pelanggan) === String(customerId));
        const rows = selectedRows();
        const total = rentalTotal();
        const deposit = numberboxValue('#depositInput');
        const paid = numberboxValue('#paymentAmount');
        const status = $('#paymentStatus').combobox('getValue');
        const confirmedPaid = status === 'berhasil' ? paid : 0;
        const remaining = Math.max(0, total - confirmedPaid);
        const itemsHtml = rows.map(row =>
            '<div>' + escapeHtml(row.nama_kamera) + ' · ' + row.jumlah + ' unit × ' +
            durationDays() + ' hari · ' + currency(row.subtotal) + '</div>'
        ).join('');
        $('#confirmationSummary').html(
            '<div class="confirm-summary">' +
                '<div class="confirm-summary-row"><span>Pelanggan</span><strong>' + escapeHtml(customer.nama_pelanggan) + ' (ID ' + escapeHtml(customer.id_pelanggan) + ')</strong></div>' +
                '<div class="confirm-items"><b>Daftar kamera</b>' + itemsHtml + '</div>' +
                '<div class="confirm-summary-row"><span>Jadwal</span><strong>' + escapeHtml(getDateValue('#rentalDate')) + ' s.d. ' + escapeHtml(getDateValue('#returnDate')) + '</strong></div>' +
                '<div class="confirm-summary-row"><span>Durasi</span><strong>' + durationDays() + ' hari</strong></div>' +
                '<div class="confirm-summary-row"><span>Total biaya sewa</span><strong>' + currency(total) + '</strong></div>' +
                '<div class="confirm-summary-row"><span>Uang jaminan</span><strong>' + currency(deposit) + '</strong></div>' +
                '<div class="confirm-summary-row"><span>Pembayaran sewa</span><strong>' + currency(paid) + ' · ' + escapeHtml(status) + '</strong></div>' +
                '<div class="confirm-summary-row"><span>Sisa biaya sewa</span><strong>' + currency(remaining) + '</strong></div>' +
            '</div>'
        );
    }

    function submitTransaction() {
        const validation = validateForm();
        if (validation) {
            setFeedback(validation, 'error');
            notify(validation, 'error');
            return;
        }
        buildConfirmation();
        $('#confirmTransactionDialog').dialog('open');
    }

    function setSaving(saving) {
        state.saving = saving;
        $save.prop('disabled', saving);
        $save.find('.button-label').text(saving ? 'Menyimpan...' : 'Simpan Transaksi');
        renderTotals();
        if (saving) $save.prop('disabled', true);
    }

    function saveConfirmed() {
        if (state.saving) return;
        const validation = validateForm();
        if (validation) {
            $('#confirmTransactionDialog').dialog('close');
            notify(validation, 'error');
            return;
        }

        const payload = {
            kode_sewa: state.requestCode,
            id_pelanggan: Number($customer.combobox('getValue')),
            tanggal_sewa: getDateValue('#rentalDate'),
            tanggal_kembali: getDateValue('#returnDate'),
            uang_jaminan: numberboxValue('#depositInput'),
            jumlah_bayar: numberboxValue('#paymentAmount'),
            metode: $('#paymentMethod').combobox('getValue'),
            status_pembayaran: $('#paymentStatus').combobox('getValue'),
            items: selectedRows().map(row => ({
                id_kamera: row.id_kamera,
                jumlah: row.jumlah
            }))
        };

        setSaving(true);
        $('#confirmSave').prop('disabled', true).text('Menyimpan...');
        $.ajax({
            url: API + 'create.php',
            method: 'POST',
            contentType: 'application/json; charset=utf-8',
            dataType: 'json',
            data: JSON.stringify(payload)
        }).done(function (response) {
            if (!response || !response.success) {
                notify(response && response.message ? response.message : 'Transaksi gagal disimpan.', 'error');
                return;
            }
            $('#confirmTransactionDialog').dialog('close');
            notify((response.message || 'Transaksi berhasil disimpan.') + ' Kode: ' + response.data.kode_sewa, 'info');
            resetForm();
            $historyGrid.datagrid('reload');
            loadCameras();
            setFeedback('Transaksi ' + response.data.kode_sewa + ' berhasil disimpan.', 'success');
        }).fail(function (xhr) {
            const message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message : 'Transaksi gagal. Periksa koneksi database dan coba kembali.';
            notify(message, 'error');
        }).always(function () {
            setSaving(false);
            $('#confirmSave').prop('disabled', false).text('Ya, Simpan Transaksi');
        });
    }

    function resetForm() {
        state.cart = {};
        state.requestCode = generateRequestCode();
        $customer.combobox('clear');
        showCustomer(null);
        $('#cameraSearch').textbox('clear');
        $('#depositInput').numberbox('setValue', 0);
        $('#paymentAmount').numberbox('setValue', 0);
        $('#paymentMethod').combobox('setValue', 'tunai');
        $('#paymentStatus').combobox('setValue', 'menunggu');

        const today = new Date();
        const returnDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 3);
        $('#rentalDate').datebox('setValue', localDateString(today));
        $('#returnDate').datebox('setValue', localDateString(returnDate));
        setFeedback('', '');
        renderTotals();
        loadCameras();
    }

    function statusBadge(value) {
        const status = String(value || '').toLowerCase();
        return '<span class="status-label ' + escapeHtml(status) + '">' + escapeHtml(value || '—') + '</span>';
    }

    function initialize() {
        // Set tanggal awal sebelum permintaan daftar kamera.
        const today = new Date();
        const returnDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 3);
        $('#rentalDate').datebox('setValue', localDateString(today));
        $('#returnDate').datebox('setValue', localDateString(returnDate));
        state.requestCode = generateRequestCode();

        // Pelanggan: combobox remote. API mengembalikan array pelanggan sesuai pencarian.
        $customer.combobox({
            url: API + 'customers.php',
            method: 'get',
            mode: 'remote',
            delay: 250,
            valueField: 'id_pelanggan',
            textField: 'nama_pelanggan',
            loadFilter: function (response) {
                const rows = response && response.success ? response.data : [];
                state.customers = rows;
                return rows;
            },
            onSelect: customerSelected,
            onLoadSuccess: function (rows) {
                if (!rows || rows.length === 0) {
                    const typed = $customer.combobox('getText');
                    if (typed) showCustomer(null, 'Pelanggan tidak ditemukan. Periksa nama, ID, atau nomor telepon.');
                }
            },
            onChange: function (newValue) {
                if (!newValue) showCustomer(null);
            }
        });

        // EasyUI datagrid daftar kamera terpilih.
        $selectedGrid.datagrid({
            data: [],
            onClickCell: beginQuantityEdit,
            onAfterEdit: quantityEdited
        });
        $historyGrid.datagrid({
            loadFilter: function (response) {
                if (!response || !response.success) return {total: 0, rows: []};
                const rows = response.data || [];
                return {total: rows.length, rows: rows};
            }
        });

        // Datebox callbacks and date range checks.
        $('#rentalDate, #returnDate').datebox({
            formatter: formatDate,
            parser: parseDate,
            onSelect: function () {
                if (durationDays() < 1) {
                    notify('Tanggal rencana pengembalian harus setelah tanggal mulai sewa.', 'error');
                    return;
                }
                renderTotals();
                loadCameras();
            }
        });

        $('#cameraSearch').textbox({
            onChange: function () {
                loadCameras();
            }
        });
        $('#depositInput, #paymentAmount').numberbox({
            min: 0,
            precision: 0,
            groupSeparator: '.',
            decimalSeparator: ',',
            onChange: renderTotals
        });
        $('#paymentMethod, #paymentStatus').combobox({
            editable: false,
            onChange: renderTotals
        });

        $('#cameraList').on('click', '[data-add-camera]', function () {
            addCamera(Number($(this).attr('data-add-camera')));
        });
        $selectedGrid.datagrid('getPanel').on('click', '[data-remove-camera]', function () {
            const id = Number($(this).attr('data-remove-camera'));
            delete state.cart[id];
            renderTotals();
            renderCameras();
        });
        $('#resetTransaction,#resetTransactionBottom').on('click', function () {
            $.messager.confirm('Reset Form', 'Hapus pilihan pelanggan dan kamera dari form ini?', function (yes) {
                if (yes) resetForm();
            });
        });
        $('#saveTransaction').on('click', submitTransaction);
        $('#cancelConfirmation').on('click', function () {
            $('#confirmTransactionDialog').dialog('close');
        });
        $('#confirmSave').on('click', saveConfirmed);
        $('#refreshHistory').on('click', function () {
            $historyGrid.datagrid('reload');
        });

        renderTotals();
        loadCameras();
        $historyGrid.datagrid('reload');
    }

    // Function references used by EasyUI data-options in the page markup.
    window.CamrentTransaction = {
        formatDate: formatDate,
        parseDate: parseDate,
        formatCurrency: currency,
        customerSelected: customerSelected,
        beginQuantityEdit: beginQuantityEdit,
        quantityEdited: quantityEdited,
        removeButton: removeButton,
        statusBadge: statusBadge
    };

    $(initialize);
})(window, jQuery);
