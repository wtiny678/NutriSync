<?php

require_once __DIR__.'/core.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET,POST,DELETE,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type,Authorization');

if($_SERVER['REQUEST_METHOD']==='OPTIONS'){ exit; }

/* AUTH */
$userId = requireAuth();

/* ===============================
LIST LOGS
=============================== */

if($_SERVER['REQUEST_METHOD']==='GET'){

    $logs=$db->select(

        "SELECT ml.id,
                ml.food_id,
                ml.meal_type,
                ml.quantity_grams,
                ml.calories_consumed,
                ml.logged_date,
                f.name AS food_name

         FROM meal_logs ml
         LEFT JOIN foods f ON ml.food_id=f.id
         WHERE ml.user_id=?
         ORDER BY ml.logged_date DESC
         LIMIT 50",

        [$userId]
    );

    sendSuccess([
        "meals"=>$logs ?: []
    ]);
}


/* ===============================
DELETE MEAL
=============================== */

elseif($_SERVER['REQUEST_METHOD']==='DELETE'){

    $id=intval($_GET['id'] ?? 0);

    if(!$id){
        sendError('Meal ID required',400);
    }

    $db->delete(
        "DELETE FROM meal_logs WHERE id=? AND user_id=?",
        [$id,$userId]
    );

    sendSuccess([],'Meal deleted');
}

else{
    sendError('Invalid request',405);
}
