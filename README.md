# Travana — Explore · Stay · Enjoy

Aplikasi web full-stack untuk **booking glamping** (proyek UAS Pemrograman Web, **Kelas B**: penyedia wisata glamping)
dengan tiga role: User, Staff, Admin.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8 native (PDO, session) |
| Database | MySQL / MariaDB (`travana_db`) |
| Frontend | HTML, CSS, JavaScript, Bootstrap 5 |
| Grafik | Chart.js |
| Server lokal | XAMPP (Apache + MySQL) |
| Version control | Git & GitHub |
| Pembayaran | Simulasi (dummy) |

## Cara menjalankan (XAMPP)

1. Salin folder proyek ke `htdocs/travana`.
2. Nyalakan Apache dan MySQL, buka `http://localhost/phpmyadmin`.
3. Import berurutan dari folder `database/`:
   1. `travana_db.sql`
   2. `update_booking.sql`, `update_detail.sql`, `update_payment.sql`, `update_profile.sql`
   3. `update_handover.sql`, `update_articles.sql`, `update_payment_verification.sql`, `update_booking_management.sql`
   4. `update_edit_profile.sql`, `update_contact.sql`, `update_destinations.sql`

   (`update_hapus_sewa_alat.sql` **tidak** diimpor: skrip itu menghapus data booking sewa alat, layanan Kelas A yang tidak dipakai di versi ini.)
4. Buka `http://localhost/travana/public/index.php`.
5. Koneksi database ada di `config/database.php` (default XAMPP: user `root`, tanpa password).

## Akun demo

| Role | Email | Password |
|---|---|---|
| Admin | admin@demo.test | Admin#2026 |
| Staff | staff@demo.test | Staff#2026 |
| User | user@demo.test | User#2026 |

Password disimpan dalam bentuk hash (`password_hash`) lewat seed database.

## Fitur

**Pengunjung / User**
- Beranda, destinasi glamping (filter, detail, galeri), artikel, Tentang Kami, FAQ, Hubungi Kami
- Register dan login (email + password)
- Booking glamping dengan cek kamar per rentang tanggal dan pilihan asuransi
- Pembayaran dummy (transfer bank, e-wallet, QRIS) dengan batas waktu 60 menit; customer mengunggah bukti pembayaran, lalu booking dikonfirmasi setelah admin memverifikasi
- Cek booking tanpa login: kode booking + email/telepon, tampil kartu/QR dummy dan checklist serah terima
- Dashboard: riwayat, status, pembatalan, edit profil

**Staff**
- Dashboard: transaksi hari ini, booking aktif, pembatalan menunggu, pendapatan dummy, tabel transaksi
- Transaksi: pencarian, filter jenis dan status, pagination, konfirmasi/selesaikan booking
- Terima/tolak pembatalan (stok dilepas dan catatan refund otomatis jika diterima), filter per status
- CRUD jenis kamar dan unit kamar (unit yang belum pernah dipesan bisa dihapus)
- CRUD artikel (minimal 3 artikel selalu tersedia)
- Serah terima: pengambilan/pengembalian, kondisi baik/rusak/hilang dan nilai ganti rugi, pencarian booking
- Export spreadsheet (.xlsx): transaksi, pembatalan, serah terima, unit kamar

**Admin**
- Semua fitur staff
- Manajemen akun admin, staff, user
- Manage Bookings: statistik, pencarian/filter, detail, konfirmasi (hanya jika pembayaran sudah Verified), tolak dengan alasan, tandai selesai
- Manage Payments: statistik, pencarian/filter, detail + bukti transfer, verify/reject (dengan alasan), riwayat transaksi
- Manage Destinations: tambah, edit (info, fasilitas, jam, foto utama, status), aktif/nonaktif/publish draft, hapus (hanya yang belum punya jenis kamar)
- Kelola Akun: pencarian, filter role/status, pagination
- Audit staff: filter pelaku, kata kunci, rentang tanggal, pagination (mencakup aktivitas export)
- Pesan Masuk: pesan dari formulir Hubungi Kami, dengan pencarian dan filter kategori
- Admin Profile: ubah data diri dan password
- Dashboard dengan data nyata: grafik booking/pembatalan 6 bulan terakhir, destinasi populer, notifikasi
- Laporan & Export: spreadsheet (.xlsx) per laporan atau **laporan lengkap multi-sheet** (ringkasan, booking, pembayaran,
  refund, pembatalan, serah terima, kamar, destinasi, akun, audit, pesan), dengan filter rentang tanggal.
  File bisa dibuka di Excel atau diimpor ke Google Sheets (File → Import → Upload)

## Aturan bisnis dan validasi

