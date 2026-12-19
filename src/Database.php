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

function database_dsn(): ?string
{
    $host = getenv('DB_HOST');
    $name = getenv('DB_NAME');
    if (($host !== false && $host !== '') || ($name !== false && $name !== '')) {
        if (!$host || !$name) {
            throw new RuntimeException('Configure DB_HOST e DB_NAME para conectar ao MySQL.');
        }

        $port = getenv('DB_PORT') ?: '3306';
        return sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
    }

    $dsn = getenv('DB_DSN');
    return $dsn !== false && $dsn !== '' ? $dsn : null;
}

function database_username(): ?string
{
    return getenv('DB_USERNAME') ?: getenv('DB_USER') ?: null;
}

function is_mysql_database(): bool
{
    return str_starts_with(database_dsn() ?? '', 'mysql:');
}

function db(): Database
{
    global $databaseInstance;
    if ($databaseInstance instanceof Database) {
        return $databaseInstance;
    }

    $dsn = database_dsn();
    if (!$dsn) {
        $sqlitePath = dirname(__DIR__) . '/data/app.sqlite';
        if (!is_dir(dirname($sqlitePath))) {
            mkdir(dirname($sqlitePath), 0755, true);
        }
        $dsn = 'sqlite:' . $sqlitePath;
    }

    $pdo = new PDO(
        $dsn,
        database_username(),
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
    $engine = is_mysql_database() ? 'mysql' : 'sqlite';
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

    $campaignColumns = $engine === 'mysql'
        ? array_column(db()->fetchAll('SHOW COLUMNS FROM campaigns'), 'Field')
        : array_column(db()->fetchAll('PRAGMA table_info(campaigns)'), 'name');
    $columnDefinitions = [
        'checkout_url' => [
            'mysql' => "VARCHAR(1000) NOT NULL DEFAULT ''",
            'sqlite' => "TEXT NOT NULL DEFAULT ''",
        ],
        'cta_delay_seconds' => [
            'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
        ],
        'price_cents' => [
            'mysql' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
        ],
        'player_headline' => [
            'mysql' => "VARCHAR(180) NOT NULL DEFAULT ''",
            'sqlite' => "TEXT NOT NULL DEFAULT ''",
        ],
        'player_color' => [
            'mysql' => "VARCHAR(7) NOT NULL DEFAULT '#7ce8ad'",
            'sqlite' => "TEXT NOT NULL DEFAULT '#7ce8ad'",
        ],
        'player_rounded' => [
            'mysql' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
        ],
        'player_shadow' => [
            'mysql' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
        ],
        'player_big_play' => [
            'mysql' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
        ],
        'player_width' => [
            'mysql' => 'TINYINT UNSIGNED NOT NULL DEFAULT 100',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 100',
        ],
        'player_autoplay_muted' => [
            'mysql' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
        ],
        'player_overlay_image' => [
            'mysql' => "VARCHAR(500) NOT NULL DEFAULT ''",
            'sqlite' => "TEXT NOT NULL DEFAULT ''",
        ],
        'player_unmute_text' => [
            'mysql' => "VARCHAR(100) NOT NULL DEFAULT 'Clique para ouvir'",
            'sqlite' => "TEXT NOT NULL DEFAULT 'Clique para ouvir'",
        ],
        'player_captions_url' => [
            'mysql' => "VARCHAR(1000) NOT NULL DEFAULT ''",
            'sqlite' => "TEXT NOT NULL DEFAULT ''",
        ],
    ];

    foreach ($columnDefinitions as $column => $definitions) {
        if (!in_array($column, $campaignColumns, true)) {
            $addColumn = $engine === 'mysql' ? 'ADD' : 'ADD COLUMN';
            db()->query("ALTER TABLE campaigns {$addColumn} {$column} {$definitions[$engine]}");
        }
    }
}
