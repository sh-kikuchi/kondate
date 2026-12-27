<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * 自分のパスワードを変えるときの入力。
 */
class PasswordRequest extends Request {
    /** @var mixed 今のパスワード */
    public mixed $current_password = null;

    /** @var mixed 新しいパスワード */
    public mixed $new_password = null;

    /**
     * 入力を検証する。
     *
     * 72バイトまでなのは、ハッシュの計算（bcrypt）が、それより後ろを見ないため。
     * 目に見えない制御文字も、計算できないものがあるので断る。
     *
     * @param Validator $validator 検証に使う部品
     * @return void
     */
    protected function rules(Validator $validator): void {
        $validator->setCustomMessages([
            'current_password' => '今のパスワードを入力してください。',
            'new_password' => '新しいパスワードを、8〜72文字の英数字で入力してください。',
        ]);
        $validator->required(is_string($this->current_password) && $this->current_password !== '', 'current_password');
        $validator->required(
            is_string($this->new_password)
                && mb_strlen($this->new_password) >= 8
                && strlen($this->new_password) <= 72
                && preg_match('/[\x00-\x1F\x7F]/', $this->new_password) !== 1,
            'new_password'
        );
    }
}
