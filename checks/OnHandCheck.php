<?php

namespace app\checks;

/**
 * 手元の食材と常備品だけで作れるかを調べる（F1-2）。ルールは docs/glossary.md 3章。
 */
class OnHandCheck implements RecipeCheck {
    /** @var string[] いつもあるとみなすもの */
    public const ALWAYS = ['水', 'お湯'];

    /** @var string[] 使ってよい食材の名前 */
    private array $available;

    /**
     * @param string[] $onHand 手元の食材の名前
     * @param string[] $staples 常備品の名前
     */
    public function __construct(array $onHand, array $staples) {
        $this->available = [...array_map(mb_trim(...), [...$onHand, ...$staples]), ...self::ALWAYS];
    }

    /**
     * 名前がまったく同じものだけを「ある」とみなす。「酢」が「酢豚のもと」に当たるのを防ぐため。
     *
     * @param array $recipe 案
     * @return CheckResult 結果と、足りない食材
     */
    public function check(array $recipe): CheckResult {
        $names = array_map(mb_trim(...), array_column($recipe['ingredients'], 'name'));
        $missing = array_values(array_diff($names, $this->available));

        return $missing === [] ? CheckResult::ok() : CheckResult::ng(array_map(fn (string $name) => [
            'message' => "「{$name}」は、手元の食材にも常備品にもありません。あるものは、同じ書き方にしてください。",
            'ingredient' => $name,
        ], $missing));
    }
}
