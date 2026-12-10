# AI Usage Log (`project-ai-logs.md`)

Dokumentasi penggunaan AI selama pengembangan **Multi-Warehouse Inventory Management System**. Seluruh keputusan arsitektur, review kode, dan verifikasi akhir ditentukan serta diperiksa oleh developer.

**AI Assistant yang Digunakan:** Antigravity (Google Deepmind coding agent) — digunakan sebagai technical advisor, coding partner, dan QA/documentation assistant pada milestone M0–M10. Tidak ada credentials, token, atau data pelanggan yang dimasukkan ke dalam prompt; seluruh pengujian menggunakan seeded fixtures.

---

## A. Major Milestone Prompts

#### M0 — Analisis Proyek & Perencanaan Teknis

**Objective:**  
Memetakan requirement dari brief PDF resmi dan dokumentasi awal menjadi rencana milestone yang terstruktur.

**Prompt Summary:**  
Meminta AI membaca brief PDF dan seluruh dokumentasi awal tanpa menulis kode, memetakan requirement, mengidentifikasi keputusan yang belum final, serta menyusun urutan milestone dan risiko terbesar.

**AI Contribution:**  
Menghasilkan pemetaan requirement, daftar risiko (kebocoran data lintas warehouse, race condition, kegagalan cache), serta usulan milestone M1–M7.

**Developer Decisions:**  
Menetapkan _paired movement records_ untuk transfer, matriks otorisasi minimal, dukungan `adjust` di level service, _versioned keys_ untuk cache invalidation, dan Nuxt 3 SPA mode (`ssr: false`).

**Verification:**  
Review manual terhadap seluruh dokumen `docs/` sebelum implementasi M1 dimulai.

**Outcome:**  
Seluruh keputusan arsitektur awal terdokumentasi dan siap dijadikan dasar M1.

---

#### M1 — Backend Project Setup

**Objective:**  
Menyiapkan project Laravel REST API pada `projectt-be/` dengan prefix `/api/v1` dan health endpoint.

**Prompt Summary:**  
Meminta AI menginisialisasi Laravel pada `projectt-be/`, mengonfigurasi routing `/api/v1`, format response standar, dan endpoint `/api/v1/health` tanpa membuat business logic atau migration domain.

**AI Contribution:**  
Menginisialisasi Laravel 13, menambahkan `apiPrefix: 'api/v1'` di `bootstrap/app.php`, membuat `HealthController` dan `ApiResponse`, serta merapikan `.env.example` dan `.gitignore`.

**Developer Decisions:**  
Menyetujui penggunaan `ApiResponse` helper dan memisahkan `projectt-be` dalam branch `feature/backend-development`.

**Verification:**  
`php artisan route:list --path=api/v1` dan `php artisan test` (`2 passed, 2 assertions`).

**Outcome:**  
Fondasi backend `/api/v1` berjalan lokal dan siap untuk skema database.

---

#### M2 — Database Setup and Design Implementation

**Objective:**  
Mengimplementasikan skema database, Eloquent models, constraints, dan seeder pada MySQL lokal (`redcomm_inventory`).

**Prompt Summary:**  
Meminta AI membuat migrations untuk 7 tabel inti, relasi Eloquent, unique/FK constraints, `unsignedInteger` untuk stok non-negatif, serta seeder demo.

**AI Contribution:**  
Membuat 7 file migration, 6 model Eloquent (`User`, `Warehouse`, `Category`, `Product`, `Stock`, `StockMovement`), dan `InventorySeeder` idempoten.

**Developer Decisions:**  
Memilih MySQL lokal untuk development (menunda verifikasi TiDB Cloud ke tahap deployment) serta meminta _supplementary verification_ untuk seluruh constraint dan evaluasi `adjust`.

**Verification:**  
`php artisan migrate`, `php artisan db:seed`, serta verifikasi constraint via `php artisan tinker` dalam transaksi rollback (unique constraint, FK, non-negative stock, paired transfer, idempotency seeder).

