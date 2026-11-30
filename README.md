# CAMRENT — Starter Project

Starter project PHP Native + MySQL + jQuery EasyUI untuk sistem rental kamera.

## Persyaratan
- XAMPP (Apache, PHP, MySQL/MariaDB)
- Browser modern
- File library jQuery dan jQuery EasyUI (disimpan lokal)

## 1. Instalasi database
1. Jalankan Apache dan MySQL dari XAMPP.
2. Buka `http://localhost/phpmyadmin`.
3. Pilih menu Import.
4. Pilih `database/camrent.sql`, lalu klik Import.
5. Pastikan database `camrent` dan sembilan tabel berhasil dibuat.

## 2. Pasang library frontend secara lokal
Starter ini tidak menyertakan distribusi jQuery/jQuery EasyUI. Unduh versi yang sah sesuai lisensi dan letakkan:
- jQuery: `assets/jquery/jquery.min.js`
- jQuery EasyUI: isi distribusinya di `assets/easyui/` sehingga tersedia `jquery.easyui.min.js`, folder `themes/`, dan `locale/easyui-lang-id.js`.

Tanpa file library tersebut, halaman tidak akan memuat komponen EasyUI. Simpan library secara lokal agar aplikasi tidak bergantung pada internet.

## 3. Konfigurasi database
Buka `config/database.php`, lalu sesuaikan host, username, dan password MySQL. Default XAMPP umumnya:
- host: `127.0.0.1`
- username: `root`
- password: kosong

## 4. Jalankan aplikasi
Buka `http://localhost/CAMRENT/`.

## Catatan status starter
Ini adalah kerangka awal untuk membantu pengembangan, bukan aplikasi produksi yang sudah selesai.
- Login/session dan otorisasi belum diterapkan.
- Modul transaksi mengasumsikan `users.id_user = 1` sebagai akun kasir awal.
- Pengecekan ketersediaan berdasarkan jadwal tanggal belum diterapkan; contoh API kamera hanya memeriksa stok total.
- Pengembalian saat ini mengasumsikan pengembalian sekaligus, bukan parsial.
- Form pemilihan jumlah dan kondisi per item masih perlu disempurnakan.
- Tambahkan validasi, CSRF protection, pembatasan akses API, dan pengamanan jaringan sebelum dipakai di LAN.
- Untuk penggunaan lintas kelompok, sediakan API key/token dan batasi endpoint yang boleh diakses.

## Struktur utama
- `pages/`: halaman berdasarkan lima menu UI.
- `api/`: endpoint JSON PHP.
- `config/`: konfigurasi aplikasi dan PDO.
- `assets/`: CSS, JavaScript, dan library frontend.
- `database/`: SQL skema dan data awal.
