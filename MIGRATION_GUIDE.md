# 🚀 AyoCuti - Supabase Migration Guide

## 📋 Overview

Panduan lengkap untuk migrasi database AyoCuti ke Supabase PostgreSQL.

## 🎯 Files Created

| File | Purpose |
|------|---------|
| `migrate_to_supabase.php` | Web-based migration tool |
| `database/schema_postgresql.sql` | Database schema |
| `database/data.sql` | Sample data |
| `add_signature_column.php` | Add signature column |
| `check_supabase_db.php` | Database checker |

## 🔧 Migration Steps

### Option 1: Web-Based Migration (RECOMMENDED)

1. **Access migration tool:**
   ```
   http://localhost/ayocuti_oldchat/migrate_to_supabase.php
   ```

2. **Wait for completion** - The tool will:
   - ✅ Test database connection
   - ✅ Create all tables
   - ✅ Create indexes
   - ✅ Insert sample data
   - ✅ Show summary

3. **Login with default credentials:**
   - Username: `admin` | Password: `admin123`
   - Username: `atasan` | Password: `atasan123`

### Option 2: Manual SQL Execution

1. **Open Supabase Dashboard:**
   ```
   https://supabase.com/dashboard
   ```

2. **Go to SQL Editor**

3. **Copy and paste `database/schema_postgresql.sql`**

4. **Run the SQL**

5. **Copy and paste `database/data.sql`** (optional sample data)

6. **Run the SQL**

## 📊 What Gets Created

### Tables:
- ✅ `users` - User accounts
- ✅ `cuti` - Leave requests
- ✅ `login_logs` - Login history
- ✅ `chat_messages` - Chat system
- ✅ `holidays` - Holiday calendar
- ✅ `company_settings` - Company config

### Indexes:
- ✅ 13 indexes for performance

### Sample Data:
- ✅ 5 users (admin, atasan, 3 members)
- ✅ 13 holidays (2026)
- ✅ 3 leave records
- ✅ 5 chat messages
- ✅ Company settings

## 🔍 Post-Migration Checks

### 1. Check Database
```
http://localhost/ayocuti_oldchat/check_supabase_db.php
```

### 2. Add Signature Column (if missing)
```
http://localhost/ayocuti_oldchat/add_signature_column.php
```

### 3. Test Connection
```
http://localhost/ayocuti_oldchat/test_koneksi.php
```

## ⚠️ Troubleshooting

### Error: "Gagal mengupdate signature"

**Cause:** Missing `user_signature` column

**Solution:**
```sql
ALTER TABLE users ADD COLUMN user_signature TEXT;
```

Or run:
```
http://localhost/ayocuti_oldchat/add_signature_column.php
```

### Error: "Data lapangan tidak ditemukan"

**Cause:** No lapangan records in database

**Solution:**
1. Run migration tool
2. Or create lapangan record manually

### Error: "relation does not exist"

**Cause:** Tables not created

**Solution:**
1. Run `migrate_to_supabase.php`
2. Or execute `schema_postgresql.sql` manually

## 🎯 Quick Commands

### Check if tables exist:
```sql
SELECT tablename FROM pg_tables WHERE schemaname = 'public';
```

### Check record counts:
```sql
SELECT 
    (SELECT COUNT(*) FROM users) as users,
    (SELECT COUNT(*) FROM cuti) as cuti,
    (SELECT COUNT(*) FROM chat_messages) as messages;
```

### Add signature column:
```sql
ALTER TABLE users ADD COLUMN IF NOT EXISTS user_signature TEXT;
```

## 🔐 Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `admin123` |
| Supervisor | `atasan` | `atasan123` |
| Member | `ahmad` | `ahmad123` |
| Member | `budi` | `budi123` |
| Member | `citra` | `citra123` |

**⚠️ IMPORTANT:** Change these passwords immediately!

## 📝 Next Steps

After migration:

1. ✅ **Login** - `http://localhost/ayocuti_oldchat/login.php`
2. ✅ **Change passwords** - Settings page
3. ✅ **Set signature** - Settings → Signature
4. ✅ **Test features** - Cuti, Lapangan, Chat
5. ✅ **Export PDF** - Test export functionality

## 🆘 Support

If you encounter issues:

1. Check error logs in `logs/error.log`
2. Run `check_supabase_db.php` for diagnostics
3. Check Supabase dashboard for connection issues
4. Verify internet connection (for Supabase cloud)

## 📊 Performance Tips

### For Development (Local):
- Use local PostgreSQL for faster development
- Sync to Supabase for production

### For Production (Supabase):
- Enable Connection Pooling
- Use region closest to your location
- Add indexes for frequently queried columns

---

**Last Updated:** February 2026  
**Database:** PostgreSQL (Supabase)  
**Version:** 1.0.0