**Outcome:**  
Skema database dan seeder konsisten serta terverifikasi pada MySQL lokal.

---

#### M3 — Authentication and Authorization

**Objective:**  
Mengimplementasikan autentikasi token (Sanctum), role middleware, warehouse scope service, dan reference data endpoints.

**Prompt Summary:**  
Meminta AI menginstal Laravel Sanctum, membuat endpoint `/auth/login`, `/auth/logout`, `/me`, `/warehouses`, `/categories`, middleware role, dan reusable `WarehouseScopeService`.

**AI Contribution:**  
Mengimplementasikan `AuthController`, `EnsureUserHasRole`, `WarehouseScopeService`, `WarehouseController`, `CategoryController`, serta feature tests `AuthenticationTest` dan `AuthorizationAndScopeTest`.

**Developer Decisions:**  
Menetapkan logout hanya mencabut _current access token_ dan membedakan HTTP `401` vs `403`.

**Verification:**  
`php artisan test` (`11 passed, 29 assertions`) dan verifikasi manual oleh developer.

**Outcome:**  
Autentikasi dan dua dimensi otorisasi (role + warehouse scope) berjalan sesuai matriks.

---

#### M4 — Inventory Business Logic and API

**Objective:**  
Mengimplementasikan logika bisnis inventaris, transaksi stok atomik, _row locking_, dan endpoint API v1.

**Prompt Summary:**  
Meminta AI mengimplementasikan `InventoryService`, Form Requests, dan Controllers untuk `GET /products`, `POST /stock-movements/in`, `out`, `transfer`, `GET /low-stock`, dan `GET /products/{product}/movements`.

**AI Contribution:**  
Mengimplementasikan `InventoryService` dengan `DB::transaction()` dan `lockForUpdate()`, paired movement records pada transfer, serta `InventoryOperationsTest`.

**Developer Decisions:**  
Memastikan `adjust()` hanya tersedia di service layer (tanpa endpoint publik) dan mewajibkan pengujian concurrency pada MySQL lokal.

**Verification:**  
`php artisan test` (`19 passed, 68 assertions`), uji paralel 5 proses `stockOut` pada MySQL lokal (`2 OK`, `3 REJECTED`, stok akhir `2`), serta tes manual oleh developer.

**Outcome:**  
Seluruh operasi stok konsisten, atomik, dan aman terhadap concurrent requests.

---

#### M5 — Redis and Backend Caching

**Objective:**  
Menambahkan layer caching Redis pada `GET /api/v1/products` dengan isolasi warehouse scope, invalidasi post-commit, dan fallback database.

**Prompt Summary:**  
Meminta AI melakukan analisis M5-A terlebih dahulu, lalu mengimplementasikan caching secara bertahap (Stage 1–6) menggunakan `predis/predis` dan UUID _versioned keys_.

**AI Contribution:**  
Merancang dan mengimplementasikan `InventoryCacheService`, integrasi pada `ProductController::index()` dan `InventoryService`, `config/inventory.php`, `InventoryCachingTest`, serta verifikasi Redis lokal.

**Developer Decisions:**  
Memilih `predis/predis`, TTL default `60` detik (`INVENTORY_CACHE_TTL`), UUID version token (`Cache::add` & `Cache::forever`), serta penggunaan penuh `Cache` facade (tanpa mencampur `Redis` facade).

**Verification:**  
`php artisan test` (`24 passed, 129 assertions`), verifikasi Redis aktual via `tinker` (`MISS` -> `HIT` -> `MISS`), dan tes manual oleh developer.

**Outcome:**  
Caching product list, invalidasi multi-warehouse, header `X-Cache`, dan fallback Redis berfungsi tanpa HTTP `500`.

---

#### M6 — Backend Testing and Verification

**Objective:**  
Mengaudit implementasi M1–M5, menutup gap test coverage, dan memverifikasi concurrency transfer pada MySQL lokal.

