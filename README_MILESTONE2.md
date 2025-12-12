# Nimonspedia - E-Commerce Platform (Milestone 2)

<p align="center">
<img width="678" height="183" alt="Frame 2 (3)" src="https://github.com/user-attachments/assets/2bd53267-5711-49e8-9fdb-91de26929298" />
</p>

## Overview

**Nimonspedia** adalah platform e-commerce modern yang mengintegrasikan fitur real-time auction, chat buyer-seller, admin dashboard, dan push notifications. Aplikasi ini dibangun dengan arsitektur hybrid: **PHP legacy pages** untuk fitur dasar e-commerce, **Node.js backend** untuk WebSocket dan admin API, **React SPA** untuk auction/chat/admin interface, dan **Nginx** sebagai reverse proxy yang menyatukan semua layanan.

### Arsitektur Milestone 2

```
┌─────────────────────────────────────────────────────────────────┐
│                      Nginx Reverse Proxy                        │
│                      (http://localhost:80)                      │
└────────┬───────────────┬──────────────┬──────────────┬──────────┘
         │               │              │              │
    ┌────▼────┐    ┌────▼─────┐  ┌────▼─────┐  ┌────▼─────┐
    │   PHP   │    │  Node.js │  │  React   │  │PostgreSQL│
    │ Apache  │    │  Express │  │   Vite   │  │    DB    │
    │ Legacy  │    │ Socket.IO│  │   SPA    │  └──────────┘
    │  Pages  │    │ Push API │  │          │
    └─────────┘    └──────────┘  └──────────┘
         │               │              │
         └───────────────┴──────────────┘
                   │
            ┌──────▼──────┐
            │ MeiliSearch │  (Search Engine)
            └─────────────┘
            ┌──────▼──────┐
            │    Redis    │  (Session Store)
            └─────────────┘
```

---

## Services & Ports

| Service         | Container Name      | Host Port | Internal Port | Description                              |
| --------------- | ------------------- | --------- | ------------- | ---------------------------------------- |
| **Nginx**       | `nimon-nginx`       | 80        | 80            | Reverse proxy & routing                  |
| **PHP**         | `nimon-php`         | -         | 80            | PHP backend (Apache) - legacy pages      |
| **Node.js**     | `nimon-node`        | -         | 3000          | WebSocket, Admin API, Push Notifications |
| **React**       | `nimon-client-dev`  | 5173      | 5173          | Vite dev server (hot reload)             |
| **PostgreSQL**  | `nimon-postgres`    | 5433      | 5432          | Database                                 |
| **MeiliSearch** | `nimon-meilisearch` | 7700      | 7700          | Search engine                            |
| **Redis**       | `nimon-redis`       | 6379      | 6379          | Session store                            |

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

- **Storage**: PostgreSQL table `user_feature_access`
- **Enforcement**: Server-side checks before processing requests
- **Granularity**: Global flags (user_id = NULL) or per-user flags
- **Features**: `chat_enabled`, `auction_enabled`, `checkout_enabled`

### 5. Push Notifications

- **Technology**: Web Push API + Service Worker
- **Notifications**:
  - Chat: New messages when recipient not in chat room
  - Auction: Outbid alerts, win notifications, ending soon reminders
  - Order: Status change notifications (approved, shipped, delivered)
- **Requirements**: HTTPS or localhost, browser permission, VAPID keys configured
- **Service Worker**: `/service-worker.js` (auto-registered on settings page)

---

## Prerequisites

- **Docker**: v20.10 or newer
- **Docker Compose**: v2.0 or newer (or `docker-compose` legacy)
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

<img width="1366" height="768" alt="Screenshot 2025-11-04 062350" src="https://github.com/user-attachments/assets/b2bfc1a4-5f19-458a-b867-dddcc5cff6b5" />

### 8. Order History (Buyer)

<img width="1366" height="768" alt="image" src="https://github.com/user-attachments/assets/28a97392-5ccc-441e-9f3a-f84cc7259596" />

