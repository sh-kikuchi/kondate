<?php

namespace app\services;

use RuntimeException;
use app\repositories\LlmLogRepository;

/**
 * AIを呼ぶ回数を1日の上限までに抑え、結果と使用量を記録する。
 *
 * 呼ぶ前に枠を取り、終わったら使わなかった分を返す。
 * 同時に頼まれても、途中で止まっても、上限を超えないようにするため。
 */
class AiCallService {
    /** @var int 1人の1日の上限。設定がないときに使う */
    private const LIMIT_PER_USER = 30;

    /** @var int 全員の合計の1日の上限。設定がないときに使う */
    private const LIMIT_TOTAL = 60;

    /**
     * @param LlmLogRepository $logs AIを呼んだ記録のDB操作
     */
    public function __construct(private LlmLogRepository $logs) {
    }

    /**
     * これから呼ぶ分の枠を取る。残りが足りなければ、残っている分だけ取る。
     *
     * 数えてから取るまでの間に、ほかの人の依頼が割り込まないようにする。
     *
     * @param int $userId 使う人のID
     * @param string $purpose 何のために呼ぶか（quick_dishなど）
     * @param string $provider どのAIを呼ぶか。上限はAIごとに数える
     * @param int $wanted 取りたい数
     * @return array{ids: int[], reason: ?string} 取れた枠のIDと、足りないときの理由
     * @throws RuntimeException 順番が回ってこないとき
     */
    public function reserve(int $userId, string $purpose, string $provider, int $wanted): array {
        $perUser = $this->limit('AI_DAILY_LIMIT_PER_USER', self::LIMIT_PER_USER);
        $total = $this->limit('AI_DAILY_LIMIT_TOTAL', self::LIMIT_TOTAL);

        $this->logs->lock();
        try {
            $leftUser = $perUser - $this->logs->countToday($provider, $userId);
            $leftTotal = $total - $this->logs->countToday($provider);
            $count = max(0, min($wanted, $leftUser, $leftTotal));
            $ids = [];
            for ($i = 0; $i < $count; $i++) {
                $ids[] = $this->logs->start($userId, $purpose, $provider);
            }
        } finally {
            $this->logs->unlock();
        }

        $name = $leftUser <= $leftTotal ? "1人1日{$perUser}回" : "全員で1日{$total}回";
        return [
            'ids' => $ids,
            'reason' => $count < $wanted
                ? "今日AIを呼べる回数（{$name}まで）を使い切りました。明日になると、また使えます。"
                : null,
        ];
    }

    /**
     * 呼んだ分の結果と使用量を記録し、使わなかった枠を返す。
     *
     * @param int[] $ids 取った枠のID
     * @param string[] $results 1回ごとの結果。呼んだ順
     * @param array<int, array{input: int, output: int}|null> $usages 1回ごとの使用量。分からなければnull
     * @return void
     */
    public function finish(array $ids, array $results, array $usages): void {
        foreach ($results as $i => $result) {
            $this->logs->finish($ids[$i], $result, $usages[$i]);
        }
        $this->logs->deleteCalls(array_slice($ids, count($results)));
    }

    /**
     * 設定から上限を読む。0以上の整数でなければ、決めた値を使う。
     *
     * @param string $key 設定の名前
     * @param int $default 設定がないか、読めないときの上限
     * @return int 上限
     */
    private function limit(string $key, int $default): int {
        $value = trim($_ENV[$key] ?? '');
        return ctype_digit($value) ? (int)$value : $default;
    }
}
