/**
 * Halaman Pengembalian - CAMRENT
 * Memakai jQuery EasyUI: textbox, combobox, datebox, numberbox,
 * dialog, messager. Data selalu diambil/disimpan lewat API PHP.
 */
(function ($) {
    'use strict';

    var API_READ   = 'api/pengembalian/read.php';
    var API_CREATE = 'api/pengembalian/create.php';
    var BULAN      = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var KONDISI    = [
        { value: 'baik',                  text: 'Baik / tidak ada kerusakan' },
        { value: 'rusak_ringan',          text: 'Rusak ringan' },
        { value: 'rusak_berat',           text: 'Rusak berat' },
        { value: 'tidak_dapat_digunakan', text: 'Tidak dapat digunakan' }
    ];

    var state = {
        list: [],          // hasil pencarian terakhir
        selected: null,    // transaksi terpilih
        searchXhr: null,   // request pencarian yang sedang berjalan
        submitting: false,
        searchTimer: null
    };

    var $list, $loading, $empty, $submit, $lateInfo;

    /* ------------------------------------------------------------ helper */
    function esc(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    function pad(n) { return n < 10 ? '0' + n : String(n); }

    function parseISO(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
    }

    function toISO(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function formatDisplay(iso) {            // 2026-11-25 -> 25 Nov 2026
        var d = parseISO(iso);
        return d ? d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear() : '-';
    }

    function formatDMY(d) { return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }

    function parseDMY(text) {
        var m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec($.trim(text || ''));
        if (!m) { return new Date(); }
        return new Date(+m[3], +m[2] - 1, +m[1]);
    }

    function dayDiff(from, to) {             // selisih hari penuh (to - from)
        return Math.round((to.getTime() - from.getTime()) / 86400000);
    }

    function today() {
        var n = new Date();
        return new Date(n.getFullYear(), n.getMonth(), n.getDate());
    }

    function rupiah(n) {
        return 'Rp' + (Number(n) || 0).toLocaleString('id-ID');
    }

    function conditionText(value) {
        for (var i = 0; i < KONDISI.length; i++) {
            if (KONDISI[i].value === value) { return KONDISI[i].text; }
        }
        return value;
    }

    function returnDateISO() {
        return toISO(parseDMY($('#pg-tanggal').datebox('getValue')));
    }

    /* ------------------------------------------------------------ notifikasi */
    function toast(type, title, message) {
        var icon = type === 'success' ? '✓' : '!';
        $.messager.show({
            title: '',
            msg: '<div class="pg-toast pg-toast-' + type + '">' +
                 '<span class="pg-toast-icon">' + icon + '</span>' +
                 '<div><strong>' + esc(title) + '</strong>' + esc(message) + '</div></div>',
            timeout: type === 'success' ? 3500 : 5000,
            showType: 'slide',
            showSpeed: 300,
            width: 340,
            height: 'auto',
            cls: 'pg-toast-window'
        });
    }

    /* ------------------------------------------------------------ error per field */
    function setError(field, message) {
        var $f = $('.pg-field[data-field="' + field + '"]');
        $f.find('.pg-error').text(message || '');
        $f.toggleClass('has-error', !!message);
    }

    function clearErrors() {
        $('.pg-field').removeClass('has-error').find('.pg-error').text('');
    }

    /* ------------------------------------------------------------ daftar transaksi */
    function renderList() {
        var html = '';

        $.each(state.list, function (i, t) {
            var items = $.map(t.items, function (it) {
                return '<div>' + esc(it.nama_kamera) + ' • ' + it.jumlah + ' unit</div>';
            }).join('');

            var late = t.hari_terlambat_hari_ini > 0
                ? '<span class="pg-late">Terlambat ' + t.hari_terlambat_hari_ini + ' hari</span>'
                : '<span>Tepat waktu</span>';

            html +=
                '<button type="button" class="pg-trx' + (state.selected && state.selected.id_transaksi === t.id_transaksi ? ' is-selected' : '') + '"' +
                ' data-id="' + t.id_transaksi + '" style="animation-delay:' + Math.min(i, 8) * 45 + 'ms">' +
                    '<div class="pg-trx-top">' +
                        '<span class="pg-trx-code">' + esc(t.kode_transaksi) + '</span>' +
                        '<span class="pg-badge">Sedang sewa</span>' +
                    '</div>' +
                    '<div class="pg-trx-name">' + esc(t.nama_pelanggan) + '</div>' +
                    '<div class="pg-trx-items">' + items + '</div>' +
                    '<div class="pg-trx-dates">' +
                        '<div><small>Tanggal sewa</small><span>' + formatDisplay(t.tanggal_sewa) + '</span></div>' +
                        '<div><small>Rencana kembali</small><span>' + formatDisplay(t.tanggal_rencana_kembali) + '</span></div>' +
                    '</div>' +
                    '<div class="pg-trx-extra"><div><div class="pg-trx-extra-inner">' +
                        '<span>Telepon: <b>' + esc(t.no_telepon) + '</b></span>' +
                        '<span>Total: <b>' + t.total_unit + ' unit</b></span>' +
                        late +
                    '</div></div></div>' +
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

    function loadList(keyword, done) {
        if (state.searchXhr) { state.searchXhr.abort(); }

        $loading.prop('hidden', false);
        $list.addClass('is-busy');
        showEmpty('');

        state.searchXhr = $.ajax({
            url: API_READ,
            method: 'GET',
            dataType: 'json',
            data: { q: keyword || '' }
        }).done(function (res) {
            state.list = (res && res.data) || [];

            // jika transaksi terpilih sudah tidak ada di hasil, lepaskan pilihan
            if (state.selected) {
                var still = state.list.some(function (t) { return t.id_transaksi === state.selected.id_transaksi; });
                if (!still) { selectTransaction(null); }
            }

            renderList();

            if (!state.list.length) {
                showEmpty(keyword
                    ? 'Transaksi untuk “' + keyword + '” tidak ditemukan.'
                    : 'Tidak ada penyewaan yang sedang berlangsung.');
            }
        }).fail(function (xhr, status) {
            if (status === 'abort') { return; }
            state.list = [];
            renderList();
            showEmpty('Gagal memuat transaksi. Periksa koneksi lalu coba lagi.');
            toast('error', 'Gagal memuat data', 'Server tidak dapat dihubungi.');
        }).always(function (xhr, status) {
            if (status === 'abort') { return; }
            $loading.prop('hidden', true);
            $list.removeClass('is-busy');
            if (done) { done(); }
        });
    }

    /* ------------------------------------------------------------ pilih transaksi */
    function selectTransaction(trx) {
        state.selected = trx;
        $list.find('.pg-trx').removeClass('is-selected');
        if (trx) {
            $list.find('.pg-trx[data-id="' + trx.id_transaksi + '"]').addClass('is-selected');
        }

        // Batasi kalender: tidak boleh sebelum tanggal sewa & tidak lebih dari hari ini
        var min = trx ? parseISO(trx.tanggal_sewa) : null;
        var max = today();
        $('#pg-tanggal').datebox('calendar').calendar({
            validator: function (date) {
                return (!min || date >= min) && date <= max;
            }
        });

        setError('tanggal_kembali', '');
        updateLateInfo();
    }

    function updateLateInfo() {
        var t = state.selected;
        if (!t) {
            $lateInfo.removeClass('is-visible');
            return;
        }

        var planned = parseISO(t.tanggal_rencana_kembali);
        var late = dayDiff(planned, parseDMY($('#pg-tanggal').datebox('getValue')));

        if (late > 0) {
            $lateInfo.text('Terlambat ' + late + ' hari dari rencana kembali (' + formatDisplay(t.tanggal_rencana_kembali) +
                '). Isi denda sesuai ketentuan rental.').addClass('is-visible');
        } else {
            $lateInfo.text('Dikembalikan tepat waktu — tidak ada keterlambatan.').addClass('is-visible');
        }
    }

    /* ------------------------------------------------------------ form */
function collectForm() {
    return {
        id_transaksi: state.selected ? state.selected.id_transaksi : 0,
        tanggal_kembali: returnDateISO(),
        kondisi: $('#pg-kondisi').val(),
        denda: Number($('#pg-denda').numberbox('getValue')) || 0,
        catatan: $.trim($('#pg-catatan').textbox('getValue'))
    };
}

    function validateForm(data) {
        var ok = true;
        clearErrors();

        if (!data.id_transaksi) {
            toast('error', 'Transaksi belum dipilih', 'Pilih transaksi penyewaan pada kartu sebelah kiri.');
            return false;
        }
        if (!$('#pg-tanggal').datebox('getValue')) {
            setError('tanggal_kembali', 'Tanggal kembali wajib diisi.'); ok = false;
        } else {
            var chosen = parseISO(data.tanggal_kembali);
            if (chosen < parseISO(state.selected.tanggal_sewa)) {
                setError('tanggal_kembali', 'Tidak boleh sebelum tanggal sewa.'); ok = false;
            } else if (chosen > today()) {
                setError('tanggal_kembali', 'Tidak boleh melebihi hari ini.'); ok = false;
            }
        }
        if (!data.kondisi) {
            setError('kondisi', 'Kondisi kamera wajib dipilih.'); ok = false;
        }
        if (data.denda < 0) {
            setError('denda', 'Nominal denda tidak boleh negatif.'); ok = false;
        }
        if (data.catatan.length > 1000) {
            setError('catatan', 'Catatan maksimal 1000 karakter.'); ok = false;
        }
        return ok;
    }

    function resetForm() {
        $('#pg-tanggal').datebox('setValue', formatDMY(today()));
        $('#pg-kondisi').combobox({
    editable: false,
    panelHeight: 'auto',
    data: [
        { value: 'Baik', text: 'Baik / tidak ada kerusakan' },
        { value: 'Rusak ringan', text: 'Rusak ringan' },
        { value: 'Rusak berat', text: 'Rusak berat' },
        { value: 'Tidak dapat digunakan', text: 'Tidak dapat digunakan' }
    ],
    valueField: 'value',
    textField: 'text'
});;
        $('#pg-denda').numberbox('setValue', 0);
        $('#pg-catatan').textbox('setValue', '');
        clearErrors();
    }

    /* ------------------------------------------------------------ dialog konfirmasi */
    function buildSummary(data) {
        var t = state.selected;
        var late = Math.max(0, dayDiff(parseISO(t.tanggal_rencana_kembali), parseISO(data.tanggal_kembali)));
        var items = $.map(t.items, function (it) { return esc(it.nama_kamera) + ' • ' + it.jumlah + ' unit'; }).join('<br>');

        var note = (data.kondisi === 'rusak_berat' || data.kondisi === 'tidak_dapat_digunakan')
            ? '<div class="pg-summary-note">Unit dengan kondisi ini tidak akan dikembalikan ke stok tersedia dan dicatat sebagai unit rusak.</div>'
            : '';

        return '<dl>' +
            '<dt>ID transaksi</dt><dd>' + esc(t.kode_transaksi) + '</dd>' +
            '<dt>Pelanggan</dt><dd>' + esc(t.nama_pelanggan) + '</dd>' +
            '<dt>Kamera</dt><dd>' + items + '</dd>' +
            '<dt>Tanggal sewa</dt><dd>' + formatDisplay(t.tanggal_sewa) + '</dd>' +
            '<dt>Rencana kembali</dt><dd>' + formatDisplay(t.tanggal_rencana_kembali) + '</dd>' +
            '<dt>Tanggal kembali</dt><dd>' + formatDisplay(data.tanggal_kembali) +
                (late > 0 ? '<small class="pg-late">Terlambat ' + late + ' hari</small>' : '<small>Tepat waktu</small>') + '</dd>' +
            '<dt>Kondisi kamera</dt><dd>' + esc(conditionText(data.kondisi)) + '</dd>' +
            '<dt>Denda</dt><dd>' + rupiah(data.denda) + '</dd>' +
            '<dt>Catatan</dt><dd>' + (data.catatan ? esc(data.catatan) : '<small>—</small>') + '</dd>' +
            '</dl>' + note;
    }

    function openConfirm() {
        var data = collectForm();
        if (!validateForm(data)) { return; }

        $('#pg-summary').html(buildSummary(data));
        $('#pg-dialog').data('payload', data).dialog('open').dialog('center');
    }

    function submitReturn() {
        if (state.submitting) { return; }
        var data = $('#pg-dialog').data('payload');
        if (!data) { return; }

        state.submitting = true;
        setSubmitting(true);

        $.ajax({
            url: API_CREATE,
            method: 'POST',
            dataType: 'json',
            data: data
        }).done(function (res) {
            $('#pg-dialog').dialog('close');
            toast('success', 'Pengembalian berhasil', res.message);
            selectTransaction(null);
            resetForm();
            loadList($.trim($('#pg-search').textbox('getValue')));
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            var message = res.message || 'Server tidak dapat dihubungi. Data belum disimpan.';

            $('#pg-dialog').dialog('close');
            toast('error', 'Pengembalian gagal', message);

            // tampilkan pesan pada field yang bermasalah (validasi server)
            if (res.data && res.data.errors) {
                $.each(res.data.errors, function (field, msg) { setError(field, msg); });
            }
            // 404 / 409: transaksi berubah di server -> segarkan daftar
            if (xhr.status === 404 || xhr.status === 409) {
                selectTransaction(null);
                loadList($.trim($('#pg-search').textbox('getValue')));
            }
        }).always(function () {
            state.submitting = false;
            setSubmitting(false);
        });
    }

    function setSubmitting(on) {
        $submit.toggleClass('is-loading', on)
               .attr('aria-busy', on ? 'true' : 'false')
               .find('.pg-btn-label').text(on ? 'Menyimpan…' : 'Konfirmasi Pengembalian');
        $('#pg-dialog').closest('.window').find('.dialog-button .l-btn')
            [on ? 'addClass' : 'removeClass']('l-btn-disabled');
    }

    /* ------------------------------------------------------------ inisialisasi */
    $(function () {
        $list      = $('#pg-list');
        $loading   = $('#pg-loading');
        $empty     = $('#pg-empty');
        $submit    = $('#pg-submit');
        $lateInfo  = $('#pg-late-info');

        // Pencarian (textbox) dengan debounce agar tidak membanjiri server
        var searchEvents = $.extend({}, $.fn.textbox.defaults.inputEvents, {
            keyup: function () {
                var value = $.trim($(this).val());
                clearTimeout(state.searchTimer);
                state.searchTimer = setTimeout(function () { loadList(value); }, 300);
            }
        });
        $('#pg-search').textbox({
            width: '100%',
            height: 44,
            prompt: 'Cari ID transaksi / pelanggan…',
            inputEvents: searchEvents
        });

        // Tanggal kembali (datebox) - default hari ini
        $('#pg-tanggal').datebox({
            width: '100%',
            height: 44,
            editable: false,
            panelWidth: 240,
            panelHeight: 'auto',
            value: formatDMY(today()),
            formatter: formatDMY,
            parser: parseDMY,
            currentText: 'Hari ini',
            closeText: 'Tutup',
            onSelect: function () { setError('tanggal_kembali', ''); updateLateInfo(); },
            onShowPanel: function () { $(this).datebox('panel').closest('.combo-p').addClass('pg-combo-p'); }
        });

        // Kondisi kamera (combobox)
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
            onShowPanel: function () { $(this).combobox('panel').closest('.combo-p').addClass('pg-combo-p'); },
            onSelect: function () { setError('kondisi', ''); }
        });

        // Denda (numberbox) - tidak boleh negatif
        $('#pg-denda').numberbox({
            width: '100%',
            height: 44,
            min: 0,
            precision: 0,
            prefix: 'Rp',
            groupSeparator: '.',
            decimalSeparator: ',',
            value: 0,
            onChange: function () { setError('denda', ''); }
        });

        // Catatan (textbox multiline)
        $('#pg-catatan').textbox({
            width: '100%',
            height: 100,
            multiline: true,
            prompt: 'Tambahkan catatan kondisi…',
            onChange: function () { setError('catatan', ''); }
        });

        // Dialog konfirmasi (dialog)
        $('#pg-dialog').show().dialog({
            title: 'Konfirmasi pengembalian',
            width: 440,
            closed: true,
            modal: true,
            resizable: false,
            collapsible: false,
            minimizable: false,
            maximizable: false,
            cls: 'pg-dialog',
            shadow: false,
            openAnimation: 'fade',
            closeAnimation: 'fade',
            openDuration: 200,
            closeDuration: 160,
            buttons: [
                { text: 'Batal', handler: function () { if (!state.submitting) { $('#pg-dialog').dialog('close'); } } },
                { text: 'Ya, Konfirmasi', handler: submitReturn }
            ]
        });

        // EasyUI tidak meneruskan `cls` ke tombol dialog -> pasang class untuk styling CAMRENT
        var $dlgButtons = $('#pg-dialog').dialog('dialog').find('.dialog-button .l-btn');
        $dlgButtons.eq(0).addClass('pg-dlg-cancel');
        $dlgButtons.eq(1).addClass('pg-dlg-ok');

        // Pilih transaksi (delegasi event pada daftar)
        $list.on('click', '.pg-trx', function () {
            var id = Number($(this).data('id'));
            var trx = state.list.filter(function (t) { return t.id_transaksi === id; })[0] || null;
            selectTransaction(trx);
        });

        $submit.on('click', openConfirm);

        selectTransaction(null);
        loadList('');
    });

})(jQuery);
