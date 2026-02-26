-- =====================================================
-- AyoCuti - Sample Data for PostgreSQL
-- Import this after schema_postgresql.sql
-- =====================================================

-- =====================================================
-- ADDITIONAL SAMPLE USERS
-- =====================================================

-- Sample member 1
INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address)
VALUES ('Ahmad Hidayat', 'ahmad', 'ahmad123', 'member', 'EMP00003', 'Field Operations', 'Field Staff', CURRENT_DATE - INTERVAL '200 days', '081234567892', 'Surabaya')
ON CONFLICT (username) DO NOTHING;

-- Sample member 2
INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address)
VALUES ('Budi Santoso', 'budi', 'budi123', 'member', 'EMP00004', 'Field Operations', 'Field Staff', CURRENT_DATE - INTERVAL '150 days', '081234567893', 'Medan')
ON CONFLICT (username) DO NOTHING;

-- Sample member 3
INSERT INTO users (name, username, password, role, nik, department, jabatan, join_date, phone, address)
VALUES ('Citra Dewi', 'citra', 'citra123', 'member', 'EMP00005', 'Field Operations', 'Field Staff', CURRENT_DATE - INTERVAL '100 days', '081234567894', 'Makassar')
ON CONFLICT (username) DO NOTHING;

-- =====================================================
-- SAMPLE HOLIDAYS (2026)
-- =====================================================

INSERT INTO holidays (holiday_date, holiday_name, name, keterangan) VALUES
('2026-01-01', 'Tahun Baru 2026', 'Tahun Baru Masehi', 'Libur Nasional'),
('2026-03-20', 'Cuti Bersama Idul Fitri 1447 H', 'Cuti Bersama', 'Libur Nasional'),
('2026-03-21', 'Hari Raya Idul Fitri 1447 H', 'Idul Fitri', 'Libur Nasional'),
('2026-03-22', 'Hari Raya Idul Fitri 1447 H', 'Idul Fitri', 'Libur Nasional'),
('2026-03-23', 'Cuti Bersama Idul Fitri 1447 H', 'Cuti Bersama', 'Libur Nasional'),
('2026-04-10', 'Hari Raya Waisak 2570 BE', 'Waisak', 'Libur Nasional'),
('2026-05-01', 'Hari Buruh Internasional', 'Hari Buruh', 'Libur Nasional'),
('2026-05-21', 'Kenaikan Isa Al Masih', 'Kenaikan Isa Al Masih', 'Libur Nasional'),
('2026-06-01', 'Hari Raya Idul Adha 1447 H', 'Idul Adha', 'Libur Nasional'),
('2026-08-17', 'Hari Kemerdekaan RI', 'Hari Kemerdekaan', 'Libur Nasional'),
('2026-08-21', 'Tahun Baru Islam 1448 H', 'Tahun Baru Islam', 'Libur Nasional'),
('2026-10-19', 'Maulid Nabi Muhammad SAW', 'Maulid Nabi', 'Libur Nasional'),
('2026-12-25', 'Hari Raya Natal', 'Natal', 'Libur Nasional')
ON CONFLICT (holiday_date) DO NOTHING;

-- =====================================================
-- SAMPLE CUTI/LAPANGAN RECORDS
-- =====================================================

-- Sample Lapangan record for Ahmad (user_id = 3)
INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, approved_by, total_calendar_days, total_working_days, leave_category, notes)
VALUES 
(3, '2026-02-01', '2026-02-05', 'Lapangan', 'Project Implementation - Surabaya', 5, 0, 0, 'approved', 1, 5, 5, 'lapangan', 'Implementation of new system at client site')
ON CONFLICT DO NOTHING;

-- Sample Cuti record for Budi (user_id = 4)
INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, approved_by, total_calendar_days, total_working_days, leave_category, notes)
VALUES 
(4, '2026-02-10', '2026-02-12', 'Cuti', 'Annual Leave', 3, 0, 0, 'approved', 1, 3, 3, 'cuti', 'Personal time off')
ON CONFLICT DO NOTHING;

-- Sample Lapangan record for Citra (user_id = 5)
INSERT INTO cuti (user_id, tanggal, tanggal_selesai, jenis, keterangan, debit, kredit, saldo, status, approved_by, total_calendar_days, total_working_days, leave_category, notes)
VALUES 
(5, '2026-02-15', '2026-02-20', 'Lapangan', 'Site Survey - Makassar', 6, 0, 0, 'pending', NULL, 6, 6, 'lapangan', 'Initial site survey for new project')
ON CONFLICT DO NOTHING;

-- =====================================================
-- SAMPLE CHAT MESSAGES
-- =====================================================

-- Chat between admin and ahmad
INSERT INTO chat_messages (sender_id, receiver_id, message, is_read) VALUES
(1, 3, 'Halo Ahmad, bagaimana progress project di Surabaya?', TRUE),
(3, 1, 'Baik pak, progress sudah 80%. Target selesai minggu ini.', TRUE),
(1, 3, 'Bagus, tetap jaga kualitas kerja!', FALSE)
ON CONFLICT DO NOTHING;

-- Chat between atasan and budi
INSERT INTO chat_messages (sender_id, receiver_id, message, is_read) VALUES
(2, 4, 'Budi, jangan lupa submit laporan mingguan.', TRUE),
(4, 2, 'Siap pak, akan segera saya submit.', TRUE)
ON CONFLICT DO NOTHING;

-- =====================================================
-- SAMPLE LOGIN LOGS
-- =====================================================

INSERT INTO login_logs (user_id, login_time, ip_address, user_agent)
SELECT 
    id,
    CURRENT_TIMESTAMP - (random() * INTERVAL '30 days'),
    '192.168.1.' || (random() * 254 + 1)::int,
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
FROM users
LIMIT 50
ON CONFLICT DO NOTHING;

-- =====================================================
-- UPDATE USERS LAST ACTIVITY
-- =====================================================

UPDATE users 
SET last_activity = CURRENT_TIMESTAMP - (random() * INTERVAL '7 days')
WHERE last_activity IS NULL OR last_activity < CURRENT_TIMESTAMP - INTERVAL '7 days';

-- =====================================================
-- VERIFICATION QUERIES (Optional - Comment out in production)
-- =====================================================

-- Show summary
SELECT 'Users' as table_name, COUNT(*) as count FROM users
UNION ALL
SELECT 'Cuti', COUNT(*) FROM cuti
UNION ALL
SELECT 'Chat Messages', COUNT(*) FROM chat_messages
UNION ALL
SELECT 'Holidays', COUNT(*) FROM holidays
UNION ALL
SELECT 'Login Logs', COUNT(*) FROM login_logs;
