<?php
require_once __DIR__ . '/../includes/auth.php';
// "Booking Saya" memakai halaman riwayat dengan filter booking aktif
redirect('user/history.php?status=active');