**Prompt Summary:**  
Meminta AI mengaudit backend, memetakan coverage test, menambah test `Cache::put` failure, invalidation failure, dan penolakan `PUT`/`DELETE` movement history, serta menguji concurrent `transfer`.

**AI Contribution:**  
Menyusun laporan audit, menambahkan 3 feature tests baru pada `InventoryCachingTest` dan `InventoryOperationsTest`, serta menjalankan uji paralel `stockOut` dan `transfer` di MySQL lokal.

**Developer Decisions:**  
Menyetujui penambahan test tanpa mengubah kode produksi dan menunda verifikasi TiDB Cloud ke tahap deployment.

**Verification:**  
`php artisan test` (`27 passed, 140 assertions`) dan uji paralel MySQL (`stockOut`: `2 OK / 3 REJECTED`; `transfer`: `2 OK / 2 REJECTED`, total stok tetap `15`).

**Outcome:**  
Backend terverifikasi stabil dan siap diintegrasikan dengan frontend.

---

#### M7 — Frontend Project Setup

**Objective:**  
Menyiapkan project Nuxt 3 (`projectt-fe/`), TypeScript, Tailwind CSS 3, Pinia, dan API client.

**Prompt Summary:**  
Meminta AI menginisialisasi Nuxt 3 SPA, `runtimeConfig.public.apiBase`, `useApi.ts`, definisi tipe TypeScript (`types/api.ts`), dan struktur dasar `stores/auth.ts` serta `stores/inventory.ts`.

**AI Contribution:**  
Menyiapkan `package.json`, `nuxt.config.ts` (`ssr: false`), `tsconfig.json`, `useApi.ts`, `types/api.ts`, store dasar, `layouts/default.vue`, dan `pages/index.vue`.

**Developer Decisions:**  
Menghapus hardcode URL di `nuxt.config.ts` (`apiBase: ''`) agar sepenuhnya dibaca dari `.env` (`NUXT_PUBLIC_API_BASE`).

**Verification:**  
`npx nuxi prepare` dan `npm run build` (`✨ Build complete!`).

**Outcome:**  
Project Nuxt 3 siap untuk pengembangan fitur di M8.

---

#### M8 — Frontend Feature Implementation

**Objective:**  
Mengimplementasikan autentikasi, navigasi berbasis role, inventory list dengan Pinia cache, form movement/transfer, low-stock, dan movement history.

**Prompt Summary:**  
Meminta AI mengerjakan M8 secara bertahap (M8-A s/d M8-F): login/logout & route middleware, layout role-aware, inventory list + Pinia TTL cache 60s, form stock in/out & transfer, serta halaman low-stock dan movement history.

**AI Contribution:**  
Mengimplementasikan `auth.ts`, `guest.ts`, `login.vue`, `layouts/default.vue`, `stores/inventory.ts`, `pages/inventory/index.vue`, `StockMovementForm.vue`, `pages/transfer.vue`, `pages/low-stock.vue`, dan `pages/movements/index.vue`.

**Developer Decisions:**  
Membedakan `401` pada `/auth/login` (tampil error) vs endpoint lain (clear session + redirect `/login`), menambahkan deduplikasi `fetchMe()`, membersihkan cache inventory saat logout, dan meniadakan tombol demo di login page.

**Verification:**  
`npm run build` (`✨ Build complete!`, 199 client modules) dan verifikasi manual oleh developer.

**Outcome:**  
Seluruh fitur frontend sesuai brief dan siap diuji integrasinya pada M9.

---

#### M9 — Frontend and API Integration Testing

**Objective:**  
Memverifikasi integrasi end-to-end antara frontend Nuxt 3 dan backend Laravel secara bertahap.

**Prompt Summary:**  
Meminta AI menyusun skenario pengujian M9-A s/d M9-G (auth, role scope, filter/pagination, mutasi stok, low-stock, movement history, Pinia vs Redis cache, error handling, dan CORS) tanpa mengubah kode.

