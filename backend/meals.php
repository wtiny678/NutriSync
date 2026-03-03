<?php

require_once __DIR__ . '/core.php';

try {

    $userId = requireUser();
    $db = Database::getInstance();

    $method = $_SERVER["REQUEST_METHOD"];
    $action = $_GET["action"] ?? "";

    /* =========================================================
GET MEALS
========================================================= */

    if ($method === "GET") {

        $date = $_GET["date"] ?? date("Y-m-d");

        $rows = $db->select(
            " SELECT 
id,
meal_type,
food_name,
serving_type,
quantity_grams,
calories_consumed,
logged_date,
created_at
FROM " . TABLE_MEAL_LOGS . "
WHERE user_id=?
AND DATE(logged_date)=?
ORDER BY created_at DESC",
            [$userId, $date]
        );

        sendSuccess([
            "meals" => $rows ?: [],
            "date" => $date
        ]);
    }


    /* =========================================================
ADD MEAL
========================================================= */ elseif ($method === "POST" && $action === "log") {

        $input = getRequestData();

        $foodId = intval($input["food_id"] ?? 0);
        $grams = floatval($input["quantity_grams"] ?? 100);
        $mealType = trim($input["meal_type"] ?? "Meal");
        $date = $input["logged_date"] ?? date("Y-m-d");

        $customName = trim($input["food_name"] ?? "");
        $servingType = trim($input["serving_type"] ?? "serving");
        $customCalories = floatval($input["calories"] ?? 0);

        if ($grams <= 0) {
            sendError("Quantity must be >0", 400);
        }

        $name = null;
        $calories = 0;

        /* ---------- FOOD FROM DATABASE ---------- */

        if ($foodId) {

            $food = $db->selectOne(
                "SELECT name,calories_per_100g
FROM " . TABLE_FOODS . "
WHERE id=?",
                [$foodId]
            );

            if ($food) {

                $name = $food["name"];
                $calories = ($food["calories_per_100g"] * $grams) / 100;
            }
        }

        /* ---------- CUSTOM FOOD ---------- */

        if (!$name) {

            $name = $customName ?: "Custom Meal";
            $calories = $customCalories ?: ($grams * 1.5);
        }

        /* ---------- INSERT ---------- */

        $db->insert(
            "INSERT INTO " . TABLE_MEAL_LOGS . "
(user_id,meal_type,food_name,serving_type,quantity_grams,calories_consumed,logged_date,created_at)
VALUES(?,?,?,?,?,?,?,NOW())",
            [$userId, $mealType, $name, $servingType, $grams, $calories, $date]
        );
        sendSuccess([
            "food" => $name,
            "calories" => $calories
        ], "Meal logged", 201);
    }


    /* =========================================================
DELETE
========================================================= */ elseif ($method === "DELETE") {

        $id = intval($_GET["id"] ?? 0);

        if (!$id) {
            sendError("Meal id required", 400);
        }

        $db->execute(
            "DELETE FROM " . TABLE_MEAL_LOGS . "
WHERE id=? AND user_id=?",
            [$id, $userId]
        );

        sendSuccess([], "Meal deleted");
    }


    /* =========================================================
INVALID
========================================================= */ else {
        sendError("Invalid request", 400);
    }
} catch (Throwable $e) {

    // ⭐ VERY IMPORTANT FOR DEBUGGING
    sendError("Server crash: " . $e->getMessage(), 500);
}
