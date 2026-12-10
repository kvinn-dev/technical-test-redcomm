# 04 — API Documentation

Base URL lokal: `/api/v1` (seluruh endpoint kecuali `/health` dan `/auth/login` membutuhkan header `Authorization: Bearer <token>`).

Seluruh response menggunakan helper `ApiResponse`:

- Sukses: `{ "message": "...", "data": ..., "meta": { ... } }` (`meta` opsional untuk pagination).
- Error: `{ "message": "...", "errors": { ... } }` (`errors` opsional untuk validasi `422`).

## 1. Health & Autentikasi

| Method | Endpoint              | Akses          | Keterangan                                                                                             |
| ------ | --------------------- | -------------- | ------------------------------------------------------------------------------------------------------ |
| `GET`  | `/api/v1/health`      | Publik         | Mengembalikan `{ status, service, timestamp }` (`200`).                                                |
| `POST` | `/api/v1/auth/login`  | Publik         | Body: `{ email, password }`. Mengembalikan `{ token, token_type: "Bearer", user }` (`200`) atau `401`. |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum` | Mencabut _current access token_ saja (`200`).                                                          |
| `GET`  | `/api/v1/me`          | `auth:sanctum` | Mengembalikan `{ user }` lengkap dengan `role` dan `warehouses` (`200`).                               |

## 2. Data Referensi

| Method | Endpoint             | Akses          | Keterangan                                                                                  |
| ------ | -------------------- | -------------- | ------------------------------------------------------------------------------------------- |
| `GET`  | `/api/v1/warehouses` | `auth:sanctum` | Daftar warehouse aktif yang ditugaskan kepada pengguna (`id`, `name`, `code`, `is_active`). |
| `GET`  | `/api/v1/categories` | `auth:sanctum` | Daftar kategori produk (`id`, `name`).                                                      |

## 3. Produk & Inventaris

### `GET /api/v1/products` (`auth:sanctum`)

Query parameters: `category_id` (opsional), `warehouse_id` (opsional; `403` jika di luar assignment), `page` (default `1`), `per_page` (default `20`, max `100`).

Response Headers: `X-Cache: HIT` atau `X-Cache: MISS`.

Contoh item `data`:

```json
{
  "id": 1,
  "sku": "ELC-001",
  "name": "Barcode Scanner",
  "unit": "pcs",
  "category": { "id": 1, "name": "Electronics" },
  "stocks": [
    {
      "warehouse_id": 1,
      "warehouse_name": "Jakarta Central",
      "warehouse_code": "JKT-01",
      "quantity": 25
    }
  ],
  "reorder_level": 10
}
```

## 4. Pergerakan Stok, Low Stock, dan Riwayat

| Method | Endpoint                               | Role         | Request Body / Params                                                                  | Status Sukses                                   |
| ------ | -------------------------------------- | ------------ | -------------------------------------------------------------------------------------- | ----------------------------------------------- |
| `POST` | `/api/v1/stock-movements/in`           | `staff`      | `{ product_id, warehouse_id, quantity (>=1), note? }`                                  | `201`                                           |
| `POST` | `/api/v1/stock-movements/out`          | `staff`      | `{ product_id, warehouse_id, quantity (>=1), note? }`                                  | `201` (`422` jika stok kurang)                  |
| `POST` | `/api/v1/stock-movements/transfer`     | `manager`    | `{ product_id, source_warehouse_id, destination_warehouse_id, quantity (>=1), note? }` | `201` (`422` jika stok kurang / warehouse sama) |
| `GET`  | `/api/v1/low-stock`                    | `purchasing` | `?per_page=20`                                                                         | `200`                                           |
| `GET`  | `/api/v1/products/{product}/movements` | `auditor`    | `?per_page=20`                                                                         | `200` (read-only; `PUT`/`DELETE` -> `405`)      |
