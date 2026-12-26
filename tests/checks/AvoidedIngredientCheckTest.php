<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\checks\AvoidedIngredientCheck;
use app\checks\CheckResult;

class AvoidedIngredientCheckTest extends TestCase
{
    /**
     * 避けたい食材を、AvoidedIngredientService::list() と同じ形で作る。
     *
     * @param int $id ID
     * @param string $name 食材名
     * @param string $kind 種類（allergy：アレルギー、dislike：好き嫌い）
     * @param string[] $ng 避ける言葉
     * @param string[] $ok 使える言葉
     * @return array 避けたい食材
     */
    private static function avoid(int $id, string $name, string $kind, array $ng = [], array $ok = []): array
    {
        return ['id' => $id, 'name' => $name, 'kind' => $kind, 'words' => [
            ...array_map(fn ($word) => ['word' => $word, 'verdict' => 'ng'], $ng),
            ...array_map(fn ($word) => ['word' => $word, 'verdict' => 'ok'], $ok),
        ]];
    }

    /**
     * 判定する。
     *
     * @param array $avoided 避けたい食材
     * @param string[] $ingredients 料理の食材名
     * @param string[] $steps 手順
     * @param string $title 料理名
     * @return CheckResult 結果
     */
    private function check(array $avoided, array $ingredients, array $steps = [], string $title = '料理'): CheckResult
    {
        return (new AvoidedIngredientCheck($avoided))->check([
            'title' => $title,
            'ingredients' => array_map(fn ($name) => ['name' => $name], $ingredients),
            'steps' => $steps,
        ]);
    }

    /**
     * 判定の一覧。前半は docs/tasks.md のT4の表と同じ順。
     *
     * @return array<string, array{array, string[], string, string[]}> 登録、料理の食材、期待する結果、理由になる食材
     */
    public static function judgements(): array
    {
        $wheat = fn (array $ng = [], array $ok = []) => self::avoid(1, '小麦', 'allergy', ['小麦', ...$ng], $ok);
        $egg = fn (array $ok = []) => self::avoid(2, '卵', 'allergy', ['卵'], $ok);

        return [
            'F2-3 避ける言葉がある' => [[$wheat(['醤油'], ['豚こま'])], ['豚こま', '醤油'], 'ng', ['醤油']],
            'F2-4 使えると答えた' => [[$wheat([], ['豚こま'])], ['豚こま'], 'ok', []],
            'F2-4 アレルギーで分からない' => [[$wheat()], ['豚こま'], 'needs_check', ['豚こま']],
            '水とお湯は聞かない' => [[$wheat()], ['水', 'お湯'], 'ok', []],
            '避ける言葉にした水' => [[$wheat(['水'])], ['水'], 'ng', ['水']],
            '水を含む別のもの' => [[$wheat()], ['炭酸水'], 'needs_check', ['炭酸水']],
            'F2-3 避ける言葉を含む' => [[$egg()], ['卵豆腐'], 'ng', ['卵豆腐']],
            'F2-4 使える言葉を先に見る' => [[$egg(['卵豆腐'])], ['卵豆腐'], 'ok', []],
            'F2-8 好き嫌いは確認しない' => [[self::avoid(3, 'トマト', 'dislike', ['トマト'])], ['豚こま'], 'ok', []],
            'F2-6 片方だけ使える' => [[$wheat([], ['豚こま']), $egg()], ['豚こま'], 'needs_check', ['豚こま']],
            '登録なし' => [[], ['豚こま', '醤油'], 'ok', []],

            '使える言葉は、まったく同じときだけ当たる' => [[$wheat([], ['豚こま'])], ['味付き豚こま'], 'needs_check', ['味付き豚こま']],
            'ngがあれば、理由はngだけ' => [[$wheat(['醤油'])], ['豚こま', '醤油'], 'ng', ['醤油']],
            '「ごま」と「こま」は別の言葉' => [[self::avoid(4, 'ごま', 'allergy', ['ごま'])], ['豚こま'], 'needs_check', ['豚こま']],
            '好き嫌いは、別の書き方を避けられない' => [[self::avoid(5, '卵', 'dislike', ['卵'])], ['玉子'], 'ok', []],
            '別の書き方も登録すれば避けられる' => [[self::avoid(5, '卵', 'dislike', ['卵', '玉子'])], ['玉子'], 'ng', ['玉子']],
            '「もも」は鶏もも肉にも当たる' => [[self::avoid(6, 'もも', 'allergy', ['もも'])], ['鶏もも肉'], 'ng', ['鶏もも肉']],
            '鶏もも肉を使えると登録すれば出る' => [[self::avoid(6, 'もも', 'allergy', ['もも'], ['鶏もも肉'])], ['鶏もも肉'], 'ok', []],
            'F2-3 好き嫌いでも避ける言葉は出さない' => [[self::avoid(3, 'トマト', 'dislike', ['トマト'])], ['トマト缶'], 'ng', ['トマト缶']],
            '分からない食材は、すべて理由に出す' => [[$wheat()], ['豚こま', '塩'], 'needs_check', ['豚こま', '塩']],
            '前後の空白は無視する' => [[$wheat([], ['豚こま'])], ['　豚こま '], 'ok', []],
        ];
    }

    #[DataProvider('judgements')]
    public function test_judgement(array $avoided, array $ingredients, string $status, array $reasons): void
    {
        $result = $this->check($avoided, $ingredients);

        $this->assertSame($status, $result->status);
        $this->assertSame($reasons, array_column($result->reasons, 'ingredient'));
    }

    /**
     * 食材の一覧にない言葉が、料理名や手順に出てくる例。
     *
     * @return array<string, array{string[], string, string[], string, string[]}> 食材、料理名、手順、期待する結果、理由になる言葉
     */
    public static function hiddenIngredients(): array
    {
        return [
            '手順にだけ出てくる' => [['豚肉'], '豚肉の焼き物', ['小麦粉をまぶして焼く'], 'ng', ['小麦']],
            '料理名にだけ出てくる' => [['豚肉'], '小麦粉の衣焼き', ['焼く'], 'ng', ['小麦']],
            '一覧にある食材を短く書いた' => [['豚肉', '丸大豆醤油'], '醤油炒め', ['醤油を入れる'], 'ok', []],
            'ひらがなだけの言葉は手順で調べない' => [['豚肉'], '煮物', ['やわらかに煮る'], 'ok', []],
            '避ける言葉が出てこない' => [['豚肉'], '焼き物', ['焼く'], 'ok', []],
        ];
    }

    #[DataProvider('hiddenIngredients')]
    public function test_word_missing_from_the_ingredient_list(array $ingredients, string $title, array $steps, string $status, array $reasons): void
    {
        $avoided = [self::avoid(1, '小麦', 'allergy', ['小麦', '醤油', 'かに'], ['豚肉', '丸大豆醤油'])];

        $result = $this->check($avoided, $ingredients, $steps, $title);

        $this->assertSame($status, $result->status);
        $this->assertSame($reasons, array_column($result->reasons, 'ingredient'));
    }

    public function test_reason_tells_which_avoided_ingredient_to_answer_for(): void
    {
        $result = $this->check([
            self::avoid(1, '小麦', 'allergy', ['小麦'], ['豚こま']),
            self::avoid(2, '卵', 'allergy', ['卵']),
        ], ['豚こま']);

        $this->assertCount(1, $result->reasons);
        $this->assertSame(2, $result->reasons[0]['avoided_ingredient_id']);
        $this->assertStringContainsString('豚こま', $result->reasons[0]['message']);
        $this->assertStringContainsString('卵', $result->reasons[0]['message']);
    }
}
