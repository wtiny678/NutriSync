<?php

ob_start();
error_reporting(E_ALL);
ini_set('display_errors',1);

/* LOAD FILES */

require_once __DIR__.'/constants.php';
require_once __DIR__.'/database.php';
require_once __DIR__.'/helpers.php';
require_once __DIR__.'/JWT.php';

/* HEADERS */

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

/* OPTIONS REQUEST */

if($_SERVER["REQUEST_METHOD"]==="OPTIONS"){
    http_response_code(200);
    exit;
}

/* DATABASE CHECK */

$db=Database::getInstance();

if(!$db || !$db->isConnected()){
    sendError("Database connection failed",500);
}