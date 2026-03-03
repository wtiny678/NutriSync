<?php

/* ===============================
DIET TRACKER AUTH API (FINAL SAFE)
LOGIN + REGISTER + JWT
=============================== */

ob_start();
error_reporting(0);
ini_set('display_errors',0);

/* LOAD CORE SYSTEM */
require_once __DIR__.'/database.php';
require_once __DIR__.'/helpers.php';
require_once __DIR__.'/JWT.php';

/* ================= HEADERS ================= */

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

/* PREFLIGHT */
if($_SERVER["REQUEST_METHOD"]==="OPTIONS"){
    http_response_code(200);
    exit;
}

/* ONLY POST ALLOWED */
if($_SERVER["REQUEST_METHOD"]!=="POST"){
    sendError("POST required",405);
}

/* ================= DB ================= */

$db=Database::getInstance();

if(!$db || !$db->isConnected()){
    sendError("Database connection failed",500);
}

/* ================= INPUT ================= */

$action=$_GET["action"] ?? "";
$input=getRequestData();


/* =====================================================
LOGIN
===================================================== */

if($action==="login"){

    $email=strtolower(trim($input["email"] ?? ""));
    $password=$input["password"] ?? "";

    if(!$email || !$password){
        sendError("Email and password required",400);
    }

    $user=$db->selectOne(
        "SELECT id,username,email,password,daily_calorie_target
         FROM users WHERE email=? LIMIT 1",
        [$email]
    );

    if(!$user){
        sendError("User not found",404);
    }

    /* 🔐 PASSWORD VERIFY (SAFE ONLY HASHED) */
    if(!password_verify($password,$user["password"])){
        sendError("Wrong password",401);
    }

    /* 🎫 JWT GENERATE */
    $token=JWT::generate([
        "user_id"=>$user["id"]
    ]);

    sendSuccess([
        "token"=>$token,
        "profile"=>[
            "id"=>$user["id"],
            "username"=>$user["username"],
            "email"=>$user["email"],
            "daily_calorie_target"=>$user["daily_calorie_target"] ?? 2000
        ]
    ]);

}


/* =====================================================
REGISTER
===================================================== */

elseif($action==="register"){

    $username=trim($input["username"] ?? "");
    $email=strtolower(trim($input["email"] ?? ""));
    $password=$input["password"] ?? "";

    if(!$username || !$email || !$password){
        sendError("Missing fields",400);
    }

    if(strlen($password)<6){
        sendError("Password must be at least 6 characters",400);
    }

    /* CHECK EXISTING */
    $exists=$db->selectOne(
        "SELECT id FROM users WHERE email=?",
        [$email]
    );

    if($exists){
        sendError("Email already exists",400);
    }

    /* HASH PASSWORD */
    $hashed=password_hash($password,PASSWORD_DEFAULT);

    /* INSERT USER */
    $id=$db->insert(
        "INSERT INTO users(username,email,password,daily_calorie_target)
         VALUES(?,?,?,2000)",
        [$username,$email,$hashed]
    );

    /* JWT */
    $token=JWT::generate([
        "user_id"=>$id
    ]);

    sendSuccess([
        "token"=>$token,
        "profile"=>[
            "id"=>$id,
            "username"=>$username,
            "email"=>$email,
            "daily_calorie_target"=>2000
        ]
    ]);

}


/* =====================================================
INVALID ACTION
===================================================== */

else{
    sendError("Invalid action",400);
}