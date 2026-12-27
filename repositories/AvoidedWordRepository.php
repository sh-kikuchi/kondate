<?php

namespace app\repositories;

use ghostphp\aura\Repository;
use ghostphp\aura\database\QueryBuilder;

/**
 * 避けたい食材ごとの言葉（avoided_words）を読み書きする。
 *
 * 言葉の持ち主は、避けたい食材の持ち主で決まる。
 */
class AvoidedWordRepository extends Repository {
    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('avoided_words');
    }

    /**
     * 使う人の言葉を、登録した順に返す。
     *
     * @param int $userId 使う人のID
     * @return array<int, array{id: int, avoided_ingredient_id: int, word: string, verdict: string}>
     */
    public function listByUser(int $userId): array {
        return $this->ownedBy($userId)->orderBy('avoided_words.id')->get();
    }

    /**
     * 使う人の言葉を、IDで1つ探す。
     *
     * @param int $userId 使う人のID
     * @param int $id 言葉のID
     * @return array|null 見つからないか、他の人のものならnull
     */
    public function findOwned(int $userId, int $id): ?array {
        return $this->ownedBy($userId)->where('avoided_words.id', $id)->first();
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

    /**
     * 使う人の言葉だけに絞ったクエリを作る。
     *
     * @param int $userId 使う人のID
     * @return QueryBuilder 絞り込んだクエリ
     */
    private function ownedBy(int $userId): QueryBuilder {
        return $this->builder()
            ->select('avoided_words.id', 'avoided_words.avoided_ingredient_id', 'avoided_words.word', 'avoided_words.verdict')
            ->join('avoided_ingredients', 'avoided_words.avoided_ingredient_id', 'avoided_ingredients.id')
            ->where('avoided_ingredients.user_id', $userId);
    }
}
