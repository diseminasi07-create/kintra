# DOKUMEN BUKTI DUKUNG INOVASI
## KINTRA BPS (Sistem Informasi Kinerja Mitra)

---

### 1. Tanggal Implementasi Inovasi
- **Tanggal Awal Pengembangan & Penerapan Sistem**: 12 September 2026 *(berdasarkan inisialisasi struktur basis data sistem; silakan sesuaikan dengan tanggal SK/peluncuran resmi di BPS Kabupaten/Kota)*
- **Pembaruan & Penguatan Fitur Lanjutan**: Desember 2026 (Analitik Gap, Grade A–E, Quick Tags, Status Draft/Final, Multi-Filter, Ekspor Multi-Level, RBAC, dan Audit Log)
- **Lingkup Penerapan Awal**: Sensus Ekonomi 2026 (SE 2026) dan seluruh kegiatan survei/sensus BPS yang melibatkan mitra statistik.

---

### 2. Penjelasan Singkat mengenai Inovasi
**KINTRA BPS (Sistem Informasi Kinerja Mitra)** adalah aplikasi berbasis web dan mobile Android yang dikembangkan untuk melakukan monitoring, evaluasi kinerja 360 derajat, serta pemetaan kompetensi mitra statistik BPS (PML dan PPL) secara terstruktur, objektif, dan terintegrasi.

Melalui KINTRA BPS, penilaian tidak hanya dilakukan satu arah oleh pegawai organik BPS, tetapi juga melibatkan penilaian tim lapangan (PML menilai PPL, PPL menilai PML, dan *peer review* antar-PPL) menggunakan **5 kriteria utama** pada **skala 70–100** dengan **5 strata nilai** (*Kurang, Cukup, Cukup Baik, Baik, Sangat Baik*). Pegawai organik BPS kemudian memberikan nilai konfirmasi, menetapkan **Flag Kinerja** (*Rekomendasi Baik / Reguler-Netral / Blacklist BPS*), serta mengklasifikasikan **Grade Petugas (Grade A–E)** sesuai spesialisasi lapangan dan ketelatenan instrumen sebagai dasar penugasan survei berikutnya.

---

### 3. Tujuan Inovasi
1. **Meningkatkan Objektivitas Evaluasi Mitra**: Menggabungkan perspektif tim lapangan (*Nilai Tim*) dan pengawas internal (*Nilai Organik BPS*) dengan bobot proporsional yang dapat dikonfigurasi per kegiatan (mis. 50% Tim : 50% Organik).
2. **Memantau Progres Pengisian Secara Real-Time**: Menyajikan capaian penilaian per kecamatan terhadap target kabupaten serta daftar prioritas tim yang belum menuntaskan evaluasi.
3. **Mendeteksi Anomali & Kebutuhan Pembinaan**: Menghitung selisih (*gap*) antara Nilai Tim dan Rekomendasi Organik serta menandai kriteria terendah pada setiap mitra.
4. **Menstandarkan Pemetaan Kompetensi Mitra (Grade A–E)**: Mengklasifikasikan mitra ke dalam Grade A–E agar penugasan survei prioritas (Susenas, Sakernas, Wilkerstat, Sensus) tepat sasaran.
5. **Menjaga Akuntabilitas & Rekam Jejak Lintas Tahun**: Menyediakan status penilaian *Draft* vs *Final*, *Audit Log* perubahan data, serta riwayat kinerja mitra lintas kegiatan dan tahun.

---

### 4. Signifikansi Penerapan Inovasi
Sebelum adanya KINTRA BPS, evaluasi mitra statistik umumnya dilakukan secara manual menggunakan lembar kerja (*spreadsheet*) terpisah per kegiatan, sehingga menyulitkan pemantauan progres antar kecamatan, menyulitkan pendeteksian ketidakselarasan penilaian, dan tidak memiliki rekam jejak terpusat lintas tahun.

Dengan penerapan KINTRA BPS:
- Pengawasan kinerja mitra pada kegiatan berskala besar (seperti Sensus Ekonomi 2026) menjadi **terpusat, terukur, dan cepat ditindaklanjuti**.
- Risiko kesalahan penempatan mitra berkurang karena adanya **Grade A–E**, **Rekomendasi Survei**, serta peringatan **Blacklist Internal BPS**.
- Proses rekapitulasi nilai akhir dan penyusunan laporan per kecamatan/tim/individu yang sebelumnya memakan waktu berhari-hari dapat diselesaikan dalam hitungan detik melalui ekspor **Excel (`.xlsx`), CSV (`.csv`), dan Cetak/PDF**.

