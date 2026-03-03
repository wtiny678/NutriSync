<?php

ob_start();
ini_set('display_errors',0);
error_reporting(0);

require_once __DIR__.'/core.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if($_SERVER['REQUEST_METHOD']==='OPTIONS'){
    http_response_code(200);
    exit;
}

/* ===============================
AUTH
=============================== */

$userId = requireAuth();

/* ===============================
DATE
=============================== */

$date = $_GET['date'] ?? date('Y-m-d');

/* ===============================
CALORIES + MEALS
=============================== */

$row=$db->selectOne(

"SELECT 
COALESCE(SUM(calories_consumed),0) calories,
COUNT(id) meals
FROM meals
WHERE user_id=? AND DATE(created_at)=?",

[$userId,$date]

);

/* ===============================
USER TARGET
=============================== */

$profile=$db->selectOne(
"SELECT daily_calorie_target,water_intake_goal
FROM users WHERE id=?",
[$userId]
);

/* ===============================
WATER
=============================== */

$water=$db->selectOne(
"SELECT logged_ml FROM water_logs WHERE user_id=? AND log_date=?",
[$userId,$date]
);

/* ===============================
FINAL RESPONSE
(MUST MATCH FRONTEND)
=============================== */

sendSuccess([

"nutrition"=>[

"calories"=>[
"consumed"=>intval($row["calories"] ?? 0),
"target"=>intval($profile["daily_calorie_target"] ?? 2000)
],

"macros"=>[
"protein"=>0,
"carbs"=>0,
"fat"=>0
],

"meals"=>[
"count"=>intval($row["meals"] ?? 0)
],

"water"=>[
"logged"=>intval($water["logged_ml"] ?? 0),
"target"=>intval(($profile["water_intake_goal"] ?? 2)*1000)
]

]

]);
