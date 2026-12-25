<?php

namespace app\tests;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use app\aura\database\DataBaseConnect;

/**
 * Base class for tests that use the database.
 *
 * Recreates the tables once per class, and rolls back what each test wrote.
 */
abstract class DatabaseTestCase extends TestCase
{
    public const TEST_DATABASE = 'kondate_test';

    /** Children first, so that foreign keys do not block the drop. */
    protected const TABLES = [
        'llm_logs',
        'recipe_steps',
        'recipe_ingredients',
        'recipes',
        'avoided_words',
        'avoided_ingredients',
        'ingredients',
    ];

    protected static PDO $pdo;

    public static function setUpBeforeClass(): void
    {
        self::guardTestDatabase($_ENV['DB_NAME'] ?? '');
        self::$pdo = (new DataBaseConnect())->getPDO();
        self::guardTestDatabase(self::currentDatabase());

        foreach (self::TABLES as $table) {
            self::$pdo->exec("DROP TABLE IF EXISTS {$table}");
        }
        self::migrate();
    }

    protected function setUp(): void
    {
        self::$pdo->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (self::$pdo->inTransaction()) {
            self::$pdo->rollBack();
        }
    }

    public static function guardTestDatabase(string $name): void
    {
        if ($name !== self::TEST_DATABASE) {
            throw new RuntimeException("Refusing to run tests on database '{$name}'.");
        }
    }

    protected static function currentDatabase(): string
    {
        return (string)self::$pdo->query('SELECT DATABASE()')->fetchColumn();
    }

    /** Runs the same code as "php ghost migrate". */
    protected static function migrate(): void
    {
        self::runCommand('Migrate');
    }

    /** Runs the same code as "php ghost seed". Returns its output, which holds any error. */
    protected static function seed(): string
    {
        return self::runCommand('Seed');
    }

    private static function runCommand(string $class): string
    {
        require_once __DIR__ . "/../aura/utils/commands/{$class}.php";

        $previous = getcwd();
        chdir(dirname(__DIR__));
        ob_start();
        try {
            (new $class())->run();
            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
            chdir($previous);
        }
    }

    /** Inserts a row and returns its id. */
    protected function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        self::$pdo->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$marks})")
            ->execute(array_values($data));

        return (int)self::$pdo->lastInsertId();
    }

    protected function countRows(string $table): int
    {
        return (int)self::$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    }
}