- Email register tidak boleh duplikat; password di-hash dan diverifikasi dengan `password_verify()`
- Tanggal selesai harus setelah tanggal mulai; tanggal mulai tidak boleh sudah lewat
- Ketersediaan dihitung per rentang tanggal (bukan hanya stok total): kamar tidak boleh double booking
- Total harga selalu dihitung di server
- Transaksi database dengan `FOR UPDATE` mencegah dua pemesanan bersamaan melebihi stok
- Booking yang tidak dibayar dalam 60 menit otomatis dibatalkan dan stok dilepas
- Pembatalan hanya untuk booking milik sendiri dan tidak bisa diproses dua kali
- Refund (khusus glamping dengan asuransi): batal lebih dari 3 hari sebelum menginap = 100%, 3 hari atau kurang = 50%, tanpa asuransi = 0. Refund hanya dicatat, bukan transfer nyata
- Perlengkapan kamar yang rusak/hilang dicatat saat serah terima, dan penyewa wajib mengganti sesuai nilai ganti rugi
- Keamanan: session, prepared statement PDO, CSRF token, validasi input di server, proteksi halaman per role, validasi tipe dan ukuran file unggahan

## Struktur folder

```
travana/
├── config/        koneksi database
├── includes/      header, navbar, sidebar, footer, auth, helpers, logika booking, export.php (penulis .xlsx), reports.php (data laporan)
├── assets/        css, js, images, uploads
├── public/        halaman publik (beranda, destinasi, artikel, cek booking, tentang, faq, kontak, login)
├── user/          halaman user (booking, pembayaran, riwayat, pembatalan, profil)
├── staff/         halaman staff
├── admin/         halaman admin
├── actions/       pemrosesan form (POST)
└── database/      skema dan seed SQL
```

## Alur sistem

### Booking dan pembayaran

```mermaid
flowchart TD
    A[Pengunjung buka Travana] --> B{Sudah login?}
    B -- Belum --> C[Login / Register]
    C --> D
    B -- Sudah --> D[Pilih glamping dan jenis kamar]
    D --> E[Isi tanggal dan jumlah]
    E --> F{Stok/kamar tersedia pada rentang tanggal?}
    F -- Tidak --> G[Tampilkan tidak tersedia] --> E
    F -- Ya --> H[Hitung total di server]
    H --> I[Konfirmasi data penyewa]
    I --> J[Buat booking status pending + kode booking]
    J --> K[Pembayaran dummy max 60 menit]
    K -- Dibayar --> L[Status confirmed + QR dummy + checklist]
    K -- Lewat batas --> M[Status cancelled, stok dilepas]
```

### Pembatalan

```mermaid
flowchart TD
    A[User ajukan pembatalan] --> B[Status pending, refund dihitung]
    B --> C{Staff memutuskan}
    C -- Tolak --> D[Status rejected, booking tetap aktif]
    C -- Setuju --> E[Booking cancelled, stok dilepas, refund dicatat]
```

## ERD

```mermaid
erDiagram
    users ||--o{ bookings : membuat
    users ||--o{ cancellations : mengajukan
    users ||--o{ staff_logs : melakukan
    users ||--o{ articles : menulis
    destinations ||--o{ room_types : punya
    room_types ||--o{ rooms : punya
    insurance ||--o{ bookings : dipilih
    bookings ||--o{ booking_details : berisi
    bookings ||--o{ payments : dibayar
    bookings ||--o| cancellations : dibatalkan
    bookings ||--o{ handovers : serah_terima
    rooms ||--o{ booking_details : item_room
```

`booking_details.item_id` mengacu ke `rooms.id` (`item_type = room`) dan divalidasi di PHP, bukan foreign key biasa.
Tabel `categories` dan `equipment` adalah sisa skema layanan sewa alat (Kelas A) dan tidak dipakai di versi ini.

## Pemilihan AI

AI yang dipakai: **Claude (Anthropic)** sebagai asisten coding, dipakai untuk membantu menulis kode modul staff dan admin,
artikel, serah terima, dan dokumentasi ini. Seluruh kode ditinjau dan diuji oleh anggota kelompok.

## Jobdesk anggota

| Anggota | Tanggung jawab |
|---|---|
| Athaya Alifia Zahra | Database awal, login/register, booking glamping + asuransi, pembayaran user, dashboard user, profil dan ganti password, Tentang/FAQ/Kontak, login admin |
| Herlina Dwi Septiana | Tampilan dan tema (UI/UX), logo, artikel, cek booking, modul staff, portal admin (destinasi, booking, verifikasi pembayaran, akun, audit, pesan, laporan export), pengujian, dokumentasi, deployment |

## Deployment

- URL web live: _isi setelah deploy_
- Repository: https://github.com/athayaalifiaa/Travana
- Branch yang dinilai: `main`
