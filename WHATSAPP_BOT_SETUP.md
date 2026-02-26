# 📱 WhatsApp Bot Setup Guide

## 🎯 Fitur WhatsApp Bot

✅ **Kode Verifikasi** - Kirim kode OTP untuk verifikasi
✅ **Notifikasi Approval** - Kirim notifikasi approve/reject cuti & lapangan
✅ **Pesan Otomatis** - Kirim pesan otomatis ke user
✅ **Multi Provider** - Support Fonnte, Wablas, Twilio

---

## 📋 Setup Steps

### Step 1: Pilih Provider WhatsApp

#### **Opsi 1: Fonnte (Rekomendasi untuk Indonesia)**
- 💰 Harga: Rp 0.18/pesan
- 🔗 Website: https://fonnte.com
- ✅ Mudah setup, support Indonesia
- ⚡ Instant delivery

**Cara Setup:**
1. Daftar di https://fonnte.com
2. Beli paket sesuai kebutuhan
3. Copy API Token dari dashboard
4. Paste ke `config/whatsapp_bot_config.php`

```php
define('WA_PROVIDER', 'fonnte');
define('FONNTE_API_KEY', 'your_fonnte_token_here');
```

#### **Opsi 2: Wablas**
- 💰 Harga: Mulai Rp 0.15/pesan
- 🔗 Website: https://wablas.com
- ✅ Lebih murah untuk volume besar

**Cara Setup:**
1. Daftar di https://wablas.com
2. Pilih server (solo, semarang, dll)
3. Copy API Token
4. Update config:

```php
define('WA_PROVIDER', 'wablas');
define('WABLAS_API_KEY', 'your_wablas_token_here');
define('WABLAS_API_URL', 'https://solo.wablas.com/api/send-message');
```

#### **Opsi 3: Twilio (International)**
- 💰 Harga: $0.005/message
- 🔗 Website: https://twilio.com
- ✅ Official WhatsApp API dari Meta

**Cara Setup:**
1. Daftar di https://twilio.com
2. Get Account SID dan Auth Token
3. Update config:

```php
define('WA_PROVIDER', 'twilio');
define('TWILIO_SID', 'your_account_sid');
define('TWILIO_TOKEN', 'your_auth_token');
define('TWILIO_WHATSAPP_NUMBER', 'whatsapp:+14155238886');
```

---

### Step 2: Create Database Table

Buka browser dan akses:
```
http://localhost/ayocuti/create_verification_table.php
```

Ini akan membuat tabel `verification_codes` untuk menyimpan kode verifikasi.

---

### Step 3: Test WhatsApp Bot

Buka browser dan akses:
```
http://localhost/ayocuti/whatsapp_bot_example.php
```

Test:
1. ✅ Send Verification Code
2. ✅ Verify Code
3. ✅ Send Approval Notification

---

## 💡 Cara Penggunaan

### 1. Send Verification Code

```php
require_once 'config/WhatsAppBot.php';

$phone = '0812-3456-7890';
$code = WhatsAppBot::generateCode(6);

// Store code in database
WhatsAppBot::storeVerificationCode($conn, $user_id, $code, 300);

// Send via WhatsApp
$bot = new WhatsAppBot();
$bot->sendVerificationCode($phone, $code);
```

**Format Pesan:**
```
KODE VERIFIKASI AYOCUTI

Halo! 👋

Berikut adalah kode verifikasi Anda:

123456

⏰ Berlaku sampai: 10:30
🔒 Jangan berikan kode ini kepada siapapun

HRD AyoCuti
```

---

### 2. Verify Code

```php
$code = $_POST['verification_code'];
$isValid = WhatsAppBot::verifyCode($conn, $user_id, $code);

if ($isValid) {
    // Code valid - proceed with action
    echo "✅ Verification successful!";
} else {
    // Code invalid or expired
    echo "❌ Invalid or expired code!";
}
```

---

### 3. Send Approval Notification

```php
$bot = new WhatsAppBot();

$bot->sendApprovalNotification(
    $phone,          // User phone
    'cuti',          // Type: 'cuti' or 'lapangan'
    'approved',      // Status: 'approved' or 'rejected'
    'Budi Santoso',  // Approver name
    ''               // Reason (for rejection only)
);
```

**Format Pesan (Approved):**
```
✅ PENGAJUAN CUTI DISETUJUI

Halo! 👋

Pengajuan cuti Anda telah DISETUJUI oleh:
👤 Budi Santoso

Silakan login ke sistem AyoCuti untuk melihat detail.

HRD AyoCuti
```

**Format Pesan (Rejected):**
```
❌ PENGAJUAN CUTI DITOLAK

Halo! 👋

Pengajuan cuti Anda telah DITOLAK oleh:
👤 Budi Santoso

📝 Alasan Penolakan:
Tidak sesuai dengan jadwal project

Silakan login ke sistem AyoCuti untuk melihat detail.

HRD AyoCuti
```

---

## 🔧 Integration dengan Sistem

### Auto-send saat Reject (Sudah Ada)

Fitur reject di `approval.php`, `cuti.php`, dan `lapangan.php` sudah support WhatsApp notification (opsional dengan checkbox).

### Auto-send saat Approve

Tambahkan di code approve:

```php
// After approve success
$stmt->execute();

// Get user phone
$userStmt = $conn->prepare("SELECT phone FROM users WHERE id = ?");
$userStmt->bind_param("i", $data['user_id']);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

if ($user && !empty($user['phone'])) {
    require_once 'config/WhatsAppBot.php';
    $bot = new WhatsAppBot();
    $bot->sendApprovalNotification(
        $user['phone'],
        'cuti', // or 'lapangan'
        'approved',
        $user['name']
    );
}
```

---

## 📊 Pricing Comparison

| Provider | Price/message | Min. Purchase | Best For |
|----------|--------------|---------------|----------|
| **Fonnte** | Rp 0.18 | Rp 50.000 | 🇮🇩 Indonesia, Easy setup |
| **Wablas** | Rp 0.15 | Rp 100.000 | 💰 Bulk messaging |
| **Twilio** | $0.005 (~Rp 75) | $0 | 🌍 International |

**Rekomendasi:** Gunakan **Fonnte** untuk kemudahan setup dan harga terjangkau!

---

## 🐛 Troubleshooting

### Error: "WhatsApp provider not configured"
- Check `config/whatsapp_bot_config.php`
- Make sure `WA_PROVIDER` is set correctly

### Error: "Invalid API key"
- Check your API token in provider dashboard
- Make sure token is copied correctly (no spaces)

### Error: "Failed to send message"
- Check phone number format (should be 62812...)
- Check API credit balance
- Check error log: `logs/whatsapp_bot.log`

### Phone number format
```
✅ Correct: 6281234567890
✅ Correct: 081234567890 (auto-converted)
❌ Wrong: +62 812-3456-7890 (has spaces/dashes)
```

---

## 📝 Notes

1. **WhatsApp Bot is OPTIONAL** - Sistem tetap berjalan tanpa WhatsApp
2. **Chat Messenger tetap tersimpan** - WhatsApp hanya notifikasi tambahan
3. **User harus save nomor bot** - Agar pesan bisa masuk
4. **Rate limiting** - Jangan spam pesan (max 1 pesan/detik)

---

## 🎉 Setup Complete!

Setelah setup, Anda bisa:
- ✅ Kirim kode verifikasi otomatis
- ✅ Kirim notifikasi approve/reject
- ✅ Track semua pesan di log
- ✅ Support multiple providers

**Test sekarang:**
```
http://localhost/ayocuti/whatsapp_bot_example.php
```

Happy messaging! 📱✨
