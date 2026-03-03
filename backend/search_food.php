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
PARAMS
=============================== */

$action = $_GET['action'] ?? 'search';
$query  = trim($_GET['q'] ?? $_GET['query'] ?? '');
$foodId = intval($_GET['id'] ?? 0);


/* ===============================
ROUTER
=============================== */

switch($action){

case 'search':

    if(strlen($query)<2){
        sendError('Search term must be 2+ characters');
    }

    $foods=$db->select(
    "SELECT
    id,
    name as food_name,
    calories_per_100g as calories,
    protein_per_100g as protein,
    carbs_per_100g as carbs,
    fat_per_100g as fats,
    food_type as category
    FROM foods
    WHERE LOWER(name) LIKE ?
    OR LOWER(food_type) LIKE ?
    ORDER BY name
    LIMIT 20",
    ["%".strtolower($query)."%",
     "%".strtolower($query)."%"]
    );

    sendSuccess([
    'foods'=>$foods ?: [],
    'count'=>count($foods ?: []),
    'query'=>$query
    ]);

break;


/* ===============================
GET BY ID
=============================== */

case 'get':

    if(!$foodId) sendError('Food ID required');

    $food=$db->selectOne(
    "SELECT
    id,
    name as food_name,
    calories_per_100g as calories,
    protein_per_100g as protein,
    carbs_per_100g as carbs,
    fat_per_100g as fats,
    food_type as category
    FROM foods WHERE id=?",
    [$foodId]
    );

    if(!$food) sendError('Food not found',404);

    sendSuccess($food);

break;


/* ===============================
POPULAR
=============================== */

default:

    $foods=$db->select(
    "SELECT
    id,
    name as food_name,
    calories_per_100g as calories,
    protein_per_100g as protein,
    carbs_per_100g as carbs,
    fat_per_100g as fats,
    food_type as category
    FROM foods
    ORDER BY id DESC
    LIMIT 10"
    );

    sendSuccess($foods ?: []);

}
