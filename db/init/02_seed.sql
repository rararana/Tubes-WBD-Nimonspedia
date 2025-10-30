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

-- ==========================================================
-- SAMPLE DATA FOR USERS (Password: password123)
-- ==========================================================
INSERT INTO users (email, password, role, name, address, balance) VALUES 
('seller1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SELLER', 'John Seller', 'Jl. Seller No. 1, Jakarta', 0),
('buyer1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BUYER', 'Jane Buyer', 'Jl. Buyer No. 1, Jakarta', 1000000)
ON CONFLICT (email) DO NOTHING;