---

### 5. Originalitas Inovasi
KINTRA BPS dirancang secara khusus menyesuaikan **ekosistem dan terminologi domain kerja BPS**, antara lain:
- Integrasi identitas mitra berbasis **SOBAT ID** dan struktur tim lapangan khas BPS (**PML – Petugas Pemeriksa Lapangan** dan **PPL – Petugas Pendata Lapangan**) per kecamatan dan kegiatan.
- Model evaluasi **360° + Konfirmasi Organik BPS** dengan **5 kriteria baku lapangan** (Kualitas & Akurasi Data, Ketepatan Waktu & Target, Kepatuhan SOP, Sikap Kerja/Etika/Komunikasi, dan Koordinasi/Pemecahan Masalah) disertai **5 strata nilai visual** (*Kurang* s.d. *Sangat Baik*).
- Klasifikasi **Grade A–E** beserta **Kalkulator Bantu Grade** (mengukur *Fisik & Daya Jelajah*, *Ketelatenan Instrumen*, *Loyalitas & Kerahasiaan*, serta flag integritas) yang langsung memetakan kesesuaian jenis survei BPS (Susenas, Sakernas, Wilkerstat, Ubinan, Survei Harga, dll.).
- Dukungan **aplikasi mobile Android (`kintra-mobile.apk`)** yang terhubung via REST API dengan portal web dalam satu basis data tunggal.

---

### 6. Transferabilitas Inovasi
Inovasi KINTRA BPS sangat mudah direplikasi dan diterapkan di seluruh **BPS Kabupaten/Kota maupun BPS Provinsi**:
- **Berbasis Teknologi Standar & Ringan**: Dibangun menggunakan PHP 8.3 (Laravel), database MySQL/MariaDB, dan antarmuka web responsif (Tailwind CSS + Alpine.js + Chart.js) yang dapat berjalan di server lokal maupun *shared hosting* standar.
- **Konfigurasi Fleksibel Tanpa Ubah Kode**: Nama kegiatan, tahun, bobot Nilai Tim vs Organik, dan publikasi nilai ke mitra dapat diatur langsung melalui menu Admin.
- **Impor/Ekspor Massal Berbasis Template Excel**: Satker lain cukup mengunggah daftar mitra dan penugasan tim menggunakan template `.xlsx` yang sudah disediakan di dalam aplikasi.

---

### 7. Sumber Daya
1. **Sumber Daya Manusia (SDM)**:
   - Tim Pengembang / Pranata Komputer / Pegawai Organik BPS (perancangan sistem, konfigurasi server, dan administrasi kegiatan).
   - Pegawai Organik BPS (sebagai penilai konfirmasi, pemberi Flag, dan penetap Grade A–E).
   - Mitra Statistik (PML & PPL) sebagai pengguna aktif evaluasi lapangan.
2. **Perangkat Lunak & Infrastruktur**:
   - Web Server (Apache/Nginx + PHP 8.3 + MySQL/MariaDB).
   - Aplikasi Web KINTRA BPS dan Aplikasi Mobile Android (`kintra-mobile.apk`).
   - Perangkat komputer/laptop untuk Admin/Organik dan smartphone Android/browser untuk petugas lapangan.
3. **Anggaran**:
   - Dikembangkan secara internal menggunakan perangkat lunak sumber terbuka (*open-source*) tanpa biaya lisensi aplikasi berbayar, hanya memanfaatkan infrastruktur server/hosting yang telah tersedia di satker.

---

### 8. Dampak Penerapan Inovasi
- **Efisiensi Waktu & Tenaga**: Rekapitulasi nilai, pemantauan progres kecamatan, dan pembuatan laporan Excel/CSV/PDF berjalan otomatis dan instan.
- **Kualitas Penilaian Lebih Adil & Terkontrol**: Adanya deteksi *gap* ($\ge 10$ poin) antara Nilai Tim dan Organik serta penguncian status **Final** mencegah manipulasi atau perubahan nilai sepihak.
- **Pembinaan Mitra Lebih Terarah**: Penanda kriteria terendah dan *Quick Tags* alasan evaluasi memudahkan penentuan materi pembinaan mitra sebelum kegiatan berikutnya.
- **Kualitas Rekrutmen Mitra Meningkat**: Basis data Grade A–E, Flag Rekomendasi Baik, dan Blacklist menjadi rujukan objektif dalam seleksi mitra survei prioritas.

