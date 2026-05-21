# Deploy ke Render.com

## Langkah Deploy

### 1. Push ke GitHub

```powershell
cd backend

# Init git (jika belum)
git init

# Commit semua file
git add .
git commit -m "Initial commit for Render deploy"

# Push ke GitHub (ganti dengan repo kamu)
git remote add origin https://github.com/USERNAME/REPO-NAME.git
git branch -M main
git push -u origin main
```

### 2. Deploy di Render

**Opsi A — Pakai Blueprint (otomatis):**

1. Login ke [render.com](https://render.com)
2. Klik **New +** → **Blueprint**
3. Connect GitHub repo kamu
4. Pilih repo → Render akan baca `render.yaml` otomatis
5. Klik **Apply** — semua service + database akan dibuat

**Opsi B — Manual:**

1. Login ke [render.com](https://render.com)
2. **New +** → **Web Service**
3. Connect GitHub repo → pilih repo `backend`
4. Setting:
   - **Environment**: `PHP`
   - **Build Command**: `composer install --optimize-autoloader --no-dev`
   - **Start Command**: `bash start.sh`
   - **Root Directory**: kosongkan (repo sudah di folder `backend`)
5. Tambahkan **Environment Variables**:
   ```
   APP_NAME=Ujian Online
   APP_ENV=production
   APP_DEBUG=false
   APP_TIMEZONE=Asia/Jakarta
   SESSION_DRIVER=file
   CACHE_STORE=file
   LOG_CHANNEL=stderr
   LOG_LEVEL=error
   CORS_ALLOWED_ORIGINS=*
   ```
6. Buat **MySQL Database** di Render (New + → PostgreSQL/MySQL)
7. Set variabel database dari Render DB:
   ```
   DB_CONNECTION=mysql
   DB_HOST=<dari Render DB>
   DB_PORT=3306
   DB_DATABASE=<dari Render DB>
   DB_USERNAME=<dari Render DB>
   DB_PASSWORD=<dari Render DB>
   ```
8. Klik **Create Web Service**

### 3. Setelah Deploy

Render akan auto-run `start.sh` yang akan:
- ✅ Create storage symlink
- ✅ Run `migrate:fresh --seed` (buat tabel + admin)
- ✅ Start web server

Test API:
```
https://ujian-online-api.onrender.com/api/health
```

Login admin:
```
POST https://ujian-online-api.onrender.com/api/admin/login
{
    "username": "admin",
    "password": "admin123"
}
```

### Catatan

- Render free tier: **sleep setelah 15 menit tidak ada traffic** (request pertama akan lambat ~30 detik)
- Database free tier: **90 hari** lalu dihapus (backup data secara berkala)
- Untuk production sungguhan, upgrade ke paid plan
