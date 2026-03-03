<?php

ini_set('display_errors',0);
ini_set('log_errors',1);
ob_start();

/* ================= JSON RESPONSE ================= */

function jsonResponse($data,$status=200){
    $extra=trim(ob_get_clean());
    if($extra){ error_log("UNEXPECTED OUTPUT BEFORE JSON: ".$extra); }

    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}

function sendSuccess($data=[],$message="OK",$status=200){
    jsonResponse([
        "success"=>true,
        "message"=>$message,
        "data"=>$data
    ],$status);
}

function sendError($message="Error",$status=400,$data=[]){
    jsonResponse([
        "success"=>false,
        "message"=>$message,
        "data"=>$data
    ],$status);
}


/* ================= READ JSON BODY ================= */

function getRequestData(){

    $raw=file_get_contents("php://input");

    if(!$raw) return [];

    $data=json_decode($raw,true);

    if(json_last_error()!==JSON_ERROR_NONE){
        sendError("Invalid JSON input",400);
    }

    return $data ?: [];
}


/* ======================================================
🔥 SAFE TOKEN READER (WORKS ON XAMPP + APACHE + ANY HOST)
====================================================== */

function getBearerToken(){

    $header=null;

    if(isset($_SERVER['HTTP_AUTHORIZATION'])){
        $header=$_SERVER['HTTP_AUTHORIZATION'];
    }
    elseif(isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])){
        $header=$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    elseif(function_exists('apache_request_headers')){
        $req=apache_request_headers();
        foreach($req as $k=>$v){
            if(strtolower($k)==='authorization'){
                $header=$v;
                break;
            }
        }
    }

    if(!$header) return null;

    if(preg_match('/Bearer\s(\S+)/i',$header,$m)){
        return $m[1];
    }

    return null;
}


/* ================= AUTH GUARD ================= */

function requireAuth(){

    $token=getBearerToken();

    if(!$token){
        sendError("Missing token",401);
    }

    try{
        $payload=JWT::verify($token);
    }
    catch(Throwable $e){
        sendError("Invalid or expired token",401);
    }

    return $payload["user_id"] ?? null;
}


function requireUser(){

    $id=requireAuth();

    if(!$id){
        sendError("Unauthorized",401);
    }

    return $id;
}