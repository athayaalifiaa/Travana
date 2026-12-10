# Travana — Explore · Stay · Enjoy

Aplikasi web full-stack untuk **booking glamping** dengan tiga role: User, Staff, dan Admin
(proyek UAS Pemrograman Web). Pembayaran bersifat simulasi: user mengunggah bukti pembayaran,
lalu admin memverifikasinya.

> **Catatan:** modul sewa alat camping tidak termasuk fitur utama pada versi akhir. Halaman dan
> tabelnya masih ada di repository, tetapi tidak ditautkan dari menu.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8 native (PDO, session) |
| Database | MySQL / MariaDB (`travana_db`, 16 tabel) |
| Frontend | HTML, CSS, JavaScript, Bootstrap 5 |
| Grafik | Chart.js |
| Laporan | Export spreadsheet (.xlsx) |
| Server lokal | XAMPP (Apache + MySQL) |
| Version control | Git & GitHub |
| Pembayaran | Simulasi (dummy) + unggah bukti |

## Cara menjalankan (XAMPP)

1. Salin folder proyek ke `htdocs/travana`.
2. Nyalakan Apache dan MySQL, buka `http://localhost/phpmyadmin`.
3. Import berurutan dari folder `database/`:
   1. `travana_db.sql`
   2. `update_booking.sql`, `update_detail.sql`, `update_payment.sql`, `update_profile.sql`
   3. `update_handover.sql`, `update_articles.sql`, `update_payment_verification.sql`, `update_booking_management.sql`
   4. `update_edit_profile.sql`, `update_contact.sql`, `update_destinations.sql`

   (`update_hapus_sewa_alat.sql` **tidak** diimpor: skrip itu menghapus data booking sewa alat.)
4. Buka `http://localhost/travana/public/index.php`.
5. Koneksi database ada di `config/database.php` (default XAMPP: user `root`, tanpa password).

## Akun demo

| Role | Email | Password | Halaman login |
|---|---|---|---|
| Admin | admin@demo.test | Admin#2026 | `public/admin-login.php` |
| Staff | staff@demo.test | Staff#2026 | `public/admin-login.php` |
| User | user@demo.test | User#2026 | `public/login.php` |

Password disimpan dalam bentuk hash (`password_hash`) lewat seed database.

## Fitur

**Pengunjung**
- Beranda, destinasi glamping (filter, detail, galeri), artikel, Tentang Kami, FAQ (pencarian, filter kategori, accordion)
- Hubungi Kami: formulir kontak dengan validasi, pesan tersimpan di database
- Cek booking tanpa login: kode booking + email/telepon, tampil kartu/QR dummy dan checklist serah terima
- Register dan login (email + password)

**User**
- Booking glamping dengan cek kamar per rentang tanggal (maks. 30 malam), validasi jumlah tamu, dan pilihan asuransi
- Pembayaran dummy (transfer bank, e-wallet, QRIS) dengan batas waktu 60 menit: unggah bukti pembayaran,
  menunggu verifikasi admin, dan kirim ulang bukti jika ditolak
- Dashboard, riwayat booking dengan filter status, detail booking (dapat dicetak), pengajuan pembatalan
- Profil: foto profil (dengan pratinjau, ganti, hapus), tanggal lahir, jenis kelamin, ubah password

**Staff**
- Dashboard: transaksi hari ini, booking aktif, pembatalan menunggu, pendapatan dummy, tabel transaksi
- Transaksi: pencarian, filter jenis dan status, pagination, konfirmasi dan penyelesaian booking
- Terima/tolak pembatalan (stok dilepas dan catatan refund otomatis jika diterima)
- CRUD jenis kamar dan unit kamar, CRUD artikel (minimal 3 artikel selalu tersedia)
- Serah terima: pengambilan/pengembalian, kondisi baik/rusak/hilang, dan nilai ganti rugi
- Export spreadsheet (.xlsx): transaksi, pembatalan, serah terima, unit kamar

**Admin**
- Semua fitur staff
- Manage Payments: statistik (menunggu, berhasil, ditolak), lihat bukti transfer, verifikasi/tolak (alasan wajib),
  pemeriksaan kesesuaian nominal, riwayat transaksi pembayaran
- Manage Bookings: statistik, pencarian/filter, detail, konfirmasi (hanya jika pembayaran sudah terverifikasi),
  tolak dengan alasan, tandai selesai
- Manage Destinations: tambah, edit (info, fasilitas, jam check-in/out, foto utama, status Active/Inactive/Draft),
  hapus (hanya yang belum punya jenis kamar)
- Kelola akun admin, staff, user (pencarian, filter role/status, pagination)
- Audit staff: filter pelaku, kata kunci, rentang tanggal, pagination
- Pesan Masuk: pesan dari formulir kontak, dengan pencarian dan filter kategori
- Dashboard dengan data nyata: grafik booking/pembatalan 6 bulan terakhir dan destinasi populer
- Laporan & Export: spreadsheet (.xlsx) per laporan atau laporan lengkap multi-sheet, dengan filter rentang tanggal

## Aturan bisnis dan validasi

