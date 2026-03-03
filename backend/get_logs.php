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
INPUT
=============================== */

$action = $_GET['action'] ?? 'daily';
$date   = $_GET['date'] ?? date('Y-m-d');
$start  = $_GET['startDate'] ?? null;
$end    = $_GET['endDate'] ?? null;


/* ===============================
DAILY LOGS
=============================== */

if($action==='daily' || $action==='today'){

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)){
    sendError('Invalid date YYYY-MM-DD',400);
}

$logs=$db->select(

"SELECT 
ml.id,
ml.food_id,
ml.meal_type,
ml.quantity_grams,
DATE(ml.logged_date) logged_date,
ml.created_at,
f.name AS food_name,
ml.calories_consumed,

ROUND((COALESCE(f.protein_per_100g,0)/100)*ml.quantity_grams,1) protein_g,
ROUND((COALESCE(f.carbs_per_100g,0)/100)*ml.quantity_grams,1) carbs_g,
ROUND((COALESCE(f.fat_per_100g,0)/100)*ml.quantity_grams,1) fat_g

FROM meal_logs ml
LEFT JOIN foods f ON ml.food_id=f.id
WHERE ml.user_id=? AND DATE(ml.logged_date)=?

ORDER BY FIELD(ml.meal_type,'Breakfast','Lunch','Snacks','Dinner'), ml.created_at",

[$userId,$date]

);

$logs = $logs ?: [];

$totals=[
'calories'=>array_sum(array_column($logs,'calories_consumed')),
'protein_g'=>array_sum(array_column($logs,'protein_g')),
'carbs_g'=>array_sum(array_column($logs,'carbs_g')),
'fat_g'=>array_sum(array_column($logs,'fat_g')),
'meals'=>count($logs)
];

sendSuccess([
'logs'=>$logs,
'count'=>count($logs),
'date'=>$date,
'totals'=>$totals
]);

}


/* ===============================
RANGE LOGS
=============================== */

elseif($action==='range'){

if(!$start || !$end ||
!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start) ||
!preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)){
sendError('Invalid startDate/endDate',400);
}

$logs=$db->select(

"SELECT 
ml.id,
ml.food_id,
ml.meal_type,
ml.quantity_grams,
DATE(ml.logged_date) logged_date,
ml.created_at,
f.name AS food_name,
ml.calories_consumed

FROM meal_logs ml
LEFT JOIN foods f ON ml.food_id=f.id
WHERE ml.user_id=? AND DATE(ml.logged_date) BETWEEN ? AND ?

ORDER BY ml.logged_date DESC,
FIELD(ml.meal_type,'Breakfast','Lunch','Snacks','Dinner')",

[$userId,$start,$end]

);

$logs=$logs ?: [];

$dailyTotals=[];

foreach($logs as $log){

$d=$log['logged_date'];

if(!isset($dailyTotals[$d])){
$dailyTotals[$d]=['date'=>$d,'calories'=>0,'meals'=>0];
}

$dailyTotals[$d]['calories'] += $log['calories_consumed'];
$dailyTotals[$d]['meals']++;

}

sendSuccess([
'logs'=>$logs,
'count'=>count($logs),
'period'=>"$start to $end",
'daily_totals'=>array_values($dailyTotals)
]);

}

else{
sendError('Use action=daily|today OR action=range',400);
}