**AI Contribution:**  
Menyusun daftar skenario terstruktur beserta expected results dan akun uji, serta merangkum hasil pada `docs/`.

**Developer Decisions:**  
Menjalankan pengujian manual langsung di browser dan DevTools Network untuk setiap kelompok M9-A s/d M9-G.

**Verification:**  
Pengujian manual browser oleh developer — seluruh kelompok skenario M9-A s/d M9-G dilaporkan **PASS**.

**Outcome:**  
Integrasi lokal frontend–backend terverifikasi berjalan baik.

---

#### M10 — Deployment Preparation

**Objective:**  
Mengaudit kesiapan deployment ke Render & TiDB Cloud serta menyiapkan konfigurasi production backend.

**Prompt Summary:**  
Meminta AI melakukan audit kesiapan (M10-A), lalu menyiapkan `config/cors.php`, `trustProxies`, `Dockerfile`, dan `.dockerignore` (M10-A2) serta memfinalisasi dokumentasi submission.

**AI Contribution:**  
Mempublish `config/cors.php` berbasis `FRONTEND_URL`, menambahkan `trustProxies(at: '*')` di `bootstrap/app.php`, membuat `Dockerfile` & `.dockerignore`, serta merapikan dokumentasi final.

**Developer Decisions:**  
Tidak menjalankan `migrate` atau `db:seed` otomatis di `Dockerfile` startup, dan memverifikasi Docker build lokal sebelum deployment Render/TiDB Cloud.

**Verification:**  
`php artisan test` (`27 passed, 140 assertions`), serta `docker build` dan `GET /api/v1/health` pada port `8090` (`200 OK`) yang diverifikasi oleh developer.

**Outcome:**  
Konfigurasi container production siap untuk tahap deployment aktual.

---

## B. Important Technical Decisions

| Keputusan                               | Ringkasan Pertimbangan & Hasil Akhir                                                                                                                                                                                                 |
| --------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Paired Transfer Records**             | Menggunakan dua baris `stock_movements` (`out` di asal + `in` di tujuan) dengan `transfer_reference` UUID yang sama dalam satu `DB::transaction()`, agar kolom `warehouse_id` dan `quantity > 0` tetap konsisten dengan skema brief. |
| **Isolasi Warehouse Scope**             | `WarehouseScopeService` selalu membaca relasi `user_warehouses` dari authenticated user dan menghitung `scope_hash` di backend; parameter `user_id`/`role`/`warehouse_id` di luar assignment ditolak (`403`).                        |
| **Stock Adjustment (`adjust`)**         | Diimplementasikan pada `InventoryService::adjust()` dengan parameter `direction` (`increase`/`decrease`) dan memicu invalidasi cache, namun tanpa endpoint publik karena role yang berhak belum ditentukan brief.                    |
| **Transaction & Row Locking**           | Setiap mutasi stok menggunakan `DB::transaction()` + `lockForUpdate()`; pada transfer, penguncian dilakukan berurutan (`min` lalu `max` `warehouse_id`) untuk mencegah deadlock.                                                     |
| **Redis Versioned Keys & Cache Facade** | Menggunakan UUID version token per warehouse (`Cache::add` & `Cache::forever`) melalui `Cache` facade secara penuh agar prefix/serialization konsisten dan tidak bergantung pada `Cache::tags()`.                                    |
| **Cache Failure Fallback**              | `try-catch` hanya membungkus operasi `Cache` facade (baca/tulis/version token/invalidasi) sehingga error Redis fallback ke MySQL (`X-Cache: MISS`) tanpa menutupi error DB, validasi (`422`), atau otorisasi (`403`).                |
| **Pinia Client Cache**                  | Menyimpan hasil per kombinasi `userId` + filter + pagination dengan TTL 60 detik, menjaga timestamp `lastUpdated` asli saat cache hit, dan membersihkan cache saat mutasi atau logout.                                               |
