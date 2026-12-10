# 01 — System Overview

## 1. Gambaran Arsitektur

Sistem dibagi menjadi dua aplikasi terpisah:

- **Backend (`projectt-be/`):** Laravel 13 REST API (`/api/v1`) yang menangani autentikasi (Sanctum), otorisasi berbasis role & warehouse scope, transaksi stok, dan Redis _cache-aside_.
- **Frontend (`projectt-fe/`):** Nuxt 3 SPA (`ssr: false`) dengan TypeScript, Tailwind CSS 3, dan Pinia untuk _client-side caching_ dan UI berbasis role.

```mermaid
flowchart TD
    U[Browser] --> FE[Nuxt 3 SPA - projectt-fe]
    FE -->|HTTPS/JSON + Bearer Token| BE[Laravel REST API - projectt-be]
    BE --> AUTH[Sanctum + EnsureUserHasRole + WarehouseScopeService]
    BE --> CACHE[(Redis Cache - predis)]
    BE --> DB[(MySQL / TiDB Cloud)]
    BE --> SVC[InventoryService & InventoryCacheService]
    SVC --> DB
    SVC --> CACHE
```

## 2. Role dan Batasan Akses

| Role         | Hak Akses Utama                                                                                                     |
| ------------ | ------------------------------------------------------------------------------------------------------------------- |
| `staff`      | Melihat/filter daftar produk, mencatat `stock in` dan `stock out` pada warehouse yang ditugaskan.                   |
| `manager`    | Melihat/filter daftar produk, melakukan `transfer` stok antar-warehouse yang ditugaskan.                            |
| `purchasing` | Melihat/filter daftar produk, melihat daftar produk di bawah `reorder_level` (`/low-stock`).                        |
| `auditor`    | Melihat/filter daftar produk, membaca riwayat pergerakan stok secara _read-only_ (`/products/{product}/movements`). |

## 3. Struktur Frontend (`projectt-fe/`)

- **API Client:** `composables/useApi.ts` berbasis `$fetch` dengan `runtimeConfig.public.apiBase` dan penanganan `401` terpusat.
- **State Management:**
  - `stores/auth.ts`: manajemen token (`localStorage`), `login()`, `logout()`, dan deduplikasi `fetchMe()`.
  - `stores/inventory.ts`: daftar produk, referensi kategori/warehouse, dan cache Pinia (TTL 60 detik).
- **Route Middleware:** `middleware/auth.ts` dan `middleware/guest.ts`.
- **Halaman & Komponen:** `pages/login.vue`, `pages/index.vue`, `pages/inventory/index.vue`, `components/movements/StockMovementForm.vue`, `pages/transfer.vue`, `pages/low-stock.vue`, `pages/movements/index.vue`, dan `layouts/default.vue`.

## 4. Keputusan Teknis Final

| Topik                 | Keputusan                                                                                                                                                  |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Representasi Transfer | _Paired movement records_ (`out` di asal + `in` di tujuan) dengan `transfer_reference` UUID yang sama dalam satu `DB::transaction()`.                      |
| Operasi `adjust`      | Didukung di `InventoryService::adjust()` (parameter `direction`: `increase`/`decrease`) dan cache invalidation; tidak diekspos sebagai endpoint publik.    |
| Concurrency Control   | `DB::transaction()` + pessimistic row locking (`lockForUpdate()`), dengan urutan lock `min`/`max` `warehouse_id` saat transfer.                            |
| Backend Cache         | Redis (`predis/predis`), UUID _versioned keys_ per warehouse, TTL via `INVENTORY_CACHE_TTL`, fallback ke DB tanpa HTTP `500`.                              |
| Frontend Rendering    | Nuxt 3 SPA mode (`ssr: false`).                                                                                                                            |
| Kesiapan Deployment   | Sudah ter-deploy di Render (Web Service Docker `projectt-be`, Static Site `projectt-fe`, Key Value Redis) dan TiDB Cloud Starter (MySQL-compatible + TLS). |
