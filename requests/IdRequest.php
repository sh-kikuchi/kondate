<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * IDだけを受け取る入力（削除に使う）。
 *
 * JSONではどんな型の値も届くので、プロパティの型はmixedにし、rules()で確かめる。
 */
class IdRequest extends Request {
    /**
     * @var mixed 対象のID
     */
    public mixed $id = null;

    /**
     * 入力を検証する。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $validator->setCustomMessages(['id' => '対象を選んでください。']);
        $validator->required(self::isId($this->id), 'id');
    }

    /**
     * IDとして使える値（1以上の整数）かを調べる。
     *
     * @param mixed $value 調べる値
     * @return bool 使えるならtrue
     */
    public static function isId(mixed $value): bool {
        return is_int($value) && $value > 0;
    }
}
