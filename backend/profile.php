<?php

ini_set('display_errors',1);
error_reporting(E_ALL);

require_once __DIR__.'/core.php';

$db=Database::getInstance();

if(!$db || !$db->isConnected()){
    sendError("Database connection failed",500);
}

$userId=requireUser();


/* =====================================================
GET PROFILE
===================================================== */

if($_SERVER["REQUEST_METHOD"]==="GET"){

try{

$user=$db->selectOne(
"SELECT 
id,
username,
email,
age,
gender,
height,
weight,
daily_calorie_target,
water_intake_goal
FROM ".TABLE_USERS."
WHERE id=?",
[$userId]
);

if(!$user){
sendError("User not found",404);
}

/* SAFE BMI */

$bmi=null;

if(!empty($user["height"]) && !empty($user["weight"])){

$h=floatval($user["height"])/100;

if($h>0){
$bmi=round(floatval($user["weight"])/($h*$h),1);
}
}

$user["bmi"]=$bmi;

sendSuccess(["profile"=>$user]);

}catch(Throwable $e){

sendError("Profile fetch failed",500);

}

}



/* =====================================================
UPDATE PROFILE
===================================================== */

elseif($_SERVER["REQUEST_METHOD"]==="POST"){

try{

$input=getRequestData();

$fields=[];
$params=[];

/* 🔥 ONLY ALLOW SAFE COLUMNS */

$allowed=[
"username",
"age",
"gender",
"height",
"weight",
"daily_calorie_target",
"water_intake_goal"
];

foreach($allowed as $col){

if(isset($input[$col]) && $input[$col] !== ""){

$fields[]="$col=?";
$params[]=$input[$col];

}

}

if(!$fields){
sendError("No fields to update",400);
}

$params[]=$userId;

$db->execute(
"UPDATE ".TABLE_USERS."
SET ".implode(",",$fields)."
WHERE id=?",
$params
);

sendSuccess([],"Profile updated");

}catch(Throwable $e){

sendError("Profile update failed",500);

}

}



/* =====================================================
INVALID
===================================================== */

else{
sendError("Invalid request",405);
}