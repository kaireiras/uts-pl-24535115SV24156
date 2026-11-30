# Product Requirements Document (PRD): Fitur Ulasan Pengunjung (Guestbook & Testimonials)

## 1. Masalah
Situs web portofolio saat ini hanya menampilkan daftar proyek secara satu arah tanpa bukti sosial (*social proof*) dari rekan kerja, klien, maupun pengunjung. Jika kolom ulasan dibuka begitu saja tanpa batasan, halaman berisiko dipenuhi spam promosi berulang dari pengirim yang sama atau tautan iklan eksternal yang merusak kredibilitas portofolio.

## 2. Penggunanya Siapa
- **Pengunjung Publik (Guest):** Rekan kerja, klien, atau rekruter yang ingin membaca ulasan yang sudah terverifikasi dan mengirimkan ulasan baru mengenai kolaborasi atau karya di portofolio.
- **Pemilik Portofolio (Admin):** Pemilik situs yang memoderasi ulasan masuk agar hanya ulasan yang relevan dan sah yang tampil ke publik.

## 3. Out of Scope
- Sistem login atau registrasi akun khusus bagi pengunjung (pengunjung mengisi nama dan email langsung tanpa membuat akun).
- Fitur balasan berantai (*nested reply*), penyuntingan ulasan oleh pengunjung setelah terkirim, maupun unggah lampiran gambar/file pada ulasan.
- Sistem notifikasi email otomatis ketika ulasan dikirim atau disetujui.

## 4. Acceptance Criteria
1. **AC-1 (Kuota Maksimal Ulasan per Email - Aturan Bisnis):** Satu alamat email hanya diperbolehkan mengirimkan maksimal 2 ulasan. Permintaan pengiriman ulasan ke-3 menggunakan alamat email yang sama wajib ditolak dengan status HTTP `422 Unprocessable Entity` beserta pesan error validasi.
2. **AC-2 (Larangan Tautan Eksternal / Anti-Spam URL - Aturan Bisnis):** Isi pesan ulasan tidak boleh mengandung tautan web (`http://`, `https://`, atau `www.`) dan wajib memiliki panjang minimal 20 karakter. Pengiriman pesan yang mengandung tautan atau kurang dari 20 karakter wajib ditolak dengan status HTTP `422 Unprocessable Entity`.
3. **AC-3 (Moderasi Default Sebelum Tayang):** Setiap ulasan baru yang berhasil dikirim tersimpan dengan status `is_approved = false` dan mengembalikan HTTP `201 Created`. Endpoint publik `GET /api/testimonials` hanya mengembalikan daftar ulasan yang memiliki status `is_approved = true` (ulasan baru tidak langsung tampil sebelum disetujui admin).
4. **AC-4 (Persetujuan Ulasan oleh Admin):** Admin yang terotentikasi dapat menyetujui ulasan melalui `PATCH /api/testimonials/{id}/approve` (HTTP `200 OK`), sedangkan pengguna tanpa otentikasi yang mengakses endpoint ini wajib ditolak dengan HTTP `401 Unauthorized`.
