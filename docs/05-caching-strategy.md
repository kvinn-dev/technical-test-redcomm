# 05 — Caching Strategy

## 1. Backend Caching (Laravel + Redis `predis/predis`)

Diimplementasikan pada `InventoryCacheService` dan `ProductController::index()` untuk endpoint `GET /api/v1/products`.

### Cache Key & Isolasi Scope

```text
inventory:products:scope:{scope_hash}:ver:{version_hash}:cat:{category}:wh:{warehouse}:page:{page}:per:{per_page}
```

- `scope_hash`: 16 karakter awal `sha256` dari daftar `effectiveWarehouseIds` yang sudah diurutkan ascending (dihitung di backend via `WarehouseScopeService`, tidak pernah dari client).
- `version_hash`: 16 karakter awal `sha256` dari pasangan `"{warehouseId}:{uuidToken}"` untuk setiap warehouse dalam cakupan efektif.
- Validasi `WarehouseScopeService::authorizeWarehouse()` dijalankan **sebelum** membaca atau menulis cache.

### TTL & Version Token

- TTL produk diambil dari `config('inventory.cache_ttl')` -> `env('INVENTORY_CACHE_TTL', 60)` (default `60` detik).
- Version token (`inventory:wh:{id}:ver`) disimpan tanpa TTL:
  - Inisialisasi awal menggunakan `Cache::add($key, (string) Str::uuid())` agar aman dari race condition.
  - Pembaruan token saat invalidasi menggunakan `Cache::forever($key, (string) Str::uuid())`.
- Seluruh operasi cache menggunakan Laravel `Cache` facade secara konsisten (tanpa mencampur `Redis` facade) agar prefix dan serialization seragam.

### Post-Commit Invalidation

emg
`InventoryService` memanggil `InventoryCacheService::invalidateWarehouses()` **setelah** `DB::transaction()` berhasil commit:

- `stockIn`, `stockOut`, `adjust`: menginvalidasi 1 warehouse terdampak.
- `transfer`: menginvalidasi `source_warehouse_id` dan `destination_warehouse_id`.
- Jika transaksi rollback, invalidasi tidak dijalankan.

### Fallback & `X-Cache` Header

- Operasi `Cache` facade dibungkus `try-catch (Throwable $e)` secara terarah (`getOrCreateVersionToken`, `getProductList`, `putProductList`, `invalidateWarehouses`).
- Jika Redis gagal saat baca/tulis/baca version token, sistem mencatat `Log::warning(...)`, melakukan _bypass_ ke MySQL, dan mengembalikan HTTP `200` dengan header `X-Cache: MISS` (error database/validasi/otorisasi tetap dilempar normal).
- Jika Redis gagal saat invalidasi setelah DB commit, sistem mencatat `Log::error(...)` dan mutasi tetap sukses (`201`); risiko _stale cache_ dibatasi maksimal oleh `INVENTORY_CACHE_TTL` (`60` detik).

## 2. Frontend Caching (Pinia — `stores/inventory.ts`)

- Key cache Pinia: `u:{userId}:cat:{cat}:wh:{wh}:p:{page}:pp:{per_page}`.
- Frontend TTL: `60_000` ms (60 detik).
- Kunjungan ulang ke `/inventory` dalam TTL menggunakan `cacheEntries[key]` tanpa request API baru dan mempertahankan timestamp `lastUpdated` asli.
- Setelah `stockIn`, `stockOut`, atau `transfer` berhasil, frontend memanggil `invalidateProductCache()` (dan `fetchProducts(true)` pada `StockMovementForm.vue`).
- Saat `logout()` atau HTTP `401`, `useInventoryStore().clearCache()` dipanggil untuk mencegah kebocoran data antar-akun.
