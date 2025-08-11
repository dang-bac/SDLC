<?php
// Database configuration with improved error handling
class Database {
    private $host = 'localhost';
    private $port = 3306;
    private $database = 'luxury_dining';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    
    // Alternative connection settings
    private $alternatives = [
        ['host' => '127.0.0.1', 'port' => 3306],
        ['host' => 'localhost', 'port' => 3307],
        ['host' => '127.0.0.1', 'port' => 3307]
    ];
    
    public function connect() {
        // Try primary connection first
        try {
            return $this->attemptConnection($this->host, $this->port);
        } catch (PDOException $e) {
            error_log("Primary connection failed: " . $e->getMessage());
            
            // Try alternative connections
            foreach ($this->alternatives as $alt) {
                try {
                    return $this->attemptConnection($alt['host'], $alt['port']);
                } catch (PDOException $altE) {
                    error_log("Alternative connection failed for {$alt['host']}:{$alt['port']} - " . $altE->getMessage());
                    continue;
                }
            }
            
            // If all connections fail, throw the original error
            throw new PDOException("Could not connect to database. Original error: " . $e->getMessage(), (int)$e->getCode());
        }
    }
    
    private function attemptConnection($host, $port) {
        $dsn = "mysql:host={$host};port={$port};dbname={$this->database};charset={$this->charset}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5, // 5 second timeout
        ];
        
        return new PDO($dsn, $this->username, $this->password, $options);
    }
    
    // Test connection method
    public function testConnection() {
        try {
            $pdo = $this->connect();
            $pdo->query("SELECT 1");
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>