### 9. Profile Management

<img width="1366" height="768" alt="Screenshot 2025-11-04 071930" src="https://github.com/user-attachments/assets/77c3329e-72fb-48f6-927e-441b1d8bf83f" />
<img width="1366" height="768" alt="Screenshot 2025-11-04 072540" src="https://github.com/user-attachments/assets/ecd3a39d-b46f-44fb-b307-83ffb2f3fa00" />

### 10. Seller Dashboard

<img width="1366" height="768" alt="Screenshot 2025-11-04 074424" src="https://github.com/user-attachments/assets/565efd8f-86a3-4df4-bad7-70f68d245958" />

### 11. Product Management (Seller)

<img width="1366" height="768" alt="Screenshot 2025-11-04 080902" src="https://github.com/user-attachments/assets/cb1d35d0-82d5-49c7-a7bb-32c22ab602c0" />

### 12. Order Management (Seller)

#### Sebelum perubahan:

<img width="1366" height="768" alt="Screenshot 2025-11-04 081239" src="https://github.com/user-attachments/assets/59806085-e8b5-49f2-bfb3-fb0a2e25e4d2" /> <br />

#### Setelah perubahan:

<img width="1366" height="768" alt="Screenshot 2025-11-04 082558" src="https://github.com/user-attachments/assets/527d2575-f4b8-47d7-ba69-c660234e362d" />
Perubahan yang dilakukan: menambah label pada bagian filter, menyesuaikan warna agar memiliki kontras yang lebih besar.

---

## Pembagian Tugas

### Milestone 1: PHP E-Commerce Platform

#### Server-side (PHP)

**Authentication & User Management**

- **Login**: 13523003
- **Register**: 13523003
- **Session Management**: 13523003
- **Profile Update**: 13523007
- **Password Reset**: 13523007

**Product Management**

- **Product CRUD**: 13523015
- **Product Search & Filter**: 13523003, 13523007
- **MeiliSearch Integration**: 13523003
- **Rich Text Editor**: 13523003, 13523015

**Shopping & Order**

- **Cart Management**: 13523003
- **Checkout Process**: 13523003
- **Order Creation**: 13523003
- **Order History (Buyer)**: 13523003
- **Order Management (Seller)**: 13523015
- **Stock Control**: 13523003

**Store Management**

- **Store Profile**: 13523015
- **Store Dashboard**: 13523015
- **Store Statistics**: 13523015

**Balance & Payment**

- **Balance Management**: 13523007
- **Top-up Balance**: 13523007

#### Client-side (HTML, CSS, JS)

**Pages & Layout**

- **Landing Page**: 13523003
- **Login Page**: 13523003, 13523007
- **Register Page**: 13523003, 13523007
- **Navigation Bar**: 13523003, 13523007
- **Footer**: 13523003

**Product Pages**

- **Product Discovery**: 13523007
- **Product Detail**: 13523003, 13523007
- **Product Management (Seller)**: 13523015
- **Store Page**: 13523007

**Shopping Experience**

- **Shopping Cart**: 13523003, 13523007
- **Checkout Page**: 13523003, 13523007
- **Order History**: 13523003, 13523007
- **Order Management (Seller)**: 13523015, 13523007

**User Interface**

- **Profile Page**: 13523007
- **Seller Dashboard**: 13523015, 13523007
- **Responsive Design**: 13523007
- **Form Validation**: 13523003, 13523007
- **Cart Badge & Real-time Updates**: 13523003
- **Lighthouse Optimization**: 13523007

**JavaScript Functionality**

- **AJAX Requests**: 13523003, 13523007, 13523015
- **Dynamic Content Loading**: 13523003
- **Search & Filter Logic**: 13523003, 13523007
- **Modal Components**: 13523003, 13523007, 13523015
- **Image Upload Preview**: 13523003

---

### Milestone 2: Real-Time Features & Microservices

#### Infrastructure & DevOps

