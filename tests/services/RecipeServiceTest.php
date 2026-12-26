<?php

use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\repositories\RecipeRepository;
use app\services\AvoidedIngredientService;
use app\services\RecipeService;
use app\tests\DatabaseTestCase;

class RecipeServiceTest extends DatabaseTestCase
{
    private int $userId;
    private int $recipeId;
    private AvoidedIngredientService $avoided;
    private RecipeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userId = $this->insertUser('hanako');
        $this->avoided = new AvoidedIngredientService(new AvoidedIngredientRepository(), new AvoidedWordRepository());
        $this->service = new RecipeService(new RecipeRepository(), $this->avoided);
        $this->recipeId = (new RecipeRepository())->createDraft($this->userId, 'simple', [
            'title' => '炒め物',
            'minutes' => 10,
            'ingredients' => [
                ['name' => '豚こま', 'quantity' => 200, 'unit' => 'g'],
                ['name' => 'こしょう', 'quantity' => null, 'unit' => '少々'],
                ['name' => '醤油', 'quantity' => 0.5, 'unit' => '大さじ'],
            ],
            'steps' => ['切る', '炒める'],
        ]);
    }

    /**
     * 食材と手順が、どこにも入っていないことを確かめる。
     *
     * @param array $recipe 返ってきたレシピ
     * @return void
     */
    private function assertHidden(array $recipe): void
    {
        foreach (['ingredients', 'steps', 'minutes', 'difficulty'] as $key) {
            $this->assertArrayNotHasKey($key, $recipe);
        }
        $this->assertStringNotContainsString('200', json_encode($recipe));
        $this->assertStringNotContainsString('切る', json_encode($recipe, JSON_UNESCAPED_UNICODE));
    }

    public function test_F1_3_ingredients_and_steps_are_shown_in_order(): void
    {
        $this->assertSame([
            'id' => $this->recipeId,
            'type' => 'ai',
            'title' => '炒め物',
            'status' => 'ok',
            'has_allergy' => false,
            'difficulty' => 'simple',
            'minutes' => 10,
            'ingredients' => [
                ['name' => '豚こま', 'quantity' => 200.0, 'unit' => 'g'],
                ['name' => 'こしょう', 'quantity' => null, 'unit' => '少々'],
                ['name' => '醤油', 'quantity' => 0.5, 'unit' => '大さじ'],
            ],
            'steps' => ['切る', '炒める'],
        ], $this->service->show($this->userId, $this->recipeId));
    }

    public function test_F2_11_hidden_until_every_question_is_answered(): void
    {
        $wheat = $this->avoided->add($this->userId, '小麦', 'allergy')['id'];

        $recipe = $this->service->show($this->userId, $this->recipeId);
        $this->assertSame('needs_check', $recipe['status']);
        $this->assertSame(['豚こま', 'こしょう', '醤油'], array_column($recipe['questions'], 'ingredient'));
        $this->assertHidden($recipe);

        $answers = array_map(fn ($word) => ['word' => $word, 'verdict' => 'ok'], ['豚こま', 'こしょう']);
        $this->avoided->saveWords($this->userId, $wheat, $answers);
        $recipe = $this->service->show($this->userId, $this->recipeId);
        $this->assertSame(['醤油'], array_column($recipe['questions'], 'ingredient'));
        $this->assertHidden($recipe);

        $this->avoided->saveWords($this->userId, $wheat, [['word' => '醤油', 'verdict' => 'ok']]);
        $recipe = $this->service->show($this->userId, $this->recipeId);
        $this->assertSame('ok', $recipe['status']);
        $this->assertCount(3, $recipe['ingredients']);
    }

    public function test_F2_9_has_allergy_only_for_my_allergies(): void
    {
        $hasAllergy = fn () => $this->service->show($this->userId, $this->recipeId)['has_allergy'];

        $this->avoided->add($this->insertUser('taro'), '卵', 'allergy');
        $this->avoided->add($this->userId, 'トマト', 'dislike');
        $this->assertFalse($hasAllergy());

        $this->avoided->add($this->userId, '卵', 'allergy');
        $this->assertTrue($hasAllergy());
    }

    public function test_F2_3_hidden_when_an_ingredient_is_avoided_later(): void
    {
        $this->avoided->add($this->userId, '豚', 'dislike');

        $recipe = $this->service->show($this->userId, $this->recipeId);

        $this->assertSame('ng', $recipe['status']);
        $this->assertStringContainsString('豚こま', $recipe['reasons'][0]);
        $this->assertHidden($recipe);
    }

    public function test_F9_3_recipes_of_others_and_missing_ones_are_not_found(): void
    {
        $this->assertNull($this->service->show($this->insertUser('taro'), $this->recipeId));
        $this->assertNull($this->service->show($this->userId, $this->recipeId + 1000));
    }

    public function test_avoided_ingredients_of_others_do_not_matter(): void
    {
        $this->avoided->add($this->insertUser('taro'), '豚', 'allergy');

        $this->assertSame('ok', $this->service->show($this->userId, $this->recipeId)['status']);
    }
}
