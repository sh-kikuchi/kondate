<?php

namespace app\generators;

/**
 * レシピの案を考える役。
 *
 * 返すのは検査前の答えなので、そのまま保存したり画面に出したりしない。
 */
interface RecipeGenerator {
    /**
     * どのAIかを返す。AIを呼んだ記録に使う。
     *
     * @return string 名前（fakeなど）
     */
    public function provider(): string;

    /**
     * 案を考える。
     *
     * @param RecipeConditions $conditions 条件
     * @param string[] $rejections 前回の案が落ちた理由。最初の依頼では空
     * @return string 答えの文字。正しければ {"recipes": [案, ...]} の形のJSON
     * @throws GeneratorException 時間がかかりすぎたか、通信できなかったとき
     */
    public function generate(RecipeConditions $conditions, array $rejections): string;

    /**
     * 避けたい食材を見分けるための、避ける言葉の案を出す。
     *
     * @param string $name 避けたい食材の名前
     * @return string 答えの文字。正しければ {"words": [言葉, ...]} の形のJSON
     * @throws GeneratorException 答えを受け取れなかったとき
     */
    public function suggestWords(string $name): string;

    /**
     * 最後に受け取った答えの使用量（トークン数）を返す。
     *
     * @return array{input: int, output: int}|null 分からなければnull
     */
    public function lastUsage(): ?array;
}
