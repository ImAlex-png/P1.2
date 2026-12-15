
<?php

class DatabaseService
{
    private ?PDO $connection = null;

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $host = getenv('DB_HOST');
            $name = getenv('DB_NAME');
            $user = getenv('DB_USER');
            $password = getenv('DB_PASSWORD');

            if (!$host || !$name || !$user || $password === false) {
                throw new RuntimeException(
                    'Faltan variables de conexión a la base de datos.'
                );
            }

            $dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";

            $this->connection = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        }

        return $this->connection;
    }
}
