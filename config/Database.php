<?php

declare(strict_types=1);

/**
 * Administra la conexión PDO con la base de datos MySQL.
 *
 * La configuración se lee de config/database.local.php, que no se versiona.
 * Las excepciones se propagan para que las gestionen las páginas o los controladores.
 */
class Database
{
    private string $host;
    private int $port;
    private string $dbname;
    private string $username;
    private string $password;
    private string $charset;
    private ?PDO $connection = null;

    public function __construct()
    {
        $configFile = __DIR__ . '/database.local.php';

        if (!file_exists($configFile)) {
            throw new RuntimeException(
                'No se encontró el archivo de configuración config/database.local.php. '
                . 'Cree una copia de config/database.example.php con las credenciales del entorno.'
            );
        }

        $config = require $configFile;

        $this->host = $config['host'];
        $this->port = $config['port'];
        $this->dbname = $config['dbname'];
        $this->username = $config['username'];
        $this->password = $config['password'];
        $this->charset = $config['charset'];
    }

    public function getConnection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset={$this->charset}";

        $this->connection = new PDO($dsn, $this->username, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return $this->connection;
    }
}
