# 🚀 AyoCuti - Supabase Setup Guide

## ✅ Database Configuration Updated!

Database sudah dikonfigurasi untuk menggunakan **Supabase project: ayocuti**

---

## 📋 Konfigurasi Saat Ini

```php
// config/database.php
$supabase_host = "db.rxkpmongaswpcwfmelsr.supabase.co"
$supabase_port = "5432"
$supabase_db   = "ayocuti"       // ← Database name: ayocuti
$supabase_user = "postgres"
$supabase_pass = "29Agustus1998"
```

---

## 🔧 Setup Steps

### 1. Buat Database di Supabase

Jika database `ayocuti` belum ada di Supabase:

1. Login ke [Supabase Dashboard](https://supabase.com/dashboard)
2. Pilih project Anda
3. Buka **SQL Editor**
4. Copy dan paste SQL berikut:

```sql
-- Create database 'ayocuti' (jika belum ada)
-- Note: Di Supabase, database sudah ada, gunakan database 'postgres' yang sudah ada
-- Atau buat schema baru:

CREATE SCHEMA IF NOT EXISTS ayocuti;
```

### 2. Buat Tabel-Tabel

Akses halaman setup:
```
http://localhost/ayocuti_oldchat/setup_database.php
```

Halaman ini akan otomatis membuat:
- ✅ users
- ✅ cuti
- ✅ login_logs
- ✅ chat_messages
- ✅ holidays
- ✅ company_settings
- ✅ cuti_approvals

### 3. Test Koneksi

Akses:
```
http://localhost/ayocuti_oldchat/test_connection.php
```

### 4. Test Performance

Akses:
```
http://localhost/ayocuti_oldchat/performance_test.php
```

---

## 🎯 Default Login Credentials

Setelah setup selesai, login dengan:

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `admin123` |
| Supervisor | `atasan` | `atasan123` |

⚠️ **PENTING:** Segera ubah password default setelah login pertama kali!

---

## ⚡ Optimasi Supabase

### Enable Connection Pooling (RECOMMENDED)

Untuk performa lebih baik:

1. Buka [Supabase Dashboard](https://supabase.com/dashboard)
2. Pilih project Anda
3. **Settings** → **Database**
4. **Connection Pooling** → **Enable**
5. Pilih mode: **Transaction**

**Benefit:**
- Response time: 500-2000ms → 100-300ms
- Lebih efisien untuk banyak koneksi simultan

---

## 📊 Expected Performance

| Metric | Without Pooling | With Pooling |
|--------|----------------|--------------|
| Connection Time | 300-800ms | 50-150ms |
| Simple Query | 500-1200ms | 100-300ms |
| Complex Query | 1000-3000ms | 300-800ms |

---

## 🔍 Troubleshooting

### Error: "Database connection failed"

**Penyebab:**
- Internet tidak aktif
- Credentials salah
- SSL certificate issue

**Solusi:**
1. Cek koneksi internet
2. Verifikasi credentials di Supabase Dashboard
3. Update password di `config/database.php`

### Error: "relation does not exist"

**Penyebab:** Tabel belum dibuat

**Solusi:**
```
http://localhost/ayocuti_oldchat/setup_database.php
```

### Lambat (> 2 detik)

**Solusi:**
1. Enable Connection Pooling di Supabase
2. Cek jarak region Supabase (Singapore lebih dekat ke Indonesia)
3. Optimalkan queries dengan indexes

---

## 📁 Files Modified

| File | Description |
|------|-------------|
| `config/database.php` | Database configuration - ayocuti |
| `setup_database.php` | Auto create tables |
| `test_connection.php` | Connection diagnostics |
| `performance_test.php` | Performance benchmark |

---

## 🎉 Ready to Use!

Setelah setup selesai:
```
http://localhost/ayocuti_oldchat/login.php
```

**Username:** admin  
**Password:** admin123

---

**Last Updated:** February 2026  
**Database:** Supabase - ayocuti  
**Version:** 1.0.0
