# PRD — Fitur Reservasi Stok Barang Gudang

## 1. Masalah
Pada sistem inventaris barang gudang saat ini, operator hanya dapat melihat dan mengubah jumlah stok secara langsung. Belum ada mekanisme untuk mengunci (*reserve*) sejumlah stok barang sementara sebelum barang diambil atau diproses keluar. Akibatnya, dua operator dapat menganggap stok yang sama masih bebas dipakai secara bersamaan, serta berisiko menghabiskan stok cadangan (*safety stock*) gudang tanpa sengaja.

## 2. Penggunanya Siapa
**Operator / Staff Gudang** yang telah terautentikasi melalui token Laravel Sanctum (`auth:sanctum`) pada aplikasi frontend maupun REST API.

## 3. Out of Scope
- Alur *multi-level approval* oleh manajer atau supervisor.
- Pengurangan permanen kolom `items.stock` secara otomatis saat reservasi dibuat.
- Kedaluwarsa reservasi otomatis (*scheduled expiry*) maupun pencetakan surat jalan.
- Notifikasi email, Slack, atau webhook eksternal saat reservasi dibuat/dilepas.

## 4. Acceptance Criteria
1. **Kuota Maksimal Reservasi Aktif per User (Aturan Bisnis Non-Obvious):**
   - Setiap user hanya boleh memiliki maksimal **3 reservasi berstatus `active`** secara bersamaan.
   - Jika user yang sudah memiliki 3 reservasi `active` mengirim `POST /api/reservations`, permintaan **ditolak dengan HTTP `422`**.
   - Jika salah satu reservasi dilepas (`release`), kuota kembali berkurang sehingga user dapat membuat reservasi baru.
2. **Batas *Safety Stock* Gudang (Aturan Bisnis Non-Obvious):**
   - Total `quantity` seluruh reservasi `active` pada satu barang tidak boleh menyisakan stok bebas di bawah **2 unit** (`total_active_reserved + quantity <= items.stock - 2`).
   - Permintaan `POST /api/reservations` yang melanggar batas *safety stock* **ditolak dengan HTTP `422`**.
3. **Validasi Input, Eksistensi Data, Autentikasi, dan Otorisasi:**
   - Permintaan tanpa token autentikasi valid **ditolak dengan HTTP `401`**.
   - Permintaan dengan `item_id` yang tidak ada di database **ditolak dengan HTTP `404`**.
   - Permintaan dengan `quantity < 1` atau non-integer **ditolak dengan HTTP `422`**.
   - Permintaan `PATCH /api/reservations/{id}/release` oleh user selain pemilik reservasi **ditolak dengan HTTP `403`**.
4. **Alur Sukses Membuat, Melihat, dan Melepas Reservasi:**
   - `POST /api/reservations` yang valid mengembalikan HTTP **`201`** dengan `status = "active"`, `reservation_code` unik, dan tersimpan di database.
   - `GET /api/reservations` mengembalikan HTTP **`200`** berisi daftar reservasi beserta informasi barang (`item`) dan pemilik (`user`).
   - `PATCH /api/reservations/{id}/release` oleh pemilik mengubah status menjadi `"released"`, mengisi `released_at`, dan mengembalikan HTTP **`200`** (mengulang release pada reservasi yang sudah `released` ditolak **`422`**).
