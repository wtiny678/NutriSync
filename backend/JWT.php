<?php

class JWT {

    private static $secret=null;
    private static $expiry=86400;

    /* ================= INIT ================= */

    private static function init(){

        if(self::$secret!==null) return;

        $config=require __DIR__.'/db-config.php';

        self::$secret=$config['jwt_secret'] ?? 'CHANGE_ME_SECRET';
        self::$expiry=$config['jwt_expiry'] ?? 86400;
    }

    /* ================= GENERATE ================= */

    public static function generate($payload){

        self::init();

        if(isset($payload['userId'])){
            $payload['user_id']=$payload['userId'];
            unset($payload['userId']);
        }

        $payload['iat']=time();
        $payload['exp']=time()+self::$expiry;

        $header=self::b64(json_encode([
            'typ'=>'JWT',
            'alg'=>'HS256'
        ]));

        $body=self::b64(json_encode($payload));

        $sig=self::b64(
            hash_hmac('sha256',$header.'.'.$body,self::$secret,true)
        );

        return $header.'.'.$body.'.'.$sig;
    }

    /* ================= VERIFY ================= */

    public static function verify($token){

        self::init();

        if(!$token){
            throw new Exception("Missing token");
        }

        $parts=explode('.',$token);

        if(count($parts)!==3){
            throw new Exception("Invalid token format");
        }

        [$header,$body,$sig]=$parts;

        $expected=self::b64(
            hash_hmac('sha256',$header.'.'.$body,self::$secret,true)
        );

        if(!hash_equals($expected,$sig)){
            throw new Exception("Invalid signature");
        }

        $payload=json_decode(self::ub64($body),true);

        if(!is_array($payload)){
            throw new Exception("Invalid payload");
        }

        if(isset($payload['exp']) && time()>$payload['exp']){
            throw new Exception("Token expired");
        }

        return $payload;
    }

    /* ================= GET TOKEN (ULTRA SAFE) ================= */

    public static function getToken(){

        $header=null;

        if(isset($_SERVER['HTTP_AUTHORIZATION'])){
            $header=$_SERVER['HTTP_AUTHORIZATION'];
        }
        elseif(isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])){
            $header=$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        elseif(isset($_SERVER['Authorization'])){
            $header=$_SERVER['Authorization'];
        }
        elseif(function_exists('apache_request_headers')){

            $req=apache_request_headers();

            foreach($req as $k=>$v){
                if(strtolower($k)==='authorization'){
                    $header=$v;
                    break;
                }
            }
        }

        if(!$header) return null;

        if(preg_match('/Bearer\s(\S+)/i',$header,$m)){
            return $m[1];
        }

        return null;
    }

    /* ================= UTIL ================= */

    private static function b64($d){
        return rtrim(strtr(base64_encode($d),'+/','-_'),'=');
    }

    private static function ub64($d){

        $d=strtr($d,'-_','+/');

        $pad=strlen($d)%4;

        if($pad) $d.=str_repeat('=',4-$pad);

        return base64_decode($d);
    }
}
