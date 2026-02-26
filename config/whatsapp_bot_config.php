<?php
/**
 * WhatsApp Bot Configuration
 * Configure your WhatsApp API credentials here
 */

// Choose your WhatsApp API provider: 'fonnte', 'wablas', 'twilio'
define('WA_PROVIDER', 'fonnte');

// Fonnte Configuration (https://fonnte.com)
define('FONNTE_API_KEY', '1TaMW5BAY1kik3cWPpNm'); // Get from https://fonnte.com
define('FONNTE_API_URL', 'https://api.fonnte.com/send');

// Wablas Configuration (https://wablas.com)
define('WABLAS_API_KEY', 'YOUR_WABLAS_TOKEN');
define('WABLAS_API_URL', 'https://solo.wablas.com/api/send-message');
define('WABLAS_PHONE', ''); // Bot phone number

// Twilio Configuration (https://twilio.com)
define('TWILIO_SID', 'YOUR_TWILIO_SID');
define('TWILIO_TOKEN', 'YOUR_TWILIO_TOKEN');
define('TWILIO_WHATSAPP_NUMBER', 'whatsapp:+14155238886');

// Bot Settings
define('WA_BOT_NAME', 'AyoCuti Bot');
define('WA_SENDER_NAME', 'AyoCuti');

// Enable/Disable features
define('WA_ENABLED', true);
define('WA_LOG_ENABLED', true);
define('WA_VERIFICATION_CODE_EXPIRY', 300); // 5 minutes