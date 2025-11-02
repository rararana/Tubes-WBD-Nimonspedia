# Nimon - E-Commerce Platform

## Deskripsi Aplikasi Web

**Nimon** adalah platform e-commerce modern yang memungkinkan pengguna untuk berbelanja produk dari berbagai toko online. Aplikasi ini dibangun menggunakan teknologi web terkini dengan arsitektur client-server, menerapkan konsep MVC (Model-View-Controller), dan mengintegrasikan sistem pencarian canggih menggunakan MeiliSearch.

### Fitur Utama:

#### Untuk Buyer (Pembeli):

- **Autentikasi Pengguna**: Register, login, dan logout dengan sistem session yang aman
- **Product Discovery**: Pencarian produk dengan fuzzy search dan typo tolerance
- **Filter & Sort**: Filter produk berdasarkan kategori, harga, dan sorting berbagai kriteria
- **Keranjang Belanja**: Manajemen keranjang belanja dengan update quantity real-time
- **Checkout**: Proses checkout dengan validasi balance dan pengiriman
- **Order History**: Melihat riwayat pembelian dengan filter status order
- **Manajemen Profil**: Update informasi profil, password, dan top-up balance
- **Konfirmasi Penerimaan**: Konfirmasi penerimaan barang setelah delivery

#### Untuk Seller (Penjual):

- **Dashboard Toko**: Overview statistik penjualan dan produk
- **Manajemen Produk**: CRUD produk dengan upload gambar dan kategori
- **Order Management**: Approve/reject order, update status pengiriman
- **Store Profile**: Manajemen informasi toko dan logo

### Teknologi yang Digunakan:

- **Backend**: PHP 8.x (Vanilla, tanpa framework)
- **Database**: PostgreSQL 15
- **Search Engine**: MeiliSearch (untuk fuzzy search)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Container**: Docker & Docker Compose
- **Web Server**: Apache dengan mod_rewrite

---

## Daftar Requirement

### Software Requirements:

- **Docker**: v20.10 atau lebih baru
- **Docker Compose**: v2.0 atau lebih baru
- **Browser Modern**: Chrome, Firefox, Safari, atau Edge (versi terbaru)
- **Git**: untuk clone repository

### System Requirements:

- **RAM**: Minimal 4GB (8GB recommended)
- **Storage**: Minimal 2GB free space
- **OS**: Windows, macOS, atau Linux
- **Port**: 8080 (web), 5432 (postgres), 7700 (meilisearch) harus tersedia

### PHP Extensions (sudah included dalam Docker):

- PDO & PDO_PGSQL
- GD (untuk image processing)
- MBString
- JSON
- Session

### Dependencies (Composer):

```json
{
  "meilisearch/meilisearch-php": "^1.0",
  "guzzlehttp/guzzle": "^7.0",
  "php-http/guzzle7-adapter": "^1.0"
}
```

---

## Cara Instalasi

### 1. Clone Repository

```bash
git clone <repository-url>
cd milestone-1-tugas-besar-if-3110-web-based-development-k01-09
```

### 2. Build Docker Images

```bash
docker-compose build
```

### 3. Start Services

```bash
docker-compose up -d
```

### 4. Verify Services

Pastikan semua container berjalan dengan baik:

```bash
docker-compose ps
```

Anda harus melihat 3 services running:

- `nimon-php` (PHP application)
- `nimon-db` (PostgreSQL database)
- `nimon-meilisearch` (MeiliSearch engine)

### 5. Initialize Database

Database akan otomatis di-initialize dengan schema dan seed data saat pertama kali container dijalankan.

### 6. Sync MeiliSearch (Optional)

Untuk mengisi MeiliSearch index dengan data produk:

```bash
docker exec nimon-php php /var/www/html/src/utils/sync-meilisearch.php
```

---

## Cara Menjalankan Server

### Start Server

```bash
docker-compose up -d
```

### Stop Server

```bash
docker-compose down
```

### Restart Server

```bash
docker-compose restart
```

### View Logs

```bash
# Semua services
docker-compose logs -f

# PHP only
docker-compose logs -f php

# Database only
docker-compose logs -f db
```

