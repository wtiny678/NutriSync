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

$endDate = $_GET['endDate'] ?? date('Y-m-d');

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$endDate)){
sendError('Invalid endDate format YYYY-MM-DD',400);
}

$endObj   = new DateTime($endDate);
$startObj = clone $endObj;
$startObj->modify('-6 days');

$startDate = $startObj->format('Y-m-d');


/* ===============================
USER TARGET
=============================== */

$user=$db->selectOne(
"SELECT daily_calorie_target, goal FROM users WHERE id=?",
[$userId]
);

$dailyTarget=(int)($user['daily_calorie_target'] ?? 2000);
$weeklyTarget=$dailyTarget*7;
$userGoal=$user['goal'] ?? 'Maintenance';


/* ===============================
RAW DATA
=============================== */

$raw=$db->select(
"SELECT DATE(logged_date) d,
COALESCE(SUM(calories_consumed),0) calories,
COUNT(id) meals
FROM meal_logs
WHERE user_id=? AND DATE(logged_date) BETWEEN ? AND ?
GROUP BY DATE(logged_date)",
[$userId,$startDate,$endDate]
);

$raw=$raw ?: [];


/* ===============================
BUILD 7 DAYS
=============================== */

$daily=[];
$cursor=clone $startObj;

while($cursor <= $endObj){

$d=$cursor->format('Y-m-d');

$found=null;

foreach($raw as $r){
if($r['d']===$d){ $found=$r; break; }
}

$cal=(float)($found['calories'] ?? 0);
$meals=(int)($found['meals'] ?? 0);

$status=
$cal < $dailyTarget*0.8 ? 'below' :
($cal > $dailyTarget*1.1 ? 'over' : 'on_track');

$daily[]=[
'date'=>$d,
'day'=>$cursor->format('l'),
'calories'=>round($cal,1),
'meals'=>$meals,
'vs_target_percent'=>$dailyTarget>0
?round(($cal/$dailyTarget)*100,1):0,
'status'=>$status
];

$cursor->modify('+1 day');
}


/* ===============================
TOTALS
=============================== */

$totalCalories=0;
$totalMeals=0;
$daysActive=0;

foreach($daily as $d){
$totalCalories+=$d['calories'];
$totalMeals+=$d['meals'];
if($d['meals']>0) $daysActive++;
}

$avg=$daysActive?round($totalCalories/$daysActive,1):0;


/* ===============================
TREND
=============================== */

$first=$daily[0]['calories'] ?? 0;
$last=$daily[count($daily)-1]['calories'] ?? 0;

$diff=$last-$first;

$trend=
abs($diff)<200?'stable':
($diff>0?'increasing':'decreasing');


/* ===============================
WEIGHT PROJECTION
=============================== */

$weeklyDiff=$totalCalories-$weeklyTarget;
$weightChange=round($weeklyDiff/7700,2);


/* ===============================
INSIGHTS
=============================== */

$insights=[];

if($weeklyDiff<-3500)
$insights[]="Great deficit week";

elseif($weeklyDiff>3500)
$insights[]="High calorie week";

else
$insights[]="Balanced week";

if($daysActive>=5)
$insights[]="Excellent logging streak {$daysActive}/7";


/* ===============================
RESPONSE
=============================== */

sendSuccess([

'period'=>[
'start'=>$startDate,
'end'=>$endDate
],

'user_goal'=>$userGoal,
'daily_target'=>$dailyTarget,
'weekly_target'=>$weeklyTarget,

'daily_breakdown'=>$daily,

'weekly_totals'=>[
'calories'=>round($totalCalories,1),
'meals'=>$totalMeals,
'days_active'=>$daysActive,
'avg_daily_calories'=>$avg
],

'progress'=>[
'percent'=>$weeklyTarget>0
?round(($totalCalories/$weeklyTarget)*100,1):0,
'diff'=>$weeklyDiff,
'potential_weight_change_kg'=>$weightChange
],

'trend'=>$trend,
'insights'=>$insights

]);
