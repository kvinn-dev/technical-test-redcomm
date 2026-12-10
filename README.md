# Multi-Warehouse Inventory Management System

Aplikasi manajemen inventaris multi-warehouse untuk melacak stok produk di beberapa lokasi gudang, mencatat pergerakan barang (`in`, `out`, `transfer`, dan `adjust`), memantau produk di bawah _reorder level_, serta mengoptimalkan pembacaan daftar produk melalui _caching_ di backend (Redis) dan frontend (Pinia).

## Tech Stack

- **Backend (`projectt-be/`):** Laravel 13, PHP 8.5, MySQL 9.7 (lokal; target production TiDB Cloud), Laravel Sanctum, Redis (`predis/predis`), PHPUnit 12.
- **Frontend (`projectt-fe/`):** Nuxt 3 (SPA mode, `ssr: false`), Vue 3, TypeScript, Pinia (`@pinia/nuxt`), Tailwind CSS 3, native `$fetch`.

## Struktur Repository

- [projectt-be/](projectt-be/) — Backend REST API (`/api/v1`).
- [projectt-fe/](projectt-fe/) — Frontend Nuxt 3 SPA.
- [docs/](docs/) — Dokumentasi arsitektur, database, otorisasi, API, caching, dan hasil pengujian:
  - [01-system-overview.md](docs/01-system-overview.md)
  - [02-database-design.md](docs/02-database-design.md)
  - [03-authorization.md](docs/03-authorization.md)
  - [04-api-documentation.md](docs/04-api-documentation.md)
  - [05-caching-strategy.md](docs/05-caching-strategy.md)
  - [06-testing-and-verification.md](docs/06-testing-and-verification.md)
- [project-ai-logs.md](project-ai-logs.md) — Catatan penggunaan AI dan keputusan teknis utama.

## Tampilan Final

Aplikasi menyediakan antarmuka web berbasis role (Role-Based Access Control/RBAC). Setelah berhasil login, pengguna akan diarahkan ke halaman Overview dan hanya dapat mengakses menu sesuai dengan role serta warehouse assignment yang dimiliki.

### Login Screen

Halaman login digunakan oleh seluruh pengguna untuk mengakses aplikasi menggunakan email dan password yang telah terdaftar.

