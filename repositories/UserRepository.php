<?php

namespace app\repositories;

use ghostphp\aura\Repository;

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

    /**
     * パスワードを確かめる前に、間違えた回数を1つ増やす。上限に達したら、時間を決めて止める。
     *
     * 確かめたあとに数えると、同時にたくさん送られたとき、上限を超えて試せてしまう。
     * 時刻は、PHPとの時差で狂わないよう、DBの時計だけを使う。
     *
     * @param string $loginName ログイン名（小文字）
     * @param int $limit 止めるまでの回数
     * @param int $minutes 止める時間（分）
     * @return bool 確かめてよければtrue。止まっているか、ログイン名がなければfalse
     */
    public function startAttempt(string $loginName, int $limit, int $minutes): bool {
        // SETは左から順に効く。locked_until の計算には、増やしたあとの回数が使われる
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET failed_count = IF(locked_until IS NULL, failed_count + 1, 1),
                 locked_until = IF(failed_count >= ?, NOW() + INTERVAL ? MINUTE, NULL)
             WHERE login_name = ? AND (locked_until IS NULL OR locked_until <= NOW())'
        );
        $stmt->execute([$limit, $minutes, $loginName]);

        return $stmt->rowCount() === 1;
    }

    /**
     * 間違えた回数を0に戻し、停止を解く。
     *
     * @param int $id 使う人のID
     * @return void
     */
    public function clearFailures(int $id): void {
        $this->update($id, ['failed_count' => 0, 'locked_until' => null]);
    }

    /**
     * パスワードのハッシュを保存する。間違えた回数も0に戻す。
     *
     * @param int $id 使う人のID
     * @param string $hash パスワードのハッシュ
     * @return void
     */
    public function savePassword(int $id, string $hash): void {
        $this->update($id, ['password_hash' => $hash, 'failed_count' => 0, 'locked_until' => null]);
    }
}
