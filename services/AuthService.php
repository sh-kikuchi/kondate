<?php

namespace app\services;

use app\repositories\UserRepository;

/**
 * ログイン名とパスワードを確かめる。続けて間違えたら、しばらく止める。
 */
class AuthService {
    /** @var string どのパスワードとも合わないハッシュ。ログイン名がないときに使う */
    private const DUMMY_HASH = '$2y$12$1gcb.lfZK6wcW6UWUELlWOAqjywuyIWkJezKZd67nHmFTfxFdei2y';

    /** @var int 続けて間違えてよい回数。この回数に達したら止める */
    private const MAX_FAILURES = 5;

    /** @var int 止める時間（分） */
    private const LOCK_MINUTES = 15;

    /**
     * @param UserRepository $users 使う人のDB操作
     */
    public function __construct(private UserRepository $users) {
    }

    /**
     * ログイン名とパスワードが正しいかを確かめる。
     *
     * ログイン名がないときも、止まっているときも、同じ計算をする。かかる時間の差から、
     * そのログイン名があるかどうかを知られないため。
     *
     * @param string $loginName ログイン名（小文字）
     * @param string $password パスワード
     * @return array{id: int, display_name: string}|null 正しければその人。間違っているか、止まっていればnull
     */
    public function authenticate(string $loginName, string $password): ?array {
        $allowed = $this->users->startAttempt($loginName, self::MAX_FAILURES, self::LOCK_MINUTES);
        $user = $this->users->findByLoginName($loginName);
        $matches = password_verify($password, $allowed ? $user['password_hash'] : self::DUMMY_HASH);

        if (!$allowed || !$matches) {
            return null;
        }

        $this->users->clearFailures($user['id']);
        return ['id' => $user['id'], 'display_name' => $user['display_name']];
    }

    /**
     * 自分のパスワードを変える。今のパスワードを間違えた回数は、ログインと一緒に数える。
     *
     * @param int $userId 使う人のID
     * @param string $current 今のパスワード
     * @param string $new 新しいパスワード
     * @return bool 変えたらtrue。今のパスワードが違うか、止まっていればfalse
     */
    public function changePassword(int $userId, string $current, string $new): bool {
        $user = $this->users->findById($userId);
        if ($user === null || $this->authenticate($user['login_name'], $current) === null) {
            return false;
        }

        $this->users->savePassword($userId, self::hash($new));
        return true;
    }

    /**
     * パスワードを、元に戻せない形にする。
     *
     * @param string $password パスワード
     * @return string ハッシュ
     */
    public static function hash(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