### Access Application

Setelah server berjalan, buka browser dan akses:

- **Main Application**: http://localhost:8080/
- **MeiliSearch Dashboard**: http://localhost:7700/ (API Key: masterKey)

### Default Test Accounts

**Buyer Account:**

- Email: `buyer@test.com`
- Password: `password123`

**Seller Account:**

- Email: `seller@test.com`
- Password: `password123`

---

## Tangkapan Layar Aplikasi

### 1. Landing Page / Home

![Landing Page](docs/screenshots/landing-page.png)
_Halaman utama menampilkan produk featured dan kategori_

### 2. Login Page

![Login Page](docs/screenshots/login.png)
_Halaman login untuk buyer dan seller_

### 3. Register Page

![Register Page](docs/screenshots/register.png)
_Form registrasi pengguna baru dengan validasi_

### 4. Product Discovery

![Product Discovery](docs/screenshots/product-discovery.png)
_Halaman pencarian produk dengan filter dan sort_

### 5. Product Detail

![Product Detail](docs/screenshots/product-detail.png)
_Detail produk dengan informasi lengkap dan add to cart_

### 6. Shopping Cart

![Shopping Cart](docs/screenshots/cart.png)
_Keranjang belanja dengan update quantity dan remove items_

### 7. Checkout

![Checkout](docs/screenshots/checkout.png)
_Halaman checkout dengan form alamat pengiriman_

### 8. Order History (Buyer)

![Order History](docs/screenshots/order-history.png)
_Riwayat pembelian dengan filter status_

### 9. Profile Management

![Profile](docs/screenshots/profile.png)
_Manajemen profil pengguna dan top-up balance_

### 10. Seller Dashboard

![Seller Dashboard](docs/screenshots/seller-dashboard.png)
_Dashboard toko dengan statistik penjualan_

### 11. Product Management (Seller)

![Product Management](docs/screenshots/product-management.png)
_CRUD produk untuk seller_

### 12. Order Management (Seller)

![Order Management](docs/screenshots/order-management.png)
_Manajemen order masuk untuk seller_

---

## Pembagian Tugas

### Server-side (PHP)

#### Authentication & User Management

- **Login**: 13523003
- **Register**: 13523003
- **Session Management**: 13523003
- **Profile Update**: 13523007
- **Password Reset**: 13523007

#### Product Management

- **Product CRUD**: 13523015
- **Product Search & Filter**: 13523003, 13523007
- **MeiliSearch Integration**: 13523003

#### Shopping & Order

- **Cart Management**: 13523003
- **Checkout Process**: 13523003
- **Order Creation**: 13523003
- **Order History (Buyer)**: 13523003
- **Order Management (Seller)**: 13523015

#### Store Management

- **Store Profile**: 13523015
- **Store Dashboard**: 13523015
- **Store Statistics**: 13523015

#### Balance & Payment

- **Balance Management**: 13523007
- **Top-up Balance**: 13523007

### Client-side (HTML, CSS, JS)

#### Pages & Layout

- **Landing Page**: 13523003
- **Login Page**: 13523003
- **Register Page**: 13523003
- **Navigation Bar**: 13523003
- **Footer**: 13523003

#### Product Pages

- **Product Discovery**: 13523007
- **Product Detail**: 13523007
- **Product Management (Seller)**: 13523015
- **Store Page**: 13523007

#### Shopping Experience

- **Shopping Cart**: 13523003
- **Checkout Page**: 13523003
- **Order History**: 13523003
- **Order Management (Seller)**: 13523015

#### User Interface

- **Profile Page**: 13523007
- **Seller Dashboard**: 13523015
- **Responsive Design**: 13523007
- **Form Validation**: 13523003
- **Cart Badge & Real-time Updates**: 13523003

#### JavaScript Functionality

- **AJAX Requests**: 13523003, 13523007, 13523015
- **Dynamic Content Loading**: 13523003
- **Search & Filter Logic**: 13523003, 13523008
- **Modal Components**: 13523003, 13523007, 13523015
- **Image Upload Preview**: 13523003

