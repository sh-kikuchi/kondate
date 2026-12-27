<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * 常備品を足すとき、外すときの入力。
 */
class StapleRequest extends Request {
    /** @var mixed 食材名 */
    public mixed $name = null;

    /** @var mixed 常備品にするならtrue、外すならfalse */
    public mixed $is_staple = null;

    /**
     * 入力を検証する。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $validator->setCustomMessages([
            'name' => '常備品の名前を1〜100文字で入力してください。',
            'is_staple' => '足すか外すかを選んでください。',
        ]);
        $validator->required(AvoidedWordRequest::isWord($this->name), 'name');
        $validator->required(is_bool($this->is_staple), 'is_staple');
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
