<?php
/* FAVORITES — final stable version
   - uses core.php (loads db, helpers, JWT, safe boot)
   - requireAuth() for auth
   - consistent responses: sendSuccess(data)
   - safe method branching
*/

require_once __DIR__.'/core.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/* AUTH */
$userId = requireAuth();

/* SHORTCUTS */
$method = $_SERVER['REQUEST_METHOD'];
$foodId = intval($_GET['food_id'] ?? $_POST['food_id'] ?? 0);

/* ===============================
   GET — check single or list all
   GET?check=1&food_id=#
   GET (no params) => list favorites
   =============================== */
if ($method === 'GET') {

    // check existence of a specific food in favorites
    if (isset($_GET['check'])) {

        if (!$foodId) sendError('food_id required', 400);

        $row = $db->selectOne(
            "SELECT id FROM favorite_foods WHERE user_id=? AND food_id=?",
            [$userId, $foodId]
        );

        sendSuccess(['is_favorite' => (bool)$row]);

    }

    // list favorites
    $rows = $db->select(
        "SELECT f.id, f.name, f.calories_per_100g, f.protein_per_100g,
                f.carbs_per_100g, f.fat_per_100g, ff.created_at AS added_date
         FROM favorite_foods ff
         JOIN foods f ON f.id = ff.food_id
         WHERE ff.user_id = ?
         ORDER BY ff.created_at DESC
         LIMIT 500",
        [$userId]
    );

    sendSuccess(['favorites' => $rows ?: []]);
    exit;
}

/* ===============================
   POST — add favorite
   body: { "food_id": 123 } OR form param
   =============================== */
elseif ($method === 'POST') {

    // prefer JSON body if provided
    $body = getRequestData();
    $foodId = $foodId ?: intval($body['food_id'] ?? 0);

    if (!$foodId) sendError('food_id required', 400);

    // verify food exists
    $exists = $db->selectOne("SELECT id FROM foods WHERE id=?", [$foodId]);
    if (!$exists) sendError('Food not found', 404);

    // prevent duplicates
    $dup = $db->selectOne(
        "SELECT id FROM favorite_foods WHERE user_id=? AND food_id=?",
        [$userId, $foodId]
    );
    if ($dup) sendError('Already favorite', 409);

    // insert
    $id = $db->insert(
        "INSERT INTO favorite_foods(user_id,food_id,created_at) VALUES(?,?,NOW())",
        [$userId, $foodId]
    );

    $fav = $db->selectOne(
        "SELECT f.id, f.name, f.calories_per_100g, ff.created_at AS added_date
         FROM favorite_foods ff JOIN foods f ON f.id=ff.food_id
         WHERE ff.id=?",
        [$id]
    );

    sendSuccess(['favorite' => $fav], 'Added to favorites', 201);
    exit;
}

/* ===============================
   DELETE — remove favorite
   DELETE /favorite_food.php?food_id=#
   (also supports POST with remove param if needed)
   =============================== */
elseif ($method === 'DELETE' || isset($_POST['remove']) || isset($_GET['remove'])) {

    // allow delete via DELETE or via ?remove=1
    $foodId = $foodId ?: intval($_POST['food_id'] ?? $_GET['food_id'] ?? 0);

    if (!$foodId) sendError('food_id required', 400);

    $deleted = $db->delete(
        "DELETE FROM favorite_foods WHERE user_id=? AND food_id=?",
        [$userId, $foodId]
    );

    if ($deleted > 0) {
        sendSuccess(null, 'Removed from favorites');
    } else {
        sendError('Not in favorites', 404);
    }

    exit;
}

/* ===============================
   Fallback
   =============================== */
else {
    sendError('Method not allowed', 405);
}
