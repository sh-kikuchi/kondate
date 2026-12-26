<?php

namespace app\repositories;

use app\aura\Repository;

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
     * AIを呼んだ記録を、1回につき1行残す。
     *
     * @param int $userId 使う人のID
     * @param string $purpose 何のために呼んだか（quick_dishなど）
     * @param string $provider どのAIを呼んだか
     * @param string[] $results 1回ごとの結果。呼んだ順
     * @return void
     */
    public function addCalls(int $userId, string $purpose, string $provider, array $results): void {
        $this->bulkInsert(array_map(
            fn (string $result) => ['user_id' => $userId, 'purpose' => $purpose, 'provider' => $provider, 'result' => $result],
            $results
        ));
    }
}
