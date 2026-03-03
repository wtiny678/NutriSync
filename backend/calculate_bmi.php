<?php

/* ⭐ ALWAYS USE CORE (MANDATORY) */
require_once __DIR__.'/core.php';

/* ===============================
HEADERS
=============================== */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
BMI CATEGORY HELPER
=============================== */

function getBMICategory($bmi){
    if($bmi < 18.5) return 'underweight';
    if($bmi < 25)   return 'normal';
    if($bmi < 30)   return 'overweight';
    return 'obese';
}

/* ======================================================
GET LATEST BMI
====================================================== */

if($_SERVER['REQUEST_METHOD']==='GET'){

    $latest = $db->selectOne(
        "SELECT bmi,bmi_category,weight,height,recorded_date
         FROM bmi_history
         WHERE user_id=?
         ORDER BY recorded_date DESC
         LIMIT 1",
        [$userId]
    );

    if(!$latest){
        sendSuccess(['message'=>'No BMI records yet']);
    }

    sendSuccess($latest);
}


/* ======================================================
POST CALCULATE BMI
====================================================== */

elseif($_SERVER['REQUEST_METHOD']==='POST'){

    $data = getRequestData();

    if(empty($data['height']) || empty($data['weight'])){
        sendError('height and weight required',400);
    }

    $h=floatval($data['height']);
    $w=floatval($data['weight']);

    if($h<=0 || $w<=0){
        sendError('invalid values',400);
    }

    $bmi = round($w / (($h/100)*($h/100)), 2);

    $category = getBMICategory($bmi);
    $date=date('Y-m-d');

    /* SAVE HISTORY */

    $db->insert(
        "INSERT INTO bmi_history
        (user_id,weight,height,bmi,bmi_category,recorded_date)
        VALUES(?,?,?,?,?,?)",
        [$userId,$w,$h,$bmi,$category,$date]
    );

    /* UPDATE USER PROFILE */

    $db->update(
        "UPDATE users SET height=?,weight=? WHERE id=?",
        [$h,$w,$userId]
    );

    sendSuccess([
        'bmi'=>$bmi,
        'category'=>$category,
        'height_cm'=>$h,
        'weight_kg'=>$w,
        'date'=>$date
    ],'BMI saved',201);
}

else{
    sendError('Use GET or POST only',405);
}