---

## 📁 Struktur Proyek

```
milestone-1-tugas-besar-if-3110-web-based-development-k01-09/
├── docker-compose.yml          # Docker orchestration
├── Dockerfile                  # PHP container configuration
├── README.md                   # Dokumentasi proyek
├── db/
│   └── init/
│       ├── 01_schema.sql      # Database schema
│       └── 02_seed.sql        # Seed data
└── php/
    ├── composer.json           # PHP dependencies
    ├── vendor/                 # Composer packages
    └── src/
        ├── .htaccess          # Apache rewrite rules
        ├── index.php          # Landing page
        ├── login.php          # Login page
        ├── register.php       # Registration page
        ├── product-discovery.php
        ├── product-detail.php
        ├── cart.php
        ├── checkout.php
        ├── order-history.php
        ├── profile.php
        ├── seller-dashboard.php
        ├── seller-product-management.php
        ├── order-management.php
        ├── api/               # REST API endpoints
        │   ├── auth/
        │   ├── products/
        │   ├── cart/
        │   ├── order/
        │   ├── stores/
        │   └── user/
        ├── components/        # Reusable components
        │   ├── header.php
        │   ├── navbar.php
        │   └── footer.php
        ├── config/           # Configuration files
        │   ├── config.php
        │   ├── database.php
        │   └── meilisearch.php
        ├── middleware/       # Authentication middleware
        │   └── AuthMiddleware.php
        ├── models/          # Data models
        │   ├── User.php
        │   ├── Product.php
        │   ├── Cart.php
        │   ├── Order.php
        │   ├── Store.php
        │   └── Balance.php
        ├── utils/           # Utility functions
        │   ├── auth.php
        │   ├── FileUpload.php
        │   └── sync-meilisearch.php
        └── public/
            ├── css/         # Stylesheets
            └── js/          # JavaScript files
```

---

## 🔧 Troubleshooting

### Port Already in Use

Jika port 8080 sudah digunakan, edit `docker-compose.yml`:

```yaml
ports:
  - "8081:80" # Ganti 8080 menjadi 8081
```

### Database Connection Error

```bash
docker-compose down -v
docker-compose up -d
```

### MeiliSearch Not Working

```bash
docker exec nimon-php php /var/www/html/src/utils/sync-meilisearch.php
```

### Clear Docker Cache

```bash
docker-compose down
docker system prune -a
docker-compose build --no-cache
docker-compose up -d
```

---

## 📚 API Documentation

### Authentication

- `POST /api/auth/login.php` - User login
- `POST /api/auth/register.php` - User registration
- `POST /api/auth/logout.php` - User logout
- `GET /api/auth/session.php` - Check session

### Products

- `GET /api/products/products.php` - Get all products (with search & filter)
- `GET /api/products/products.php?product_id={id}` - Get product detail
- `POST /api/products/products.php` - Create product (Seller)
- `PUT /api/products/products.php` - Update product (Seller)
- `DELETE /api/products/products.php?product_id={id}` - Delete product (Seller)

### Cart

- `GET /api/cart/cart.php` - Get cart items
- `POST /api/cart/cart.php` - Add to cart
- `PUT /api/cart/cart.php` - Update cart item
- `DELETE /api/cart/cart.php` - Remove from cart

### Orders

- `GET /api/order/order.php` - Get user orders
- `POST /api/order/order.php` - Create order
- `PUT /api/order/order.php` - Update order status

### User

- `GET /api/user/balance.php` - Get user balance
- `POST /api/user/balance.php` - Top-up balance
- `PUT /api/user/update-profile.php` - Update profile
- `PUT /api/user/update-password.php` - Change password

---

## License

This project is created for educational purposes as part of IF3110 Web-Based Development course assignment at Institut Teknologi Bandung.

---

## Kelompok K01-09

- **13523003** - Dave Daniell Yanni
- **13523007** - Ranashahira Reztaputri
- **13523015** - Maheswara Bayu Kaindra

---

## Acknowledgments

- IF3110 Web-Based Development Course Team
- Institut Teknologi Bandung
- All open-source libraries used in this project
