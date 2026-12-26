<?php

use app\checks\AvoidedIngredientCheck;
use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\services\AvoidedIngredientService;
use app\tests\DatabaseTestCase;

class SavedAnswerTest extends DatabaseTestCase
{
    public function test_F2_5_the_same_question_is_not_asked_again(): void
    {
        $service = new AvoidedIngredientService(new AvoidedIngredientRepository(), new AvoidedWordRepository());
        $userId = $this->insertUser('hanako');
        $recipe = ['title' => '炒め物', 'ingredients' => [['name' => '豚こま']], 'steps' => ['炒める']];
        $judge = fn () => (new AvoidedIngredientCheck($service->list($userId)))->check($recipe);
        $service->add($userId, '小麦', 'allergy');

        $question = $judge();
        $this->assertSame('needs_check', $question->status);

        $reason = $question->reasons[0];
        $service->saveWords($userId, $reason['avoided_ingredient_id'], [['word' => $reason['ingredient'], 'verdict' => 'ok']]);
        $this->assertSame('ok', $judge()->status);

        $service->saveWords($userId, $reason['avoided_ingredient_id'], [['word' => $reason['ingredient'], 'verdict' => 'ng']]);
        $this->assertSame('ng', $judge()->status);
    }
}
