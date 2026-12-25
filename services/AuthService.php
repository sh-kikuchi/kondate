<?php

namespace app\services;

use app\repositories\UserRepository;

/**
 * ログイン名とパスワードを確かめる。
 */
class AuthService {
    /** @var string どのパスワードとも合わないハッシュ。ログイン名がないときに使う */
    private const DUMMY_HASH = '$2y$12$1gcb.lfZK6wcW6UWUELlWOAqjywuyIWkJezKZd67nHmFTfxFdei2y';

    /**
     * @param UserRepository $users 使う人のDB操作
     */
    public function __construct(private UserRepository $users) {
    }

    /**
     * ログイン名とパスワードが正しいかを確かめる。
     *
     * ログイン名がないときも同じ計算をする。かかる時間の差から、
     * そのログイン名があるかどうかを知られないため。
     *
     * @param string $loginName ログイン名（小文字）
     * @param string $password パスワード
     * @return array{id: int, display_name: string}|null 正しければその人。間違っていればnull
     */
    public function authenticate(string $loginName, string $password): ?array {
        $user = $this->users->findByLoginName($loginName);
        $matches = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);

        return $user !== null && $matches
            ? ['id' => $user['id'], 'display_name' => $user['display_name']]
            : null;
    }
}
