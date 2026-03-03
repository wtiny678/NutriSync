<?php

/* ⭐ ALWAYS USE CORE */
require_once __DIR__.'/core.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if($_SERVER['REQUEST_METHOD']==='OPTIONS'){ exit; }

/* AUTH */
$userId=requireAuth();

/* ===============================
BMR CALC
=============================== */

function calculateBMR($w,$h,$age,$gender){

    if(strtolower($gender)==='male'){
        return 88.362+(13.397*$w)+(4.799*$h)-(5.677*$age);
    }

    return 447.593+(9.247*$w)+(3.098*$h)-(4.330*$age);
}

/* ===============================
ACTIVITY MULTIPLIER
=============================== */

function activityMultiplier($a){

    return [
        'sedentary'=>1.2,
        'lightly_active'=>1.375,
        'moderately_active'=>1.55,
        'very_active'=>1.725,
        'extremely_active'=>1.9
    ][strtolower($a)] ?? 1.2;
}

/* =====================================================
GET CURRENT TARGET
===================================================== */

if($_SERVER['REQUEST_METHOD']==='GET'){

    $user=$db->selectOne(
        "SELECT daily_calorie_target,goal FROM users WHERE id=?",
        [$userId]
    );

    sendSuccess($user ?: []);
}

/* =====================================================
CALCULATE + SAVE TARGET
===================================================== */

elseif($_SERVER['REQUEST_METHOD']==='POST'){

    $d=getRequestData();

    foreach(['weight','height','age','gender','activity_level','goal'] as $f){
        if(empty($d[$f])) sendError("Missing $f");
    }

    $w=floatval($d['weight']);
    $h=floatval($d['height']);
    $age=intval($d['age']);
    $g=$d['gender'];
    $a=$d['activity_level'];
    $goal=$d['goal'];

    $bmr=round(calculateBMR($w,$h,$age,$g));
    $tdee=round($bmr*activityMultiplier($a));

    $adj=[
        'Weight Loss'=>-500,
        'Maintenance'=>0,
        'Weight Gain'=>500
    ][$goal] ?? 0;

    $target=max(1200,$tdee+$adj);

    /* SAVE (USE UPDATE NOT EXECUTE) */

    $db->update(
        "UPDATE users
         SET daily_calorie_target=?,goal=?,weight=?,height=?,updated_at=NOW()
         WHERE id=?",
        [$target,$goal,$w,$h,$userId]
    );

    sendSuccess([
        'bmr'=>$bmr,
        'tdee'=>$tdee,
        'daily_target'=>$target,
        'goal'=>$goal
    ],'Target saved',201);
}

else{
    sendError("Invalid method",405);
}
