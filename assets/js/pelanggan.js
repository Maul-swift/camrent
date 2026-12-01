/**
 * Halaman Data Pelanggan
 * jQuery + jQuery EasyUI (dialog, form, textbox, menu, messager, pagination)
 */
(function ($) {
    'use strict';

    var API = 'api/pelanggan/';

    var state = { q: '', page: 1, pageSize: 10, rows: [], total: 0 };
    var saving = false;
    var searchTimer = null;
    var menuRowId = null;

    var $tbody, $count, $dlg, $form, $pager, $pagerWrap;

    /* ---------- Helper ---------- */

    function esc(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    function initials(nama) {
        var words = $.trim(nama).split(/\s+/);
        var text = words.length > 1 ? words[0].charAt(0) + words[1].charAt(0) : nama.substr(0, 2);
        return text.toUpperCase();
    }

    function findRow(id) {
        for (var i = 0; i < state.rows.length; i++) {
            if (Number(state.rows[i].id) === Number(id)) { return state.rows[i]; }
        }
        return null;
    }

    function errorMessage(xhr) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        return 'Tidak dapat terhubung ke server. Periksa koneksi dan konfigurasi database.';
    }

    function toast(msg) {
        $.messager.show({ title: 'Berhasil', msg: msg, timeout: 2500, showType: 'slide' });
    }

    /* ---------- Tampilan tabel ---------- */

    function messageRow(text) {
        return '<tr class="table-message"><td colspan="4">' + esc(text) + '</td></tr>';
    }

    function render() {
        $count.text(state.total + ' pelanggan');

        if (!state.rows.length) {
            $tbody.html(messageRow(state.q ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'Belum ada data pelanggan.'));
        } else {
            var html = '';
            $.each(state.rows, function (i, r) {
                html += '<tr>' +
                    '<td><div class="customer-name">' +
                        '<span class="customer-avatar">' + esc(initials(r.nama)) + '</span>' +
                        '<strong>' + esc(r.nama) + '</strong>' +
                    '</div></td>' +
                    '<td>' + esc(r.telepon) + '</td>' +
                    '<td>' + esc(r.alamat) + '</td>' +
                    '<td><button type="button" class="btn-action" data-id="' + esc(r.id) + '" title="Aksi">•••</button></td>' +
                '</tr>';
            });
            $tbody.html(html);
        }

        $pagerWrap.toggle(state.total > state.pageSize);
        $pager.pagination('refresh', { total: state.total, pageNumber: state.page, pageSize: state.pageSize });
    }

    function loadData() {
        $tbody.html(messageRow('Memuat data...'));

        $.ajax({
            url: API + 'read.php',
            method: 'GET',
            dataType: 'json',
            data: { q: state.q, page: state.page, rows: state.pageSize }
        }).done(function (res) {
            state.rows = res.rows || [];
            state.total = res.total || 0;
            state.page = res.page || 1;
            render();
        }).fail(function (xhr) {
            $tbody.html(messageRow(errorMessage(xhr)));
            $count.text('- pelanggan');
        });
    }

    /* ---------- Tambah / edit ---------- */

    function openForm(row) {
        $form.form('clear');
        $form.form('resetValidation');

        if (row) {
            $form.form('load', { id: row.id, nama: row.nama, telepon: row.telepon, alamat: row.alamat });
            $dlg.dialog('setTitle', 'Edit Pelanggan');
        } else {
            $('#idPelanggan').val('');
            $dlg.dialog('setTitle', 'Tambah Pelanggan');
        }

        $dlg.dialog('open').dialog('center');
        $form.find('.textbox-text').first().focus();
    }

    function save() {
        if (saving) { return; }
        if (!$form.form('validate')) { return; }

        var isEdit = $('#idPelanggan').val() !== '';
        saving = true;

        $.ajax({
            url: API + (isEdit ? 'update.php' : 'create.php'),
            method: 'POST',
            dataType: 'json',
            data: $form.serialize()
        }).done(function (res) {
            $dlg.dialog('close');
            toast(res.message);
            if (!isEdit) { state.page = 1; }
            loadData();
        }).fail(function (xhr) {
            $.messager.alert('Gagal', errorMessage(xhr), 'error');
        }).always(function () {
            saving = false;
        });
    }

    /* ---------- Hapus ---------- */

    function hapus(row) {
        $.messager.confirm('Hapus Pelanggan', 'Yakin ingin menghapus pelanggan <b>' + esc(row.nama) + '</b>?', function (ok) {
            if (!ok) { return; }

            $.ajax({
                url: API + 'delete.php',
                method: 'POST',
                dataType: 'json',
                data: { id: row.id }
            }).done(function (res) {
                toast(res.message);
                loadData();
            }).fail(function (xhr) {
                $.messager.alert('Gagal', errorMessage(xhr), 'error');
            });
        });
    }

    /* ---------- Inisialisasi ---------- */

    $(function () {
        $tbody = $('#tabelPelanggan');
        $count = $('#jumlahPelanggan');
        $dlg = $('#dlgPelanggan');
        $form = $('#formPelanggan');
        $pager = $('#pagerPelanggan');
        $pagerWrap = $('#pagerWrapper');

        // Bahasa Indonesia untuk komponen EasyUI
        $.messager.defaults.ok = 'Ya';
        $.messager.defaults.cancel = 'Batal';
        $.fn.validatebox.defaults.missingMessage = 'Kolom ini wajib diisi.';
        $.extend($.fn.validatebox.defaults.rules, {
            telepon: {
                validator: function (v) { return /^\+?[0-9][0-9\- ]{6,18}[0-9]$/.test($.trim(v)); },
                message: 'Nomor telepon tidak valid (angka, spasi, atau tanda -).'
            }
        });
        $.fn.validatebox.defaults.rules.length.message = 'Panjang harus antara {0} dan {1} karakter.';

        $dlg.dialog({
            width: 440,
            closed: true,
            modal: true,
            resizable: false,
            collapsible: false,
            minimizable: false,
            maximizable: false,
            buttons: [
                { text: 'Simpan', handler: save },
                { text: 'Batal', handler: function () { $dlg.dialog('close'); } }
            ]
        });

        $pager.pagination({
            total: 0,
            pageSize: state.pageSize,
            showPageList: false,
            showRefresh: false,
            layout: ['first', 'prev', 'links', 'next', 'last'],
            onSelectPage: function (page) {
                state.page = page;
                loadData();
            }
        });

        $('#menuAksi').menu({
            onClick: function (item) {
                var row = findRow(menuRowId);
                if (!row) { return; }
                if (item.name === 'edit') { openForm(row); }
                if (item.name === 'hapus') { hapus(row); }
            }
        });

        $('#btnTambahPelanggan').on('click', function () { openForm(null); });

        $tbody.on('click', '.btn-action', function (e) {
            e.stopPropagation();
            var $btn = $(this);
            var off = $btn.offset();
            menuRowId = $btn.data('id');
            $('#menuAksi').menu('show', {
                left: off.left + $btn.outerWidth() - 150,
                top: off.top + $btn.outerHeight()
            });
        });

        // Pencarian dengan jeda 300 ms
        $('#searchPelanggan').on('input', function () {
            var value = $.trim($(this).val());
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                state.q = value;
                state.page = 1;
                loadData();
            }, 300);
        });

        // Enter di dialog = simpan
        $form.on('keydown', 'input', function (e) {
            if (e.which === 13) { e.preventDefault(); save(); }
        });

        loadData();
    });

})(jQuery);