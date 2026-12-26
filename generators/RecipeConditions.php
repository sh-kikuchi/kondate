<?php

namespace app\generators;

/**
 * とっさの一品を考えるときの条件。
 */
final readonly class RecipeConditions {
    /**
     * @param string[] $onHand 手元の食材の名前
     * @param string[] $staples 常備品の名前
     * @param string $difficulty 難易度（simple：シンプル、normal：ふつう）
     * @param array $avoidedIngredients 避けたい食材（AvoidedIngredientService::list() の形）
     */
    public function __construct(
        public array $onHand,
        public array $staples,
        public string $difficulty,
        public array $avoidedIngredients
    ) {
    }
}
