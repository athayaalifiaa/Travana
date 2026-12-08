USE travana_db;

-- Menghapus data booking sewa alat (booking glamping tidak tersentuh)
DELETE FROM payments      WHERE booking_id IN (SELECT id FROM bookings WHERE booking_type = 'equipment');
DELETE FROM cancellations WHERE booking_id IN (SELECT id FROM bookings WHERE booking_type = 'equipment');
DELETE FROM handovers     WHERE booking_id IN (SELECT id FROM bookings WHERE booking_type = 'equipment');
DELETE FROM bookings      WHERE booking_type = 'equipment';
