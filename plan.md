# Rencana Implementasi (Implementation Plan)

Pengerjaan fitur Ulasan Pengunjung (*Guestbook & Testimonials*) dibagi menjadi 5 langkah atomik. Setiap langkah menghasilkan tepat satu commit di Git.

## Langkah 1: Spesifikasi Produk, Skema Data, dan Kontrak API
- **Artefak:** `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`.
- **Kriteria Selesai:** Keempat dokumen spesifikasi tersimpan di root repository, memuat batas masalah, 4 acceptance criteria terukur, definisi skema tabel `testimonials`, serta kontrak endpoint HTTP `200`, `201`, `401`, dan `422`.
- **Kriteria Gagal:** Dokumen belum lengkap atau kriteria penerimaan tidak dapat diuji secara objektif.

## Langkah 2: Migrasi Basis Data dan Model Eloquent
- **Artefak:** `backend/database/migrations/*_create_testimonials_table.php`, `backend/app/Models/Testimonial.php`.
- **Kriteria Selesai:** File migrasi menetapkan seluruh batasan kolom (`NOT NULL`, `INDEX` pada `author_email`, `TINYINT UNSIGNED` untuk `rating`, `DEFAULT false` untuk `is_approved`), model `Testimonial` memiliki konfigurasi `$fillable` dan `$casts`, serta `php artisan migrate` berjalan tanpa galat.
- **Kriteria Gagal:** Migrasi gagal dijalankan atau constraint basis data tidak sesuai dengan `erd.md`.

## Langkah 3: Penulisan Feature Test Terlebih Dahulu (TDD - Red Phase)
- **Artefak:** `backend/tests/Feature/TestimonialApiTest.php`.
- **Kriteria Selesai:** File pengujian mencakup seluruh acceptance criteria (AC-1 batas maksimal 2 ulasan per email, AC-2 penolakan tautan URL dan pesan kurang dari 20 karakter, AC-3 status moderasi default, dan AC-4 persetujuan admin). Saat `php artisan test` dijalankan sebelum kode pengendali dibuat, seluruh pengujian fitur ini berstatus **FAIL (Merah)**.
- **Kriteria Gagal:** Tes langsung hijau sebelum implementasi atau tes tidak menguji aturan bisnis pada `PRD.md`.

## Langkah 4: Implementasi Endpoint API Backend (TDD - Green Phase)
- **Artefak:** `backend/app/Http/Controllers/TestimonialController.php`, `backend/routes/api.php`.
- **Kriteria Selesai:** Controller dan rute API (`GET /api/testimonials`, `POST /api/testimonials`, dan `PATCH /api/testimonials/{id}/approve`) selesai diimplementasikan. Saat `php artisan test` dijalankan ulang **tanpa mengubah file pengujian dari Langkah 3**, seluruh tes berubah menjadi **PASS (Hijau)**.
- **Kriteria Gagal:** Masih terdapat test case yang gagal atau file tes harus dimodifikasi agar lolos.

## Langkah 5: Integrasi Antarmuka Frontend Vue 3 dan Pengujian Kontainer
- **Artefak:** `frontend/src/views/HomeView.vue` (atau komponen ulasan terkait) dan `frontend/src/views/AdminView.vue`.
- **Kriteria Selesai:** Pengunjung dapat membaca daftar ulasan terverifikasi dan mengirimkan ulasan baru melalui antarmuka web yang berjalan di atas `docker-compose`, pesan error `422` (kuota email/URL spam) tampil jelas di UI, serta admin dapat menyetujui ulasan masuk.
- **Kriteria Gagal:** Antarmuka gagal terhubung ke endpoint backend atau gagal dijalankan melalui layanan Docker Compose.
