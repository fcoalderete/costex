<?php
/**
 * Configuración de la base de datos COSTEX
 * Archivo de conexión a MySQL
 */

// Detectar entorno (localhost vs nube)
$hostHeader = $_SERVER['HTTP_HOST'] ?? 'cli';
$isLocalhost = (strpos($hostHeader, 'localhost') !== false) || (strpos($hostHeader, '127.0.0.1') !== false);

if ($isLocalhost) {
    // Configuración local (desarrollo)
    $dbConfig = [
        'host' => 'localhost',
        'name' => 'fcoalder_costexdb',
        'user' => 'root',
        'pass' => '',
    ];
} else {
    // Configuración nube (producción)
    $dbConfig = [
        'host' => 'localhost',
        'name' => 'fcoalder_costexdb',
        'user' => 'fcoalder_costexdb',
        'pass' => 'Costexdb2025',
    ];
}

// Configuración de la base de datos
define('DB_HOST', $dbConfig['host']);
define('DB_NAME', $dbConfig['name']);
define('DB_USER', $dbConfig['user']);
define('DB_PASS', $dbConfig['pass']);
define('DB_CHARSET', 'utf8mb4');

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    public $conn;

    /**
     * Obtener conexión a la base de datos
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Error de conexión: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
}