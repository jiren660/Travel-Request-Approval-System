<?php

class Database
{
    private $host;
    private $port;
    private $username;
    private $password;
    private $dbname;

    protected $conn;

    public static function isDemoMode(): bool
    {
        $demoFlag = getenv('DEMO_MODE');
        if ($demoFlag !== false && in_array(strtolower($demoFlag), ['1', 'true', 'yes'], true)) {
            return true;
        }
        return !getenv('DB_HOST') && !getenv('MYSQLHOST');
    }

    public function __construct()
    {
        $this->host = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '');
        $this->port = getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306');
        $this->username = getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root');
        $this->password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '');
        $this->dbname = getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'travelrequestapprovalsystem');
    }

    public function connect()
    {
        if (self::isDemoMode()) {
            require_once __DIR__ . '/demo_database.php';
            $this->conn = DemoDatabase::connect();
            return $this->conn;
        }

        try {
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ];

            $sslCa = getenv('DB_SSL_CA');
            if ($sslCa) {
                if (strpos($sslCa, '-----BEGIN') !== false) {
                    $caPath = sys_get_temp_dir() . '/mysql-ca.pem';
                    if (!file_exists($caPath) || file_get_contents($caPath) !== $sslCa) {
                        file_put_contents($caPath, $sslCa);
                    }
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                } else {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
                }
            }

            $sslVerify = getenv('DB_SSL_VERIFY');
            if ($sslVerify !== false && in_array(strtolower($sslVerify), ['0', 'false', 'no'], true)) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }

            $this->conn = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                $options
            );

            return $this->conn;
        } catch (PDOException $e) {
            // Display error on server
            die("Connection failed: " . $e->getMessage());
        }
    }
}
