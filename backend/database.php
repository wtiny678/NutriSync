<?php
/**
 * MASTER DATABASE CLASS (FINAL SAFE VERSION)
 */

class Database {

    private static $instance = null;
    private $pdo;

    private function __construct() {

        $config = require __DIR__ . '/db-config.php';

        try {

            $this->pdo = new PDO(
                "mysql:host={$config['host']};dbname={$config['name']};charset={$config['charset']}",
                $config['user'],
                $config['pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            // India timezone
            $this->pdo->exec("SET time_zone = '+05:30'");

        } catch(PDOException $e){

            error_log("DB ERROR: ".$e->getMessage());

            // ❗ IMPORTANT: never throw raw exception to API
            $this->pdo = null;
        }
    }

    /* ===============================
       SINGLETON
    =============================== */

    public static function getInstance(){

        if(self::$instance === null){
            self::$instance = new self();
        }

        return self::$instance;
    }

    /* ===============================
       CONNECTION CHECK
    =============================== */

    public function isConnected(){
        return $this->pdo instanceof PDO;
    }

    /* ===============================
       INTERNAL QUERY (SAFE)
    =============================== */

    private function run($sql,$params=[]){

        if(!$this->isConnected()){
            throw new Exception("Database not connected");
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    /* ===============================
       SELECT MULTIPLE
    =============================== */

    public function select($sql,$params=[]){
        return $this->run($sql,$params)->fetchAll();
    }

    /* ===============================
       SELECT ONE ROW
    =============================== */

    public function selectOne($sql,$params=[]){
        return $this->run($sql,$params)->fetch() ?: null;
    }

    /* ===============================
       SELECT SINGLE VALUE
    =============================== */

    public function selectValue($sql,$params=[]){

        $row=$this->run($sql,$params)->fetch();

        if(!$row) return null;

        return array_values($row)[0];
    }

    /* ===============================
       INSERT
    =============================== */

    public function insert($sql,$params=[]){

        $this->run($sql,$params);
        return $this->pdo->lastInsertId();
    }

    /* ===============================
       UPDATE / DELETE
    =============================== */

    public function execute($sql,$params=[]){

        return $this->run($sql,$params)->rowCount();
    }

    /* ===============================
       OPTIONAL PDO ACCESS
    =============================== */

    public function getPDO(){
        return $this->pdo;
    }

}
