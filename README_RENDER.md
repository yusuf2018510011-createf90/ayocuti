# Deploy PHP ke Render

## 1. Persiapan File

File-file berikut sudah dibuat:
- ✅ `render.yaml` - Konfigurasi Render
- ✅ `Procfile` - Command untuk start server
- ✅ `.gitignore` - Ignore file yang tidak perlu
- ✅ `config/database.render.php` - Database config dengan environment variables
- ✅ `composer.json` - Updated dengan dependencies

## 2. Langkah Deploy

### A. Push ke GitHub

```bash
# Di folder project
git init
git add .
git commit -m "Initial commit for Render deployment"
git branch -M main
git remote add origin https://github.com/USERNAME/REPO_NAME.git
git push -u origin main
```

### B. Setup di Render Dashboard

1. Buka https://render.com dan login
2. Klik **"New +"** → **"Web Service"**
3. Connect repository GitHub kamu
4. Pilih repository `ayocuti`

### C. Konfigurasi Web Service

| Setting | Value |
|---------|-------|
| **Name** | `ayocuti` (atau bebas) |
| **Region** | Singapore (terdekat ke Indonesia) |
| **Branch** | `main` |
| **Root Directory** | (kosongkan) |
| **Runtime** | `PHP` |
| **Build Command** | `composer install --no-dev` |
| **Start Command** | `vendor/bin/heroku-php-apache2` |
| **Instance Type** | **Free** |

### D. Environment Variables

Klik **"Environment"** → **"Add Environment Variable"**:

| Key | Value |
|-----|-------|
| `PHP_VERSION` | `8.2.0` |
| `APP_NAME` | `cutiku` |
| `DB_HOST` | `sql200.infinityfree.com` |
| `DB_USER` | `if0_41247369` |
| `DB_PASS` | `AyoCutirGeotek` |
| `DB_NAME` | `if0_41247369_ayocuti` |

### E. Deploy

1. Klik **"Create Web Service"**
2. Tunggu build selesai (~2-5 menit)
3. Website akan live di: `https://ayocuti-xxxx.onrender.com`

## 3. Update Database Config

Ganti di `index.php` dan file lain yang pakai `$conn`:

```php
// Gunakan config render
require_once 'config/database.render.php';
```

Atau update `config/database.php` untuk auto-detect environment.

## 4. Catatan Penting

⚠️ **Free Tier Limitations:**
- Sleep setelah **15 menit idle**
- Request pertama butuh **10-30 detik** untuk bangun
- 750 jam/bulan (cukup untuk 1 service 24/7)

⚠️ **Database:**
- Masih pakai InfinityFree MySQL (external)
- Pastikan InfinityFree allow koneksi dari Render IP

## 5. Troubleshooting

**Build Failed:**
```bash
# Test lokal
composer install --no-dev
```

**Database Connection Error:**
- Check environment variables di Render dashboard
- Pastikan InfinityFree tidak block IP Render

**502 Bad Gateway:**
- Tunggu beberapa menit (server sedang bangun dari sleep)

## 6. Custom Domain (Optional)

1. Beli domain (Namecheap, Niagahoster, dll)
2. Di Render: **Settings** → **Custom Domains**
3. Add domain dan ikuti instruksi DNS
