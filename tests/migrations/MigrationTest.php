<?php

use app\tests\DatabaseTestCase;

class MigrationTest extends DatabaseTestCase
{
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
        self::migrate();

        $tables = self::$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        $this->assertEqualsCanonicalizing(self::TABLES, $tables);
    }

    public function test_same_word_cannot_be_added_twice_to_one_avoided_ingredient(): void
    {
        $wheat = $this->insert('avoided_ingredients', ['name' => '小麦', 'kind' => 'allergy']);
        $egg = $this->insert('avoided_ingredients', ['name' => '卵', 'kind' => 'allergy']);
        $this->insert('avoided_words', ['avoided_ingredient_id' => $wheat, 'word' => '豚こま', 'verdict' => 'ok']);
        $this->insert('avoided_words', ['avoided_ingredient_id' => $egg, 'word' => '豚こま', 'verdict' => 'ng']);

        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('avoided_words', ['avoided_ingredient_id' => $wheat, 'word' => '豚こま', 'verdict' => 'ng']);
    }

    public function test_similar_words_are_different(): void
    {
        $id = $this->insert('avoided_ingredients', ['name' => 'ごま', 'kind' => 'allergy']);
        foreach (['ごま', 'こま', 'ゴマ'] as $word) {
            $this->insert('avoided_words', ['avoided_ingredient_id' => $id, 'word' => $word, 'verdict' => 'ng']);
        }

        $this->assertSame(3, $this->countRows('avoided_words'));
    }

    public function test_ingredient_cannot_be_both_allergy_and_dislike(): void
    {
        $this->insert('avoided_ingredients', ['name' => '卵', 'kind' => 'allergy']);

        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('avoided_ingredients', ['name' => '卵', 'kind' => 'dislike']);
    }

    public function test_deleting_an_avoided_ingredient_deletes_its_words(): void
    {
        $id = $this->insert('avoided_ingredients', ['name' => '小麦', 'kind' => 'allergy']);
        $this->insert('avoided_words', ['avoided_ingredient_id' => $id, 'word' => '醤油', 'verdict' => 'ng']);

        self::$pdo->exec("DELETE FROM avoided_ingredients WHERE id = {$id}");

        $this->assertSame(0, $this->countRows('avoided_words'));
    }

    public function test_deleting_a_recipe_deletes_its_ingredients_and_steps(): void
    {
        $id = $this->insert('recipes', ['type' => 'ai', 'title' => '卵焼き', 'difficulty' => 'simple']);
        $this->insert('recipe_ingredients', ['recipe_id' => $id, 'name' => '塩', 'quantity' => null, 'unit' => '少々']);
        $this->insert('recipe_steps', ['recipe_id' => $id, 'step_no' => 1, 'body' => '卵を焼く']);

        self::$pdo->exec("DELETE FROM recipes WHERE id = {$id}");

        $this->assertSame(0, $this->countRows('recipe_ingredients'));
        $this->assertSame(0, $this->countRows('recipe_steps'));
    }
}
