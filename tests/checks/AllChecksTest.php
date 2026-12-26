<?php

use PHPUnit\Framework\TestCase;
use app\checks\AvoidedIngredientCheck;
use app\checks\CheckResult;
use app\checks\DifficultyCheck;
use app\checks\FormatCheck;
use app\checks\HeatingCheck;
use app\checks\OnHandCheck;
use app\checks\RecipeCheckRunner;

class AllChecksTest extends TestCase
{
    private const RECIPE = [
        'title' => '豚こまの炒め物',
        'minutes' => 10,
        'ingredients' => [['name' => '豚こま'], ['name' => '醤油']],
        'steps' => ['豚こまを炒める', '醤油で味を付ける'],
    ];

    /**
     * 小麦アレルギーの人として、すべての検査を順番に通す。
     *
     * @param array $changes 正しい案から変えるところ
     * @return CheckResult 結果
     */
    private function runAll(array $changes): CheckResult
    {
        $wheat = ['id' => 1, 'name' => '小麦', 'kind' => 'allergy', 'words' => [
            ['word' => '小麦', 'verdict' => 'ng'],
            ['word' => '醤油', 'verdict' => 'ok'],
        ]];

        return (new RecipeCheckRunner(
            new FormatCheck(),
            new AvoidedIngredientCheck([$wheat]),
            new OnHandCheck(['豚こま'], ['醤油']),
            new DifficultyCheck('simple'),
            new HeatingCheck(['醤油'])
        ))->run([...self::RECIPE, ...$changes]);
    }

    public function test_question_remains_after_all_checks(): void
    {
        $this->assertSame('needs_check', $this->runAll([])->status);
    }

    public function test_a_later_ng_wins_over_the_question(): void
    {
        $this->assertSame('ng', $this->runAll(['steps' => ['あえる']])->status);
        $this->assertSame('ng', $this->runAll(['minutes' => 16])->status);
    }

    public function test_a_broken_recipe_never_reaches_the_other_checks(): void
    {
        foreach (['title', 'minutes', 'ingredients', 'steps'] as $key) {
            $this->assertSame('ng', $this->runAll([$key => null])->status);
        }
    }
}
