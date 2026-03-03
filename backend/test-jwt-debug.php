<?php
// test-jwt-debug.php - Debug JWT token verification

require_once 'db-config.php';
require_once 'JWT.php';

// Get token from request
$token = null;
if (isset($_GET['token'])) {
    $token = $_GET['token'];
} else {
    $headers = getallheaders();
    foreach ($headers as $key => $value) {
        if (strtolower($key) === 'authorization') {
            if (preg_match('/Bearer\s+(.+)/', $value, $matches)) {
                $token = $matches[1];
            }
        }
    }
}

if (!$token) {
    echo json_encode([
        'success' => false,
        'message' => 'No token provided',
        'instructions' => 'Add ?token=YOUR_TOKEN_HERE to the URL or use Authorization header'
    ]);
    exit();
}

// Decode token WITHOUT verification (to see payload)
$decoded = JWT::decodeToken($token);

echo json_encode([
    'success' => true,
    'message' => 'Token decoded (signature NOT verified)',
    'decoded_payload' => $decoded,
    'jwt_secret_defined' => defined('JWT_SECRET'),
    'jwt_algorithm' => defined('JWT_ALGORITHM') ? JWT_ALGORITHM : 'NOT DEFINED',
    'verification_result' => JWT::verifyToken($token) !== null ? 'PASSED ✅' : 'FAILED ❌'
]);

?>
