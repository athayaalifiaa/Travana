USE travana_db;

-- Isi artikel yang lebih lengkap (minimal 3 artikel informatif)
UPDATE articles SET title = 'Tips Memilih Tenda untuk Pemula', slug = 'tips-memilih-tenda-untuk-pemula',
content = 'Memilih tenda pertama sering membingungkan. Mulai dari kapasitas: pilih tenda yang satu orang lebih besar dari jumlah penghuni supaya barang bawaan muat. Perhatikan juga lapisan flysheet dan nilai tahan air, karena hujan di gunung datang tiba-tiba.\n\nTenda dome mudah dipasang dan cocok untuk pemula. Periksa rangka, resleting, dan pasak sebelum berangkat. Kalau belum yakin, menyewa dulu adalah cara hemat untuk mencoba beberapa tipe sebelum membeli.'
WHERE slug IN ('tips-glamping-untuk-pemula', 'tips-memilih-tenda-untuk-pemula');

UPDATE articles SET title = 'Checklist Alat Camping', slug = 'checklist-alat-camping',
content = 'Sebelum berangkat, pastikan perlengkapan berikut sudah masuk tas: tenda dan pasak, sleeping bag, matras, lampu atau headlamp, kompor portable dengan gas cadangan, set masak, jas hujan, dan obat pribadi.\n\nTambahkan power bank, korek, dan kantong sampah. Cek ulang daftar ini sehari sebelum berangkat. Semua alat di atas bisa disewa di Travana per hari sehingga kamu tidak perlu membeli untuk sekali pakai.'
WHERE slug IN ('perlengkapan-camping-wajib', 'checklist-alat-camping');

UPDATE articles SET title = 'Glamping Minimalis: Nyaman Tanpa Ribet', slug = 'glamping-minimalis',
content = 'Glamping menggabungkan suasana alam dengan kenyamanan penginapan. Kamu tetap tidur di tenda atau dome, tetapi dengan kasur, listrik, dan kamar mandi yang terjaga.\n\nUntuk gaya minimalis, bawa pakaian berlapis, satu tas kecil, dan nikmati fasilitas yang sudah disediakan. Pilih asuransi pembatalan saat booking supaya kamu bisa mendapat refund jika rencana berubah.'
WHERE slug IN ('cara-merawat-tenda', 'glamping-minimalis');
