<?php

namespace app\checks;

/**
 * 検査を順番に通し、結果を1つにまとめる。
 */
class RecipeCheckRunner {
    /** @var RecipeCheck[] 通す順に並べた検査 */
    private array $checks;

    /**
     * @param RecipeCheck ...$checks 通す順に並べた検査
     */
    public function __construct(RecipeCheck ...$checks) {
        $this->checks = $checks;
    }

    /**
     * 案をすべての検査に通す。
     *
     * ngが出たら、そこで止める。形が壊れた案を次の検査に渡さないため。
     *
     * @param array $recipe 案
     * @return CheckResult 1つでもngならng、needs_checkがあれば理由を集めてneeds_check、それ以外はok
     */
    public function run(array $recipe): CheckResult {
        $questions = [];

        foreach ($this->checks as $check) {
            $result = $check->check($recipe);

            if ($result->status === CheckResult::NG) {
                return $result;
            }
            $questions = [...$questions, ...$result->reasons];
        }

        return $questions === [] ? CheckResult::ok() : CheckResult::needsCheck($questions);
    }
}
