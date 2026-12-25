<?php

namespace app\repositories;

use app\aura\Repository;

/**
 * 使う人（users）を読み書きする。
 */
class UserRepository extends Repository {
    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('users');
    }

    /**
     * ログイン名で1人を探す。
     *
     * @param string $loginName ログイン名（小文字）
     * @return array|null 見つからなければnull。パスワードのハッシュを含むので、そのまま返さない
     */
    public function findByLoginName(string $loginName): ?array {
        return $this->findByColumn('login_name', $loginName);
    }
}
