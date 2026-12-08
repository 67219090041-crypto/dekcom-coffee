<?php
date_default_timezone_set('Asia/Bangkok');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'dekcom_coffee');
define('DB_USER', 'root');
define('DB_PASS', '');

define('PROMPTPAY_ID', 'yourid');         // เบอร์/เลขบัตร พร้อมเพย์
define('ACCOUNT_NAME', 'เด็กคอมคอฟฟี่');
define('PAYNOI_API_KEY', 'apikey');
define('PAYNOI_RECORD_KEY', '100568');             // 100568 กสิกร / 100569 กรุงศรี / 100570 SCB / 100571 กรุงไทย+G Wallet / 100572 ออมสิน
define('CRON_SECRET', 'change-me');
define('ORDER_TTL_MIN', 15);
define('MAX_UNIQUE_SATANG', 0);
