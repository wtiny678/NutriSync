<?php

/* ⭐ ALWAYS LOAD CORE (VERY IMPORTANT) */
require_once __DIR__.'/core.php';

/* ===============================
HEADERS
=============================== */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if($_SERVER['REQUEST_METHOD']==='OPTIONS'){ exit; }

/* ===============================
AUTH
=============================== */

$userId = requireAuth();

/* ===============================
ONLY POST ALLOWED
=============================== */

if($_SERVER['REQUEST_METHOD']!=='POST'){
    sendError('POST only',405);
}

$data=getRequestData();

/* ===============================
VALIDATION
=============================== */

if(empty($data['food_id'])){
    sendError('food_id required');
}

if(empty($data['meal_type'])){
    sendError('meal_type required');
}

if(empty($data['quantity_grams']) || floatval($data['quantity_grams'])<=0){
    sendError('quantity_grams must be >0');
}

$foodId=intval($data['food_id']);
$qty=floatval($data['quantity_grams']);
$mealType=$data['meal_type'];
$date=$data['logged_date'] ?? date('Y-m-d');

/* ===============================
VERIFY FOOD
=============================== */

$food=$db->selectOne(
    "SELECT * FROM foods WHERE id=?",
    [$foodId]
);

if(!$food){
    sendError('Food not found',404);
}

/* ===============================
CALCULATE
=============================== */

$cal=round(($food['calories_per_100g']/100)*$qty,1);
$protein=round((($food['protein_per_100g']??0)/100)*$qty,1);
$carbs=round((($food['carbs_per_100g']??0)/100)*$qty,1);
$fat=round((($food['fat_per_100g']??0)/100)*$qty,1);

/* ===============================
INSERT
=============================== */

$id=$db->insert(
    "INSERT INTO meal_logs
     (user_id,food_id,meal_type,quantity_grams,
      calories_consumed,protein_g,carbs_g,fat_g,logged_date)
     VALUES(?,?,?,?,?,?,?,?,?)",
    [$userId,$foodId,$mealType,$qty,$cal,$protein,$carbs,$fat,$date]
);

/* ===============================
SUCCESS
=============================== */

sendSuccess([
    'meal_id'=>$id,
    'food'=>$food['name'],
    'nutrition'=>[
        'calories'=>$cal,
        'protein_g'=>$protein,
        'carbs_g'=>$carbs,
        'fat_g'=>$fat
    ]
],'Meal logged',201);
