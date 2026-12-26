<?php

namespace app\checks;

/**
 * 決めた形になっているかを調べる。長さの上限は、DBの列に合わせる。
 *
 * AIの答えはどんな形でも届くので、ほかの検査より先に通す。
 */
class FormatCheck implements RecipeCheck {
    /**
     * 料理名、時間、食材、手順を調べ、おかしいところをすべて挙げる。
     *
     * @param array $recipe 案
     * @return CheckResult 結果と、おかしいところ
     */
    public function check(array $recipe): CheckResult {
        $minutes = $recipe['minutes'] ?? null;
        $problems = array_keys(array_filter([
            '料理名（title）を、1〜200文字にしてください。' => !self::isText($recipe['title'] ?? null, 200),
            '時間（minutes）を、1以上の整数の分にしてください。' => !is_int($minutes) || $minutes < 1 || $minutes > 65535,
            '食材（ingredients）を1つ以上、name は1〜100文字、quantity は数字か空、unit は20文字以内にしてください。'
                => !self::isListOf($recipe['ingredients'] ?? null, self::isIngredient(...)),
            '手順（steps）を、1〜255個の文にしてください。'
                => !self::isListOf($recipe['steps'] ?? null, fn (mixed $step) => self::isText($step, 1000)),
        ]));

        return $problems === []
            ? CheckResult::ok()
            : CheckResult::ng(array_map(fn (string $message) => ['message' => $message], $problems));
    }

    /**
     * 空白だけでなく、決めた長さに収まる文字かを調べる。
     *
     * @param mixed $value 調べる値
     * @param int $max 文字数の上限
     * @return bool 正しければtrue
     */
    private static function isText(mixed $value, int $max): bool {
        return is_string($value) && mb_trim($value) !== '' && mb_strlen($value) <= $max;
    }

    /**
     * 1〜255件の一覧で、どれも正しいかを調べる。
     *
     * @param mixed $value 調べる値
     * @param callable $isValid 1件を調べる処理
     * @return bool 正しければtrue
     */
    private static function isListOf(mixed $value, callable $isValid): bool {
        return is_array($value) && array_is_list($value)
            && $value !== [] && count($value) <= 255
            && array_all($value, fn (mixed $item) => $isValid($item));
    }

    /**
     * 食材1つとして正しいかを調べる。「少々」のような量は、quantity を空にして unit に入れる。
     *
     * @param mixed $item 調べる値
     * @return bool 正しければtrue
     */
    private static function isIngredient(mixed $item): bool {
        if (!is_array($item) || !self::isText($item['name'] ?? null, 100)) {
            return false;
        }
        $quantity = $item['quantity'] ?? null;
        $unit = $item['unit'] ?? null;

        return ($quantity === null || ((is_int($quantity) || is_float($quantity)) && $quantity >= 0 && $quantity < 999999))
            && ($unit === null || (is_string($unit) && mb_strlen($unit) <= 20));
    }
}
