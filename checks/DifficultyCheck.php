<?php

namespace app\checks;

use InvalidArgumentException;

/**
 * 時間と工程数が、選んだ難易度に収まるかを調べる（F5-2、F5-3）。手順1つを1工程と数える。
 */
class DifficultyCheck implements RecipeCheck {
    /** @var array<string, array{minutes: int, steps: ?int}> 難易度ごとの上限。nullは上限なし */
    private const LIMITS = [
        'simple' => ['minutes' => 15, 'steps' => 5],
        'normal' => ['minutes' => 40, 'steps' => null],
    ];

    /**
     * @param string $difficulty 選んだ難易度（simple：シンプル、normal：ふつう）
     * @throws InvalidArgumentException 知らない難易度のとき
     */
    public function __construct(private string $difficulty) {
        if (!isset(self::LIMITS[$difficulty])) {
            throw new InvalidArgumentException("Unknown difficulty '{$difficulty}'.");
        }
    }

    /**
     * 時間と工程数を調べる。
     *
     * @param array $recipe 案
     * @return CheckResult 結果と、超えたところ
     */
    public function check(array $recipe): CheckResult {
        ['minutes' => $maxMinutes, 'steps' => $maxSteps] = self::LIMITS[$this->difficulty];
        $steps = count($recipe['steps']);
        $reasons = [];

        if ($recipe['minutes'] > $maxMinutes) {
            $reasons[] = ['message' => "{$recipe['minutes']}分かかります。{$maxMinutes}分以内にしてください。"];
        }
        if ($maxSteps !== null && $steps > $maxSteps) {
            $reasons[] = ['message' => "手順が{$steps}つあります。{$maxSteps}つ以内にしてください。"];
        }

        return $reasons === [] ? CheckResult::ok() : CheckResult::ng($reasons);
    }
}
