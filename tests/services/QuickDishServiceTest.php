<?php

use app\checks\CheckResult;
use app\generators\RecipeGenerator;
use app\generators\RecipeGeneratorFactory;
use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\repositories\IngredientRepository;
use app\repositories\LlmLogRepository;
use app\repositories\RecipeRepository;
use app\services\AiCallService;
use app\services\AvoidedIngredientService;
use app\services\QuickDishService;
use app\services\RecipeSuggestionService;
use app\services\StapleService;
use app\tests\DatabaseTestCase;

class QuickDishServiceTest extends DatabaseTestCase
{
    private array $env;
    private int $userId;
    private AvoidedIngredientService $avoided;

    protected function setUp(): void
    {
        parent::setUp();
        $this->env = $_ENV;
        $_ENV['AI_PROVIDER'] = 'fake';
        unset($_ENV['AI_DAILY_LIMIT_PER_USER'], $_ENV['AI_DAILY_LIMIT_TOTAL']);
        $this->userId = $this->insertUser('hanako');
        $this->avoided = new AvoidedIngredientService(new AvoidedIngredientRepository(), new AvoidedWordRepository());
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        parent::tearDown();
    }

    /**
     * 案を作る。
     *
     * @param string[] $onHand 手元の食材
     * @param RecipeSuggestionService|null $suggestions 案を作る処理。省くと本物
     * @param RecipeGeneratorFactory|null $generators 考える役を選ぶ役。省くと本物
     * @return array 結果
     */
    private function suggest(array $onHand = ['豚こま', '玉ねぎ'], ?RecipeSuggestionService $suggestions = null, ?RecipeGeneratorFactory $generators = null): array
    {
        return (new QuickDishService(
            $generators ?? new RecipeGeneratorFactory(),
            $suggestions ?? new RecipeSuggestionService(),
            $this->avoided,
            new IngredientRepository(),
            new RecipeRepository(),
            new AiCallService(new LlmLogRepository())
        ))->suggest($this->userId, $onHand, 'simple');
    }

