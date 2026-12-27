<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * 避けたい食材を登録するときの入力。
 */
class AvoidedIngredientRequest extends Request {
    /**
     * @var mixed 食材名
     */
    public mixed $name = null;
    /**
     * @var mixed 種類（allergy：アレルギー、dislike：好き嫌い）
     */
    public mixed $kind = null;

    /**
     * 入力を検証する。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $validator->setCustomMessages([
            'name' => '食材名を1〜100文字で入力してください。',
            'kind' => 'アレルギーか好き嫌いを選んでください。',
        ]);
        $validator->required(AvoidedWordRequest::isWord($this->name), 'name');
        $validator->required(in_array($this->kind, ['allergy', 'dislike'], true), 'kind');
    }

    /**
     * 前後の空白（全角も）を除いた食材名を返す。検証のあとに使う。
     *
     * @return string 食材名
     */
    public function trimmedName(): string {
        return mb_trim($this->name);
    }
}
