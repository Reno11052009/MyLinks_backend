# MyLinks Backend Migration: Node.js → Laravel

## Migrasi Selesai! ✓

Backend MyLinks telah berhasil dimigrasi dari Node.js (Express + Sequelize) ke Laravel 13 dengan Eloquent ORM.

## Apa yang Telah Dimigrasi

### 📦 Database

- **Migrations** untuk semua model:
    - `users` - User profiles dengan balance tracking
    - `links` - Links management dengan click count
    - `products` - E-commerce products
    - `orders` - Order management dengan Midtrans integration
    - `clicks` - Link click tracking
    - `personal_access_tokens` - Sanctum token storage

### 🧬 Models (Eloquent)

- `User` - dengan relationships ke Links dan Products
- `Link` - dengan relationships ke User dan Clicks
- `Product` - dengan relationships ke User dan Orders
- `Order` - dengan relationship ke Product
- `Click` - dengan relationship ke Link

### 🔌 Controllers (API)

- `AuthController` - Register, Login, Profile Management
- `LinkController` - CRUD links, Click tracking
- `ProductController` - CRUD products dengan file upload
- `OrderController` - Checkout, Midtrans webhook handling

### 🛣️ API Routes

Semua routes tersedia di `/api/` dengan authentication menggunakan Sanctum:

**Auth Endpoints:**

- `POST /api/auth/register` - Register user baru
- `POST /api/auth/login` - Login user
- `POST /api/auth/logout` - Logout (requires auth)
- `GET /api/auth/profile` - Get user profile (requires auth)
- `PUT /api/auth/profile` - Update profile (requires auth)

**Link Endpoints:**

- `GET /api/links` - List user's links (requires auth)
- `POST /api/links` - Create new link (requires auth)
- `GET /api/links/{id}` - Get specific link (requires auth)
- `PUT /api/links/{id}` - Update link (requires auth)
- `DELETE /api/links/{id}` - Delete link (requires auth)
- `POST /api/links/{id}/click` - Record click (public)
- `GET /api/links/{id}/clicks` - Get click history (requires auth)

**Product Endpoints:**

- `GET /api/products` - List user's products (requires auth)
- `POST /api/products` - Create product with image upload (requires auth)
- `GET /api/products/{id}` - Get specific product (requires auth)
- `PUT /api/products/{id}` - Update product (requires auth)
- `DELETE /api/products/{id}` - Delete product (requires auth)

**Order Endpoints:**

- `POST /api/orders/checkout` - Create checkout (public)
- `GET /api/orders` - List user's orders (requires auth)
- `POST /api/orders/webhook/midtrans` - Midtrans webhook (public)

**Health Check:**

- `GET /api/health` - Health check endpoint

## Setup dan Installation

### 1. Install Dependencies

```bash
cd mylinks_laravel
composer install
npm install
```

### 2. Configure Environment

File `.env` sudah siap dengan MySQL configuration:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mylinks_db
DB_USERNAME=root
DB_PASSWORD=

