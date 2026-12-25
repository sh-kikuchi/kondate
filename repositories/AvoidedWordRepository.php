<?php

namespace app\repositories;

use app\aura\Repository;

/**
 * 避けたい食材ごとの言葉（avoided_words）を読み書きする。
 */
class AvoidedWordRepository extends Repository {
    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('avoided_words');
    }

    /**
     * すべての言葉を、登録した順に返す。
     *
     * @return array<int, array{id: int, avoided_ingredient_id: int, word: string, verdict: string}>
     */
    public function listAll(): array {
        return $this->builder()->select('id', 'avoided_ingredient_id', 'word', 'verdict')->orderBy('id')->get();
    }

    /**
     * 言葉を保存する。同じ避けたい食材に同じ言葉があれば、答えを上書きする。
     *
     * @param int $avoidedIngredientId 避けたい食材のID
     * @param string $word 言葉
     * @param string $verdict 答え（ok：使える、ng：避ける）
     * @return void
     */
    public function save(int $avoidedIngredientId, string $word, string $verdict): void {
        $existing = $this->builder()
            ->where('avoided_ingredient_id', $avoidedIngredientId)
            ->where('word', $word)
            ->first();

        $existing === null
            ? $this->create(['avoided_ingredient_id' => $avoidedIngredientId, 'word' => $word, 'verdict' => $verdict])
            : $this->update($existing['id'], ['verdict' => $verdict]);
    }
}
