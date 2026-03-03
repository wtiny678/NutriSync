<?php
require_once 'db-config.php';
require_once 'JWT.php';

echo "=== Testing JWT ===\n\n";

$payload = [
    'user_id' => 1,
    'email' => 'test@example.com',
    'iat' => time(),
    'exp' => time() + 3600
];

$token = JWT::generateToken($payload);
echo "✅ Token generated\n";

$verified = JWT::verifyToken($token);

if ($verified) {
    echo "✅ Token verified SUCCESSFULLY\n";
    echo "\nPayload:\n";
    foreach ($verified as $key => $value) {
        echo "  - $key: $value\n";
    }
} else {
    echo "❌ Token verification FAILED\n";
}
?>
