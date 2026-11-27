# ERD — Fitur Reservasi Stok Barang Gudang

## Diagram Relasi

```mermaid
erDiagram
    USERS ||--o{ ITEM_RESERVATIONS : "membuat"
    ITEMS ||--o{ ITEM_RESERVATIONS : "direservasi pada"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp created_at
        timestamp updated_at
    }

    ITEMS {
        bigint id PK
        string name
        string sku UK
        string category
        int stock
        decimal price
        text description "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ITEM_RESERVATIONS {
        bigint id PK
        string reservation_code UK
        bigint item_id FK
        bigint user_id FK
        int quantity "unsigned"
        string status "default active"
        text note "nullable"
        timestamp released_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

## Detail Tabel Baru: `item_reservations`

| Kolom | Tipe Data | Constraint Database | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identifier unik reservasi |
| `reservation_code` | `VARCHAR(50)` | `UNIQUE`, `NOT NULL` | Kode unik reservasi (mis. `RSV-XXXXXXXX`) |
| `item_id` | `BIGINT UNSIGNED` | `FOREIGN KEY` -> `items(id)` `ON DELETE CASCADE`, `NOT NULL` | Barang yang direservasi |
| `user_id` | `BIGINT UNSIGNED` | `FOREIGN KEY` -> `users(id)` `ON DELETE CASCADE`, `NOT NULL` | User pemilik reservasi |
| `quantity` | `INT UNSIGNED` | `NOT NULL` | Jumlah unit yang direservasi (>= 1 divalidasi di aplikasi) |
| `status` | `VARCHAR(20)` | `NOT NULL`, `DEFAULT 'active'`, `INDEX` | Status reservasi: `active` atau `released` |
| `note` | `TEXT` | `NULLABLE` | Catatan keperluan reservasi (opsional) |
| `released_at` | `TIMESTAMP` | `NULLABLE` | Waktu reservasi dilepas; `NULL` selama masih `active` |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan record |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan terakhir |

## Relasi & Aturan Integritas
1. **`users` 1-to-N `item_reservations`:** Satu user dapat memiliki banyak riwayat reservasi (`user_id` wajib merujuk ke `users.id` yang valid).
2. **`items` 1-to-N `item_reservations`:** Satu barang dapat memiliki banyak record reservasi (`item_id` wajib merujuk ke `items.id` yang valid).
3. **Aturan yang Ditegakkan di Database:**
   - Keunikan kode reservasi (`UNIQUE` pada `reservation_code`).
   - Integritas referensial `item_id` dan `user_id` melalui `FOREIGN KEY` constraint.
   - Tipe unsigned dan constraint `NOT NULL` vs `NULLABLE` pada setiap kolom sesuai tabel di atas.
4. **Aturan yang Ditegakkan di Layer Aplikasi (Transaksi DB):**
   - Maksimal 3 reservasi `active` per user.
   - Total `quantity` reservasi `active` per barang tidak melebihi `items.stock - 2` (*safety stock* 2 unit).
