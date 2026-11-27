# Implementation Plan — Fitur Reservasi Stok Barang (`item_reservations`)

Rencana pengerjaan fitur mengikuti alur **spec-first & test-first**. Setiap langkah di bawah berdiri sendiri, dapat diverifikasi selesai/gagal secara independen, dan dipetakan menjadi **tepat satu commit**.

## Langkah 1 — Spesifikasi Produk, Bentuk Data, Kontrak API, dan Rencana
- **Lingkup:** Membuat `PRD.md`, `erd.md`, `openapi.yaml`, dan `plan.md` di root repository sebelum menulis migrasi, tes, maupun kode implementasi.
- **Kriteria Selesai:** Keempat file tersedia dan konsisten: `PRD.md` memuat 4 bagian wajib + >=3 acceptance criteria yang bisa gagal, `erd.md` mendefinisikan kolom & constraint DB, `openapi.yaml` memuat seluruh endpoint beserta kode sukses & error, dan `plan.md` membagi pekerjaan menjadi 5 langkah.
- **Kriteria Gagal:** Ada dokumen yang belum dibuat, aturan bisnis antar-dokumen bertentangan, atau kode implementasi dibuat sebelum dokumen di-commit.
- **Target Commit:** Commit 1 (`docs: add PRD, ERD, OpenAPI contract, and implementation plan`)

## Langkah 2 — Migrasi Database dan Model Eloquent
- **Lingkup:** Membuat migrasi tabel `item_reservations` di `backend/database/migrations/` sesuai `erd.md` (termasuk `unique` pada `reservation_code`, `foreignId` ke `items` & `users`, `unsignedInteger` untuk `quantity`, dan `nullable` pada `note` & `released_at`) serta model `ItemReservation` beserta relasinya di `Item` dan `User`.
- **Kriteria Selesai:** `php artisan migrate:fresh` berjalan tanpa error dan skema tabel `item_reservations` menegakkan seluruh constraint (`PRIMARY KEY`, `UNIQUE`, `FOREIGN KEY`, `NOT NULL`, `NULLABLE`).
- **Kriteria Gagal:** Migrasi gagal dijalankan atau ada constraint dari `erd.md` yang tidak ditegakkan di database.
- **Target Commit:** Commit 2 (`feat(db): add item_reservations migration and eloquent relations`)

## Langkah 3 — Penulisan Feature Test Acceptance Criteria (TDD Red)
- **Lingkup:** Membuat `backend/tests/Feature/ItemReservationTest.php` untuk menguji seluruh acceptance criteria di `PRD.md` (kuota maksimal 3 reservasi aktif -> `422`, batas *safety stock* 2 unit -> `422`, `401`, `404`, `403`, serta alur sukses `201`, `200`, dan `release`).
- **Kriteria Selesai:** File test ter-commit **sebelum** implementasi endpoint, dan hasil eksekusi `php artisan test` menunjukkan seluruh test fitur reservasi berstatus **FAIL / MERAH** karena endpoint belum diimplementasikan (bukan karena syntax error).
- **Kriteria Gagal:** Test tidak dijalankan, gagal karena syntax error, atau kode implementasi sudah masuk pada commit yang sama/sebelumnya.
- **Target Commit:** Commit 3 (`test: add failing acceptance tests for item reservations`)

## Langkah 4 — Implementasi Backend API & Aturan Bisnis (TDD Green)
- **Lingkup:** Menambahkan `ReservationController`, rute `/api/reservations` dan `/api/reservations/{reservation}/release` pada `backend/routes/api.php` (terproteksi `auth:sanctum`), serta penegakan aturan bisnis dalam transaksi database (`DB::transaction` + `lockForUpdate`).
- **Kriteria Selesai:** Seluruh test di `backend/tests/Feature/ItemReservationTest.php` dan suite existing lulus (**PASS / HIJAU**) saat menjalankan `php artisan test`, **tanpa mengubah file test** dari Langkah 3.
- **Kriteria Gagal:** Ada test yang gagal, endpoint tidak sesuai `openapi.yaml`, atau file test diubah agar lulus.
- **Target Commit:** Commit 4 (`feat(api): implement item reservation endpoints and business rules`)

## Langkah 5 — Integrasi Frontend Vue & Verifikasi Docker Compose
- **Lingkup:** Menambahkan antarmuka reservasi stok barang pada `frontend/` (form reservasi per barang, daftar reservasi aktif, tampilan pesan error `422` dari backend, dan aksi *release*) lalu menjalankan seluruh layanan lewat `docker compose up -d --build`.
- **Kriteria Selesai:** Fitur berjalan end-to-end dari frontend (`http://localhost:8080`) terhubung ke backend (`http://localhost:8000`) & MySQL di Docker Compose, dan `npm run build` sukses tanpa error.
- **Kriteria Gagal:** Container gagal jalan, frontend error saat memanggil API reservasi, atau aturan `422` tidak terlihat saat dicoba dari UI.
- **Target Commit:** Commit 5 (`feat(ui): add item reservation workflow in frontend`)
