# Panduan Deployment Aplikasi KINTRA BPS ke Hostinger (bps3307.me/kintra)

Panduan lengkap untuk mengunggah dan mengonfigurasi aplikasi **KINTRA (Sistem Informasi Kinerja Mitra)** ke hosting Hostinger dengan alamat target **`https://bps3307.me/kintra`**.

---

## 1. File Siap Upload & Database Bersih
1. **File `.env.hostinger`**: Sudah dibuatkan dan langsung terisi kredensial database Hostinger Anda (`u581859041_kintra`).
2. **Database Bersih**: File **`database_dump.sql`** di root folder sudah siap impor dan **hanya menyisakan 1 akun Administrator Utama** (`admin@bps.go.id` / password: `123456`).
3. **Routing Subfolder**: File `index.php` dan `.htaccess` di root folder sudah disiapkan untuk subfolder `/kintra`.

---

## 2. Impor Database di phpMyAdmin Hostinger
1. Masuk ke **hPanel Hostinger** &rarr; Menu **Databases (Basis Data)**.
2. Cari database **`u581859041_kintra`**, lalu klik tombol **Enter phpMyAdmin**.
3. Di phpMyAdmin, klik tab **Import (Impor)** di menu atas.
4. Klik **Choose File / Pilih File**, lalu pilih file **`database_dump.sql`** dari folder proyek di komputer Anda.
5. Klik tombol **Go / Kirim** di bagian bawah.
6. Database siap digunakan dengan skema lengkap & akun Admin default.

---

## 3. Upload File ke Subfolder `public_html/kintra`
1. Di komputer lokal Anda, compress seluruh isi folder `c:\laragon\www\kintra` menjadi file **`kintra.zip`** (kecuali folder `.git` jika ada).
2. Masuk ke **hPanel Hostinger** &rarr; **File Manager** domain `bps3307.me`.
3. Buka folder **`public_html`**.
4. Buat folder baru bernama **`kintra`** di dalam `public_html`.
5. Masuk ke dalam folder **`public_html/kintra`**, lalu upload file **`kintra.zip`**.
6. Klik kanan file `kintra.zip` &rarr; pilih **Extract (Ekstrak)** langsung di folder `public_html/kintra`.

---

## 4. Konfigurasi File `.env` di Hostinger
Di dalam File Manager pada folder `public_html/kintra`:
- Ubah nama file **`.env.hostinger`** menjadi **`.env`** (atau salin isi berikut ke file `.env`):

```env
APP_NAME="KINTRA BPS"
APP_ENV=production
APP_KEY=base64:fUBOhRSioinGBXhCEda9ICEG+W9GeEcTfLNpFbVY5wo=
APP_DEBUG=false
APP_URL=https://bps3307.me/kintra

APP_LOCALE=id
APP_FALLBACK_LOCALE=id

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u581859041_kintra
DB_USERNAME=u581859041_kintra
DB_PASSWORD=@Wonosobo3307

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
```

---

## 5. Atur Izin Folder (Permissions) di Hostinger
Pastikan folder storage dapat ditulis oleh web server:
- Klik kanan folder **`storage`** &rarr; **Permissions** &rarr; centang **Write** (atau set **775** / **777**).
- Klik kanan folder **`bootstrap/cache`** &rarr; **Permissions** &rarr; set **775** / **777**.

---

## 6. Selesai & Pengujian
Buka browser dan akses:
👉 **`https://bps3307.me/kintra`**

- **Login Admin**:
  - Email: `admin@bps.go.id`
  - Password: `123456`
- **Fitur Lupa Password**: Mitra dapat mengatur ulang password mandiri dengan memasukkan Email & Nomor HP terdaftar.
- **Import Petugas & Tim**: Gunakan fitur import data petugas & pembentukan tim melalui file `.xlsx`.
