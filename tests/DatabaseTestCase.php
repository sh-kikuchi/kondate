<?php

namespace app\tests;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use app\aura\database\DataBaseConnect;

/**
 * DBを使うテストの共通部分。
 *
 * クラスごとにテーブルを作り直し、各テストが書いた内容は取り消す。
 */
abstract class DatabaseTestCase extends TestCase
{
    /**
     * @var string テスト専用のDB名
     */
    public const TEST_DATABASE = 'kondate_test';

    /**
     * @var string[] 作り直すテーブル。外部キーで止まらないよう、子を先に並べる
     */
    protected const TABLES = [
        'llm_logs',
        'recipe_steps',
        'recipe_ingredients',
        'recipes',
        'avoided_words',
        'avoided_ingredients',
        'ingredients',
        'users',
    ];

    /**
     * @var PDO テスト用DBへの接続
     */
    protected static PDO $pdo;

    /**
     * テスト用DBにつながっていることを確かめ、テーブルを作り直す。
     *
     * @return void
     */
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

    /**
     * トランザクションを始める。
     *
     * @return void
     */
    protected function setUp(): void
    {
        self::$pdo->beginTransaction();
    }

    /**
     * テストが書いた内容を取り消す。
     *
     * @return void
     */
    protected function tearDown(): void
    {
        if (self::$pdo->inTransaction()) {
            self::$pdo->rollBack();
        }
    }

    /**
     * テスト用のDBでなければ止める。普段使うDBのデータを消さないため。
     *
     * @param string $name DB名
     * @return void
     * @throws RuntimeException テスト用のDBでないとき
     */
    public static function guardTestDatabase(string $name): void
    {
        if ($name !== self::TEST_DATABASE) {
            throw new RuntimeException("Refusing to run tests on database '{$name}'.");
        }
    }

    /**
     * 今つながっているDB名を返す。
     *
     * @return string DB名
     */
    protected static function currentDatabase(): string
    {
        return (string)self::$pdo->query('SELECT DATABASE()')->fetchColumn();
    }

    /**
     * php ghost migrate と同じ処理を行う。
     *
     * @return void
     */
    protected static function migrate(): void
    {
        self::runCommand('Migrate');
    }

    /**
     * php ghost seed と同じ処理を行う。
     *
     * @return string 出力。エラーがあればここに入る
     */
    protected static function seed(): string
    {
        return self::runCommand('Seed');
    }

    /**
     * GhostPHPのコマンドを実行する。
     *
     * @param string $class コマンドのクラス名
     * @return string 出力
     */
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

    /**
     * 1行を登録する。
     *
     * @param string $table テーブル名
     * @param array<string, mixed> $data 列名と値
     * @return int 登録した行のID
     */
    protected function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        self::$pdo->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$marks})")
            ->execute(array_values($data));

        return (int)self::$pdo->lastInsertId();
    }

    /**
     * 使う人を1人登録する。
     *
     * @param string $loginName ログイン名
     * @return int 使う人のID
     */
    protected function insertUser(string $loginName): int
    {
        return $this->insert('users', ['login_name' => $loginName, 'display_name' => $loginName, 'password_hash' => 'x']);
    }

    /**
     * テーブルの行数を返す。
     *
     * @param string $table テーブル名
     * @return int 行数
     */
    protected function countRows(string $table): int
    {
        return (int)self::$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    }
}
