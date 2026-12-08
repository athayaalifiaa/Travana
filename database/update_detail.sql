USE travana_db;

ALTER TABLE destinations ADD COLUMN IF NOT EXISTS rating DECIMAL(2,1) NULL;

UPDATE destinations SET rating = 4.8 WHERE name = 'Pinus Hills Glamping';
UPDATE destinations SET rating = 4.7 WHERE name = 'Lake View Camp';
UPDATE destinations SET rating = 4.9 WHERE name = 'Bromo Sunrise Camp';

INSERT INTO destinations (name, location, description, facilities, address, image, rating)
SELECT 'Coral Beach Camp', 'Pesawaran, Lampung', 'Glamping di tepi pantai berpasir putih.',
       'Sarapan, BBQ, api unggun, parkir', 'Jl. Contoh Pantai No. 4, Pesawaran', 'pantai.jpg', 4.6
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM destinations WHERE name = 'Coral Beach Camp');

INSERT INTO room_types (destination_id, name, description, capacity, price_per_night, image)
SELECT d.id, 'Beach Dome', 'Dome menghadap laut.', 2, 650000, 'pantai-3.jpg'
FROM destinations d
WHERE d.name = 'Coral Beach Camp'
  AND NOT EXISTS (SELECT 1 FROM room_types WHERE destination_id = d.id);

INSERT INTO rooms (room_type_id, room_number)
SELECT rt.id, 'B-01'
FROM room_types rt
WHERE rt.name = 'Beach Dome'
  AND NOT EXISTS (SELECT 1 FROM rooms WHERE room_type_id = rt.id);
