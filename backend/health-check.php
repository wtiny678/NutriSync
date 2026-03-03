<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

require_once __DIR__.'/database.php';
require_once __DIR__.'/JWT.php';
require_once __DIR__.'/helpers.php';

$config=require __DIR__.'/db-config.php';

$secret=$config['jwt_secret'] ?? null;

function ok($t){ return "<span style='color:green;font-weight:bold'>$t</span>"; }
function err($t){ return "<span style='color:red;font-weight:bold'>$t</span>"; }

?>
<!DOCTYPE html>
<html>
<head>
<title>Backend Health Check</title>
<style>
body{font-family:Arial;margin:40px auto;max-width:1000px}
.box{border:1px solid #ddd;padding:15px;margin:15px 0}
code{background:#eee;padding:6px;display:block;word-break:break-all}
</style>
</head>
<body>

<h1>Backend Health Check</h1>


<div class="box">
<h2>PHP Environment</h2>
PHP Version: <?=phpversion()?> <br>
JSON: <?=extension_loaded('json')?ok("OK"):err("Missing")?>
</div>


<div class="box">
<h2>Database Connection</h2>

<?php
try{

$db=Database::getInstance();

if($db->isConnected()){
echo ok("Database connected");
}else{
echo err("Database NOT connected");
}

}catch(Exception $e){
echo err($e->getMessage());
}
?>

</div>


<div class="box">
<h2>Tables Check</h2>

<?php

$tables=['users','meals','water_logs'];

foreach($tables as $t){

try{

$r=$db->selectOne("SHOW TABLES LIKE '$t'");


echo "$t : ".($r?ok("OK"):err("Missing"))."<br>";

}catch(Exception $e){

echo "$t : ".err("Error")."<br>";

}

}

?>

</div>


<div class="box">
<h2>JWT Secret</h2>

<?php

if(!$secret){
echo err("jwt_secret missing");
}else{
echo ok("Secret length: ".strlen($secret));
}

?>

</div>


<div class="box">
<h2>JWT Generate + Verify Test</h2>

<?php

try{

$token=JWT::generate(['user_id'=>1,'email'=>'test@test.com']);

echo ok("Token generated");

echo "<code>$token</code>";

$decoded=JWT::verify($token);

if($decoded){
echo ok("Verification success");
echo "<code>".print_r($decoded,true)."</code>";
}else{
echo err("Verification failed");
}

}catch(Exception $e){

echo err($e->getMessage());

}

?>

</div>


<div class="box">
<h2>Authorization Header Detection</h2>

<?php

$headers=getallheaders();

if(isset($headers['Authorization'])){
echo ok("Authorization header present");
}else{
echo err("No Authorization header detected");
}

?>

</div>


<div class="box">
<h2>Helpers Functions</h2>

<?php

$funcs=[
'sendSuccess',
'sendError',
'getRequestData',
'sanitizeInput',
'requireAuth'
];

foreach($funcs as $f){

echo "$f : ".(function_exists($f)?ok("OK"):err("Missing"))."<br>";

}

?>

</div>


<div class="box">
<h2>Backend Files</h2>

<?php

$files=[
'JWT.php',
'database.php',
'helpers.php',
'auth.php',
'profile.php',
'meals.php',
'nutrition.php'
];

foreach($files as $f){

echo "$f : ".
(file_exists(__DIR__.'/'.$f)
? ok("OK")
: err("Missing"))
."<br>";

}

?>

</div>


<div class="box">
<h2>Sample User Query</h2>

<?php

try{

$u=$db->selectOne("SELECT id,username,email FROM users LIMIT 1");

if($u){
echo ok("User query works");
echo "<code>".print_r($u,true)."</code>";
}else{
echo err("No users found");
}

}catch(Exception $e){
echo err($e->getMessage());
}

?>

</div>

</body>
</html>
