<?php

use PHPUnit\Framework\Attributes\DataProvider;
use app\tests\DatabaseTestCase;

class MigrationTest extends DatabaseTestCase
{
    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userId = $this->insertUser('hanako');
    }

    public function test_tests_use_the_test_database(): void
    {
        $this->assertSame('kondate_test', self::currentDatabase());
    }

    public function test_guard_rejects_the_real_database(): void
    {
        $this->expectException(RuntimeException::class);

        self::guardTestDatabase('kondate');
    }

    public function test_migrating_twice_keeps_all_tables(): void
    {
        // CREATE TABLE はトランザクションを確定させるので、setUp で登録した人を先に取り消す
        self::$pdo->rollBack();
        self::migrate();

        $tables = self::$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        $this->assertEqualsCanonicalizing(self::TABLES, $tables);
    }

    public function test_same_word_cannot_be_added_twice_to_one_avoided_ingredient(): void
    {
        $wheat = $this->insert('avoided_ingredients', ['user_id' => $this->userId, 'name' => '小麦', 'kind' => 'allergy']);
        $egg = $this->insert('avoided_ingredients', ['user_id' => $this->userId, 'name' => '卵', 'kind' => 'allergy']);
        $this->insert('avoided_words', ['avoided_ingredient_id' => $wheat, 'word' => '豚こま', 'verdict' => 'ok']);
        $this->insert('avoided_words', ['avoided_ingredient_id' => $egg, 'word' => '豚こま', 'verdict' => 'ng']);

        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('avoided_words', ['avoided_ingredient_id' => $wheat, 'word' => '豚こま', 'verdict' => 'ng']);
    }

    public function test_every_table_uses_a_collation_that_mysql_5_7_and_mariadb_also_have(): void
    {
        $collations = self::$pdo->query(
            'SELECT DISTINCT table_collation FROM information_schema.tables WHERE table_schema = DATABASE()'
        )->fetchAll(PDO::FETCH_COLUMN);

        $this->assertSame(['utf8mb4_bin'], $collations);
    }

    public function test_similar_words_are_different(): void
    {
        $id = $this->insert('avoided_ingredients', ['user_id' => $this->userId, 'name' => 'ごま', 'kind' => 'allergy']);
        foreach (['ごま', 'こま', 'ゴマ'] as $word) {
            $this->insert('avoided_words', ['avoided_ingredient_id' => $id, 'word' => $word, 'verdict' => 'ng']);
        }

        $this->assertSame(3, $this->countRows('avoided_words'));
    }

    public function test_ingredient_cannot_be_both_allergy_and_dislike(): void
    {
        $this->insert('avoided_ingredients', ['user_id' => $this->userId, 'name' => '卵', 'kind' => 'allergy']);

        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('avoided_ingredients', ['user_id' => $this->userId, 'name' => '卵', 'kind' => 'dislike']);
    }

    public function test_F9_3_two_users_can_have_the_same_names(): void
    {
        $other = $this->insertUser('taro');
        foreach ([$this->userId, $other] as $userId) {
            $this->insert('avoided_ingredients', ['user_id' => $userId, 'name' => '卵', 'kind' => 'allergy']);
            $this->insert('ingredients', ['user_id' => $userId, 'name' => '塩']);
        }

        $this->assertSame(2, $this->countRows('avoided_ingredients'));
        $this->assertSame(2, $this->countRows('ingredients'));

        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('ingredients', ['user_id' => $other, 'name' => '塩']);
    }

    /**
     * 人ごとに分けるテーブルと、user_id を除いた1行分のデータ。
     *
     * @return array<string, array{string, array<string, mixed>}> テーブル名とデータ
     */
    public static function ownedRows(): array
    {
        return [
            'ingredients' => ['ingredients', ['name' => '塩']],
            'avoided_ingredients' => ['avoided_ingredients', ['name' => '卵', 'kind' => 'allergy']],
            'recipes' => ['recipes', ['type' => 'ai', 'title' => '卵焼き']],
            'llm_logs' => ['llm_logs', ['purpose' => 'quick_dish', 'provider' => 'fake', 'result' => 'ok']],
        ];
    }

    #[DataProvider('ownedRows')]
    public function test_F9_3_a_row_needs_an_owner(string $table, array $row): void
    {
        $this->expectExceptionMessage("Field 'user_id' doesn't have a default value");
        $this->insert($table, $row);
    }

    #[DataProvider('ownedRows')]
    public function test_F9_3_the_owner_must_exist(string $table, array $row): void
    {
        $this->expectExceptionMessage('foreign key constraint fails');
        $this->insert($table, ['user_id' => $this->userId + 1000, ...$row]);
    }

    #[DataProvider('ownedRows')]
    public function test_deleting_a_user_deletes_only_their_data(string $table, array $row): void
    {
        $other = $this->insertUser('taro');
        $this->insert($table, ['user_id' => $this->userId, ...$row]);
        $this->insert($table, ['user_id' => $other, ...$row]);

        self::$pdo->exec("DELETE FROM users WHERE id = {$this->userId}");

        $owners = self::$pdo->query("SELECT user_id FROM {$table}")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertEquals([$other], $owners);
    }

    public function test_deleting_an_avoided_ingredient_deletes_its_words(): void
    {
        $id = $this->insert('avoided_ingredients', ['user_id' => $this->userId, 'name' => '小麦', 'kind' => 'allergy']);
        $this->insert('avoided_words', ['avoided_ingredient_id' => $id, 'word' => '醤油', 'verdict' => 'ng']);

        self::$pdo->exec("DELETE FROM avoided_ingredients WHERE id = {$id}");

        $this->assertSame(0, $this->countRows('avoided_words'));
    }

    public function test_deleting_a_recipe_deletes_its_ingredients_and_steps(): void
    {
        $id = $this->insert('recipes', ['user_id' => $this->userId, 'type' => 'ai', 'title' => '卵焼き', 'difficulty' => 'simple']);
        $this->insert('recipe_ingredients', ['recipe_id' => $id, 'name' => '塩', 'quantity' => null, 'unit' => '少々']);
        $this->insert('recipe_steps', ['recipe_id' => $id, 'step_no' => 1, 'body' => '卵を焼く']);

        self::$pdo->exec("DELETE FROM recipes WHERE id = {$id}");

        $this->assertSame(0, $this->countRows('recipe_ingredients'));
        $this->assertSame(0, $this->countRows('recipe_steps'));
    }
}
