-- =====================================================
-- AyoCuti - PostgreSQL Database Schema
-- For Supabase/PostgreSQL
-- =====================================================

-- Enable UUID extension if needed
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'member' CHECK (role IN ('admin', 'atasan', 'member')),
    nik VARCHAR(20),
    department VARCHAR(100),
    jabatan VARCHAR(100),
    join_date DATE,
    phone VARCHAR(20),
    address TEXT,
    profile_photo VARCHAR(255) DEFAULT 'uploads/profile/default.png',
    user_signature TEXT,
    atasan_id INT NULL REFERENCES users(id) ON DELETE SET NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- CUTI (LEAVE) TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS cuti (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tanggal DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    jenis VARCHAR(50) NOT NULL,
    keterangan TEXT,
    debit INTEGER DEFAULT 0,
    kredit INTEGER DEFAULT 0,
    saldo INTEGER DEFAULT 0,
    status VARCHAR(20) DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    approved_by INTEGER REFERENCES users(id),
    employee_type VARCHAR(50) DEFAULT 'Tetap',
    work_location VARCHAR(100),
    supervisor_name VARCHAR(100),
    replacement_name VARCHAR(100),
    contact_during_leave VARCHAR(50),
    total_calendar_days INTEGER,
    total_working_days INTEGER,
    leave_category VARCHAR(50) DEFAULT 'cuti',
    notes TEXT,
    user_signature TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- LOGIN LOGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS login_logs (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- CHAT MESSAGES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS chat_messages (
    id SERIAL PRIMARY KEY,
    sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    receiver_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- HOLIDAYS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS holidays (
    id SERIAL PRIMARY KEY,
    holiday_date DATE UNIQUE NOT NULL,
    holiday_name VARCHAR(255) NOT NULL,
    name VARCHAR(255),
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- COMPANY SETTINGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS company_settings (
    id SERIAL PRIMARY KEY,
    company_name VARCHAR(200) NOT NULL DEFAULT 'PT. Cutiku Indonesia',
    company_address TEXT,
    company_phone VARCHAR(20),
    company_email VARCHAR(100),
    company_logo VARCHAR(255),
    header_left TEXT,
    header_right TEXT,
    footer_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- INDEXES
-- =====================================================
CREATE INDEX IF NOT EXISTS idx_users_username ON users(username);
CREATE INDEX IF NOT EXISTS idx_users_nik ON users(nik);
CREATE INDEX IF NOT EXISTS idx_users_department ON users(department);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);
CREATE INDEX IF NOT EXISTS idx_users_last_activity ON users(last_activity);

CREATE INDEX IF NOT EXISTS idx_cuti_user_id ON cuti(user_id);
CREATE INDEX IF NOT EXISTS idx_cuti_status ON cuti(status);
CREATE INDEX IF NOT EXISTS idx_cuti_tanggal ON cuti(tanggal);
CREATE INDEX IF NOT EXISTS idx_cuti_tanggal_selesai ON cuti(tanggal_selesai);
CREATE INDEX IF NOT EXISTS idx_cuti_jenis ON cuti(jenis);

CREATE INDEX IF NOT EXISTS idx_login_logs_user_id ON login_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_login_logs_login_time ON login_logs(login_time);

CREATE INDEX IF NOT EXISTS idx_chat_messages_sender ON chat_messages(sender_id);
CREATE INDEX IF NOT EXISTS idx_chat_messages_receiver ON chat_messages(receiver_id);
CREATE INDEX IF NOT EXISTS idx_chat_messages_is_read ON chat_messages(is_read);
CREATE INDEX IF NOT EXISTS idx_chat_messages_created_at ON chat_messages(created_at);

CREATE INDEX IF NOT EXISTS idx_holidays_date ON holidays(holiday_date);

-- =====================================================
-- SEED DATA
-- =====================================================

-- Default admin user (password: admin123)
INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address)
VALUES 
    ('Administrator', 'admin', 'admin123', 'admin', 'EMP00001', 'Human Resources', 'HR Manager', CURRENT_DATE - INTERVAL '365 days', '081234567890', 'Jakarta')
ON CONFLICT (username) DO NOTHING;

-- Default supervisor user (password: atasan123)
INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address)
VALUES 
    ('Supervisor', 'atasan', 'atasan123', 'atasan', 'EMP00002', 'Operations', 'Operations Supervisor', CURRENT_DATE - INTERVAL '300 days', '081234567891', 'Bandung')
ON CONFLICT (username) DO NOTHING;

-- Default company settings
INSERT INTO company_settings (company_name, company_address, company_phone, company_email, header_left, header_right, footer_text)
VALUES 
    ('PT. CUTIKU INDONESIA',
     'Jl. Jendral Sudirman No. 123, Jakarta Pusat, DKI Jakarta 10220',
     '(021) 5555-8888',
     'hrd@cutiku.co.id',
     'Human Resources Department',
     'Formulir ini wajib diisi dengan lengkap dan ditandatangani',
     'Formulir ini adalah dokumen resmi perusahaan - Wajib disimpan dengan baik')
ON CONFLICT DO NOTHING;

-- =====================================================
-- COMMENTS
-- =====================================================
COMMENT ON TABLE users IS 'User accounts and profiles';
COMMENT ON TABLE cuti IS 'Leave requests and approvals';
COMMENT ON TABLE login_logs IS 'User login history';
COMMENT ON TABLE chat_messages IS 'Internal chat/messaging system';
COMMENT ON TABLE holidays IS 'National holidays and company holidays';
COMMENT ON TABLE company_settings IS 'Company configuration for reports';
