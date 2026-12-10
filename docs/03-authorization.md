# 03 — Authorization

## 1. Matriks Otorisasi

| Kemampuan                                                  | `staff` | `manager` | `purchasing` | `auditor` |
| ---------------------------------------------------------- | :-----: | :-------: | :----------: | :-------: |
| Melihat & memfilter daftar produk (`/products`)            |   Ya    |    Ya     |      Ya      |    Ya     |
| Mencatat stock in (`/stock-movements/in`)                  |   Ya    |   Tidak   |    Tidak     |   Tidak   |
| Mencatat stock out (`/stock-movements/out`)                |   Ya    |   Tidak   |    Tidak     |   Tidak   |
| Transfer antar-warehouse (`/stock-movements/transfer`)     |  Tidak  |    Ya     |    Tidak     |   Tidak   |
| Melihat daftar low-stock (`/low-stock`)                    |  Tidak  |   Tidak   |      Ya      |   Tidak   |
| Membaca riwayat movement (`/products/{product}/movements`) |  Tidak  |   Tidak   |    Tidak     |    Ya     |
| Mengubah atau menghapus movement history                   |  Tidak  |   Tidak   |    Tidak     |   Tidak   |

_Catatan:_ `InventoryService::adjust()` tersedia pada service layer dan memicu invalidasi cache, namun sengaja belum diekspos sebagai endpoint publik karena role yang berhak belum ditetapkan pada brief.

## 2. Dua Dimensi Otorisasi di Backend

1. **Authentication (`auth:sanctum`):** Memastikan request membawa Bearer token yang valid (`401` jika tidak ada/kedaluwarsa).
2. **Role Permission (`EnsureUserHasRole`):** Middleware `role:...` memvalidasi `$request->user()->role` (`403` jika tidak diizinkan).
3. **Warehouse Scope (`WarehouseScopeService`):**
   - Mengambil daftar ID warehouse aktif dari relasi `user_warehouses` milik authenticated user.
   - `authorizeWarehouse($user, $warehouseId)` menolak akses di luar assignment dengan HTTP `403`.
   - `authorizeTransferWarehouses($user, $sourceId, $destId)` memvalidasi akses ke kedua warehouse saat transfer.
   - Input `user_id`, `role`, atau daftar warehouse dari client tidak pernah dipercaya.
