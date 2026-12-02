
/**
 * Halaman Pengembalian - CAMRENT
 * Menggunakan jQuery dan jQuery EasyUI.
 * API:
 * - api/pengembalian/read.php
 * - api/pengembalian/create.php
 */

(function ($) {
    'use strict';

    const API_READ = 'api/pengembalian/read.php';
    const API_CREATE = 'api/pengembalian/create.php';

    const BULAN = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    const KONDISI = [
        { value: 'baik', text: 'Baik / tidak ada kerusakan' },
        { value: 'rusak_ringan', text: 'Rusak ringan' },
        { value: 'rusak_berat', text: 'Rusak berat' },
        { value: 'tidak_dapat_digunakan', text: 'Tidak dapat digunakan' }
    ];

    const state = {
        list: [],
        selected: null,
        searchXhr: null,
        searchTimer: null,
        submitting: false
    };

    let $list;
    let $loading;
    let $empty;
    let $submit;
    let $lateInfo;

    /* =====================================================
       HELPER
    ===================================================== */

    function esc(value) {
        return $('<div>').text(
            value == null ? '' : String(value)
        ).html();
    }

    function pad(number) {
        return number < 10 ? '0' + number : String(number);
    }

    function today() {
        const date = new Date();

        return new Date(
            date.getFullYear(),
            date.getMonth(),
            date.getDate()
        );
    }

    function parseISO(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');

        if (!match) return null;

        const date = new Date(
            Number(match[1]),
            Number(match[2]) - 1,
            Number(match[3])
        );

        if (
            date.getFullYear() !== Number(match[1]) ||
            date.getMonth() !== Number(match[2]) - 1 ||
            date.getDate() !== Number(match[3])
        ) {
            return null;
        }

        return date;
    }

    function toISO(date) {
        return date.getFullYear() + '-' +
            pad(date.getMonth() + 1) + '-' +
            pad(date.getDate());
    }

    function formatDMY(date) {
        return pad(date.getDate()) + '/' +
            pad(date.getMonth() + 1) + '/' +
            date.getFullYear();
    }

    function parseDMY(value) {
        const match = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(
            $.trim(value || '')
        );

        if (!match) return null;

        const date = new Date(
            Number(match[3]),
            Number(match[2]) - 1,
            Number(match[1])
        );

        if (
            date.getFullYear() !== Number(match[3]) ||
            date.getMonth() !== Number(match[2]) - 1 ||
            date.getDate() !== Number(match[1])
        ) {
            return null;
        }

        return date;
    }

    function formatDisplay(value) {
        const date = parseISO(value);

        if (!date) return '-';

        return date.getDate() + ' ' +
            BULAN[date.getMonth()] + ' ' +
            date.getFullYear();
    }

    function dayDiff(from, to) {
        return Math.round(
            (to.getTime() - from.getTime()) / 86400000
        );
    }

    function rupiah(value) {
        return 'Rp' + (Number(value) || 0).toLocaleString('id-ID');
    }

    function conditionText(value) {
        const item = KONDISI.find(function (condition) {
            return condition.value === value;
        });

        return item ? item.text : value;
    }

    function returnDateISO() {
        const date = parseDMY(
            $('#pg-tanggal').datebox('getValue')
        );

        return date ? toISO(date) : '';
    }

    /* =====================================================
       NOTIFIKASI
    ===================================================== */

    function toast(type, title, message) {
        const icon = type === 'success' ? '✓' : '!';

        $.messager.show({
            title: '',
            msg:
                '<div class="pg-toast pg-toast-' + type + '">' +
                    '<span class="pg-toast-icon">' + icon + '</span>' +
                    '<div><strong>' + esc(title) + '</strong>' +
                    '<div>' + esc(message) + '</div></div>' +
                '</div>',
            timeout: type === 'success' ? 3500 : 5000,
            showType: 'slide',
            showSpeed: 300,
            width: 340,
            height: 'auto',
            cls: 'pg-toast-window'
        });
    }

    /* =====================================================
       VALIDASI FIELD
    ===================================================== */

    function setError(field, message) {
        const $field = $('.pg-field[data-field="' + field + '"]');

        $field.find('.pg-error').text(message || '');
        $field.toggleClass('has-error', !!message);
    }

    function clearErrors() {
        $('.pg-field')
            .removeClass('has-error')
            .find('.pg-error')
            .text('');
    }

    /* =====================================================
       RENDER DAFTAR PENYEWAAN
    ===================================================== */

    function renderList() {
        let html = '';

        $.each(state.list, function (index, trx) {
            const items = $.map(trx.items || [], function (item) {
                return '<div>' +
                    esc(item.nama_kamera) +
                    ' • ' + Number(item.jumlah) + ' unit' +
                '</div>';
            }).join('');

            const late = Number(trx.hari_terlambat) > 0
                ? '<span class="pg-late">Terlambat ' +
                    Number(trx.hari_terlambat) + ' hari</span>'
                : '<span>Tepat waktu</span>';

            const selected = state.selected &&
                Number(state.selected.id_sewa) === Number(trx.id_sewa);

            html +=
                '<button type="button" class="pg-trx' +
                    (selected ? ' is-selected' : '') + '"' +
                    ' data-id="' + Number(trx.id_sewa) + '">' +

                    '<div class="pg-trx-top">' +
                        '<span class="pg-trx-code">' +
                            esc(trx.kode_sewa) +
                        '</span>' +
                        '<span class="pg-badge">' +
                            esc(trx.status_label || 'Sedang sewa') +
                        '</span>' +
                    '</div>' +

                    '<div class="pg-trx-name">' +
                        esc(trx.nama_pelanggan) +
                    '</div>' +

                    '<div class="pg-trx-items">' +
                        items +
                    '</div>' +

                    '<div class="pg-trx-dates">' +
                        '<div>' +
                            '<small>Tanggal sewa</small>' +
                            '<span>' + formatDisplay(trx.tanggal_sewa) + '</span>' +
                        '</div>' +
                        '<div>' +
                            '<small>Rencana kembali</small>' +
                            '<span>' + formatDisplay(trx.tanggal_rencana_kembali) + '</span>' +
                        '</div>' +
                    '</div>' +

                    '<div class="pg-trx-extra">' +
                        '<div>' +
                            '<div class="pg-trx-extra-inner">' +
                                '<span>Telepon: <b>' +
                                    esc(trx.no_telepon) +
                                '</b></span>' +
                                '<span>Total: <b>' +
                                    Number(trx.total_unit) + ' unit' +
                                '</b></span>' +
                                late +
                            '</div>' +
                        '</div>' +
                    '</div>' +

                '</button>';
        });

        $list.html(html);
    }

    function showEmpty(message) {
        if (message) {
            $empty.text(message).prop('hidden', false);
        } else {
            $empty.prop('hidden', true);
        }
    }

    /* =====================================================
       AMBIL DATA DARI API READ
    ===================================================== */

    function loadList(keyword) {
        if (state.searchXhr) {
            state.searchXhr.abort();
        }

        $loading.prop('hidden', false);
        $list.addClass('is-busy');

        showEmpty('');

        state.searchXhr = $.ajax({
            url: API_READ,
            method: 'GET',
            dataType: 'json',
            data: {
                q: keyword || ''
            }
        })
        .done(function (response) {
            if (!response || !response.success) {
                state.list = [];
                renderList();
                showEmpty(
                    response && response.message
                        ? response.message
                        : 'Gagal mengambil data penyewaan.'
                );
                return;
            }

            state.list = response.data || [];

            if (state.selected) {
                const stillExists = state.list.some(function (trx) {
                    return Number(trx.id_sewa) ===
                        Number(state.selected.id_sewa);
                });

                if (!stillExists) {
                    selectTransaction(null);
                }
            }

            renderList();

            if (!state.list.length) {
                showEmpty(
                    keyword
                        ? 'Transaksi "' + keyword + '" tidak ditemukan.'
                        : 'Tidak ada penyewaan yang sedang berlangsung.'
                );
            }
        })
        .fail(function (xhr, status) {
            if (status === 'abort') return;

            state.list = [];
            renderList();

            showEmpty('Gagal memuat transaksi. Periksa koneksi server.');

            toast(
                'error',
                'Gagal memuat data',
                'Server tidak dapat dihubungi.'
            );
        })
        .always(function (xhr, status) {
            if (status === 'abort') return;

            $loading.prop('hidden', true);
            $list.removeClass('is-busy');
        });
    }

    /* =====================================================
       MEMILIH TRANSAKSI
    ===================================================== */

    function selectTransaction(trx) {
        state.selected = trx;

        $list.find('.pg-trx').removeClass('is-selected');

        if (trx) {
            $list.find(
                '.pg-trx[data-id="' + Number(trx.id_sewa) + '"]'
            ).addClass('is-selected');
        }

        const minDate = trx
            ? parseISO(trx.tanggal_sewa)
            : null;

        const maxDate = today();

        $('#pg-tanggal').datebox('calendar').calendar({
            validator: function (date) {
                return (!minDate || date >= minDate) &&
                    date <= maxDate;
            }
        });

        setError('tanggal_kembali', '');

        updateLateInfo();
    }

    /* =====================================================
       INFORMASI KETERLAMBATAN
    ===================================================== */

    function updateLateInfo() {
        const trx = state.selected;

        if (!trx) {
            $lateInfo
                .removeClass('is-visible')
                .text('Pilih transaksi untuk melihat informasi keterlambatan.');
            return;
        }

        const planned = parseISO(trx.tanggal_rencana_kembali);
        const returned = parseDMY(
            $('#pg-tanggal').datebox('getValue')
        );

        if (!planned || !returned) return;

        const late = Math.max(0, dayDiff(planned, returned));

        if (late > 0) {
            $lateInfo
                .text(
                    'Terlambat ' + late +
                    ' hari dari rencana kembali (' +
                    formatDisplay(trx.tanggal_rencana_kembali) +
                    '). Isi denda sesuai ketentuan rental.'
                )
                .addClass('is-visible');
        } else {
            $lateInfo
                .text('Dikembalikan tepat waktu — tidak ada keterlambatan.')
                .addClass('is-visible');
        }
    }

    /* =====================================================
       AMBIL DATA FORM
    ===================================================== */

    function collectForm() {
        return {
            // Sesuai dengan API create.php
            id_sewa: state.selected
                ? Number(state.selected.id_sewa)
                : 0,

            tanggal_kembali: returnDateISO(),

            kondisi: $('#pg-kondisi').combobox('getValue'),

            denda: Number(
                $('#pg-denda').numberbox('getValue')
            ) || 0,

            catatan: $.trim(
                $('#pg-catatan').textbox('getValue')
            )
        };
    }

    /* =====================================================
       VALIDASI FORM
    ===================================================== */

    function validateForm(data) {
        let valid = true;

        clearErrors();

        if (!data.id_sewa) {
            toast(
                'error',
                'Transaksi belum dipilih',
                'Pilih transaksi penyewaan pada kartu sebelah kiri.'
            );

            return false;
        }

        const chosenDate = parseISO(data.tanggal_kembali);
        const rentalDate = parseISO(state.selected.tanggal_sewa);

        if (!chosenDate) {
            setError(
                'tanggal_kembali',
                'Tanggal kembali wajib diisi.'
            );

            valid = false;
        } else if (rentalDate && chosenDate < rentalDate) {
            setError(
                'tanggal_kembali',
                'Tanggal kembali tidak boleh sebelum tanggal sewa.'
            );

            valid = false;
        } else if (chosenDate > today()) {
            setError(
                'tanggal_kembali',
                'Tanggal kembali tidak boleh melebihi hari ini.'
            );

            valid = false;
        }

        if (!data.kondisi) {
            setError('kondisi', 'Kondisi kamera wajib dipilih.');
            valid = false;
        }

        if (data.denda < 0) {
            setError('denda', 'Denda tidak boleh negatif.');
            valid = false;
        }

        if (data.catatan.length > 1000) {
            setError('catatan', 'Catatan maksimal 1000 karakter.');
            valid = false;
        }

        return valid;
    }

    /* =====================================================
       RESET FORM
    ===================================================== */

    function resetForm() {
        $('#pg-tanggal').datebox('setValue', formatDMY(today()));

        $('#pg-kondisi').combobox('setValue', 'baik');

        $('#pg-denda').numberbox('setValue', 0);

        $('#pg-catatan').textbox('setValue', '');

        clearErrors();

        updateLateInfo();
    }

    /* =====================================================
       RINGKASAN KONFIRMASI
    ===================================================== */

    function buildSummary(data) {
        const trx = state.selected;

        const planned = parseISO(trx.tanggal_rencana_kembali);
        const returned = parseISO(data.tanggal_kembali);

        const late = planned && returned
            ? Math.max(0, dayDiff(planned, returned))
            : 0;

        const items = $.map(trx.items || [], function (item) {
            return esc(item.nama_kamera) +
                ' • ' + Number(item.jumlah) + ' unit';
        }).join('<br>');

        const damaged = data.kondisi !== 'baik';

        const note = damaged
            ? '<div class="pg-summary-note">' +
                'Kamera dengan kondisi rusak akan dicatat sebagai unit rusak.' +
              '</div>'
            : '';

        return '<dl>' +

            '<dt>ID transaksi</dt>' +
            '<dd>' + esc(trx.kode_sewa) + '</dd>' +

            '<dt>Pelanggan</dt>' +
            '<dd>' + esc(trx.nama_pelanggan) + '</dd>' +

            '<dt>Kamera</dt>' +
            '<dd>' + items + '</dd>' +

            '<dt>Tanggal sewa</dt>' +
            '<dd>' + formatDisplay(trx.tanggal_sewa) + '</dd>' +

            '<dt>Rencana kembali</dt>' +
            '<dd>' + formatDisplay(trx.tanggal_rencana_kembali) + '</dd>' +

            '<dt>Tanggal kembali</dt>' +
            '<dd>' + formatDisplay(data.tanggal_kembali) +
                (late > 0
                    ? '<small class="pg-late">Terlambat ' + late + ' hari</small>'
                    : '<small>Tepat waktu</small>') +
            '</dd>' +

            '<dt>Kondisi kamera</dt>' +
            '<dd>' + esc(conditionText(data.kondisi)) + '</dd>' +

            '<dt>Denda</dt>' +
            '<dd>' + rupiah(data.denda) + '</dd>' +

            '<dt>Catatan</dt>' +
            '<dd>' +
                (data.catatan ? esc(data.catatan) : '<small>—</small>') +
            '</dd>' +

            '</dl>' + note;
    }

    function openConfirm() {
        const data = collectForm();

        if (!validateForm(data)) return;

        $('#pg-summary').html(buildSummary(data));

        $('#pg-dialog')
            .data('payload', data)
            .dialog('open')
            .dialog('center');
    }

    /* =====================================================
       STATUS TOMBOL SIMPAN
    ===================================================== */

    function setSubmitting(on) {
        state.submitting = on;

        $submit
            .toggleClass('is-loading', on)
            .attr('aria-busy', on ? 'true' : 'false')
            .prop('disabled', on);

        $submit.find('.pg-btn-label').text(
            on ? 'Menyimpan...' : 'Konfirmasi Pengembalian'
        );

        const $buttons = $('#pg-dialog')
            .dialog('dialog')
            .find('.dialog-button .l-btn');

        if (on) {
            $buttons.linkbutton('disable');
        } else {
            $buttons.linkbutton('enable');
        }
    }

    /* =====================================================
       SIMPAN PENGEMBALIAN KE API CREATE
    ===================================================== */

    function submitReturn() {
        if (state.submitting) return;

        const data = $('#pg-dialog').data('payload');

        if (!data) return;

        setSubmitting(true);

        $.ajax({
            url: API_CREATE,
            method: 'POST',
            dataType: 'json',
            data: data
        })
        .done(function (response) {
            $('#pg-dialog').dialog('close');

            toast(
                'success',
                'Pengembalian berhasil',
                response.message || 'Data pengembalian berhasil disimpan.'
            );

            selectTransaction(null);

            resetForm();

            loadList(
                $.trim($('#pg-search').textbox('getValue'))
            );
        })
        .fail(function (xhr) {
            const response = xhr.responseJSON || {};

            const message = response.message ||
                'Server tidak dapat dihubungi. Data belum disimpan.';

            $('#pg-dialog').dialog('close');

            toast('error', 'Pengembalian gagal', message);

            const errors = response.errors ||
                (response.data && response.data.errors) ||
                {};

            $.each(errors, function (field, message) {
                if (field === 'tanggal_kembali' ||
                    field === 'kondisi' ||
                    field === 'denda' ||
                    field === 'catatan') {
                    setError(field, message);
                }
            });

            if (xhr.status === 404 || xhr.status === 409) {
                selectTransaction(null);

                loadList(
                    $.trim($('#pg-search').textbox('getValue'))
                );
            }
        })
        .always(function () {
            setSubmitting(false);
            $('#pg-dialog').removeData('payload');
        });
    }

    /* =====================================================
       INISIALISASI HALAMAN
    ===================================================== */

    $(function () {
        $list = $('#pg-list');
        $loading = $('#pg-loading');
        $empty = $('#pg-empty');
        $submit = $('#pg-submit');
        $lateInfo = $('#pg-late-info');

        // Pencarian transaksi
        $('#pg-search').textbox({
            width: '100%',
            height: 44,
            prompt: 'Cari ID transaksi / pelanggan...',
            onChange: function (value) {
                clearTimeout(state.searchTimer);

                state.searchTimer = setTimeout(function () {
                    loadList($.trim(value));
                }, 300);
            }
        });

        // Tanggal pengembalian
        $('#pg-tanggal').datebox({
            width: '100%',
            height: 44,
            editable: false,
            panelWidth: 240,
            value: formatDMY(today()),
            formatter: formatDMY,
            parser: parseDMY,
            currentText: 'Hari ini',
            closeText: 'Tutup',

            onSelect: function () {
                setError('tanggal_kembali', '');
                updateLateInfo();
            },

            onShowPanel: function () {
                $(this)
                    .datebox('panel')
                    .closest('.combo-p')
                    .addClass('pg-combo-p');
            }
        });

        // Kondisi kamera
        $('#pg-kondisi').combobox({
            width: '100%',
            height: 44,
            editable: false,
            required: true,
            valueField: 'value',
            textField: 'text',
            panelHeight: 'auto',
            data: KONDISI,
            value: 'baik',

            onSelect: function () {
                setError('kondisi', '');
            },

            onShowPanel: function () {
                $(this)
                    .combobox('panel')
                    .closest('.combo-p')
                    .addClass('pg-combo-p');
            }
        });

        // Nominal denda
        $('#pg-denda').numberbox({
            width: '100%',
            height: 44,
            min: 0,
            precision: 0,
            prefix: 'Rp',
            groupSeparator: '.',
            decimalSeparator: ',',
            value: 0,

            onChange: function () {
                setError('denda', '');
            }
        });

        // Catatan
        $('#pg-catatan').textbox({
            width: '100%',
            height: 100,
            multiline: true,
            prompt: 'Tambahkan catatan kondisi...',

            onChange: function () {
                setError('catatan', '');
            }
        });

        // Dialog konfirmasi
        $('#pg-dialog').show().dialog({
            title: 'Konfirmasi pengembalian',
            width: 440,
            closed: true,
            modal: true,
            resizable: false,
            collapsible: false,
            minimizable: false,
            maximizable: false,
            shadow: false,
            buttons: [
                {
                    text: 'Batal',
                    handler: function () {
                        if (!state.submitting) {
                            $('#pg-dialog').dialog('close');
                        }
                    }
                },
                {
                    text: 'Ya, Konfirmasi',
                    handler: submitReturn
                }
            ]
        });

        // Class tombol dialog
        const $dialogButtons = $('#pg-dialog')
            .dialog('dialog')
            .find('.dialog-button .l-btn');

        $dialogButtons.eq(0).addClass('pg-dlg-cancel');
        $dialogButtons.eq(1).addClass('pg-dlg-ok');

        // Klik kartu transaksi
        $list.on('click', '.pg-trx', function () {
            const id = Number($(this).data('id'));

            const trx = state.list.find(function (item) {
                return Number(item.id_sewa) === id;
            }) || null;

            selectTransaction(trx);
        });

        // Tombol konfirmasi pengembalian
        $submit.on('click', openConfirm);

        // Kondisi awal
        selectTransaction(null);

        // Ambil daftar penyewaan
        loadList('');
    });

})(jQuery);
