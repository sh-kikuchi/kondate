<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * ログインするときの入力。
 */
class LoginRequest extends Request {
    /** @var mixed ログイン名 */
    public mixed $login_name = null;

    /** @var mixed パスワード */
    public mixed $password = null;

    /**
     * 入力を検証する。
     *
     * パスワードは72バイトまで。ハッシュの計算（bcrypt）が、それより後ろを見ないため。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $validator->setCustomMessages([
            'login_name' => 'ログイン名を入力してください。',
            'password' => 'パスワードを72文字以内の英数字で入力してください。',
        ]);
        $validator->required(is_string($this->login_name) && trim($this->login_name) !== '', 'login_name');
        $validator->required(
            is_string($this->password) && $this->password !== '' && strlen($this->password) <= 72,
            'password'
        );
    }

    /**
     * 前後の空白を除き、小文字にそろえたログイン名を返す。検証のあとに使う。
     *
     * スマホでは、最初の文字が自動で大文字になることがあるため。
     *
     * @return string ログイン名
     */
    public function normalizedLoginName(): string {
        return strtolower(trim($this->login_name));
    }
}
