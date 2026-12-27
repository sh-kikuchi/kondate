<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * とっさの一品を頼むときの入力。
 */
class QuickDishRequest extends Request {
    /** @var int 一度に入力できる食材の数。多すぎると、AIに送る量と費用が増えるため */
    private const MAX_INGREDIENTS = 20;

    /** @var mixed 手元の食材の名前の一覧 */
    public mixed $on_hand_ingredients = null;

    /** @var mixed 難易度（simple：シンプル、normal：ふつう） */
    public mixed $difficulty = null;

    /**
     * 入力を検証する。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $names = $this->on_hand_ingredients;
        $validator->setCustomMessages([
            'on_hand_ingredients' => '手元の食材を、1〜20個、それぞれ100文字以内で入力してください。',
            'difficulty' => '「シンプル」か「ふつう」を選んでください。',
        ]);
        $validator->required(
            is_array($names) && $names !== [] && count($names) <= self::MAX_INGREDIENTS
                && array_all($names, fn (mixed $name) => AvoidedWordRequest::isWord($name)),
            'on_hand_ingredients'
        );
        $validator->required(in_array($this->difficulty, ['simple', 'normal'], true), 'difficulty');
    }

    /**
     * 前後の空白（全角も）と重複を除いた食材名を返す。検証のあとに使う。
     *
     * @return string[] 食材名
     */
    public function trimmedNames(): array {
        return array_values(array_unique(array_map(mb_trim(...), $this->on_hand_ingredients)));
    }
}