    /**
     * AIを呼んだ記録の結果を、古い順に返す。
     *
     * @return string[] 結果
     */
    private function logs(): array
    {
        return self::$pdo->query('SELECT result FROM llm_logs ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function test_F1_1_drafts_are_saved_with_ingredients_and_steps(): void
    {
        $result = $this->suggest();

        $this->assertNull($result['failure']);
        $this->assertCount(3, $result['recipes']);
        $this->assertSame(['id', 'title', 'status', 'has_allergy', 'minutes'], array_keys($result['recipes'][0]));

        $row = self::$pdo->query("SELECT * FROM recipes WHERE id = {$result['recipes'][0]['id']}")->fetch();
        $this->assertEquals(
            [$this->userId, 'ai', '豚こまの炒め物', 'simple', 10, 0],
            [$row['user_id'], $row['type'], $row['title'], $row['difficulty'], $row['minutes'], $row['is_saved']]
        );
        $this->assertSame(
            ['豚こま', '玉ねぎ'],
            self::$pdo->query("SELECT name FROM recipe_ingredients WHERE recipe_id = {$row['id']} ORDER BY id")->fetchAll(PDO::FETCH_COLUMN)
        );
        $this->assertEquals(
            [1 => '材料を食べやすく切る', 2 => 'フライパンで炒める', 3 => '器に盛る'],
            self::$pdo->query("SELECT step_no, body FROM recipe_steps WHERE recipe_id = {$row['id']}")->fetchAll(PDO::FETCH_KEY_PAIR)
        );
    }

    public function test_drafts_older_than_30_days_are_deleted(): void
    {
        $other = $this->insertUser('taro');
        $add = function (int $userId, string $age, int $isSaved = 0): int {
            $id = $this->insert('recipes', ['user_id' => $userId, 'type' => 'ai', 'title' => '前の料理', 'is_saved' => $isSaved]);
            $this->insert('recipe_ingredients', ['recipe_id' => $id, 'name' => '卵']);
            $this->insert('recipe_steps', ['recipe_id' => $id, 'step_no' => 1, 'body' => '焼く']);
            self::$pdo->exec("UPDATE recipes SET created_at = NOW() - INTERVAL {$age} WHERE id = {$id}");
            return $id;
        };
        $old = $add($this->userId, '721 HOUR');
        $kept = [$add($this->userId, '719 HOUR'), $add($this->userId, '60 DAY', 1), $add($other, '60 DAY')];

        $this->suggest();

        $left = self::$pdo->query("SELECT id FROM recipes WHERE title = '前の料理' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertEquals($kept, $left);
        foreach (['recipe_ingredients', 'recipe_steps'] as $table) {
            $this->assertSame(0, (int)self::$pdo->query("SELECT COUNT(*) FROM {$table} WHERE recipe_id = {$old}")->fetchColumn());
        }
    }

    public function test_F2_11_a_question_hides_ingredients_and_steps(): void
    {
        $avoidedId = $this->avoided->add($this->userId, '小麦', 'allergy')['id'];

        $recipe = $this->suggest(['豚こま'])['recipes'][0];

        $this->assertSame(['id', 'title', 'status', 'has_allergy', 'questions'], array_keys($recipe));
        $this->assertSame('needs_check', $recipe['status']);
        $this->assertTrue($recipe['has_allergy']);
        $this->assertSame(['豚こま'], array_column($recipe['questions'], 'ingredient'));
        $this->assertSame([$avoidedId], array_column($recipe['questions'], 'avoided_ingredient_id'));
        $this->assertStringNotContainsString('炒める', json_encode($recipe, JSON_UNESCAPED_UNICODE));
    }

    public function test_only_my_staples_are_used(): void
    {
        $seen = [];
        $suggestions = $this->createStub(RecipeSuggestionService::class);
        $suggestions->method('suggest')->willReturnCallback(function ($generator, $conditions) use (&$seen) {
            $seen = $conditions->staples;
            return ['suggestions' => [], 'failure' => 'NO_RECIPE', 'reasons' => ['理由'], 'calls' => [], 'usages' => []];
        });
        $this->insert('ingredients', ['user_id' => $this->userId, 'name' => '醤油', 'is_staple' => 1]);
        $this->insert('ingredients', ['user_id' => $this->userId, 'name' => '玉ねぎ', 'is_staple' => 0]);
        $this->insert('ingredients', ['user_id' => $this->insertUser('taro'), 'name' => '味噌', 'is_staple' => 1]);

        $this->suggest(['豚こま'], $suggestions);

        $this->assertSame(['醤油'], $seen);
    }

    public function test_a_removed_staple_can_no_longer_be_used(): void
    {
        $generator = $this->createStub(RecipeGenerator::class);
        $generator->method('generate')->willReturn(json_encode(['recipes' => [[
            'title' => '味噌炒め', 'minutes' => 5, 'ingredients' => [['name' => '豚こま'], ['name' => '味噌']], 'steps' => ['炒める'],
        ]]]));
        $generators = $this->createStub(RecipeGeneratorFactory::class);
        $generators->method('create')->willReturn($generator);
        $staples = new StapleService(new IngredientRepository(), $this->avoided);

        $staples->save($this->userId, '味噌', true);
        $this->assertCount(1, $this->suggest(['豚こま'], null, $generators)['recipes']);

        $staples->save($this->userId, '味噌', false);
        $result = $this->suggest(['豚こま'], null, $generators);
        $this->assertSame('NO_RECIPE', $result['failure']);
        $this->assertStringContainsString('味噌', $result['reasons'][0]);
    }

    public function test_every_call_is_logged(): void
    {
        $this->suggest();
        $this->assertSame(['ok'], $this->logs());

        $row = self::$pdo->query('SELECT user_id, purpose, provider FROM llm_logs')->fetch();
        $this->assertEquals(['user_id' => $this->userId, 'purpose' => 'quick_dish', 'provider' => 'fake'], $row);
    }

    public function test_F1_4_giving_up_saves_nothing_but_three_logs(): void
    {
        $_ENV['AI_FAKE_ANSWERS'] = 'broken_json,avoided';

        $result = $this->suggest();

        $this->assertSame('NO_RECIPE', $result['failure']);
        $this->assertNotSame([], $result['reasons']);
        $this->assertSame(0, $this->countRows('recipes'));
        $this->assertSame(['unreadable', 'rejected', 'rejected'], $this->logs());
    }

    public function test_F8_7_at_the_limit_the_ai_is_not_called(): void
    {
        $_ENV['AI_DAILY_LIMIT_PER_USER'] = '1';
        $this->suggest();
        $generator = $this->createMock(RecipeGenerator::class);
        $generator->method('provider')->willReturn('fake');
        $generator->expects($this->never())->method('generate');
        $generators = $this->createStub(RecipeGeneratorFactory::class);
        $generators->method('create')->willReturn($generator);

        $result = $this->suggest(['豚こま'], null, $generators);

        $this->assertSame('LIMIT', $result['failure']);
        $this->assertStringContainsString('1人1日1回', $result['reasons'][0]);
        $this->assertSame([], $result['recipes']);
        $this->assertSame(['ok'], $this->logs());
    }

    public function test_F8_7_retries_stop_at_the_limit(): void
    {
        $_ENV['AI_DAILY_LIMIT_PER_USER'] = '2';
        $_ENV['AI_FAKE_ANSWERS'] = 'avoided';

        $result = $this->suggest();

        $this->assertSame('LIMIT', $result['failure']);
        $this->assertStringContainsString('1人1日2回', $result['reasons'][0]);
        $this->assertSame(['rejected', 'rejected'], $this->logs());
    }

    public function test_the_last_call_of_the_day_still_shows_recipes(): void
    {
        $_ENV['AI_DAILY_LIMIT_PER_USER'] = '1';

        $result = $this->suggest();

        $this->assertNull($result['failure']);
        $this->assertCount(3, $result['recipes']);
    }

    public function test_used_tokens_are_recorded(): void
    {
        $generator = $this->createStub(RecipeGenerator::class);
        $generator->method('provider')->willReturn('gemini');
        $generator->method('generate')->willReturn('');
        $generator->method('lastUsage')->willReturn(['input' => 1200, 'output' => 800]);
        $generators = $this->createStub(RecipeGeneratorFactory::class);
        $generators->method('create')->willReturn($generator);

        $this->suggest(['豚こま'], null, $generators);

        $rows = self::$pdo->query('SELECT input_tokens, output_tokens FROM llm_logs')->fetchAll();
        $this->assertEquals(array_fill(0, 3, ['input_tokens' => 1200, 'output_tokens' => 800]), $rows);
    }

    public function test_errors_are_logged_too(): void
    {
        foreach (['timeout' => 'TIMEOUT', 'network' => 'NETWORK'] as $answer => $failure) {
            $_ENV['AI_FAKE_ANSWERS'] = $answer;
            $this->assertSame($failure, $this->suggest()['failure']);
        }

        $this->assertSame(['timeout', 'network'], $this->logs());
    }

    public function test_F8_5_without_an_ai_the_reason_is_shown_and_nothing_is_logged(): void
    {
        $_ENV['AI_PROVIDER'] = '';

        $result = $this->suggest();

        $this->assertSame('AI_UNAVAILABLE', $result['failure']);
        $this->assertStringContainsString('AIは未設定です', $result['reasons'][0]);
        $this->assertSame([], $this->logs());
    }

    public function test_if_saving_fails_no_draft_remains_but_the_log_does(): void
    {
        // テスト側のトランザクションを抜け、Serviceに実際の取り消しをさせる
        self::$pdo->rollBack();
        $this->userId = $this->insertUser('hanako');
        $recipe = ['title' => 'A', 'minutes' => 5, 'ingredients' => [['name' => '卵', 'quantity' => null, 'unit' => null]], 'steps' => ['焼く']];
        $suggestions = $this->createStub(RecipeSuggestionService::class);
        $suggestions->method('suggest')->willReturn([
            'suggestions' => [
                ['recipe' => $recipe, 'check' => CheckResult::ok()],
                ['recipe' => [...$recipe, 'steps' => [null]], 'check' => CheckResult::ok()],
            ],
            'failure' => null, 'reasons' => [], 'calls' => ['ok'], 'usages' => [null],
        ]);

        try {
            $this->suggest(['卵'], $suggestions);
            $this->fail('A broken recipe must not be saved.');
        } catch (PDOException) {
            $this->assertSame(0, $this->countRows('recipes'));
            $this->assertSame(['ok'], $this->logs());
        } finally {
            self::$pdo->exec("DELETE FROM users WHERE id = {$this->userId}");
        }
    }
}
