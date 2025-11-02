-- ==========================================================
-- SAMPLE DATA FOR CATEGORIES
-- ==========================================================
INSERT INTO categories (name) VALUES 
('Elektronik'),
('Fashion'),
('Makanan & Minuman'),
('Buku & Hobi'),
('Olahraga'),
('Kecantikan'),
('Rumah Tangga'),
('Otomotif'),
('Kesehatan'),
('Mainan & Anak')
ON CONFLICT (name) DO NOTHING;