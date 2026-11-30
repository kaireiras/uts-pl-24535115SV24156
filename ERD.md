# Entity Relationship Diagram (ERD) & Skema Basis Data

## 1. Diagram Relasi Entitas
Tabel `testimonials` berdiri sebagai entitas mandiri untuk menampung masukan pengunjung publik, tanpa ketergantungan foreign key ke tabel `users` karena pengirim adalah pengunjung publik (non-authenticated).

```text
+-------------------------------------------------------+
|                     testimonials                      |
+-------------------------------------------------------+
| PK | id            | BIGINT UNSIGNED (AUTO_INCREMENT) |
|    | author_name   | VARCHAR(100) NOT NULL            |
|    | author_email  | VARCHAR(150) NOT NULL [INDEX]    |
|    | role_company  | VARCHAR(100) NULL                |
|    | rating        | TINYINT UNSIGNED NOT NULL        |
|    | message       | TEXT NOT NULL                    |
|    | is_approved   | BOOLEAN NOT NULL DEFAULT FALSE   |
|    | created_at    | TIMESTAMP NULL                   |
|    | updated_at    | TIMESTAMP NULL                   |
+-------------------------------------------------------+
