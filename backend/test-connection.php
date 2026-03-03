<?php
/**
 * Diet Tracker - Database Connection Tester
 * Place this file in your backend folder to test connections
 * Access it via: http://localhost/diet-tracker/backend/test-connection.php
 */

header('Content-Type: application/json');

$response = [
    'status' => 'error',
    'checks' => [],
    'timestamp' => date('Y-m-d H:i:s')
];

// ============================================
// Check 1: PHP Version
// ============================================
$php_version = phpversion();
$response['checks']['php_version'] = [
    'name' => 'PHP Version',
    'status' => version_compare($php_version, '7.0.0', '>=') ? 'pass' : 'fail',
    'value' => $php_version,
    'required' => '7.0.0 or higher',
    'message' => version_compare($php_version, '7.0.0', '>=') 
        ? 'PHP version is compatible' 
        : 'PHP version is too old'
];

// ============================================
// Check 2: MySQL Extension
// ============================================
$has_mysqli = extension_loaded('mysqli');
$response['checks']['mysqli'] = [
    'name' => 'MySQLi Extension',
    'status' => $has_mysqli ? 'pass' : 'fail',
    'value' => $has_mysqli ? 'Loaded' : 'Not Loaded',
    'required' => 'MySQLi must be enabled',
    'message' => $has_mysqli 
        ? 'MySQLi extension is available' 
        : 'MySQLi extension not found. Enable in php.ini'
];

// ============================================
// Check 3: Database Configuration
// ============================================
$config_file = __DIR__ . '/db-config.php';
$has_config = file_exists($config_file);
$response['checks']['config_file'] = [
    'name' => 'Database Config File',
    'status' => $has_config ? 'pass' : 'fail',
    'value' => $has_config ? 'Found' : 'Not Found',
    'path' => $config_file,
    'message' => $has_config 
        ? 'Config file exists' 
        : 'Create db-config.php in backend folder'
];

// ============================================
// Check 4: Database Connection
// ============================================
$db_connected = false;
$db_error = '';

if ($has_config && $has_mysqli) {
    try {
        // Include config
        include $config_file;
        
        // Try to connect
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            $db_error = $conn->connect_error;
            $db_connected = false;
        } else {
            $db_connected = true;
            $conn->close();
        }
    } catch (Exception $e) {
        $db_error = $e->getMessage();
        $db_connected = false;
    }
}

$response['checks']['database_connection'] = [
    'name' => 'Database Connection',
    'status' => $db_connected ? 'pass' : 'fail',
    'value' => $db_connected ? 'Connected' : 'Failed',
    'host' => defined('DB_HOST') ? DB_HOST : 'Not defined',
    'database' => defined('DB_NAME') ? DB_NAME : 'Not defined',
    'user' => defined('DB_USER') ? DB_USER : 'Not defined',
    'message' => $db_connected 
        ? 'Successfully connected to database' 
        : 'Connection failed: ' . $db_error
];

// ============================================
// Check 5: Database Tables
// ============================================
$tables_exist = false;
$missing_tables = [];

if ($db_connected) {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        $required_tables = [
            'users',
            'foods',
            'meal_logs',
            'bmi_history',
            'activity_logs',
            'water_intake',
            'favorite_foods',
            'diet_plans'
        ];
        
        foreach ($required_tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result->num_rows === 0) {
                $missing_tables[] = $table;
            }
        }
        
        $tables_exist = count($missing_tables) === 0;
        $conn->close();
    } catch (Exception $e) {
        $tables_exist = false;
        $missing_tables[] = 'Error checking tables: ' . $e->getMessage();
    }
}

$response['checks']['database_tables'] = [
    'name' => 'Database Tables',
    'status' => $tables_exist ? 'pass' : 'fail',
    'value' => $tables_exist ? 'All tables exist' : 'Missing tables',
    'missing_tables' => $missing_tables,
    'message' => $tables_exist 
        ? 'All required tables are present' 
        : 'Import schema.sql to create tables: ' . implode(', ', $missing_tables)
];

// ============================================
// Check 6: Required Files
// ============================================
$required_files = [
    'auth.php' => 'Authentication API',
    'meals.php' => 'Meals API',
    'helpers.php' => 'Helper functions',
    'JWT.php' => 'JWT Token handler',
    'User.php' => 'User class',
    'app.php' => 'Main router'
];

