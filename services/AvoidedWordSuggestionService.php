<?php

namespace app\services;

use app\generators\GeneratorException;
use app\generators\RecipeGeneratorFactory;
use app\requests\AvoidedWordRequest;

/**
 * 避ける言葉の案を、AIに出させる。
 *
 * 案を返すだけで、登録はしない。どれを避けるかは、必ず本人が選ぶため。
 */
class AvoidedWordSuggestionService {
    /** @var int 返す言葉の数の上限 */
    private const MAX_WORDS = 20;

    /** @var int 言葉の長さの上限。これより長いものは、食材名ではなく文とみなす */
    private const MAX_LENGTH = 20;

    /**
     * @param RecipeGeneratorFactory $generators 考える役を選ぶ役
     * @param AvoidedIngredientService $avoided 避けたい食材の処理
     * @param AiCallService $calls AIを呼ぶ回数を抑え、記録する処理
     */
    public function __construct(
        private RecipeGeneratorFactory $generators,
        private AvoidedIngredientService $avoided,
        private AiCallService $calls
    ) {
    }

    /**
     * 案を出す。
     *
     * @param int $userId 使う人のID
     * @param int $id 避けたい食材のID
     * @return array{words: string[], failure: ?string, reasons: string[]}|null
     *     まだ登録していない言葉、失敗の種類（UNREADABLEなど）と理由。避けたい食材が見つからなければnull
     */
    public function suggest(int $userId, int $id): ?array {
        $item = array_find($this->avoided->list($userId), fn (array $row) => $row['id'] === $id);
        if ($item === null) {
            return null;
        }

        $generator = $this->generators->create();
        if ($generator === null) {
            return $this->failure('AI_UNAVAILABLE', 'AIは未設定です。');
        }
        ['ids' => $ids, 'reason' => $limitReason] = $this->calls->reserve($userId, 'avoided_words', $generator->provider(), 1);
        if ($ids === []) {
            return $this->failure('LIMIT', $limitReason);
        }

        try {
            $words = json_decode($generator->suggestWords($item['name']), true);
        } catch (GeneratorException $e) {
            $this->calls->finish($ids, [strtolower($e->failure)], [null]);
            return $this->failure($e->failure, $e->getMessage());
        }

        $words = is_array($words) ? $words['words'] ?? null : null;
        $this->calls->finish($ids, [is_array($words) ? 'ok' : 'unreadable'], [$generator->lastUsage()]);

        return is_array($words)
            ? ['words' => $this->usable($words, array_column($item['words'], 'word')), 'failure' => null, 'reasons' => []]
            : $this->failure('UNREADABLE', 'AIの答えを読み取れませんでした。もう一度試してください。');
    }

    /**
     * AIの答えを調べ、言葉として使えて、まだ登録していないものだけを残す。
     *
     * @param array $words AIの答え
     * @param string[] $registered 登録済みの言葉
     * @return string[] 残った言葉
     */
    private function usable(array $words, array $registered): array {
        $words = array_map(mb_trim(...), array_filter($words, AvoidedWordRequest::isWord(...)));
        $words = array_filter($words, fn (string $word) => mb_strlen($word) <= self::MAX_LENGTH);

        return array_slice(array_values(array_unique(array_diff($words, $registered))), 0, self::MAX_WORDS);
    }

    /**
     * 失敗の結果を作る。
     *
     * @param string $failure 失敗の種類
     * @param string $reason 画面に出す理由
     * @return array 結果
     */
    private function failure(string $failure, string $reason): array {
        return ['words' => [], 'failure' => $failure, 'reasons' => [$reason]];
    }
}
