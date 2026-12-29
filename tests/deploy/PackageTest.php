<?php

use PHPUnit\Framework\Attributes\DataProvider;
use app\deploy\Package;
use app\repositories\IngredientRepository;
use app\repositories\UserRepository;
use app\services\AccountService;
use app\tests\DatabaseTestCase;

class PackageTest extends DatabaseTestCase
{
    /**
     * @return string[] サーバーの本体のフォルダに入れるファイル
     */
    private function files(): array
    {
        return array_keys((new Package(dirname(__DIR__, 2)))->appFiles());
    }

    public function test_the_app_has_what_it_needs(): void
    {
        $files = $this->files();

        foreach (['index.php', 'bootstrap.php', 'composer.json', 'composer.lock', 'services/AuthService.php', 'config/message.php', 'templates/errors/500.php', 'env.sample'] as $needed) {
            $this->assertContains($needed, $files);
        }
        // 新しいフォルダを足したのに、入れ忘れることを防ぐ
        preg_match_all('/^use app\\\\(\w+)\\\\/m', implode("\n", array_map(file_get_contents(...), (new Package(dirname(__DIR__, 2)))->appFiles())), $used);
        foreach (array_unique($used[1]) as $folder) {
            $this->assertNotEmpty(preg_grep("#^{$folder}/#", $files), $folder);
        }
    }

    public function test_secrets_and_tools_are_never_included(): void
    {
        $this->assertSame([], preg_grep('#(^|/)\.|^(tests|docs|logs|vendor|frontend|deploy|migrations|commands|account|ghost)(/|$)#', $this->files()));
    }

    public function test_the_settings_sample_starts_with_the_fake_ai_and_no_secrets(): void
    {
        $settings = Dotenv\Dotenv::parse(file_get_contents(dirname(__DIR__, 2) . '/deploy/env.sample'));

        $this->assertSame('fake', $settings['AI_PROVIDER']);
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'AI_API_KEY'] as $name) {
            $this->assertSame('', $settings[$name]);
        }
    }

    public function test_the_table_sql_makes_the_same_tables(): void
    {
        self::$pdo->rollBack();
        $before = $this->definitions();
        foreach (self::TABLES as $table) {
            self::$pdo->exec("DROP TABLE {$table}");
        }

        self::$pdo->exec((new Package(dirname(__DIR__, 2)))->tableSql());

        $this->assertSame($before, $this->definitions());
        $this->assertStringNotContainsStringIgnoringCase('DROP', (new Package(dirname(__DIR__, 2)))->tableSql());
    }

    /**
     * @return array<string, string> テーブル名と、その定義
     */
    private function definitions(): array
    {
        $result = [];
        foreach (self::TABLES as $table) {
            $result[$table] = self::$pdo->query("SHOW CREATE TABLE {$table}")->fetch(PDO::FETCH_NUM)[1];
        }
        return $result;
    }

    /**
     * @return array<string, array{string}> 表示名
     */
    public static function displayNames(): array
    {
        return ['普通の名前' => ['はなこ'], 'SQLの記号' => ["O'Hara\\'; --"]];
    }

    #[DataProvider('displayNames')]
    public function test_the_account_sql_makes_a_user_who_can_log_in(string $displayName): void
    {
        $other = $this->insertUser('other');
        $service = new AccountService(new UserRepository(), new IngredientRepository());

        ['password' => $password, 'sql' => $sql] = $service->createSql('Hanako', $displayName);
        $this->assertSame(1, $this->countRows('users'), 'SQLを作るだけで、手元のDBには書かない');
        foreach (explode(";\n", trim($sql)) as $statement) {
            self::$pdo->exec($statement);
        }

        $user = (new UserRepository())->findByLoginName('hanako');
        $this->assertSame($displayName, $user['display_name']);
        $this->assertTrue(password_verify($password, $user['password_hash']));
        $this->assertStringNotContainsString($password, $sql);
        $this->assertCount(9, (new IngredientRepository())->stapleNames($user['id']));
        $this->assertSame([], (new IngredientRepository())->stapleNames($other));
    }

    public function test_the_account_sql_refuses_a_bad_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AccountService(new UserRepository(), new IngredientRepository()))->createSql("a'b", 'はなこ');
    }
}