$missing_files = [];
foreach ($required_files as $file => $description) {
    $path = __DIR__ . '/' . $file;
    if (!file_exists($path)) {
        $missing_files[$file] = $description;
    }
}

$response['checks']['required_files'] = [
    'name' => 'Required Backend Files',
    'status' => count($missing_files) === 0 ? 'pass' : 'fail',
    'total_files' => count($required_files),
    'found_files' => count($required_files) - count($missing_files),
    'missing_files' => $missing_files,
    'message' => count($missing_files) === 0 
        ? 'All required files are present' 
        : 'Missing files: ' . implode(', ', array_keys($missing_files))
];

// ============================================
// Check 7: Write Permissions
// ============================================
$writable = is_writable(__DIR__);
$response['checks']['write_permissions'] = [
    'name' => 'Backend Directory Writable',
    'status' => $writable ? 'pass' : 'warn',
    'value' => $writable ? 'Yes' : 'No',
    'message' => $writable 
        ? 'Backend directory is writable' 
        : 'Backend directory may not be writable. This might affect logging.'
];

// ============================================
// Check 8: CORS Configuration
// ============================================
$response['checks']['cors_note'] = [
    'name' => 'CORS Configuration',
    'status' => 'info',
    'message' => 'Make sure your API files include CORS headers. Example:',
    'example_code' => 'header("Access-Control-Allow-Origin: *");' . "\n" . 
                     'header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");' . "\n" .
                     'header("Access-Control-Allow-Headers: Content-Type, Authorization");'
];

// ============================================
// Overall Status
// ============================================
$critical_checks = [
    'php_version',
    'mysqli',
    'config_file',
    'database_connection',
    'database_tables'
];

$all_pass = true;
foreach ($critical_checks as $check) {
    if ($response['checks'][$check]['status'] !== 'pass') {
        $all_pass = false;
        break;
    }
}

$response['status'] = $all_pass ? 'success' : 'error';
$response['summary'] = [
    'total_checks' => count($response['checks']),
    'passed' => count(array_filter($response['checks'], fn($c) => $c['status'] === 'pass')),
    'failed' => count(array_filter($response['checks'], fn($c) => $c['status'] === 'fail')),
    'warnings' => count(array_filter($response['checks'], fn($c) => $c['status'] === 'warn')),
    'info' => count(array_filter($response['checks'], fn($c) => $c['status'] === 'info'))
];

$response['recommendations'] = [];

if (!$response['checks']['database_connection']['status'] === 'pass') {
    $response['recommendations'][] = [
        'issue' => 'Database not connecting',
        'steps' => [
            '1. Ensure MySQL service is running',
            '2. Check db-config.php credentials',
            '3. Verify database exists: ' . (defined('DB_NAME') ? DB_NAME : 'diet_tracker'),
            '4. Test credentials with MySQL client directly',
            '5. Check MySQL error logs'
        ]
    ];
}

if (!$response['checks']['database_tables']['status'] === 'pass') {
    $response['recommendations'][] = [
        'issue' => 'Missing database tables',
        'steps' => [
            '1. Open MySQL terminal or phpMyAdmin',
            '2. Select the database: ' . (defined('DB_NAME') ? DB_NAME : 'diet_tracker'),
            '3. Run the schema.sql file to create tables',
            '4. Import sample data from schema.sql',
            '5. Verify tables were created'
        ]
    ];
}

if (count($response['checks']['required_files']['missing_files']) > 0) {
    $response['recommendations'][] = [
        'issue' => 'Missing backend files',
        'steps' => [
            '1. Check backend folder contents',
            '2. Verify all PHP files are uploaded',
            '3. Ensure correct file names (case-sensitive on Linux)',
            '4. Re-download backend files if needed'
        ]
    ];
}

// Add success recommendations
if ($response['status'] === 'success') {
    $response['recommendations'][] = [
        'status' => 'success',
        'message' => '✅ All checks passed! Your database is properly configured and ready to use.',
        'next_steps' => [
            '1. Test registration at: register.html',
            '2. Create a test account',
            '3. Login with your new account',
            '4. Start using the application!'
        ]
    ];
}

// Output response
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>