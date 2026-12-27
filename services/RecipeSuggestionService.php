<?php

namespace app\services;

use app\checks\AvoidedIngredientCheck;
use app\checks\CheckResult;
use app\checks\DifficultyCheck;
use app\checks\FormatCheck;
use app\checks\HeatingCheck;
use app\checks\OnHandCheck;
use app\checks\RecipeCheckRunner;
use app\generators\GeneratorException;
use app\generators\RecipeConditions;
use app\generators\RecipeGenerator;

/**
 * 考える役に案を作らせ、検査を通ったものだけを返す。
 *
 * AIの答えは必ずここを通す。DBは使わない。
 */
class RecipeSuggestionService {
    /** @var int 考える役を呼ぶ回数の上限（最初の1回と、作り直し2回） */
    public const MAX_ATTEMPTS = 3;

    /** @var int 作り直しを始めてよい秒数。最初に頼んでから、これを過ぎたら作り直さない */
    private const RETRY_WITHIN = 60;

    /** @var int 返す案の数の上限 */
    private const MAX_SUGGESTIONS = 3;

    /**
     * 案を作る。1件も残らなければ、落ちた理由を添えて作り直させる。
     *
     * 答えを受け取れなかったときは、作り直さない。待ち時間が何倍にもなるため。
     *
     * @param RecipeGenerator $generator 考える役
     * @param RecipeConditions $conditions 条件
     * @param int $maxAttempts 考える役を呼ぶ回数の上限。1日の上限が近いときに減らす
     * @return array{suggestions: array<int, array{recipe: array, check: CheckResult}>, failure: ?string, reasons: string[], calls: string[], usages: array}
     *     検査を通った案、案がないときの種類（NO_RECIPE、TIMEOUT、NETWORK、BUSY、REFUSED）と理由、
     *     考える役を呼んだ1回ごとの結果（ok、rejected：検査で全部落ちた、unreadable：読めない、timeout、network、busy、refused）、
     *     1回ごとの使用量（分からなければnull）
     */
    public function suggest(RecipeGenerator $generator, RecipeConditions $conditions, int $maxAttempts = self::MAX_ATTEMPTS): array {
        $runner = $this->runner($conditions);
        $rejections = [];
        $reasons = [];
        $calls = [];
        $usages = [];
        $startedAt = $this->now();

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $recipes = $this->parse($generator->generate($conditions, $rejections));
            } catch (GeneratorException $e) {
                return $this->result([], $e->failure, [$e->getMessage()], [...$calls, strtolower($e->failure)], [...$usages, null]);
            }
            $usages[] = $generator->lastUsage();

            [$suggestions, $rejections, $reasons] = $this->check($runner, $recipes);
            if ($suggestions !== []) {
                return $this->result(array_slice($suggestions, 0, self::MAX_SUGGESTIONS), null, [], [...$calls, 'ok'], $usages);
            }
            $calls[] = $recipes === [] ? 'unreadable' : 'rejected';
            if ($this->now() - $startedAt >= self::RETRY_WITHIN) {
                break;
            }
        }

        return $this->result([], 'NO_RECIPE', $reasons, $calls, $usages);
    }

    /**
     * 今の時刻を返す。テストで差し替えられるように分けている。
     *
     * @return float 秒
     */
    protected function now(): float {
        return microtime(true);
    }

    /**
     * 5つの検査を、通す順に並べる。
     *
     * @param RecipeConditions $conditions 条件
     * @return RecipeCheckRunner 検査を順番に通す役
     */
    private function runner(RecipeConditions $conditions): RecipeCheckRunner {
        return new RecipeCheckRunner(
            new FormatCheck(),
            new AvoidedIngredientCheck($conditions->avoidedIngredients),
            new OnHandCheck($conditions->onHand, $conditions->staples),
            new DifficultyCheck($conditions->difficulty),
            new HeatingCheck($conditions->staples)
        );
    }

    /**
     * 答えの文字から、案の一覧を取り出す。
     *
     * @param string $answer 答えの文字
     * @return array 案の一覧。読めなければ空
     */
    private function parse(string $answer): array {
        $data = json_decode($answer, true);
        $recipes = is_array($data) ? $data['recipes'] ?? null : null;

        return is_array($recipes) ? $recipes : [];
    }

    /**
     * すべての案を検査し、残ったものと、落ちた理由に分ける。
     *
     * 落ちた案の料理名は、AIにだけ伝える。検査を通っていない答えを、画面に出さないため。
     *
     * @param RecipeCheckRunner $runner 検査を順番に通す役
     * @param array $recipes 案の一覧
     * @return array{array, string[], string[]} 残った案、AIに伝える理由、画面に出す理由
     */
    private function check(RecipeCheckRunner $runner, array $recipes): array {
        if ($recipes === []) {
            $message = 'AIの答えを読み取れませんでした。';
            return [[], [$message . '{"recipes": [案, ...]} の形のJSONだけを返してください。'], [$message]];
        }

        $suggestions = $rejections = $reasons = [];
        foreach ($recipes as $recipe) {
            $recipe = is_array($recipe) ? $recipe : [];
            $check = $runner->run($recipe);
            if ($check->status !== CheckResult::NG) {
                $suggestions[] = ['recipe' => $this->knownItems($recipe), 'check' => $check];
                continue;
            }

            $title = is_string($recipe['title'] ?? null) ? $recipe['title'] : '料理名なし';
            foreach (array_column($check->reasons, 'message') as $message) {
                $rejections[] = "「{$title}」：{$message}";
                $reasons[] = $message;
            }
        }

        return [$suggestions, $rejections, array_values(array_unique($reasons))];
    }

    /**
     * 検査した項目だけを取り出す。AIが余分な項目を付けても、DBや画面に届かないようにする。
     *
     * @param array $recipe 検査を通った案
     * @return array 決めた項目だけの案
     */
    private function knownItems(array $recipe): array {
        return [
            'title' => mb_trim($recipe['title']),
            'minutes' => $recipe['minutes'],
            'ingredients' => array_map(fn (array $item) => [
                'name' => mb_trim($item['name']),
                'quantity' => $item['quantity'] ?? null,
                'unit' => $item['unit'] ?? null,
            ], $recipe['ingredients']),
            'steps' => array_map(mb_trim(...), $recipe['steps']),
        ];
    }

    /**
     * 結果をまとめる。
     *
     * @param array $suggestions 残った案
     * @param string|null $failure 案がないときの種類
     * @param string[] $reasons 画面に出す理由
     * @param string[] $calls 考える役を呼んだ1回ごとの結果
     * @param array $usages 1回ごとの使用量
     * @return array 結果
     */
    private function result(array $suggestions, ?string $failure, array $reasons, array $calls, array $usages): array {
        return ['suggestions' => $suggestions, 'failure' => $failure, 'reasons' => $reasons, 'calls' => $calls, 'usages' => $usages];
    }
}
