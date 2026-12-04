<?php

declare(strict_types=1);

/**
 * Administra la conexión PDO con la base de datos MySQL.
 *
 * La configuración se lee de un archivo privado que no se versiona:
 *   - Producción: la ruta absoluta indicada en la directiva bookmanager.config_file de php.ini
 *     (un archivo fuera del directorio público). Si la directiva está definida y el archivo falta
 *     o no es válido, se lanza una excepción: nunca se usa otro archivo en su lugar.
 *   - Desarrollo (directiva sin definir): config/database.local.php.
 * Las excepciones se propagan para que las gestionen las páginas o los controladores.
 */
class Database
{
    // Directiva propia de php.ini con la ruta del archivo privado de configuración (producción).
    private const CONFIG_DIRECTIVE = 'bookmanager.config_file';

    // Claves obligatorias del archivo de configuración y su tipo.
    private const CONFIG_KEYS = [
        'host' => 'string',
        'port' => 'integer',
        'dbname' => 'string',
        'username' => 'string',
        'password' => 'string',
        'charset' => 'string',
    ];

    private string $host;
    private int $port;
    private string $dbname;
    private string $username;
    private string $password;
    private string $charset;
    private ?PDO $connection = null;

    public function __construct()
    {
        $config = $this->loadConfig();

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

    /**
     * Localiza, carga y valida el archivo de configuración.
     * Los mensajes de error no incluyen rutas ni valores de la configuración.
     */
    private function loadConfig(): array
    {
        // get_cfg_var() solo lee php.ini: no depende de ningún dato enviado por el visitante.
        $configured = getenv('BOOKMANAGER_CONFIG_FILE');

        if ($configured === false) {
            $configured = get_cfg_var(self::CONFIG_DIRECTIVE);
        }

        if ($configured !== false) {
            $configFile = is_string($configured) ? trim($configured) : '';
            if ($configFile === '' || !is_file($configFile) || !is_readable($configFile)) {
                throw new RuntimeException(
                    'No se encontró o no se puede leer el archivo de configuración indicado en la directiva '
                    . self::CONFIG_DIRECTIVE . ' de php.ini.'
                );
            }
        } else {
            $configFile = __DIR__ . '/database.local.php';
            if (!is_file($configFile)) {
                throw new RuntimeException(
                    'No se encontró el archivo de configuración config/database.local.php. '
                    . 'Cree una copia de config/database.example.php con las credenciales del entorno.'
                );
            }
        }

        $config = require $configFile;

        if (!is_array($config)) {
            throw new RuntimeException('El archivo de configuración de la base de datos no devuelve un array.');
        }

        foreach (self::CONFIG_KEYS as $key => $type) {
            $valid = array_key_exists($key, $config) && gettype($config[$key]) === $type
                && ($type !== 'string' || $key === 'password' || trim($config[$key]) !== '');
            if (!$valid) {
                throw new RuntimeException(
                    "La configuración de la base de datos está incompleta o no es válida: revise la clave \"$key\"."
                );
            }
        }

        return $config;
    }
}
