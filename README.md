# SIP-SARPRAS

**Sistem Informasi Peminjaman Sarana dan Prasarana** kampus. Mahasiswa dan dosen mengajukan peminjaman ruangan (aula, auditorium, ruang rapat) dan alat (proyektor, kursi, sound system) secara daring. Sistem mencegah jadwal bentrok secara otomatis, admin menyetujui dan mencatat serah terima, dan pimpinan memantau pemakaian lewat laporan.

> Status: MVP (Minimum Viable Product)

---

## Masalah yang diselesaikan
- Peminjaman manual lewat kertas atau chat membuat jadwal ruangan dan alat **sering bentrok**.
- Tidak ada catatan siapa yang terakhir memakai barang dan bagaimana **kondisinya** saat dikembalikan.
- Pimpinan tidak punya **data pemakaian** untuk mengambil keputusan.

## Peran pengguna
| Peran | Yang bisa dilakukan |
|---|---|
| **Peminjam** (mahasiswa/dosen) | Melihat katalog dan kalender ketersediaan, mengajukan peminjaman, mengunduh bukti peminjaman (PDF + QR), membatalkan pengajuan |
| **Admin Sarpras** | Menyetujui/menolak pengajuan, serah terima dan pengembalian (pindai QR), mencatat kondisi barang, mengelola aset dan kategori |
| **Super Admin** | Semua hak Admin, ditambah mengelola akun: menambah akun, mengubah peran, menonaktifkan, membuka kunci, mereset kata sandi |
| **Pimpinan** | Melihat laporan pemakaian dan mengekspornya ke PDF |

## Fitur utama
1. **Katalog dan kalender ketersediaan.** Setiap aset memiliki kalender jadwal terisi (tanpa nama peminjam). Klik slot kosong untuk langsung mengajukan.
2. **Pengajuan anti-bentrok.** Sistem memeriksa bentrok jadwal ruangan, memberi jeda 30 menit antar peminjaman, dan menghitung stok alat dari *pemakaian puncak*. Bila bentrok, sistem menyarankan waktu alternatif. Pengajuan yang masuk bersamaan diproses satu per satu (database lock), sehingga dua orang tidak bisa memesan slot yang sama.
3. **Persetujuan admin.** Admin menyetujui atau menolak pengajuan disertai alasan. Peminjam menerima notifikasi.
4. **Serah terima dan pengembalian.** Admin memindai QR pada bukti peminjaman, lalu mencatat keterlambatan dan kondisi barang (baik / rusak ringan / rusak berat), lengkap dengan foto.
5. **Kadaluarsa otomatis.** Pengajuan yang tidak diproses atau tidak diambil diubah otomatis menjadi *Expired*.
6. **Laporan.** Ringkasan per bulan atau semester, grafik pemakaian per jam (07.00–21.00), riwayat kondisi barang, dan ekspor PDF.
7. **Keamanan.** Akun terkunci setelah salah kata sandi berulang kali, sesi berakhir otomatis, permintaan dibatasi (*rate limit*), dan akses dibatasi per peran.

## Alur status peminjaman
```
Pending ──setuju──> Approved ──serah terima──> Ongoing ──kembali──> Completed
   │                    │
   ├─tolak──> Rejected  └─tidak diambil──> Expired
   ├─batal──> Cancelled
   └─tidak diproses──> Expired
```

## Aturan bisnis
Semua angka dapat diubah di `config/sarpras.php`.

| Aturan | Nilai |
|---|---|
| Pengajuan paling lambat sebelum waktu mulai | 6 jam |
| Jam mulai/selesai harus kelipatan | 30 menit (contoh: 13.00, 13.30) |
| Jeda antar peminjaman aset yang sama | 30 menit |
| Jam layanan | 07.00–21.00 |
| Pending kadaluarsa setelah | 2 hari kerja, atau saat waktu mulai tiba |
| Batas waktu pengambilan setelah jadwal mulai | 60 menit |
| Akun terkunci setelah | 5 kali salah kata sandi, selama 15 menit |
| Sesi berakhir bila tidak aktif | 30 menit |
| Ukuran maksimal surat (PDF) dan foto | 2 MB |

## Teknologi
- **Backend:** Laravel 12 (PHP 8.2+)
- **Database:** SQLite
- **Tampilan:** Blade, Tailwind CSS, Plus Jakarta Sans
- **PDF dan QR:** barryvdh/laravel-dompdf, chillerlan/php-qrcode
- **Kalender dan pemindai QR:** FullCalendar, html5-qrcode
- **Penjadwal:** Laravel Scheduler (`bookings:expire` setiap 15 menit)

## Struktur penting
```
app/Services/AvailabilityService.php   # logika cek bentrok dan stok (satu sumber kebenaran)
app/Console/Commands/ExpireBookings.php
app/Http/Controllers/                  # Booking, Catalog, Report, Admin/*
config/sarpras.php                     # semua angka aturan bisnis
resources/views/                       # tampilan Blade
tests/Feature/                         # tes fitur
```

## Instalasi
Butuh PHP 8.2 atau lebih baru dan Composer.

```bash
git clone https://github.com/aysar987/SIP-SARPRAS.git
cd SIP-SARPRAS
bash setup.sh            # membuat proyek Laravel di ../sip-sarpras, memasang paket, dan mengisi data contoh
cd ../sip-sarpras
php artisan serve        # buka http://127.0.0.1:8000
php artisan schedule:work   # (terminal terpisah) menjalankan kadaluarsa otomatis
```

Akun contoh dari seeder (kata sandi: `password`):

| Peran | Login |
|---|---|
| Peminjam | `andi@sarpras.test` |
| Admin Sarpras | `admin@sarpras.test` |
| Super Admin | `superadmin@sarpras.test` |
| Pimpinan | `pimpinan@sarpras.test` |

> Ganti semua kata sandi contoh sebelum aplikasi dipakai di luar komputer lokal.

## Pengujian
```bash
php artisan test
```
Tes mencakup alur peminjaman, anti-bentrok, stok pemakaian puncak, kadaluarsa, kelola aset dan akun, laporan, batas waktu pengajuan, kelipatan 30 menit, *rate limit*, dan halaman error.