- Email register tidak boleh duplikat; password di-hash dan diverifikasi dengan `password_verify()`
- Tanggal selesai harus setelah tanggal mulai; tanggal mulai tidak boleh sudah lewat; durasi maksimal 30 malam
- Ketersediaan dihitung per rentang tanggal: kamar tidak boleh double booking
- Total harga selalu dihitung di server
- Transaksi database dengan `FOR UPDATE` mencegah dua pemesanan bersamaan dan pemrosesan ganda
- Booking yang tidak dibayar dalam 60 menit otomatis dibatalkan dan stok dilepas
- Pembayaran yang ditolak diberi waktu tambahan 60 menit untuk mengirim ulang bukti
- Verifikasi pembayaran dipisah dari konfirmasi booking; booking hanya bisa dikonfirmasi setelah pembayaran terverifikasi
- Pembatalan hanya untuk booking milik sendiri dan tidak bisa diproses dua kali
- Refund (khusus glamping dengan asuransi): batal lebih dari 3 hari sebelum menginap = 100%, 3 hari atau kurang = 50%,
  tanpa asuransi = 0. Refund hanya dicatat, bukan transfer nyata
- Booking yang ditolak admin setelah pembayaran diverifikasi dicatat sebagai refund penuh
- Barang rusak/hilang dicatat saat serah terima, penyewa wajib mengganti sesuai nilai ganti rugi
- Keamanan: session, prepared statement PDO, CSRF token, validasi input di server, proteksi halaman per role,
  validasi tipe dan ukuran file unggahan (foto dan bukti pembayaran)

## Struktur folder

```
travana/
├── config/        koneksi database
├── includes/      header, navbar, sidebar, footer, auth, helpers, logika booking, export.php, reports.php
├── assets/        css, js, images, uploads
├── public/        halaman publik (beranda, destinasi, artikel, tentang, FAQ, kontak, cek booking, login)
├── user/          halaman user (booking, pembayaran, riwayat, pembatalan, profil)
├── staff/         halaman staff
├── admin/         halaman admin
├── actions/       pemrosesan form (POST)
├── database/      skema dan seed SQL
└── docs/          laporan dan screenshot
```

## Alur sistem

### Booking dan pembayaran

```mermaid
flowchart TD
    A[Pengunjung buka Travana] --> B{Sudah login?}
    B -- Belum --> C[Login / Register]
    C --> D
    B -- Sudah --> D[Pilih glamping]
    D --> E[Isi tanggal dan jumlah]
    E --> F{Kamar tersedia pada rentang tanggal?}
    F -- Tidak --> G[Tampilkan tidak tersedia] --> E
    F -- Ya --> H[Hitung total di server]
    H --> I[Buat booking pending + kode booking]
    I --> J[User pilih metode dan unggah bukti, maks 60 menit]
    J --> K[Payment waiting]
    K --> L{Admin verifikasi}
    L -- Tolak --> M[Payment rejected, user kirim ulang +60 menit] --> K
    L -- Verifikasi --> N[Payment paid, booking dikonfirmasi]
    N --> O[Status confirmed + QR dummy + checklist]
    J -- Lewat batas --> P[Status cancelled, kamar dilepas]
```

### Pembatalan

```mermaid
flowchart TD
    A[User ajukan pembatalan] --> B[Status pending, refund dihitung]
    B --> C{Staff memutuskan}
    C -- Tolak --> D[Status rejected, booking tetap aktif]
    C -- Setuju --> E[Booking cancelled, kamar dilepas, refund dicatat]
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
    categories ||--o{ equipment : mengelompokkan
    insurance ||--o{ bookings : dipilih
    bookings ||--o{ booking_details : berisi
    bookings ||--o{ payments : dibayar
    payments ||--o{ payment_logs : riwayat
    bookings ||--o| cancellations : dibatalkan
    bookings ||--o{ handovers : serah_terima
    rooms ||--o{ booking_details : item_room
    equipment ||--o{ booking_details : item_equipment
    contact_messages
```

`booking_details.item_id` mengacu ke `rooms.id` atau `equipment.id` sesuai `item_type`
(divalidasi di PHP, bukan foreign key biasa).

## Pemilihan AI

AI yang dipakai: **Claude (Anthropic)** sebagai asisten coding dan dokumentasi. Seluruh kode ditinjau dan
diuji oleh anggota kelompok. [Tambahkan AI/tools lain yang dipakai anggota, atau hapus kalimat ini]

## Jobdesk anggota

> Isi sesuai pembagian kerja yang sebenarnya dan sudah disepakati kedua anggota.

| Anggota | Tanggung jawab |
|---|---|
| Athaya Alifia Zahra | Database, login/register, booking glamping, pembayaran, dashboard user, dashboard admin, [tambahkan sesuai kenyataan] |
| Herlina Dwi Septiana | Final UI/UX, laporan dan dokumentasi, deployment/hosting, pengujian, artikel, cek booking, dashboard staff, serah terima, [tambahkan sesuai kenyataan] |

## Deployment

- URL web live: _isi setelah deploy_
- Repository: https://github.com/athayaalifiaa/Travana
- Branch yang dinilai: `main`
- Dokumentasi: folder `docs/` (laporan PDF dan screenshot)
