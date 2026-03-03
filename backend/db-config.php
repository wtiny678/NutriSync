<?php
/**
 * MASTER DATABASE CONFIG (FINAL PRODUCTION SAFE)
 */

/* BLOCK DIRECT ACCESS */
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit("Access denied");
}

$config=[

/* ================= DATABASE ================= */

'host'=>'localhost',
'user'=>'root',
'pass'=>'',
'name'=>'diet_tracker',
'charset'=>'utf8mb4',

/* ================= JWT ================= */

/* ⭐ MUST BE LONG RANDOM STRING IN PRODUCTION */
'jwt_secret'=>'DIET_TRACKER_SUPER_SECRET_2026_CHANGE_THIS',

'jwt_algorithm'=>'HS256',

/* seconds */
'jwt_expiry'=>86400,

/* ================= API ================= */

'api_version'=>'1.0',
'max_page_size'=>100,
'default_page'=>1,
'default_limit'=>20,

/* ================= FILE UPLOAD ================= */

'max_upload_size'=>5242880,

'allowed_images'=>[
'image/jpeg',
'image/png',
'image/gif',
'image/webp'
],

/* ================= TIMEZONE ================= */

'timezone'=>'Asia/Kolkata'

];

/* ⭐ AUTO APPLY TIMEZONE (VERY IMPORTANT FOR JWT EXPIRY) */
date_default_timezone_set($config['timezone']);

return $config;
