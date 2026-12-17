# KINTRA Android Mobile Application 📱

Aplikasi Android untuk **KINTRA (Sistem Penilaian Kinerja Petugas BPS)** dengan tema **terang, modern, pastel, dan elegan**.

---

## 🎨 Fitur & Desain Antarmuka

- **Tema Terang & Pastel Modern**: Palet warna lembut (*soft blue*, *indigo*, *mint/emerald*, *pastel amber*, dan latar belakang *soft slate*).
- **Multi-Role Dinamis**:
  - **Mitra Lapangan (PML & PPL)**:
    - Tugas penilaian otomatis: PML menilai PPL binaan, PPL menilai PML koordinator, dan PPL menilai rekan 1 tim (peer review).
    - Slider & stepper kriteria C1 s.d. C5 (skor 70–100) dengan kalkulasi nilai rata-rata otomatis *real-time*.
    - Transparansi rubrik penilaian per kriteria sesuai peran.
    - Tab **"Nilai Saya"** untuk melihat nilai akhir, ulasan tim, dan feedback Organik BPS.
  - **Admin / Organik BPS**:
    - Dashboard statistik rekapitulasi penilaian dan ranking kinerja petugas.
    - Form rekomendasi Organik BPS dan opsi penandaan blacklist internal.
- **Setelan Server Fleksibel**:
  - Dukungan emulator Android (`http://10.0.2.2:8000`).
  - Dukungan web/LAN IP lokal (`http://192.168.x.x:8000`).
  - Dukungan server production (Hostinger/VPS).

---

## 🚀 Cara Menjalankan & Membuka di Android Studio

### Opsi 1: Menjalankan & Menguji Langsung di Browser / Web View
Buka browser pada URL:
```
http://localhost/mobile
atau
http://127.0.0.1:8000/mobile
```

### Opsi 2: Buka di Android Studio & Build APK
1. Buka aplikasi **Android Studio**.
2. Pilih **Open an Existing Project** lalu arahkan ke folder:
   ```
   C:\laragon\www\kintra\android
   ```
3. Tunggu Android Studio selesai melakukan sinkronisasi Gradle.
4. Hubungkan HP Android Anda via USB Debugging atau jalankan Android Emulator.
5. Klik tombol **Run (▶)** atau pilih menu **Build > Build Bundle(s) / APK(s) > Build APK(s)** untuk menghasilkan file `.apk`.

---

## 🔐 Akun Percobaan (Demo)

- **Admin Organik BPS**:
  - Email: `admin@bps.go.id`
  - Password: `123456`
- **Mitra Lapangan**:
  - Gunakan email petugas yang terdaftar di sistem (Password default: `123456`).
