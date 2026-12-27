<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * 「使える」「避ける」の言葉を保存するときの入力。
 */
class AvoidedWordRequest extends Request {
    /**
     * @var mixed 避けたい食材のID
     */
    public mixed $avoided_ingredient_id = null;
    /**
     * @var mixed 言葉と答えの一覧
     */
    public mixed $words = null;

    /**
     * 入力を検証する。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $validator->setCustomMessages([
            'avoided_ingredient_id' => '避けたい食材を選んでください。',
            'words' => '言葉を1〜100文字で入力し、「使える」か「避ける」を選んでください。',
        ]);
        $validator->required(IdRequest::isId($this->avoided_ingredient_id), 'avoided_ingredient_id');
        $validator->required(
            is_array($this->words) && $this->words !== [] && array_all($this->words, self::isJudgedWord(...)),
            'words'
        );
    }

    /**
     * 前後の空白（全角も）を除いた言葉の一覧を返す。検証のあとに使う。
     *
     * @return array<int, array{word: string, verdict: string}> 言葉と答え
     */
    public function trimmedWords(): array {
        return array_map(
            fn (array $item) => ['word' => mb_trim($item['word']), 'verdict' => $item['verdict']],
            array_values($this->words)
        );
    }

    /**
     * 言葉として使える値（1〜100文字）かを調べる。
     *
     * 空白だけの言葉は断る。空の言葉は、すべての食材に当たってしまうため。
     *
     * @param mixed $value 調べる値
     * @return bool 使えるならtrue
     */
    public static function isWord(mixed $value): bool {
        return is_string($value) && mb_trim($value) !== '' && mb_strlen(mb_trim($value)) <= 100;
    }

    /**
     * 言葉と答えの組として正しいかを調べる。
     *
     * @param mixed $item 調べる値
     * @return bool 正しければtrue
     */
    private static function isJudgedWord(mixed $item): bool {
        return is_array($item)
            && self::isWord($item['word'] ?? null)
            && in_array($item['verdict'] ?? null, ['ng', 'ok'], true);
    }
}
