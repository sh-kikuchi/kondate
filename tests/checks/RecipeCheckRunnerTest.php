<?php

use PHPUnit\Framework\TestCase;
use app\checks\CheckResult;
use app\checks\RecipeCheck;
use app\checks\RecipeCheckRunner;

class RecipeCheckRunnerTest extends TestCase
{
    /**
     * 決まった結果を返す検査を作る。
     *
     * @param CheckResult $result 返す結果
     * @return RecipeCheck 検査
     */
    private function returns(CheckResult $result): RecipeCheck
    {
        $check = $this->createStub(RecipeCheck::class);
        $check->method('check')->willReturn($result);
        return $check;
    }

    public function test_ok_when_all_checks_pass(): void
    {
        $result = (new RecipeCheckRunner($this->returns(CheckResult::ok()), $this->returns(CheckResult::ok())))->run([]);

        $this->assertSame('ok', $result->status);
        $this->assertSame([], $result->reasons);
    }

    public function test_stops_at_the_first_ng(): void
    {
        $never = $this->createMock(RecipeCheck::class);
        $never->expects($this->never())->method('check');

        $result = (new RecipeCheckRunner(
            $this->returns(CheckResult::needsCheck([['message' => '聞く']])),
            $this->returns(CheckResult::ng([['message' => 'だめ']])),
            $never
        ))->run([]);

        $this->assertSame('ng', $result->status);
        $this->assertSame([['message' => 'だめ']], $result->reasons);
    }

    public function test_needs_check_continues_and_collects_reasons(): void
    {
        $result = (new RecipeCheckRunner(
            $this->returns(CheckResult::needsCheck([['message' => '1']])),
            $this->returns(CheckResult::ok()),
            $this->returns(CheckResult::needsCheck([['message' => '2']]))
        ))->run([]);

        $this->assertSame('needs_check', $result->status);
        $this->assertSame([['message' => '1'], ['message' => '2']], $result->reasons);
    }

    public function test_the_recipe_is_passed_to_each_check(): void
    {
        $recipe = ['title' => '卵焼き'];
        $check = $this->createMock(RecipeCheck::class);
        $check->expects($this->once())->method('check')->with($recipe)->willReturn(CheckResult::ok());

        (new RecipeCheckRunner($check))->run($recipe);
    }
}
