<?php

require_once __DIR__.'/core.php';

$userId=requireUser();
$db=Database::getInstance();

if($_SERVER["REQUEST_METHOD"]==="GET"){

$date=$_GET["date"] ?? date("Y-m-d");

try{

$row=$db->selectOne(
"SELECT 
COALESCE(SUM(calories_consumed),0) calories,
COUNT(id) meals
FROM meal_logs
WHERE user_id=? AND DATE(logged_date)=?",
[$userId,$date]
);

$water=$db->selectOne(
"SELECT logged_ml 
FROM water_intake
WHERE user_id=? AND log_date=?",
[$userId,$date]
);

$profile=$db->selectOne(
"SELECT daily_calorie_target,water_intake_goal
FROM users
WHERE id=?",
[$userId]
);

sendSuccess([

"nutrition"=>[

"calories"=>[
"consumed"=>intval($row["calories"] ?? 0),
"target"=>intval($profile["daily_calorie_target"] ?? 2000)
],

"meals"=>[
"count"=>intval($row["meals"] ?? 0)
],

"water"=>[
"logged"=>intval($water["logged_ml"] ?? 0),
"target"=>intval(($profile["water_intake_goal"] ?? 3)*1000)
]

]

]);

}catch(Throwable $e){

sendError("Summary failed: ".$e->getMessage(),500);

}

}else{

sendError("Invalid request",400);

}