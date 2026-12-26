<?php

namespace app\checks;

/**
 * レシピの案を出してよいか調べる、1つの検査。
 */
interface RecipeCheck {
    /**
     * 案を調べる。
     *
     * @param array $recipe 案。title（料理名）、minutes（時間）、ingredients（nameを持つ食材の一覧）、steps（手順の文の一覧）を持つ
     * @return CheckResult 結果と理由
     */
    public function check(array $recipe): CheckResult;
}
