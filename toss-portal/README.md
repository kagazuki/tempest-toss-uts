# Tempest Student Services

Portal layanan akademik mahasiswa yang dibuat untuk kebutuhan proyek: permohonan surat, pelacakan status, peninjauan koordinator, dan administrasi pengguna. Nama, identitas, dan desainnya orisinal; aplikasi ini tidak menyalin aset atau merek situs lain.

## Kebutuhan

- PHP 8.1+ dengan ekstensi `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, dan `ctype`
- Composer 2
- MySQL 8+ atau MariaDB yang kompatibel

## Menjalankan di komputer lokal

Dari folder `toss-portal`:

1. Siapkan database kosong bernama `toss_db` di MySQL.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3. Jalankan `composer install`.
4. Jalankan `php artisan key:generate`.
5. Jalankan `php artisan migrate --seed`.
6. Jalankan `php artisan serve` dan buka alamat lokal yang ditampilkan Artisan.

Migrasi Laravel membuat tabel. Jangan impor `..\toss_schema.sql` sekaligus menjalankan migrasi pada database yang sama; file SQL di folder induk adalah skema referensi alternatif dan tabelnya akan berbenturan dengan migrasi.

Seeder menyediakan akun demo berikut (semua memakai kata sandi `password`):

| Peran | Email | ID SSO (NIM/NIP) |
|---|---|---|
| Mahasiswa | `aryapertamax@student.tempest.ac.id` | `1301213045` |
| Koordinator | `nguyenn@tempest.ac.id` | `198703152015041001` |
| Administrator | `admin.layanan@tempest.ac.id` | `199201102019031002` |

Masuk bisa lewat email + kata sandi, atau lewat **Masuk dengan SSO Tempest** memakai ID SSO + kata sandi, atau memilih akun tersimpan.

Ganti kata sandi demo dan konfigurasi debug sebelum penggunaan selain pengembangan lokal.

## Fitur

- Login, sesi aman, dan pembatasan akses tiga peran: mahasiswa, koordinator, administrator.
- Simulasi SSO lokal untuk beralih ke akun demo mahasiswa, koordinator, atau administrator. Simulasi tidak terhubung ke Tel-U atau IdP sungguhan dan hanya aktif pada environment `local`/`testing`.
- CRUD permohonan mahasiswa untuk delapan jenis surat; pengajuan hanya bisa diubah atau dihapus saat masih menunggu.
- Tinjau, setujui, atau tolak pengajuan sebagai koordinator/administrator. Perubahan keputusan tercatat di riwayat status.
- Dashboard ringkasan dengan pembaruan statistik melalui JSON/AJAX, serta pelacakan status otomatis setiap 20 detik.
- Endpoint daftar, detail, buat, ubah, dan hapus permohonan mendukung JSON dengan header `Accept: application/json` (data tetap disimpan di MySQL).
- Notifikasi dalam aplikasi untuk mahasiswa setiap koordinator/admin memutuskan pengajuan; notifikasi tersimpan di MySQL dan dapat dibaca/dikelola dari menu.
- Pencarian layanan, pilihan bahasa antarmuka Indonesia/Inggris, dan portal responsif untuk akses desktop maupun seluler.
- CRUD pengguna dan profil mahasiswa khusus administrator.
- Pencarian, filter status, pagination, validasi server, dan proteksi CSRF.

### Batasan simulasi SSO

Pilihan “Simulasi SSO lokal” hanya mengautentikasi akun demo yang sudah dibuat oleh seeder; pengguna memilih peran demo dan tidak memasukkan kata sandi. Rute ini mengembalikan 404 di luar environment `local`/`testing` dan **bukan** integrasi atau representasi resmi SSO Telkom University. Integrasi IdP sungguhan memerlukan spesifikasi resmi dan konfigurasi tersendiri.

## AJAX dan JSON

Browser dapat meminta JSON dari endpoint pengajuan yang sama dengan mengirim header `Accept: application/json`. Gunakan metode HTTP sesuai operasi; permintaan tulis memakai sesi login dan token CSRF Laravel:

```js
$.ajaxSetup({
    headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
});

$.get('/applications');
```

Untuk membuat atau mengubah pengajuan, kirim `POST` ke `/applications/create/{letterType}` atau `PUT` ke `/applications/{application}` dengan body JSON berisi `document_language` dan field detail yang sesuai jenis surat. Form pengajuan di aplikasi memakai AJAX/JSON. Validasi gagal akan mengembalikan JSON dengan status HTTP 422. Ringkasan dashboard tersedia di `GET /dashboard/stats`.

Bootstrap dan jQuery dimuat dari CDN untuk UI lokal. Saat pengembangan tanpa internet, unduh salinan resminya dan layani dari `public/`.
