# PostgreSQL Migration Guide - AyoCuti

This document explains the migration from MySQL to PostgreSQL for the AyoCuti application.

## Overview

The application has been fully converted from MySQL to PostgreSQL (Supabase). All database operations now use PostgreSQL with a MySQL compatibility layer to maintain backward compatibility with existing code.

## Changes Made

### 1. Database Configuration (`config/database.php`)

**Before:** MySQL connection with mysqli
**After:** PostgreSQL connection with PDO and MySQL compatibility layer

```php
// PostgreSQL (Supabase) Connection
$supabase_host = "db.rxkpmongaswpcwfmelsr.supabase.co";
$supabase_port = "5432";
$supabase_db   = "postgres";
$supabase_user = "postgres";
$supabase_pass = "your_password";
$ssl_mode = "require";
```

### 2. MySQL to PostgreSQL Function Conversions

The following MySQL functions are automatically converted to PostgreSQL:

| MySQL Function | PostgreSQL Equivalent |
|---------------|----------------------|
| `NOW()` | `CURRENT_TIMESTAMP` |
| `CURDATE()` | `CURRENT_DATE` |
| `CURRENT_DATE()` | `CURRENT_DATE` |
| `YEAR(date)` | `EXTRACT(YEAR FROM date)` |
| `MONTH(date)` | `EXTRACT(MONTH FROM date)` |
| `DAY(date)` | `EXTRACT(DAY FROM date)` |
| `DATE_ADD(date, INTERVAL n DAY)` | `(date + INTERVAL 'n DAY')` |
| `DATE_SUB(date, INTERVAL n DAY)` | `(date - INTERVAL 'n DAY')` |
| `TIMESTAMPDIFF(SECOND, start, end)` | `EXTRACT(EPOCH FROM (end - start))` |
| `IFNULL(value, default)` | `COALESCE(value, default)` |
| `RAND()` | `RANDOM()` |
| `GROUP_CONCAT(col)` | `STRING_AGG(col, ',')` |
| `LIMIT offset, count` | `LIMIT count OFFSET offset` |

### 3. Data Type Conversions

| MySQL Type | PostgreSQL Type |
|-----------|----------------|
| `TINYINT` | `SMALLINT` |
| `INT UNSIGNED` | `INTEGER` |
| `BIGINT UNSIGNED` | `BIGINT` |
| `DATETIME` | `TIMESTAMP` |
| `LONGTEXT` | `TEXT` |
| `MEDIUMTEXT` | `TEXT` |
| `BLOB` | `BYTEA` |
| `DOUBLE` | `DOUBLE PRECISION` |

## Installation Steps

### Option 1: Using the Migration Script (Recommended)

1. **Configure Database Connection**
   
   Edit `config/database.php` and update the connection parameters:
   ```php
   $supabase_host = "your-host.supabase.co";
   $supabase_port = "5432";
   $supabase_db   = "postgres";
   $supabase_user = "postgres";
   $supabase_pass = "your-password";
   ```

2. **Run the Migration Script**
   
   Access the migration script in your browser:
   ```
   http://localhost/ayocuti_oldchat/migrate_postgres.php
   ```

3. **Verify Migration**
   
   Check that all tables were created successfully.

4. **Test the Application**
   
   - Login with default credentials:
     - Username: `admin`
     - Password: `admin123`
   
   - Test all features:
     - Dashboard
     - Leave requests (Cuti)
     - Field reports (Lapangan)
     - User management
     - Chat system

### Option 2: Manual SQL Execution

1. **Connect to PostgreSQL**
   
   Use psql or a GUI tool like pgAdmin:
   ```bash
   psql -h your-host.supabase.co -U postgres -d postgres
   ```

2. **Execute the Schema**
   
   Run the SQL schema file:
   ```bash
   psql -f database/schema_postgresql.sql
   ```

3. **Verify Tables**
   
   ```sql
   \dt
   ```

## Configuration

### Environment Variables (Optional)

For better security, consider using environment variables:

```php
// config/database.php
$supabase_host = getenv('DB_HOST') ?: "db.rxkpmongaswpcwfmelsr.supabase.co";
$supabase_port = getenv('DB_PORT') ?: "5432";
$supabase_db   = getenv('DB_NAME') ?: "postgres";
$supabase_user = getenv('DB_USER') ?: "postgres";
$supabase_pass = getenv('DB_PASS') ?: "your-password";
```

### Connection Pooling (Supabase)

For production, enable connection pooling:

```php
$dsn = "pgsql:host=${supabase_host};port=${supabase_port};dbname=${supabase_db};sslmode=${ssl_mode}";
$pdo = new PDO($dsn, $supabase_user, $supabase_pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => true,  // Enable persistent connections
]);
```

## Testing

### Manual Testing Checklist

- [ ] Login/Logout
- [ ] Dashboard statistics
- [ ] Create leave request (Cuti)
- [ ] Create field report (Lapangan)
- [ ] Approve/reject requests
- [ ] User management (CRUD)
- [ ] Chat messaging
- [ ] PDF export
- [ ] Holiday calendar

### Automated Testing

Run any existing test suites to ensure compatibility.

## Troubleshooting

### Common Issues

#### 1. Connection Error

**Error:** `Database connection failed`

**Solution:** 
- Verify database credentials in `config/database.php`
- Check network connectivity to Supabase
- Ensure SSL is enabled (`sslmode=require`)

#### 2. Function Not Found

**Error:** `function now() does not exist`

**Solution:** 
- The conversion layer should handle this automatically
- Check if the SQL is being passed through `convert_mysql_to_pg()`

#### 3. Sequence Error

**Error:** `relation "table_id_seq" does not exist`

**Solution:**
- Ensure SERIAL columns are properly created
- Manually create sequence if needed:
  ```sql
  CREATE SEQUENCE table_id_seq;
  SELECT setval('table_id_seq', (SELECT MAX(id) FROM table));
  ```

#### 4. Date/Time Issues

**Error:** Incorrect date calculations

**Solution:**
- Verify timezone settings: `SET TIME ZONE 'Asia/Jakarta'`
- Check date format conversions

## Performance Optimization

### Indexes

The migration script creates essential indexes. For large datasets, consider adding:

```sql
-- Composite indexes for common queries
CREATE INDEX idx_cuti_user_status ON cuti(user_id, status);
CREATE INDEX idx_cuti_date_range ON cuti(tanggal, tanggal_selesai);
CREATE INDEX idx_chat_users ON chat_messages(sender_id, receiver_id, created_at);
```

### Query Optimization

Use EXPLAIN ANALYZE to identify slow queries:

```sql
EXPLAIN ANALYZE
SELECT * FROM cuti 
WHERE user_id = 1 
AND status = 'approved'
AND EXTRACT(YEAR FROM tanggal) = 2024;
```

## Backup and Restore

### Backup

```bash
pg_dump -h your-host.supabase.co -U postgres postgres > backup.sql
```

### Restore

```bash
psql -h your-host.supabase.co -U postgres postgres < backup.sql
```

## Security Considerations

1. **Change Default Passwords**
   - Admin: `admin123` → strong password
   - Supervisor: `atasan123` → strong password

2. **Enable SSL**
   - Always use `sslmode=require` in production

3. **Use Environment Variables**
   - Don't hardcode credentials in source code

4. **Regular Backups**
   - Schedule automated backups

5. **Monitor Access**
   - Review login_logs regularly

## Rollback Plan

If you need to rollback to MySQL:

1. Export data from PostgreSQL:
   ```bash
   pg_dump -h your-host.supabase.co -U postgres postgres > data_export.sql
   ```

2. Convert schema back to MySQL

3. Import data to MySQL

4. Update `config/database.php` to use MySQL connection

## Support

For issues or questions:
- Check the error logs in `logs/error.log`
- Review PostgreSQL documentation: https://www.postgresql.org/docs/
- Supabase documentation: https://supabase.com/docs

## Version History

- **1.0.0** - Initial PostgreSQL migration
  - Full MySQL to PostgreSQL conversion
  - Compatibility layer for backward compatibility
  - Migration scripts and documentation

---

**Last Updated:** February 2026
**Database Version:** PostgreSQL 14+ (Supabase)