---

### 9. Pedoman Penggunaan Inovasi (Ringkas)
1. **Persiapan Kegiatan (Admin / Organik BPS)**:
   - Masuk ke portal web KINTRA BPS (`Login` dengan akun Organik/Admin).
   - Buat kegiatan baru pada menu **Kegiatan Sensus & Survei**, atur tahun, status aktif, serta bobot Nilai Tim dan Nilai Organik (total 100%).
   - Unggah atau tambah biodata mitra pada menu **Biodata Mitra Petugas**, lalu bentuk kelompok PML–PPL per kecamatan pada menu **Penugasan Tim Lapangan**.
2. **Pelaksanaan Penilaian Tim (PML & PPL — Web / Android)**:
   - Mitra masuk menggunakan akun terdaftar (atau melalui aplikasi `kintra-mobile.apk`).
   - Pilih tugas penilaian pada **Dashboard Mitra**, isi skor 5 kriteria (70–100) dengan panduan strata nilai (*Kurang* s.d. *Sangat Baik*), pilih *Quick Tags*, isi alasan evaluasi, lalu klik **Simpan Draft** atau **Finalisasi Nilai**.
3. **Konfirmasi, Flag & Grade (Organik BPS)**:
   - Buka menu **Penilaian Mitra**, pilih petugas, tinjau nilai tim, lalu isi skor 5 kriteria Organik BPS.
   - Pilih **Flag Kinerja** (*Rekomendasi Baik / Reguler-Netral / Blacklist BPS*) beserta alasannya (wajib diisi).
   - Tetapkan **Grade Petugas (A–E)** (dapat dibantu dengan Kalkulator Bantu Grade), pilih *Quick Tags*, isi catatan evaluasi, lalu **Finalisasi & Simpan**.
4. **Monitoring, Rekap & Ekspor**:
   - Pantau progres kecamatan, prioritas tim tertinggal, selisih/gap, dan tren kinerja pada menu **Dashboard**.
   - Gunakan menu **Rekap & Penilaian** untuk melakukan multi-filter, membuka/menutup publikasi nilai ke mitra, serta mengekspor laporan **Excel (.xlsx), CSV (.csv), atau Cetak/PDF** (Rekap Nilai Akhir, Per Kecamatan, atau Per Tim).

---

### 10. Bukti Pendukung Lainnya
Dokumen dan artefak teknis yang dapat dilampirkan sebagai bukti dukung fisik/digital:
1. **Tautan Aplikasi Web & Mobile**:
   - URL Portal Web KINTRA BPS (halaman Login, Dashboard Monitoring, Form Penilaian, Rekapitulasi, dan Audit Log).
   - File installer aplikasi Android (`kintra-mobile.apk`) dan halaman pratinjau `/mobile`.
2. **Bahan Paparan / Sosialisasi**:
   - File presentasi [Presentasi_KINTRA_BPS.pptx](file:///c:/laragon/www/kintra/Presentasi_KINTRA_BPS.pptx).
3. **Tangkapan Layar (*Screenshot*) Sistem**:
   - Dashboard Monitoring Progres per Kecamatan & Daftar Prioritas Tim.
   - Form Penilaian 5 Kriteria dengan 5 Strata Nilai, Flag Wajib, dan Penetapan Grade A–E.
   - Matriks Rekapitulasi Nilai, Indikator Selisih/Gap, Tren Kinerja Lintas Tahun, dan Audit Log.
4. **Contoh Output Laporan**:
   - File hasil ekspor **Excel (`.xlsx`)** dan **PDF/Cetak** Rekap Nilai Akhir, Rekap Per Kecamatan, dan Rekap Per Tim.
5. **Dokumentasi Teknis & Basis Data**:
   - Struktur skema database (`database_kintra.sql` & file migrasi Laravel) serta panduan deployment.
