# Backend — Sistem Ujian Online
> Laravel 11 · MySQL · Laravel Sanctum

API backend untuk aplikasi Ujian Online (Flutter Web & Android).

---

## 📋 Persyaratan Sistem

| Komponen | Versi Minimum |
|---|---|
| PHP | 8.2+ |
| Composer | 2.x |
| MySQL | 5.7+ / 8.0 |
| Laravel | 11.x |

---

## 🚀 Cara Install & Menjalankan Server

### Langkah 1 — Install PHP & Composer

Jika belum terinstall, download dari:
- **PHP 8.2:** https://windows.php.net/download/ (pilih VS16 x64 Non Thread Safe)
- **Composer:** https://getcomposer.org/Composer-Setup.exe

Pastikan PHP sudah ada di PATH dengan menjalankan:
```powershell
php --version
composer --version
```

### Langkah 2 — Install Dependencies

```powershell
cd C:\Users\naufa\Desktop\Aplikasi\UjianOnline\backend
composer install
```

### Langkah 3 — Konfigurasi Environment

```powershell
# Salin file .env
copy .env.example .env

# Generate app key
php artisan key:generate
```

Edit file `.env` dan sesuaikan bagian database:
```env
DB_DATABASE=ujian_online
DB_USERNAME=root
DB_PASSWORD=          ← sesuaikan dengan password MySQL Anda
```

### Langkah 4 — Buat Database MySQL

Buka MySQL / phpMyAdmin dan jalankan:
```sql
CREATE DATABASE ujian_online CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Langkah 5 — Jalankan Migrasi & Seeder

```powershell
# Buat semua tabel
php artisan migrate

# Isi data awal (admin default)
php artisan db:seed
```

Setelah seeder selesai, akun admin default adalah:
- **Username:** `admin`
- **Password:** `admin123`
> ⚠️ Ganti password segera setelah pertama login!

### Langkah 6 — Jalankan Server

```powershell
php artisan serve
```

Server berjalan di: **http://localhost:8000**

Test dengan membuka browser ke: http://localhost:8000/api/health

---

## 📡 Daftar Endpoint API

### Health Check
```
GET /api/health
```

### Auth Admin
```
POST   /api/admin/login           ← login admin
POST   /api/admin/logout          ← logout (butuh token)
GET    /api/admin/me              ← info admin login
```

### Manajemen Mata Pelajaran
```
GET    /api/admin/mapel           ← daftar semua mapel
POST   /api/admin/mapel           ← tambah mapel baru (buat tabel otomatis)
DELETE /api/admin/mapel/{slug}    ← hapus mapel (BERBAHAYA!)
```

### Manajemen Sesi
```
GET    /api/admin/sessions
POST   /api/admin/sessions
PUT    /api/admin/sessions/{id}
PATCH  /api/admin/sessions/{id}/toggle   ← aktif/nonaktif
DELETE /api/admin/sessions/{id}
```

### Manajemen Peserta
```
GET    /api/admin/participants            ← ?kelas=XII&jurusan=RPL&search=...
POST   /api/admin/participants
PUT    /api/admin/participants/{no}
DELETE /api/admin/participants/{no}
POST   /api/admin/participants/import    ← upload Excel/CSV
GET    /api/admin/participants/template  ← download template Excel
```

### Manajemen Soal
```
GET    /api/admin/questions/{mapel}
POST   /api/admin/questions
PUT    /api/admin/questions/{mapel}/{id}
DELETE /api/admin/questions/{mapel}/{id}
POST   /api/admin/questions/import          ← upload Excel + field mapel
POST   /api/admin/questions/upload-image   ← upload gambar soal
GET    /api/admin/questions/template/{mapel}
```

### Rekap & Export
```
GET    /api/admin/recap/{mapel}
GET    /api/admin/recap/{mapel}/stats
GET    /api/admin/recap/{mapel}/export/excel
GET    /api/admin/recap/{mapel}/export/pdf
GET    /api/admin/violations/{no_peserta}   ← ?mapel=Matematika
```

### Ujian (Siswa)
```
POST   /api/exam/login       ← { no_peserta, pin }
GET    /api/exam/questions   ← ambil semua soal (tanpa kunci)
GET    /api/exam/time-left   ← sisa waktu ujian
POST   /api/exam/submit      ← { answers: {"1":"A","2":"C",...} }
POST   /api/exam/violation   ← { tipe: "tab_switch" }
```

---

## 🗄️ Struktur Database

| Tabel | Keterangan |
|---|---|
| `admins` | Data login admin |
| `peserta` | Data siswa + kolom nilai per mapel |
| `sesi` | Sesi ujian per mapel (PIN unik) |
| `soal_matematika` | Bank soal Matematika |
| `soal_b_indonesia` | Bank soal B. Indonesia |
| `soal_b_inggris` | Bank soal B. Inggris |
| `soal_pkk` | Bank soal PKK |
| `rekap_matematika` | Hasil ujian Matematika |
| `rekap_b_indonesia` | Hasil ujian B. Indonesia |
| `rekap_b_inggris` | Hasil ujian B. Inggris |
| `rekap_pkk` | Hasil ujian PKK |
| `pelanggaran` | Log pelanggaran anti-cheat |
| `personal_access_tokens` | Token Sanctum (admin & siswa) |

---

## ➕ Cara Tambah Mata Pelajaran Baru

**Via CLI (Artisan):**
```powershell
php artisan mapel:create "Kimia"
# Otomatis buat: soal_kimia, rekap_kimia, kolom nilai_kimia di peserta
```

**Via API:**
```http
POST /api/admin/mapel
Authorization: Bearer {admin_token}
Content-Type: application/json

{ "mapel": "Kimia" }
```

---

## 📥 Format Import Excel

### Template Soal
| No | Soal | Gambar | Opsi_A | Opsi_B | Opsi_C | Opsi_D | Opsi_E | Kunci |
|---|---|---|---|---|---|---|---|---|
| 1 | Teks soal... | (opsional) | Pilihan A | Pilihan B | Pilihan C | Pilihan D | Pilihan E | A |

### Template Peserta
| No Peserta | Nama | Kelas | Jurusan |
|---|---|---|---|
| 2024001 | Ahmad Fauzi | XII | RPL |

---

## 🔑 Autentikasi

Semua request ke endpoint `/api/admin/*` dan `/api/exam/*` (kecuali login) memerlukan header:
```
Authorization: Bearer {token}
```

Token admin tidak expired. Token siswa aktif selama durasi sesi ujian.

---

## 🌐 Konfigurasi CORS (Flutter Web)

Edit `.env`:
```env
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173
```

Untuk production, ganti dengan URL domain Flutter Anda.

---

## 🔧 Command Berguna

```powershell
# Jalankan server
php artisan serve

# Jalankan migrasi ulang (HAPUS SEMUA DATA!)
php artisan migrate:fresh --seed

# Tambah mapel baru
php artisan mapel:create "Nama Mapel"

# Lihat semua route
php artisan route:list

# Clear cache
php artisan cache:clear
php artisan config:clear
```