- **Docker Compose Multi-Service Setup**: 13523003
- **Nginx Reverse Proxy Configuration**: 13523003
- **Redis Session Store Integration**: 13523007
- **Hot Reload Development Setup**: 13523003
- **Service Health Checks**: 13523003

#### Node.js Backend (Express + Socket.IO)

**WebSocket Implementation**

- **Socket.IO Setup & Configuration**: 13523003, 13523007
- **Redis Adapter for WebSocket**: 13523007
- **Auction Socket Handler**: 13523003, 13523015
- **Chat Socket Handler**: 13523007

**REST API (Node.js)**

- **Admin Authentication API (JWT)**: 13523003
- **Auction API**: 13523003, 13523015
- **Chat API**: 13523007
- **Push Notification API**: 13523003, 13523015
- **Feature Flags API**: 13523003

**Authentication & Middleware**

- **JWT Authentication**: 13523003
- **Session Validation Bridge (PHP ↔ Node)**: 13523007
- **Auth Middleware**: 13523003

#### React SPA (Vite)

**Auction Module**

- **Auction List Page**: 13523015
- **Auction Detail Page (Buyer)**: 13523003, 13523015
- **Auction Detail Page (Seller)**: 13523003
- **Create Auction Form**: 13523015
- **Real-Time Bidding**: 13523003, 13523015
- **Countdown Timer**: 13523015
- **Bid History Auto-Update**: 13523015
- **Auto-Close Auction**: 13523003

**Chat Module**

- **Chat Interface**: 13523007
- **Chat Room Management**: 13523007
- **Message Types (Text, Image, Item Preview)**: 13523007
- **Typing Indicator**: 13523007
- **Read/Unread Status**: 13523007
- **Real-Time Message Delivery**: 13523007

**Admin Dashboard**

- **Admin Login Page**: 13523003
- **Admin Dashboard**: 13523003
- **Feature Flags Control Panel**: 13523003
- **User Management**: 13523003

**React Components & Context**

- **Auth Context**: 13523003
- **Socket Context**: 13523003, 13523007
- **React Navbar**: 13523003, 13523007
- **Common Components**: 13523003, 13523007, 13523015

#### Push Notifications

**Backend (Node.js)**

- **Web Push Service Setup**: 13523003, 13523015
- **VAPID Keys Generation**: 13523003
- **Subscription Management**: 13523003, 13523015
- **Notification Payload Builder**: 13523003, 13523015
- **Push Triggers (Chat, Auction, Order)**: 13523003, 13523015

**Frontend (Service Worker + PHP)**

- **Service Worker Registration**: 13523003, 13523015
- **Push Notification Settings Page**: 13523007, 13523015
- **Browser Permission Handling**: 13523015
- **Notification Preferences UI**: 13523007, 13523015

#### Database (PostgreSQL)

- **Schema Updates for Milestone 2**: 13523003, 13523015
- **Auction Tables**: 13523015
- **Chat Tables**: 13523007
- **Push Notification Tables**: 13523015
- **Feature Flags Tables**: 13523003
- **Timezone Handling**: 13523015

#### PHP Backend Extensions

**Auction Integration**

- **Auction CRUD (PHP)**: 13523015
- **Auction Orders Auto-Accept**: 13523015
- **Seller Auction Management**: 13523003, 13523015

**Feature Flags**

- **Feature Flag Enforcement (PHP)**: 13523003
- **Server-Side Validation**: 13523003

**Notification Settings**

- **Notification Settings Page**: 13523007, 13523015
- **Notification Preferences API**: 13523015

#### Integration & Bug Fixes

**Cross-Service Integration**

- **PHP-Node Authentication Bridge**: 13523007
- **React-PHP API Integration**: 13523003
- **WebSocket Connection Management**: 13523003, 13523007

**Bug Fixes & Optimization**

- **Multiple Client WebSocket Issues**: 13523003
- **Auction Timing Issues**: 13523015
- **Chat Load & Status Issues**: 13523007
- **Responsive Auction Details**: 13523015
- **React Navbar Logout**: 13523007
- **Navbar Style Consistency**: 13523007

