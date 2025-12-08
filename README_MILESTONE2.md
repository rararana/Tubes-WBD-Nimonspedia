# Nimonspedia - Milestone 2 Setup Guide

## Architecture

```
┌─────────────┐
│   Browser   │
└──────┬──────┘
       │
       ↓
┌─────────────┐
│    Nginx    │  (Port 80 - Reverse Proxy & Static Files)
└──────┬──────┘
       │
       ├──→ /api/php/*  ──→  PHP Backend (Session Auth)
       ├──→ /api/node/* ──→  Node.js Backend (JWT Auth)
       ├──→ /ws/*       ──→  WebSocket Server
       └──→ /*          ──→  React SPA (Static Files)
```

## Services

1. **Nginx** - Reverse proxy and static file server
2. **PHP** - Existing Milestone 1 backend + REST API
3. **Node.js** - WebSocket server, admin API, real-time features
4. **React** - SPA client for chat, auctions, and admin
5. **PostgreSQL** - Shared database
6. **Meilisearch** - Search engine

## Setup Instructions

### 1. Clone and Setup Environment

```bash
# Copy environment file
cp .env.example .env

# Edit .env and set your values
# Important: Generate VAPID keys at https://vapidkeys.com/
```

### 2. Build React Client

```bash
cd client
npm install
npm run build
cd ..
```

### 3. Install Node.js Dependencies

```bash
cd node
npm install
cd ..
```

### 4. Start Services

```bash
# Start all services
docker-compose up -d

# View logs
docker-compose logs -f

# Stop services
docker-compose down
```

### 5. Access the Application

- **Main App (Nginx)**: http://localhost
- **PHP Backend (direct)**: http://localhost:8080 (optional, for debugging)
- **PostgreSQL**: localhost:5433
- **Meilisearch**: http://localhost:7700

## Development

### React Development (with hot reload)

```bash
cd client
npm run dev
# Access at http://localhost:5173
```

### Node.js Development (with nodemon)

```bash
cd node
npm run dev
```

### Rebuild React for Production

```bash
cd client
npm run build
docker-compose restart nginx
```

## Project Structure

```
├── nginx/              # Nginx reverse proxy config
├── php/                # PHP backend (Milestone 1)
├── node/               # Node.js backend (Milestone 2)
│   ├── src/
│   │   ├── api/        # REST API routes
│   │   ├── websocket/  # Socket.io handlers
│   │   ├── services/   # Business logic
│   │   └── middleware/ # Auth middleware
├── client/             # React SPA
│   ├── src/
│   │   ├── pages/      # Chat, Auction, Admin
│   │   ├── components/ # Reusable components
│   │   ├── context/    # React context
│   │   └── services/   # API clients
└── db/                 # Database initialization
```

## Features

### Milestone 1 (PHP)

- ✅ Product discovery & management
- ✅ Cart & checkout
- ✅ Order management
- ✅ User authentication (session-based)
- ✅ Balance management

### Milestone 2 (React + Node.js)

- 🆕 Real-time chat (WebSocket)
- 🆕 Live auctions (WebSocket)
- 🆕 Admin dashboard (JWT auth)
- 🆕 Push notifications
- 🆕 Feature flags

## API Endpoints

### PHP Backend (`/api/php/`)

- POST `/auth/login` - User login
- POST `/auth/register` - User registration
- GET `/auth/session` - Check session
- GET `/products` - List products
- POST `/cart` - Add to cart
- ... (all Milestone 1 endpoints)

### Node.js Backend (`/api/node/`)

- POST `/admin/login` - Admin login
- GET `/admin/users` - List users (admin)
- GET `/auction` - List auctions
- GET `/chat/rooms` - Chat rooms
- POST `/push/subscribe` - Push subscription

### WebSocket (`/ws/`)

- `auction:join` - Join auction room
- `auction:bid` - Place bid
- `chat:join` - Join chat room
- `chat:sendMessage` - Send message

## Troubleshooting

### React app not loading

```bash
# Rebuild React app
cd client
npm run build
docker-compose restart nginx
```

### WebSocket connection failed

- Check Node.js logs: `docker-compose logs node`
- Verify nginx proxy settings
- Check CORS configuration

### Database connection issues

```bash
# Check database is healthy
docker-compose ps db

# Restart database
docker-compose restart db
```

## Notes

### Regarding Old PHP Navbar

**Yes, the old PHP navbar logic can be converted to React!**

I've already created a React version at `client/src/components/common/Navbar.jsx` that:

- ✅ Maintains the same structure and styling
- ✅ Shows different links based on user role (BUYER/SELLER/ADMIN)
- ✅ Displays balance for buyers
- ✅ Handles authentication state
- ✅ Responsive mobile menu

The React navbar integrates seamlessly with both PHP pages (via regular links) and React routes (via React Router).

### Migration Strategy

You can run both systems simultaneously:

1. **Legacy PHP pages** - Keep using PHP navbar
2. **New React pages** (chat, auctions, admin) - Use React navbar
3. Gradually migrate more pages to React as needed

The Nginx configuration allows both to coexist perfectly!
