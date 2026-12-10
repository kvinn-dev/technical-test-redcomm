# 06 — Testing and Verification

## 1. Testing Scope & Environment

- **Backend Automated Tests:** PHPUnit `12.5.48` menggunakan database testing SQLite `:memory:` dan cache driver `array` (`phpunit.xml`).
- **Concurrency & Integration Verification (Lokal):** MySQL `9.7.2` (`redcomm_inventory`) dan Redis lokal (`127.0.0.1:6379`, `predis/predis`).
- **Frontend:** Nuxt `3.21.11` SPA build (`npm run build`) dan verifikasi manual integrasi browser terhadap backend lokal.

## 2. Automated Test Results (Backend)

Perintah: `cd projectt-be && php artisan test`  
Hasil aktual terakhir: **27 passed, 140 assertions** (`478ms`).

| Test Suite                                 | Jumlah Test | Cakupan Utama                                                                                                                                                             | Status   |
| ------------------------------------------ | :---------: | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- |
| `AuthenticationTest`                       |      5      | Login valid/invalid, proteksi `401`, `/me`, logout _current token_                                                                                                        | **PASS** |
| `AuthorizationAndScopeTest`                |      4      | Role middleware (`403` + manipulasi payload), `/warehouses` scoped, `/categories`, `WarehouseScopeService`                                                                | **PASS** |
| `InventoryOperationsTest`                  |      9      | `stockIn`, `stockOut`, insufficient stock (`422`), `transfer` paired records + rollback, role permissions, filter/pagination, `adjust`, `PUT`/`DELETE` movements (`405`)  | **PASS** |
| `InventoryCachingTest`                     |      7      | `HIT`/`MISS`, filter key isolation, scope isolation, invalidation `in`/`out`/`transfer`/`adjust` + rollback, TTL config, `Cache::get`/`put`/invalidation failure fallback | **PASS** |
| `Unit\ExampleTest` & `Feature\ExampleTest` |      2      | Baseline Laravel                                                                                                                                                          | **PASS** |

## 3. Concurrency Verification (MySQL Lokal)

Dijalankan langsung menggunakan proses PHP paralel terhadap MySQL `9.7.2` (`redcomm_inventory`):

| Skenario              | Kondisi Awal & Proses                                          | Hasil Aktual                                                           | Status   |
| --------------------- | -------------------------------------------------------------- | ---------------------------------------------------------------------- | -------- |
| Concurrent `stockOut` | Stok `10`, `5` proses paralel @ `4`                            | `2 OK`, `3 REJECTED`, stok akhir `2` (non-negatif)                     | **PASS** |
| Concurrent `transfer` | `JKT-01=10`, `SBY-01=5` (total `15`), `4` proses paralel @ `4` | `2 OK`, `2 REJECTED`, akhir `JKT-01=2`, `SBY-01=13` (total tetap `15`) | **PASS** |

## 4. Cache Verification (Redis Lokal Aktual)

Dijalankan via `php artisan tinker` terhadap `redis-server` lokal (`CACHE_STORE=redis`, `REDIS_CLIENT=predis`):

- Request 1 (`GET /api/v1/products`) -> `X-Cache: MISS` — **PASS**
- Request 2 identik -> `X-Cache: HIT` — **PASS**
- Setelah `invalidateWarehouses()` -> Request 3 -> `X-Cache: MISS` — **PASS**

## 5. Manual Backend & API Verification (Postman)

Selain automated test suite, developer telah melakukan verifikasi manual terhadap endpoint `/api/v1` menggunakan Postman pada environment MySQL & Redis lokal:

| Milestone | Cakupan Pengujian Manual                                                                                                     | Status              | Keterangan                                                                       |
| --------- | ---------------------------------------------------------------------------------------------------------------------------- | ------------------- | -------------------------------------------------------------------------------- |
| **M2**    | Koneksi MySQL lokal, hasil migration, dan data seeder                                                                        | **PASS** _(Manual)_ | Diverifikasi langsung oleh developer.                                            |
| **M3**    | Login, Bearer token `/me`, `/warehouses`, `/categories`, dan logout                                                          | **PASS** _(Manual)_ | Diverifikasi manual via API client oleh developer.                               |
| **M4**    | `GET /products` (filter & scope), `stock-movements/in`, `out`, `transfer`, `/low-stock`, dan `/products/{product}/movements` | **PASS** _(Manual)_ | Diverifikasi manual via Postman oleh developer.                                  |
| **M5**    | Header `X-Cache: MISS` / `HIT` pada `GET /products` dan invalidasi cache setelah movement                                    | **PASS** _(Manual)_ | Diverifikasi manual via Postman terhadap Redis lokal oleh developer.             |
| **M9-B6** | Uji bypass warehouse scope via API (`GET /products?warehouse_id=2` dengan token `staff`)                                     | **PASS** _(Manual)_ | Backend mengembalikan HTTP `403 Forbidden` (diverifikasi manual oleh developer). |

## 6. Frontend, Integration & Docker Verification

| Jenis Pengujian                            | Cakupan                                                                                                                                                                                                                                                                                 | Status                                                           | Keterangan                                                                                       |
| ------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| Frontend SPA Build (`npm run build`)       | Kompilasi Nuxt 3 + Tailwind + Pinia (`199` client modules)                                                                                                                                                                                                                              | **PASS**                                                         | Terverifikasi langsung via CLI.                                                                  |
| Frontend & API Integration (M9-A s/d M9-G) | M9-A (Auth & protected routes), M9-B (Role nav & warehouse scope), M9-C (List, filter, pagination, `Last updated`), M9-D (`in`/`out`/`transfer` & `422`), M9-E (`low-stock` & `movements` read-only), M9-F (Pinia TTL 60s & Redis `X-Cache: HIT/MISS`), M9-G (`401`/`403`/`422` & CORS) | **PASS** _(Manual, Not Independently Verified by automated E2E)_ | Seluruh skenario M9-A s/d M9-G diverifikasi manual di browser & DevTools/Postman oleh developer. |
| Docker Local Build & Health Check (M10-A2) | `docker build` + `GET /api/v1/health` pada port `8090`                                                                                                                                                                                                                                  | **PASS** _(Dilaporkan developer)_                                | Container mengembalikan `200 OK`.                                                                |
| Frontend Typecheck (`npm run typecheck`)   | `nuxt typecheck`                                                                                                                                                                                                                                                                        | **NOT TESTED**                                                   | `vue-tsc` belum terpasang di `devDependencies`.                                                  |
| TiDB Cloud & Render Public Deployment      | Koneksi TLS TiDB, `migrate --force`, `db:seed --force`, Render Web Service, Key Value (Redis), dan Static Site                                                                                                                                                                          | **PASS**                                                         | Deployment live dan berjalan tanpa error.                                                        |

## 7. Known Limitations

- Pengujian concurrency paralel (`stockOut` dan `transfer`) baru dijalankan pada MySQL `9.7.2` lokal.
- Belum terdapat automated E2E test suite di sisi frontend (`projectt-fe`).
