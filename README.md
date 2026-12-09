# Multi-Warehouse Inventory Management System

Aplikasi manajemen inventaris multi-warehouse untuk melacak stok produk di beberapa lokasi gudang, mencatat pergerakan barang (masuk, keluar, transfer antar-gudang, dan penyesuaian), serta memantau produk dengan stok menipis berdasarkan hak akses masing-masing peran pengguna.

## Gambaran Besar Fitur

- **Multi-Warehouse Stock Tracking:** Memantau jumlah stok setiap produk per gudang secara terpisah dan konsisten.
- **Role & Warehouse-Scoped Access:** Pembatasan akses berdasarkan peran (`staff`, `manager`, `purchasing`, `auditor`) dan daftar gudang yang ditugaskan kepada pengguna.
- **Stock Movements & Atomic Transfer:** Pencatatan barang masuk/keluar, validasi agar stok tidak pernah negatif, serta transfer antar-gudang dalam satu transaksi database yang atomik.
- **Low-Stock Monitoring & Audit Trail:** Daftar produk di bawah _reorder level_ untuk tim purchasing dan riwayat pergerakan stok (_append-only_) untuk auditor.
- **Read-Path Caching:** Caching daftar produk di backend (Redis-compatible dengan _versioned keys_) dan di frontend (Pinia) untuk mempercepat pembacaan data tanpa mengorbankan akurasi stok.

## Arsitektur & Tech Stack

- **Backend (`projectt-be/`):** Laravel REST API, Eloquent ORM, TiDB Cloud (MySQL-compatible), Redis-compatible cache store.
- **Frontend (`projectt-fe/`):** Nuxt 3 (SPA mode), Vue 3 Composition API, TypeScript, Pinia, Tailwind CSS.
