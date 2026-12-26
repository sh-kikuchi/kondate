<?php

namespace app\checks;

/**
 * 避けたい食材が入っていないかを調べる。ルールは docs/glossary.md 2章。
 */
class AvoidedIngredientCheck implements RecipeCheck {
    /**
     * @param array $avoidedIngredients 避けたい食材（AvoidedIngredientService::list() の形）
     */
    public function __construct(private array $avoidedIngredients) {
    }

    /**
     * すべての食材を、すべての避けたい食材について調べる。
     *
     * @param array $recipe 案
     * @return CheckResult 結果と、理由になった食材
     */
    public function check(array $recipe): CheckResult {
        $names = array_map(mb_trim(...), array_column($recipe['ingredients'], 'name'));
        $text = implode("\n", [$recipe['title'], ...$recipe['steps']]);
        $ng = [];
        $questions = [];

        foreach ($this->avoidedIngredients as $avoided) {
            foreach ($names as $name) {
                $status = $this->judge($name, $avoided);
                if ($status === CheckResult::NG) {
                    $ng[] = $this->reason($name, $avoided, "「{$name}」は、避けたい食材「{$avoided['name']}」に当たります。");
                } elseif ($status === CheckResult::NEEDS_CHECK) {
                    $questions[] = $this->reason($name, $avoided, "「{$name}」は、「{$avoided['name']}」のアレルギーがあっても使えますか？");
                }
            }
            foreach ($this->unlistedWords($text, $names, $avoided) as $word) {
                $ng[] = $this->reason($word, $avoided, "食材の一覧にない「{$word}」が、料理名か手順に出てきます（避けたい食材「{$avoided['name']}」）。");
            }
        }

        return match (true) {
            $ng !== [] => CheckResult::ng($ng),
            $questions !== [] => CheckResult::needsCheck($questions),
            default => CheckResult::ok(),
        };
    }

    /**
     * 食材1つを、避けたい食材1つについて判定する。
     *
     * @param string $name 食材名
     * @param array $avoided 避けたい食材
     * @return string 結果（ok、needs_check、ng）
     */
    private function judge(string $name, array $avoided): string {
        // 「使える」は、本人がその食材について答えたものなので、「避ける」より先に見る
        if (in_array($name, $this->words($avoided, 'ok'), true)) {
            return CheckResult::OK;
        }
        if (array_any($this->words($avoided, 'ng'), fn (string $word) => str_contains($name, $word))) {
            return CheckResult::NG;
        }
        // 水とお湯は、アレルギーの登録のたびに聞いても意味がないので聞かない
        if (in_array($name, OnHandCheck::ALWAYS, true)) {
            return CheckResult::OK;
        }

        return $avoided['kind'] === 'dislike' ? CheckResult::OK : CheckResult::NEEDS_CHECK;
    }

    /**
     * 食材の一覧にないのに、料理名か手順に出てくる「避ける言葉」を探す。AIの書き忘れを見つけるため。
     *
     * 一覧の食材に含まれる言葉は、judge() で判定済みなので除く。ひらがなだけの言葉も、
     * 「やわらかに」の「かに」のように、ふつうの文に当たってしまうので除く。
     *
     * @param string $text 料理名と手順
     * @param string[] $names 食材名の一覧
     * @param array $avoided 避けたい食材
     * @return string[] 見つかった言葉
     */
    private function unlistedWords(string $text, array $names, array $avoided): array {
        return array_values(array_filter(
            $this->words($avoided, 'ng'),
            fn (string $word) => str_contains($text, $word)
                && preg_match('/\A[\p{Hiragana}ー]+\z/u', $word) !== 1
                && !array_any($names, fn (string $name) => str_contains($name, $word))
        ));
    }

    /**
     * 避けたい食材の言葉のうち、指定した答えのものを返す。
     *
     * @param array $avoided 避けたい食材
     * @param string $verdict 答え（ok：使える、ng：避ける）
     * @return string[] 言葉
     */
    private function words(array $avoided, string $verdict): array {
        return array_column(
            array_filter($avoided['words'], fn (array $word) => $word['verdict'] === $verdict),
            'word'
        );
    }

    /**
     * 理由を作る。
     *
     * @param string $ingredient 理由になった食材
     * @param array $avoided 避けたい食材
     * @param string $message 説明
     * @return array{message: string, ingredient: string, avoided_ingredient_id: int} 理由。IDは、答えの保存に使う
     */
    private function reason(string $ingredient, array $avoided, string $message): array {
        return ['message' => $message, 'ingredient' => $ingredient, 'avoided_ingredient_id' => $avoided['id']];
    }
}
