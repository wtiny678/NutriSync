<?php

require_once __DIR__.'/core.php';   // ⭐ USE CORE (loads db + helpers + JWT)

/* ===============================
HEADERS
=============================== */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if($_SERVER['REQUEST_METHOD']==='OPTIONS'){ exit; }

$method=$_SERVER['REQUEST_METHOD'];
$action=$_GET['action']??'list';


/* ===============================
GET REQUESTS (PUBLIC)
=============================== */

if($method==='GET'){

    switch($action){

        /* ---------- FOOD TYPES ---------- */

        case 'types':

            sendSuccess([
                'types'=>['Veg','Non-Veg','Dairy','Grains','Fruits','Vegetables']
            ]);
            break;


        /* ---------- SEARCH ---------- */

        case 'search':

            $q=trim($_GET['q']??'');

            if(strlen($q)<2){
                sendError('Search term must be 2+ characters');
            }

            $foods=$db->select(
                "SELECT id,name,calories_per_100g,protein_per_100g,
                        carbs_per_100g,fat_per_100g,food_type
                 FROM foods
                 WHERE name LIKE ?
                 ORDER BY name
                 LIMIT 20",
                ["%$q%"]
            );

            sendSuccess(['foods'=>$foods ?: []]);
            break;


        /* ---------- LIST ---------- */

        default:

            $page=max(1,intval($_GET['page']??1));
            $limit=min(100,intval($_GET['limit']??50));
            $offset=($page-1)*$limit;

            $foods=$db->select(
                "SELECT * FROM foods ORDER BY name LIMIT $limit OFFSET $offset"
            );

            $row=$db->selectOne("SELECT COUNT(*) total FROM foods");

            $total=intval($row['total']??0);

            sendSuccess([
                'foods'=>$foods ?: [],
                'pagination'=>[
                    'page'=>$page,
                    'limit'=>$limit,
                    'total'=>$total,
                    'pages'=>($limit>0?ceil($total/$limit):1)
                ]
            ]);
    }

}


/* ===============================
POST (ADD FOOD — AUTH REQUIRED)
=============================== */

elseif($method==='POST'){

    /* ⭐ AUTH HERE ONLY */
    $userId=requireAuth();

    $data=getRequestData();

    if(empty($data['name'])){
        sendError('Food name required');
    }

    if(empty($data['calories_per_100g']) || floatval($data['calories_per_100g'])<=0){
        sendError('Calories per 100g must be >0');
    }

    /* ---------- CHECK EXIST ---------- */

    $exists=$db->selectOne(
        "SELECT id FROM foods WHERE LOWER(name)=LOWER(?)",
        [$data['name']]
    );

    if($exists){
        sendError('Food already exists',409);
    }

    /* ---------- INSERT ---------- */

    $id=$db->insert(
        "INSERT INTO foods
         (name,calories_per_100g,protein_per_100g,
          carbs_per_100g,fat_per_100g,food_type)
         VALUES(?,?,?,?,?,?)",
        [
            $data['name'],
            floatval($data['calories_per_100g']),
            floatval($data['protein_per_100g']??0),
            floatval($data['carbs_per_100g']??0),
            floatval($data['fat_per_100g']??0),
            $data['food_type']??'Veg'
        ]
    );

    $food=$db->selectOne("SELECT * FROM foods WHERE id=?",[$id]);

    sendSuccess(['food'=>$food],'Food added',201);

}

else{
    sendError('Method not allowed',405);
}