![Login Screen](https://hdaphuncqwjfxysgmcew.supabase.co/storage/v1/object/public/images/rc-01.png)

### Application Pages

| Page          | Description                                                                                                                                            | Screenshot                                                                                       |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------ |
| **Overview**  | Dashboard utama untuk menampilkan ringkasan informasi inventaris.                                                                                      | ![Overview](https://hdaphuncqwjfxysgmcew.supabase.co/storage/v1/object/public/images/rc-02.png)  |
| **Inventory** | Menampilkan daftar produk, stok berdasarkan warehouse, filter, dan pagination. Staff juga dapat melakukan stock in dan stock out sesuai kewenangannya. | ![Inventory](https://hdaphuncqwjfxysgmcew.supabase.co/storage/v1/object/public/images/rc-03.png) |
| **Transfer**  | Memungkinkan manager melakukan pemindahan stok antarwarehouse yang dapat diakses.                                                                      | ![Transfer](https://hdaphuncqwjfxysgmcew.supabase.co/storage/v1/object/public/images/rc-04.png)  |
| **Low Stock** | Menampilkan produk yang stoknya berada di bawah reorder level untuk kebutuhan pemantauan dan pengadaan.                                                | ![Low Stock](https://hdaphuncqwjfxysgmcew.supabase.co/storage/v1/object/public/images/rc-05.png) |
| **Movements** | Menampilkan riwayat pergerakan stok secara read-only untuk kebutuhan audit.                                                                            | ![Movements](https://hdaphuncqwjfxysgmcew.supabase.co/storage/v1/object/public/images/rc-06.png) |

### Role-Based Navigation

Menu navigasi dan akses halaman disesuaikan dengan role pengguna:

| Role           | Available Pages                | Permissions                                                                         |
| -------------- | ------------------------------ | ----------------------------------------------------------------------------------- |
| **Staff**      | Overview, Inventory            | Melihat inventaris dan melakukan stock in/out pada warehouse yang ditugaskan.       |
| **Manager**    | Overview, Inventory, Transfer  | Memantau inventaris dan melakukan transfer stok antarwarehouse yang memiliki akses. |
| **Purchasing** | Overview, Inventory, Low Stock | Memantau inventaris dan produk yang berada di bawah reorder level.                  |
| **Auditor**    | Overview, Inventory, Movements | Melihat inventaris dan riwayat pergerakan stok untuk kebutuhan audit.               |

Setiap pengguna hanya dapat mengakses data warehouse sesuai dengan assignment dan authorization yang berlaku. Pembatasan akses diterapkan pada frontend maupun backend API untuk menjaga isolasi data antarwarehouse.

## Menjalankan Aplikasi Secara Lokal

### Clone Repository & Struktur Branch

```bash
git clone https://github.com/kvinn-dev/technical-test-redcomm.git
cd technical-test-redcomm
```

Daftar branch utama pada repository:

| Branch                         | Fungsi                                                                                                           |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------- |
| `main`                         | Branch utama yang sudah terintegrasi penuh (backend, frontend, konfigurasi deployment, dan dokumentasi final).   |
| `feature/backend-development`  | Pengembangan backend Laravel REST API (`M1`–`M6`: database, auth, inventory, Redis caching, dan testing).        |
| `feature/frontend-development` | Pengembangan frontend Nuxt 3 SPA (`M7`–`M8`: setup, auth flow, inventory Pinia cache, dan halaman role-based).   |
| `chore/deployment-and-docs`    | Konfigurasi production (`Dockerfile`, CORS, trusted proxy), dokumentasi final `docs/`, dan `project-ai-logs.md`. |

Untuk berpindah ke branch tertentu (opsional, jika tidak menggunakan `main`):

```bash
git checkout <nama-branch>
```

### Prasyarat

- PHP >= 8.4 & Composer
- MySQL lokal & Redis lokal (`redis-server`)
- Node.js >= 20 & npm

### 1. Setup Backend (`projectt-be`)

```bash
cd projectt-be
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi MySQL dan Redis pada `projectt-be/.env` (misalnya `DB_DATABASE=redcomm_inventory`, `CACHE_STORE=redis`, `REDIS_CLIENT=predis`, `INVENTORY_CACHE_TTL=60`, `FRONTEND_URL=http://localhost:3000`), lalu jalankan:

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000` dengan prefix API `/api/v1`.

### 2. Setup Frontend (`projectt-fe`)

```bash
cd projectt-fe
npm install
cp .env.example .env
```

Pastikan `NUXT_PUBLIC_API_BASE=http://127.0.0.1:8000/api/v1` pada `projectt-fe/.env`, lalu jalankan:

```bash
npm run dev
```

Frontend berjalan di `http://localhost:3000`.

## Akun Demo (Seeder `InventorySeeder`)

Seluruh akun demo menggunakan password: `password`

| Email                     | Role         | Password   | Warehouse Assignment               |
| ------------------------- | ------------ | ---------- | ---------------------------------- |
| `staff@example.test`      | `staff`      | `password` | `JKT-01` (Jakarta Central)         |
| `manager@example.test`    | `manager`    | `password` | `JKT-01`, `SBY-01` (Surabaya Hub)  |
| `purchasing@example.test` | `purchasing` | `password` | `JKT-01`, `SBY-01`                 |
| `auditor@example.test`    | `auditor`    | `password` | `JKT-01`, `BDG-01` (Bandung Depot) |

## Menjalankan Pengujian

```bash
# Backend automated test suite (PHPUnit)
cd projectt-be && php artisan test

# Frontend production SPA build check
cd projectt-fe && npm run build
```

## Deployment (Production)

Aplikasi di-deploy menggunakan arsitektur terpisah:

- **Backend (`projectt-be/`):** Render Web Service (Docker) + **TiDB Cloud Starter** (MySQL-compatible + TLS) + **Render Key Value** (Redis-compatible).
  - Health Check: [`/api/v1/health`](https://redcomm-inventory-be.onrender.com/api/v1/health)
  - Live URL: [https://redcomm-inventory-be.onrender.com](https://redcomm-inventory-be.onrender.com)
- **Frontend (`projectt-fe/`):** Render Static Site (Nuxt 3 SPA, `npm run generate`, publish `.output/public`, rewrite `/* -> /index.html`).
  - Live URL: [https://redcomm-inventory-fe.onrender.com](https://redcomm-inventory-fe.onrender.com)
