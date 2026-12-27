<?php

namespace app\repositories;

use RuntimeException;
use ghostphp\aura\Repository;

/**
 * AIを呼んだ記録（llm_logs）を読み書きする。
 */
class LlmLogRepository extends Repository {
    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('llm_logs');
    }

    /**
     * 回数を数えて枠を取る間、ほかの依頼を待たせる。終わったら unlock() を呼ぶ。
     *
     * @return void
     * @throws RuntimeException 10秒待っても順番が回ってこないとき
     */
    public function lock(): void {
        if ((int)$this->query("SELECT GET_LOCK('kondate_ai_calls', 10) AS got", [], false)['got'] !== 1) {
            throw new RuntimeException('Could not get the lock for AI calls.');
        }
    }

    /**
     * 待たせていた依頼を進める。
     *
     * @return void
     */
    public function unlock(): void {
        $this->query("SELECT RELEASE_LOCK('kondate_ai_calls')");
    }

    /**
     * これから呼ぶ1回分の記録を作る。結果は、終わるまで calling にしておく。
     *
     * @param int $userId 使う人のID
     * @param string $purpose 何のために呼ぶか（quick_dishなど）
     * @param string $provider どのAIを呼ぶか
     * @return int 記録のID
     */
    public function start(int $userId, string $purpose, string $provider): int {
        $this->create(['user_id' => $userId, 'purpose' => $purpose, 'provider' => $provider, 'result' => 'calling']);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * 呼んだ結果と使用量を書き込む。
     *
     * @param int $id 記録のID
     * @param string $result 結果
     * @param array{input: int, output: int}|null $usage 使用量。分からなければnull
     * @return void
     */
    public function finish(int $id, string $result, ?array $usage): void {
        $this->update($id, [
            'result' => $result,
            'input_tokens' => $usage['input'] ?? null,
            'output_tokens' => $usage['output'] ?? null,
        ]);
    }

    /**
     * 使わなかった記録を消す。
     *
     * @param int[] $ids 記録のID
     * @return void
     */
    public function deleteCalls(array $ids): void {
        $this->builder()->whereIn('id', $ids)->delete();
    }

    /**
     * 今日AIを呼んだ回数を数える。日付は、記録した時刻と同じDBの時計で決める。
     *
     * @param string $provider どのAIか
     * @param int|null $userId 使う人のID。nullなら全員
     * @return int 回数
     */
    public function countToday(string $provider, ?int $userId = null): int {
        $sql = 'SELECT COUNT(*) AS calls FROM llm_logs WHERE created_at >= CURDATE() AND provider = ?';
        $row = $userId === null
            ? $this->query($sql, [$provider], false)
            : $this->query("{$sql} AND user_id = ?", [$provider, $userId], false);

        return (int)$row['calls'];
    }
}
