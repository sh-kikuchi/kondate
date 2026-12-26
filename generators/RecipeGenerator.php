<?php

namespace app\generators;

/**
 * レシピの案を考える役。
 *
 * 返すのは検査前の答えなので、そのまま保存したり画面に出したりしない。
 */
interface RecipeGenerator {
    /**
     * 案を考える。
     *
     * @param RecipeConditions $conditions 条件
     * @param string[] $rejections 前回の案が落ちた理由。最初の依頼では空
     * @return string 答えの文字。正しければ {"recipes": [案, ...]} の形のJSON
     * @throws GeneratorException 時間がかかりすぎたか、通信できなかったとき
     */
    public function generate(RecipeConditions $conditions, array $rejections): string;
}
