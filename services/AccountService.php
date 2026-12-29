<?php

namespace app\services;

use InvalidArgumentException;
use Random\Randomizer;
use Throwable;
use ghostphp\aura\Service;
use app\repositories\IngredientRepository;
use app\repositories\UserRepository;

/**
 * 管理する人が、アカウントを作ったり、パスワードを付け直したりする。
 */
class AccountService extends Service {
    /**
     * @param UserRepository $users 使う人のDB操作
     * @param IngredientRepository $ingredients 常備品のDB操作
     */
    public function __construct(private UserRepository $users, private IngredientRepository $ingredients) {
        parent::__construct();
    }

    /**
     * アカウントを作り、常備品も入れる。
     *
     * @param string $loginName ログイン名。大文字は小文字にそろえる
     * @param string $displayName 表示名
     * @return string|null 自動で作ったパスワード。ログイン名がすでにあればnull
     * @throws InvalidArgumentException 名前の形が正しくないとき
     * @throws Throwable 保存に失敗したとき
     */
    public function create(string $loginName, string $displayName): ?string {
        [$loginName, $displayName] = $this->validNames($loginName, $displayName);
        if ($this->users->findByLoginName($loginName) !== null) {
            return null;
        }

        $password = $this->randomPassword();
        $this->beginTransaction();
        try {
            $this->users->create([
                'login_name' => $loginName,
                'display_name' => $displayName,
                'password_hash' => AuthService::hash($password),
            ]);
            $this->ingredients->addStaples($this->users->findByLoginName($loginName)['id']);
            $this->commit();
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }

        return $password;
    }

    /**
     * アカウントと常備品を作るSQLを返す。DBには書かない。
     *
     * コマンドを使えないサーバーで、phpMyAdminに貼って使う。
     *
     * @param string $loginName ログイン名。大文字は小文字にそろえる
     * @param string $displayName 表示名
     * @return array{password: string, sql: string} 自動で作ったパスワードと、SQL
     * @throws InvalidArgumentException 名前の形が正しくないとき
     */
    public function createSql(string $loginName, string $displayName): array {
        [$loginName, $displayName] = $this->validNames($loginName, $displayName);
        $password = $this->randomPassword();
        $hash = AuthService::hash($password);
        $displayName = str_replace(['\\', "'"], ['\\\\', "''"], $displayName);

        $staples = array_map(
            fn (string $name) => "SELECT id, '{$name}', 1 FROM users WHERE login_name = '{$loginName}'",
            IngredientRepository::STAPLES
        );

        return [
            'password' => $password,
            'sql' => "INSERT INTO users (login_name, display_name, password_hash) VALUES ('{$loginName}', '{$displayName}', '{$hash}');\n"
                . "INSERT INTO ingredients (user_id, name, is_staple)\n" . implode("\nUNION ALL ", $staples) . ";\n",
        ];
    }

    /**
     * ログイン名と表示名を確かめ、形をそろえる。
     *
     * @param string $loginName ログイン名
     * @param string $displayName 表示名
     * @return array{string, string} 小文字のログイン名と、前後の空白を除いた表示名
     * @throws InvalidArgumentException 名前の形が正しくないとき
     */
    private function validNames(string $loginName, string $displayName): array {
        $loginName = strtolower($loginName);
        if (preg_match('/\A[a-z0-9]{1,30}\z/', $loginName) !== 1) {
            throw new InvalidArgumentException('ログイン名は、1〜30文字の英数字にしてください。');
        }
        if (!mb_check_encoding($displayName, 'UTF-8') || mb_trim($displayName) === '' || mb_strlen(mb_trim($displayName)) > 50) {
            throw new InvalidArgumentException('表示名は、1〜50文字にしてください。');
        }

        return [$loginName, mb_trim($displayName)];
    }

    /**
     * パスワードを付け直し、ログインの停止も解く。
     *
     * @param string $loginName ログイン名
     * @return string|null 自動で作ったパスワード。ログイン名がなければnull
     */
    public function resetPassword(string $loginName): ?string {
        $user = $this->users->findByLoginName(strtolower($loginName));
        if ($user === null) {
            return null;
        }

        $password = $this->randomPassword();
        $this->users->savePassword($user['id'], AuthService::hash($password));

        return $password;
    }

    /**
     * 推測できないパスワードを作る。手で写すので、0とo、1とlのような紛らわしい文字は使わない。
     *
     * @return string 12文字のパスワード
     */
    private function randomPassword(): string {
        return (new Randomizer())->getBytesFromString('abcdefghjkmnpqrstuvwxyz23456789', 12);
    }
}
