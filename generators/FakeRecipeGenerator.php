<?php

namespace app\generators;

use InvalidArgumentException;
use app\checks\AvoidedIngredientCheck;
use app\checks\CheckResult;

/**
 * 開発と自動テストで使う、偽物のAI。外部とは通信せず、決まった答えを返す。
 */
class FakeRecipeGenerator implements RecipeGenerator {
    /** @var string[] 返せる答えの種類 */
    private const ANSWERS = ['correct', 'broken_json', 'avoided', 'timeout', 'network'];

    /**
     * @param string[] $answers 返す答えの種類を、呼ばれる順に並べたもの。最後の1つは繰り返す
     * @throws InvalidArgumentException 知らない種類があるとき
     */
    public function __construct(private array $answers = ['correct']) {
        if ($answers === [] || array_diff($answers, self::ANSWERS) !== []) {
            throw new InvalidArgumentException('AI_FAKE_ANSWERS must be a list of: ' . implode(', ', self::ANSWERS));
        }
    }

    /**
     * 偽物のAIであることを返す。
     *
     * @return string 名前
     */
    public function provider(): string {
        return 'fake';
    }

    /**
     * 決まった答えを返す。
     *
     * @param RecipeConditions $conditions 条件
     * @param string[] $rejections 前回の案が落ちた理由（使わない）
     * @return string 答えの文字
     * @throws GeneratorException 時間超過か通信エラーを選んでいるとき
     */
    public function generate(RecipeConditions $conditions, array $rejections): string {
        $answer = count($this->answers) > 1 ? array_shift($this->answers) : $this->answers[0];

        return match ($answer) {
            'correct' => $this->recipes($this->usable($conditions)),
            'avoided' => $this->recipes([...$conditions->onHand, $this->avoidedWord($conditions)]),
            'broken_json' => '{"recipes": [{"title": "',
            'timeout' => throw GeneratorException::timeout(),
            'network' => throw GeneratorException::network(),
        };
    }

    /**
     * 決まった言葉を返す。
     *
     * @param string $name 避けたい食材の名前
     * @return string JSON
     */
    public function suggestWords(string $name): string {
        return json_encode(['words' => ["{$name}粉", "{$name}ソース", "{$name}エキス"]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * 外部と通信しないので、使用量はない。
     *
     * @return null いつもnull
     */
    public function lastUsage(): ?array {
        return null;
    }

    /**
     * 食材をすべて使う案を3つ作る。何を入力しても検査を通るよう、必ず加熱する。
     *
     * @param string[] $names 食材の名前
     * @return string JSON
     */
    private function recipes(array $names): string {
        $recipe = fn (string $style, string $cook, int $minutes) => [
            'title' => "{$names[0]}の{$style}",
            'minutes' => $minutes,
            'ingredients' => array_map(fn (string $name) => ['name' => $name, 'quantity' => null, 'unit' => '適量'], $names),
            'steps' => ['材料を食べやすく切る', $cook, '器に盛る'],
        ];

        return json_encode(['recipes' => [
            $recipe('炒め物', 'フライパンで炒める', 10),
            $recipe('レンジ蒸し', '電子レンジで加熱する', 8),
            $recipe('さっと煮', '鍋でさっと煮る', 15),
        ]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * 手元の食材から、避けたい食材に当たるものを除く。すべて当たるときは、理由が出るようにそのまま返す。
     *
     * @param RecipeConditions $conditions 条件
     * @return string[] 使う食材の名前
     */
    private function usable(RecipeConditions $conditions): array {
        $check = new AvoidedIngredientCheck($conditions->avoidedIngredients);
        $usable = array_filter($conditions->onHand, fn (string $name) =>
            $check->check(['title' => '', 'ingredients' => [['name' => $name]], 'steps' => []])->status !== CheckResult::NG);

        return array_values($usable ?: $conditions->onHand);
    }

    /**
     * 登録されている避ける言葉を1つ返す。
     *
     * @param RecipeConditions $conditions 条件
     * @return string 避ける言葉。登録がなければ、手元にないはずの食材
     */
    private function avoidedWord(RecipeConditions $conditions): string {
        $words = array_merge(...array_column($conditions->avoidedIngredients, 'words'));

        return array_find($words, fn (array $word) => $word['verdict'] === 'ng')['word'] ?? '手元にない食材';
    }
}
