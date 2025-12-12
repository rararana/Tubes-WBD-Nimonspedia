# Nimonspedia - E-Commerce Platform (Milestone 2)

<p align="center">
<img width="678" height="183" alt="Frame 2 (3)" src="https://github.com/user-attachments/assets/2bd53267-5711-49e8-9fdb-91de26929298" />
</p>

## Overview

**Nimonspedia** adalah platform e-commerce modern yang mengintegrasikan fitur real-time auction, chat buyer-seller, admin dashboard, dan push notifications. Aplikasi ini dibangun dengan arsitektur hybrid: **PHP legacy pages** untuk fitur dasar e-commerce, **Node.js backend** untuk WebSocket dan admin API, **React SPA** untuk auction/chat/admin interface, dan **Nginx** sebagai reverse proxy yang menyatukan semua layanan.

### Arsitektur Milestone 2

┌─────────────────────────────────────────────────────────────────┐
│ Nginx Reverse Proxy │
│ (http://localhost:80) │
└────────┬───────────────┬──────────────┬──────────────┬──────────┘
│ │ │ │
┌────▼────┐ ┌────▼─────┐ ┌────▼─────┐ ┌────▼─────┐
│ PHP │ │ Node.js │ │ React │ │PostgreSQL│
│ Apache │ │ Express │ │ Vite │ │ DB │
│ Legacy │ │ Socket.IO│ │ SPA │ └──────────┘
│ Pages │ │ Push API │ │ │
└─────────┘ └──────────┘ └──────────┘
│ │ │
└───────────────┴──────────────┘
│
┌──────▼──────┐
│ MeiliSearch │ (Search Engine)
└─────────────┘
┌──────▼──────┐
│ Redis │ (Session Store)
└─────────────┘

---

## Services & Ports

| Service         | Container Name    | Host Port | Internal Port | Description                              |
| --------------- | ----------------- | --------- | ------------- | ---------------------------------------- |
| **Nginx**       | nimon-nginx       | 80        | 80            | Reverse proxy & routing                  |
| **PHP**         | nimon-php         | -         | 80            | PHP backend (Apache) - legacy pages      |
| **Node.js**     | nimon-node        | -         | 3000          | WebSocket, Admin API, Push Notifications |
| **React**       | nimon-client-dev  | 5173      | 5173          | Vite dev server (hot reload)             |
| **PostgreSQL**  | nimon-postgres    | 5433      | 5432          | Database                                 |
| **MeiliSearch** | nimon-meilisearch | 7700      | 7700          | Search engine                            |
| **Redis**       | nimon-redis       | 6379      | 6379          | Session store                            |

**Access Point**: http://localhost (all services routed through Nginx)

---

## Fitur Utama

### 1. Buyer Features

- **Product Discovery** (PHP): Browse, search (MeiliSearch), filter, sort products
- **Shopping Cart & Checkout** (PHP): Add to cart, validate balance, place orders
- **Auction Bidding** (React SPA): Real-time auction list, bid on items, live updates via WebSocket
- **Real-Time Chat** (React SPA): Chat with sellers, message history, typing indicators
- **Order History** (PHP): View orders, confirm receipt
- **Profile Management** (PHP): Update profile, change password, top-up balance
- **Push Notifications**: Receive notifications for new messages, outbid alerts, order updates (Web Push + Service Worker)

### 2. Seller Features

- **Dashboard** (PHP): Sales statistics, product overview
- **Product Management** (PHP): CRUD products with image upload
- **Order Management** (PHP): Approve/reject orders, update shipping status
- **Auction Management** (PHP): Create and manage auctions
- **Store Profile** (PHP): Manage store information and logo

### 3. Admin Features

- **Admin Dashboard** (React SPA): Global system management
- **Feature Flags Control** (React SPA + Node.js API):
  - Manage global feature flags (`chat_enabled`, `auction_enabled`, `checkout_enabled`)
  - Per-user feature access control
  - Server-side enforcement (PHP & Node.js)
- **JWT Authentication**: Admin uses separate JWT-based auth (not PHP sessions)

### 4. Feature Flags System

- **Storage**: PostgreSQL table user_feature_access
- **Enforcement**: Server-side checks before processing requests
- **Granularity**: Global flags (user_id = NULL) or per-user flags
- **Features**: `chat_enabled`, `auction_enabled`, checkout_enabled

### 5. Push Notifications

- **Technology**: Web Push API + Service Worker
- **Notifications**:
  - Chat: New messages when recipient not in chat room
  - Auction: Outbid alerts, win notifications, ending soon reminders
  - Order: Status change notifications (approved, shipped, delivered)
- **Requirements**: HTTPS or localhost, browser permission, VAPID keys configured
- **Service Worker**: /service-worker.js (auto-registered on settings page)

---

## Prerequisites

- **Docker**: v20.10 or newer
- **Docker Compose**: v2.0 or newer (or docker-compose legacy)
- **Modern Browser**: Chrome, Firefox, Edge, Safari (latest versions)
- **Git**: To clone repository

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

json
{
"meilisearch/meilisearch-php": "^1.0",
"guzzlehttp/guzzle": "^7.0",
"php-http/guzzle7-adapter": "^1.0"
}

---

## Cara Instalasi

### 1. Clone Repository

bash
git clone <repository-url>
cd milestone-1-tugas-besar-if-3110-web-based-development-k01-09

### 2. Build Docker Images

bash
docker-compose build

### 3. Start Services

bash
docker-compose up -d

### 4. Verify Services

Pastikan semua container berjalan dengan baik:

bash
docker-compose ps

Anda harus melihat 3 services running:

- nimon-php (PHP application)
- nimon-db (PostgreSQL database)
- nimon-meilisearch (MeiliSearch engine)

### 5. Initialize Database

Database akan otomatis di-initialize dengan schema dan seed data saat pertama kali container dijalankan.

### 6. Sync MeiliSearch (Optional)

Untuk mengisi MeiliSearch index dengan data produk:

bash
docker exec nimon-php php /var/www/html/src/utils/sync-meilisearch.php

---

## Cara Menjalankan Server

### Start Server

bash
docker-compose up -d

### Stop Server

bash
docker-compose down

### Restart Server

bash
docker-compose restart

### View Logs

bash

# Semua services

docker-compose logs -f

# PHP only

docker-compose logs -f php

# Database only

docker-compose logs -f db

### Access Application

Setelah server berjalan, buka browser dan akses:

- **Main Application**: http://localhost:8080/
- **MeiliSearch Dashboard**: http://localhost:7700/ (API Key: masterKey)

### Default Test Accounts

**Buyer Account:**

- Email: buyer@test.com
- Password: password123

**Seller Account:**

- Email: seller@test.com
- Password: password123

---

## Tangkapan Layar Aplikasi

### 1. Landing Page / Home

![Landing Page](docs/screenshots/landing-page.png)
Halaman utama menampilkan produk featured dan kategori

### 2. Login Page

![Login Page](docs/screenshots/login.png)
Halaman login untuk buyer dan seller

### 3. Register Page

![Register Page](docs/screenshots/register.png)
Form registrasi pengguna baru dengan validasi

### 4. Product Discovery

![Product Discovery](docs/screenshots/product-discovery.png)
Halaman pencarian produk dengan filter dan sort

### 5. Product Detail

![Product Detail](docs/screenshots/product-detail.png)
Detail produk dengan informasi lengkap dan add to cart

### 6. Shopping Cart

![Shopping Cart](docs/screenshots/cart.png)
Keranjang belanja dengan update quantity dan remove items

### 7. Checkout

![Checkout](docs/screenshots/checkout.png)
Halaman checkout dengan form alamat pengiriman

### 8. Order History (Buyer)

![Order History](docs/screenshots/order-history.png)
Riwayat pembelian dengan filter status

### 9. Profile Management

![Profile](docs/screenshots/profile.png)
Manajemen profil pengguna dan top-up balance

### 10. Seller Dashboard

![Seller Dashboard](docs/screenshots/seller-dashboard.png)
Dashboard toko dengan statistik penjualan

### 11. Product Management (Seller)

![Product Management](docs/screenshots/product-management.png)
CRUD produk untuk seller

### 12. Order Management (Seller)

![Order Management](docs/screenshots/order-management.png)
Manajemen order masuk untuk seller

---

## Tangkapan Layar Google Lighthouse

### 1. Landing Page / Home

<img width="1366" height="768" alt="Screenshot 2025-11-02 152931" src="https://github.com/user-attachments/assets/a839d23c-b8c5-4dd4-a5c5-30da3f8c44d9" />

### 2. Login Page

<img width="1366" height="768" alt="Screenshot 2025-11-02 173501" src="https://github.com/user-attachments/assets/36c0075f-167e-4a9e-88e8-79dff466b17c" />

### 3. Register Page

<img width="1366" height="768" alt="Screenshot 2025-11-02 173552" src="https://github.com/user-attachments/assets/c63161c8-f7e5-4104-ad2b-f38f77ab458c" />

### 4. Product Discovery

#### Sebelum perubahan:

<img width="1366" height="768" alt="Screenshot 2025-11-03 123329" src="https://github.com/user-attachments/assets/50c652df-3f0f-42af-a267-6ca9779478bd" /> <br />

#### Setelah perubahan:

<img width="1366" height="768" alt="Screenshot 2025-11-03 185940" src="https://github.com/user-attachments/assets/896830fb-1d37-4aaf-bb8e-509510215a9e" />
Perubahan yang dilakukan: Penambahan logic untuk mengatur ukuran thumbnail gambar produk, mengubah warna background agar lebih kontras dengan warna card, memperbesar ukuran slider thumb pada pengaturan range harga, dan menambahkan label pada elemen input.

### 5. Product Detail

<img width="1366" height="768" alt="Screenshot 2025-11-03 212044" src="https://github.com/user-attachments/assets/1b180399-62d5-4bea-a034-9988fefc9ca3" />

### 6. Shopping Cart

<img width="1366" height="768" alt="Screenshot 2025-11-04 055727" src="https://github.com/user-attachments/assets/921ab72c-ea00-4949-9736-c4a693220d1b" />

### 7. Checkout

<img width="1366" height="768" alt="Screenshot 2025-11-04 062350" src="https://github.com/us