# Ganti dengan credentials Midtrans Anda
MIDTRANS_SERVER_KEY=your_midtrans_server_key_here
MIDTRANS_CLIENT_KEY=your_midtrans_client_key_here
MIDTRANS_IS_PRODUCTION=false
```

### 3. Database Setup

```bash
php artisan migrate
```

### 4. Start Development Server

```bash
php artisan serve --port=8000
npm run dev
```

## Perbedaan Penting dari Node.js Version

### Authentication

- **Node.js**: Custom JWT tokens (jsonwebtoken)
- **Laravel**: Laravel Sanctum dengan Personal Access Tokens
    - Lebih aman dengan CSRF protection
    - Built-in token management
    - Scope-based permissions

### File Upload

- **Node.js**: express-fileupload dengan temp files
- **Laravel**: Laravel Storage dengan disk configuration
    - Better performance
    - Automatic cleanup

### ORM

- **Node.js**: Sequelize dengan JavaScript
- **Laravel**: Eloquent dengan PHP
    - More elegant query syntax
    - Better relationship handling
    - Built-in validation

### Error Handling

- **Node.js**: Custom error middleware
- **Laravel**: Exception handling via `withExceptions()`
    - Automatic JSON responses for API
    - Better debugging info

## Frontend Update Requirements

Frontend React akan membutuhkan update untuk:

1. **Token Storage**: Ganti dari localStorage ke format Sanctum

    ```javascript
    // Sanctum style
    const token = response.data.access_token; // Not "accessToken"
    axios.defaults.headers.common["Authorization"] = `Bearer ${token}`;
    ```

2. **API Base URL**: Ensure pointing ke Laravel:

    ```javascript
    const API_URL = "http://localhost:8000/api";
    ```

3. **CORS**: Sudah dikonfigurasi di `config/services.php` untuk:

    ```env
    CORS_ORIGIN=http://localhost:5173
    ```

4. **Header Names**: Response format sama, tapi check:
    - Token endpoint field: `access_token` (bukan `accessToken`)
    - Token type: `Bearer`

## Testing Endpoints

Gunakan Postman / REST Client dengan contoh:

### Register

```http
POST /api/auth/register
Content-Type: application/json

{
  "username": "john_doe",
  "email": "john@example.com",
  "password": "password123",
  "bio": "My bio",
  "profile_pic": null
}
```

Response:

```json
{
    "id": 1,
    "username": "john_doe",
    "email": "john@example.com",
    "access_token": "token...",
    "token_type": "Bearer"
}
```

### Create Link (dengan auth)

```http
POST /api/links
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "title": "My Website",
  "url": "https://mywebsite.com"
}
```

## File Structure

```
mylinks_laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       ├── AuthController.php
│   │   │       ├── LinkController.php
│   │   │       ├── ProductController.php
│   │   │       └── OrderController.php
│   │   └── Middleware/
│   ├── Models/
│   │   ├── User.php
│   │   ├── Link.php
│   │   ├── Product.php
│   │   ├── Order.php
│   │   └── Click.php
│   └── Providers/
├── config/
│   ├── auth.php (updated)
│   └── services.php (updated)
├── database/
│   └── migrations/
│       ├── 0001_01_01_000000_create_users_table.php
│       ├── 2026_04_01_000001_create_links_table.php
│       ├── 2026_04_01_000002_create_products_table.php
│       ├── 2026_04_01_000003_create_orders_table.php
│       ├── 2026_04_01_000004_create_clicks_table.php
│       └── 2026_04_01_000005_create_personal_access_tokens_table.php
├── routes/
│   ├── web.php (unchanged)
│   └── api.php (new)
├── bootstrap/
│   └── app.php (updated)
├── .env (configured)
└── composer.json (updated)
```

## Selanjutnya yang Perlu Dilakukan

1. **Database**: Pastikan MySQL berjalan dan database `mylinks_db` exist
2. **Dependencies**: Jalankan `composer install` untuk install midtrans-php
3. **Migrate**: Jalankan `php artisan migrate`
4. **Frontend**: Update API calls di React app
5. **Testing**: Test semua endpoints
6. **Environment**: Update Midtrans credentials untuk production

## Troubleshooting

### Error: "Class 'Midtrans\Snap' not found"

- Jalankan: `composer install`
- Ensure `midtrans/midtrans-php` terinstall

### Error: "CORS policy"

- Check `CORS_ORIGIN` di `.env` sesuai frontend URL
- Ensure `Access-Control-Allow-*` headers set

### Error: "DB connection failed"

- Check MySQL running
- Verify credentials di `.env`
- Pastikan database `mylinks_db` exists

### Token expired issues

- Update `JWT_EXPIRE` di `.env`
- Default: 24h, dapat diubah

---

**Migration completed on:** April 1, 2026  
**Framework:** Laravel 13.x  
**Database:** MySQL  
**Auth:** Laravel Sanctum  
**Payment:** Midtrans
