<?php

declare(strict_types=1);

final class Database
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function execute(string $sql, array $params = []): bool
    {
        $statement = $this->pdo->prepare($sql);
        return $statement->execute($params);
    }

    public function fetch(string $sql, array $params = []): array|false
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? false : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function query(string $sql): bool
    {
        return $this->pdo->exec($sql) !== false;
    }
}

$databaseInstance = null;

function db(): Database
{
    global $databaseInstance;
    if ($databaseInstance instanceof Database) {
        return $databaseInstance;
    }

    $dsn = getenv('DB_DSN');
    if (!$dsn) {
        $sqlitePath = dirname(__DIR__) . '/data/app.sqlite';
        if (!is_dir(dirname($sqlitePath))) {
            mkdir(dirname($sqlitePath), 0755, true);
        }
        $dsn = 'sqlite:' . $sqlitePath;
    }

    $pdo = new PDO(
        $dsn,
        getenv('DB_USER') ?: null,
        getenv('DB_PASSWORD') ?: null,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $databaseInstance = new Database($pdo);
    return $databaseInstance;
}

function initialize_database(): void
{
    $engine = str_starts_with((string) getenv('DB_DSN'), 'mysql') ? 'mysql' : 'sqlite';
    $root = dirname(__DIR__);
    $schema = $root . ($engine === 'mysql'
        ? '/database/schema.mysql.sql'
        : '/database/schema.sqlite.sql');

    if (!is_file($schema)) {
        throw new RuntimeException('Database schema not found.');
    }

    foreach (array_filter(array_map('trim', explode(';', (string) file_get_contents($schema)))) as $statement) {
        if ($statement !== '') {
            db()->query($statement);
        }
    }
}
