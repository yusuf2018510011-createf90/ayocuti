@echo off
REM ============================================
REM Setup PostgreSQL Local untuk AyoCuti
REM ============================================

echo.
echo ========================================
echo   AyoCuti - Local PostgreSQL Setup
echo ========================================
echo.

REM Check if PostgreSQL is installed
where psql >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] PostgreSQL tidak terinstall!
    echo.
    echo Download dan install dari:
    echo https://www.postgresql.org/download/windows/
    echo.
    echo Atau gunakan Supabase (edit config/database.php):
    echo   $USE_LOCAL_DB = false;
    echo.
    pause
    exit /b 1
)

echo [OK] PostgreSQL terdeteksi
echo.

REM Get PostgreSQL password
set /p PGPASSWORD="Masukkan password PostgreSQL (default: postgres): "
if "%PGPASSWORD%"=="" set PGPASSWORD=postgres

echo.
echo [INFO] Membuat database 'ayocuti_db'...
echo.

REM Create database
psql -U postgres -c "CREATE DATABASE ayocuti_db;" 2>nul
if %ERRORLEVEL% EQU 0 (
    echo [OK] Database 'ayocuti_db' berhasil dibuat
) else (
    echo [INFO] Database 'ayocuti_db' mungkin sudah ada
)

echo.
echo [INFO] Membuat tabel-tabel...
echo.

REM Run schema
psql -U postgres -d ayocuti_db -f "database\schema_postgresql.sql"
if %ERRORLEVEL% EQU 0 (
    echo [OK] Tabel-tabel berhasil dibuat
) else (
    echo [ERROR] Gagal membuat tabel
    pause
    exit /b 1
)

echo.
echo ========================================
echo   SETUP SELESAI!
echo ========================================
echo.
echo Database: ayocuti_db
echo User: postgres
echo Password: %PGPASSWORD%
echo.
echo Update config/database.php jika perlu:
echo   $local_host = "localhost"
echo   $local_port = "5432"
echo   $local_db   = "ayocuti_db"
echo   $local_user = "postgres"
echo   $local_pass = "%PGPASSWORD%"
echo.
echo Sekarang aplikasi akan menggunakan PostgreSQL lokal!
echo Kecepatan: 10-50ms (vs 500-2000ms dengan Supabase)
echo.
pause
