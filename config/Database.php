<?php
/**
 * فئة الاتصال بقاعدة البيانات
 */

class Database {
    private const DB_HOST = 'localhost';
    private const DB_NAME = 'exam';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';
    
     private static $instance = null;
    private $connection;
    private $error = null;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . self::DB_HOST . ";dbname=" . self::DB_NAME . ";charset=" . self::DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            $this->connection = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            throw $e;
        }
    }
    
    /**
     * الحصول على نسخة واحدة من الاتصال (Singleton Pattern)
     */
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * الحصول على كائن الاتصال
     */
    public function getConnection(): PDO {
        return $this->connection;
    }
    
    /**
     * منع النسخ
     */
    private function __clone() {}
    
    /**
     * منع إعادة الإنشاء
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}