---

## 📁 Struktur Proyek

```
milestone-1-tugas-besar-if-3110-web-based-development-k01-09/
├── docker-compose.yml          # Docker orchestration (7 services)
├── Dockerfile                  # PHP container configuration
├── README.md                   # Dokumentasi Milestone 2
├── README_MILESTONE2.md        # Dokumentasi detail M2
│
├── nginx/                      # Nginx Reverse Proxy
│   ├── Dockerfile
│   ├── nginx.conf             # Main nginx config
│   └── conf.d/
│       └── default.conf       # Routing rules (PHP/Node/React)
│
├── db/                         # PostgreSQL Database
│   ├── README.md
│   └── init/
│       ├── 01_schema.sql      # Database schema (M1 + M2 tables)
│       └── 02_seed.sql        # Seed data (categories only)
│
├── php/                        # PHP Backend (Apache)
│   ├── composer.json           # PHP dependencies (MeiliSearch, HTMLPurifier)
│   ├── php.ini                # PHP configuration
│   ├── lib/
│   │   └── htmlpurifier/      # HTML sanitization library
│   ├── public/                # User-uploaded files
│   │   ├── fonts/
│   │   └── images/
│   │       ├── products/      # Product images
│   │       └── stores/        # Store logos
│   └── src/
│       ├── index.php          # Landing page
│       ├── login.php          # Login page
│       ├── register.php       # Registration page
│       ├── reset-password.php # Password reset
│       ├── product-discovery.php  # Product search & filter
│       ├── product-detail.php     # Product detail page
│       ├── store.php              # Store profile page
│       ├── cart.php               # Shopping cart
│       ├── checkout.php           # Checkout page
│       ├── order-history.php      # Buyer order history
│       ├── profile.php            # User profile management
│       ├── seller-dashboard.php   # Seller dashboard
│       ├── seller-product-management.php  # Product CRUD
│       ├── order-management.php   # Seller order management
│       ├── set-notification.php   # Push notification settings
│       │
│       ├── api/                   # PHP REST API
│       │   ├── cors.php          # CORS headers
│       │   ├── auth/             # Authentication endpoints
│       │   │   ├── login.php
│       │   │   ├── register.php
│       │   │   ├── logout.php
│       │   │   └── session.php   # Session validation (for Node.js)
│       │   ├── products/         # Product API
│       │   │   └── products.php
│       │   ├── cart/             # Cart API
│       │   │   └── cart.php
│       │   ├── order/            # Order API
│       │   │   └── order.php
│       │   ├── orders/           # Order management API
│       │   │   └── orders.php
│       │   ├── stores/           # Store API
│       │   │   └── stores.php
│       │   ├── categories/       # Category API
│       │   │   └── categories.php
│       │   ├── balance/          # Balance & top-up API
│       │   │   └── balance.php
│       │   ├── user/             # User management API
│       │   │   ├── profile.php
│       │   │   └── password.php
│       │   ├── auctions/         # Auction API (PHP side)
│       │   │   └── auctions.php
│       │   └── feature-flags/    # Feature flags API
│       │       └── feature-flags.php
│       │
│       ├── components/           # Reusable PHP components
│       │   ├── header.php
│       │   ├── navbar.php
│       │   ├── footer.php
│       │   └── unauthorized.php
│       │
│       ├── config/               # Configuration
│       │   ├── config.php        # App config
│       │   ├── database.php      # PostgreSQL connection
│       │   └── meilisearch.php   # MeiliSearch config
│       │
│       ├── middleware/           # Middleware
│       │   └── AuthMiddleware.php
│       │
│       ├── models/               # Data models
│       │   ├── User.php
│       │   ├── Product.php
│       │   ├── Cart.php
│       │   ├── Order.php
│       │   ├── Store.php
│       │   ├── Balance.php
│       │   └── Auction.php
│       │
│       ├── utils/                # Utility functions
│       │   ├── auth.php
│       │   ├── FileUpload.php
│       │   ├── HtmlSanitizer.php
│       │   ├── sync-meilisearch.php
│       │   └── export-data.php
│       │
│       └── public/               # Static assets
│           ├── css/              # Stylesheets
│           └── js/               # Client-side JavaScript
│
├── node/                         # Node.js Backend (Express + Socket.IO)
│   ├── Dockerfile
│   ├── package.json              # Node dependencies
│   ├── .env.example              # Environment variables template
│   ├── generate-vapid-keys.js    # VAPID key generator
│   ├── test-push-notification.js # Push notification test script
│   └── src/
│       ├── index.js              # Entry point (Express + Socket.IO server)
│       │
│       ├── api/
│       │   └── routes/
│       │       ├── admin.js      # Admin auth & management API
│       │       ├── auction.js    # Auction WebSocket + REST API
│       │       ├── chat.js       # Chat WebSocket + REST API
│       │       └── push.js       # Push notification API
│       │
│       ├── websocket/
│       │   ├── socketHandler.js  # Socket.IO setup
│       │   ├── auctionSocket.js  # Auction real-time events
│       │   └── chatSocket.js     # Chat real-time events
│       │
│       ├── services/
│       │   ├── auctionService.js      # Auction business logic
│       │   ├── chatService.js         # Chat business logic
│       │   ├── pushService.js         # Push notification service
│       │   ├── payloadBuilders.js     # Notification payload builder
│       │   ├── endingSoonService.js   # Auction ending soon cron
│       │   └── featureFlagService.js  # Feature flags validation
│       │
│       ├── middleware/
│       │   └── authMiddleware.js      # JWT & session validation
│       │
│       └── config/
│           └── database.js            # PostgreSQL connection
│
├── client/                       # React SPA (Vite)
│   ├── Dockerfile
│   ├── package.json              # React dependencies
│   ├── .env.example              # Environment variables template
│   ├── vite.config.js            # Vite configuration
│   ├── index.html                # HTML entry point
│   │
│   ├── public/
│   │   └── service-worker.js     # Service Worker for Push Notifications
│   │
│   └── src/
│       ├── main.jsx              # React entry point
│       ├── App.jsx               # Root component with routing
│       │
│       ├── pages/
│       │   ├── Admin/
│       │   │   ├── AdminLogin.jsx       # Admin login page
│       │   │   └── AdminDashboard.jsx   # Feature flags control panel
│       │   ├── Auction/
│       │   │   ├── AuctionList.jsx      # Auction list with filters
│       │   │   └── AuctionDetail.jsx    # Auction detail + real-time bidding
│       │   └── Chat/
│       │       └── ChatPage.jsx         # Chat interface with rooms
│       │
│       ├── components/
│       │   └── common/
│       │       ├── Navbar.jsx           # React navbar
│       │       ├── ProtectedRoute.jsx   # Route guard
│       │       ├── PushSettings.jsx     # Push notification toggle
│       │       ├── ImageMessage.jsx     # Chat image component
│       │       ├── ImageAttachment.jsx  # Image preview component
│       │       ├── ProductMessage.jsx   # Chat product preview
│       │       └── ProductAttachment.jsx
│       │
│       ├── context/
│       │   ├── AuthContext.jsx          # Authentication state
│       │   └── SocketContext.jsx        # WebSocket connection state
│       │
│       ├── services/
│       │   ├── api.js                   # API client (Axios)
│       │   ├── admin.js                 # Admin API calls
│       │   └── auction.js               # Auction API calls
│       │
│       ├── hooks/
│       │   └── usePushSettings.js       # Push notification hook
│       │
│       ├── utils/
│       │   └── pushNotifications.js     # Push notification helpers
│       │
│       └── styles/
│           └── index.css                # Global styles
│
└── docs/                         # Documentation & Screenshots
    └── screenshots/              # Application screenshots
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

## API Documentation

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
