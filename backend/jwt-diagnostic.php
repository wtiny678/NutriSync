<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

require_once __DIR__.'/JWT.php';

/* ================= LOAD CONFIG ================= */

$configFile=__DIR__.'/db-config.php';
$config=file_exists($configFile)?require $configFile:[];

$secret=$config['jwt_secret'] ?? null;

/* ================= ULTRA SAFE HEADER READER ================= */

function getAuthHeader(){

    if(isset($_SERVER['HTTP_AUTHORIZATION']))
        return $_SERVER['HTTP_AUTHORIZATION'];

    if(isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']))
        return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];

    if(isset($_SERVER['Authorization']))
        return $_SERVER['Authorization'];

    if(function_exists('apache_request_headers')){

        $req=apache_request_headers();

        foreach($req as $k=>$v){
            if(strtolower($k)==='authorization'){
                return $v;
            }
        }
    }

    return null;
}

function getBearer(){

    $auth=getAuthHeader();

    if(!$auth) return null;

    if(preg_match('/Bearer\s(\S+)/i',$auth,$m))
        return $m[1];

    return null;
}

?>
<!DOCTYPE html>
<html>
<head>
<title>JWT FULL DIAGNOSTIC</title>
<style>
body{font-family:Arial;margin:40px auto;max-width:1000px}
.ok{color:green;font-weight:bold}
.err{color:red;font-weight:bold}
.box{padding:12px;margin:12px 0;border:1px solid #ddd}
code{display:block;background:#eee;padding:10px;word-break:break-all}
</style>
</head>
<body>

<h1>JWT FULL DIAGNOSTIC</h1>

<div class="box">
<h2>PHP Environment</h2>
PHP version: <?=phpversion()?> <br>
JSON extension: <?=extension_loaded('json')?'<span class=ok>OK</span>':'<span class=err>Missing</span>'?>
</div>

<div class="box">
<h2>Config Check</h2>

<?= $config ? "<span class='ok'>db-config.php loaded</span>" : "<span class='err'>db-config.php NOT FOUND</span>" ?>

<br>

<?= $secret ? "<span class='ok'>Secret length: ".strlen($secret)."</span>" : "<span class='err'>jwt_secret missing</span>" ?>

</div>

<div class="box">
<h2>Generate Token Test</h2>

<?php

$token=null;

if($secret){

$payload=['user_id'=>1,'email'=>'test@test.com'];

try{

$token=JWT::generate($payload);

echo "<span class='ok'>Token generated</span>";
echo "<code>$token</code>";

}catch(Throwable $e){

echo "<span class='err'>Token generation failed</span>";
echo "<code>".$e->getMessage()."</code>";

}
}
?>

</div>

<div class="box">
<h2>Verify Generated Token</h2>

<?php

if(!empty($token)){

try{

$decoded=JWT::verify($token);

echo "<span class='ok'>Verification success</span>";
echo "<code>".print_r($decoded,true)."</code>";

}catch(Throwable $e){

echo "<span class='err'>Verification failed</span>";
echo "<code>".$e->getMessage()."</code>";

}

}
?>

</div>

<div class="box">
<h2>Authorization Header Debug</h2>

<?php

$raw=getAuthHeader();
$incoming=getBearer();

echo "<b>Raw Authorization header:</b>";

echo $raw
? "<code>$raw</code>"
: "<span class='err'>NONE</span>";

echo "<br><br>";

if($incoming){

echo "<span class='ok'>Bearer token extracted</span>";
echo "<code>$incoming</code>";

try{

$decoded=JWT::verify($incoming);

echo "<span class='ok'>Incoming token valid</span>";
echo "<code>".print_r($decoded,true)."</code>";

}catch(Throwable $e){

echo "<span class='err'>Incoming token invalid or expired</span>";
echo "<code>".$e->getMessage()."</code>";

}

}else{

echo "<span class='err'>No Bearer token detected</span>";

}

?>

</div>

<div class="box">
<h2>Server Authorization Variables</h2>

<code>
HTTP_AUTHORIZATION: <?= $_SERVER['HTTP_AUTHORIZATION'] ?? 'NONE' ?><br>
REDIRECT_HTTP_AUTHORIZATION: <?= $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? 'NONE' ?><br>
Authorization: <?= $_SERVER['Authorization'] ?? 'NONE' ?><br>
</code>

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
? "<span class='ok'>OK</span>"
: "<span class='err'>Missing</span>")
."<br>";

}
?>

</div>

</body>
</html>
