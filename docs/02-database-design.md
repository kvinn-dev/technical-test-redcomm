# 02 — Database Design

## 1. Entitas dan Relasi

```mermaid
erDiagram
    USERS ||--o{ USER_WAREHOUSES : assigned
    WAREHOUSES ||--o{ USER_WAREHOUSES : includes
    CATEGORIES ||--o{ PRODUCTS : categorizes
    PRODUCTS ||--o{ STOCKS : has
    WAREHOUSES ||--o{ STOCKS : stores
    PRODUCTS ||--o{ STOCK_MOVEMENTS : moved
    WAREHOUSES ||--o{ STOCK_MOVEMENTS : records
    USERS ||--o{ STOCK_MOVEMENTS : creates
```

Daftar tabel inti yang diimplementasikan melalui Laravel migrations (`projectt-be/database/migrations/`):

1. `users` — `id`, `name`, `email` (unique), `role` (`string(32)`, default `'staff'`, indexed), `password`, timestamps.
2. `warehouses` — `id`, `name`, `code` (`string(64)`, unique), `is_active` (boolean, indexed), timestamps.
3. `user_warehouses` — `id`, `user_id` (FK `users` cascade), `warehouse_id` (FK `warehouses` cascade), unique `(user_id, warehouse_id)`, index `(warehouse_id, user_id)`.
4. `categories` — `id`, `name`, timestamps.
5. `products` — `id`, `sku` (`string(64)`, unique), `name`, `category_id` (FK `categories` restrict), `unit`, `reorder_level` (`unsignedInteger`), `is_active` (boolean), index `(category_id, is_active)`.
6. `stocks` — `id`, `product_id` (FK `products` cascade), `warehouse_id` (FK `warehouses` cascade), `quantity` (`unsignedInteger`, default `0`), unique `(product_id, warehouse_id)`, index `(warehouse_id, product_id)`.
7. `stock_movements` — `id`, `product_id` (FK `products` restrict), `warehouse_id` (FK `warehouses` restrict), `type` (`string(20)`), `quantity` (`unsignedInteger`), `transfer_reference` (`uuid`, nullable, indexed), `note` (`text`, nullable), `created_by` (FK `users` restrict), `created_at` (`timestamp`, append-only), index `(product_id, warehouse_id, created_at)`.

## 2. Aturan Konsistensi Stok & Movement

- **Stok Non-Negatif:** Dijaga di level database dengan `unsignedInteger` pada `stocks.quantity` dan di application layer melalui `InventoryService` (`lockForUpdate()` + `ValidationException`).
- **Satu Record per Produk-Warehouse:** Dijamin oleh unique constraint `(product_id, warehouse_id)` pada `stocks` dan helper `InventoryService::lockOrCreateStock()`.
- **Transfer (Paired Movement Records):** Satu operasi transfer mengurangi stok asal dan menambah stok tujuan dalam satu `DB::transaction()`, serta mencatat dua baris pada `stock_movements` (`out` di asal dan `in` di tujuan) dengan `transfer_reference` UUID yang sama.
- **Adjustment (`adjust`):** `InventoryService::adjust()` menerima parameter `direction` (`increase` / `decrease`) dengan `quantity` positif dan mencatat `type = 'adjust'`.
- **Append-Only History:** Tabel `stock_movements` tidak memiliki `updated_at` dan tidak memiliki endpoint update/delete.
