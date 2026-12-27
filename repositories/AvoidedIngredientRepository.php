<?php

namespace app\repositories;

use ghostphp\aura\Repository;

/**
 * 避けたい食材（avoided_ingredients）を読み書きする。
 */
class AvoidedIngredientRepository extends Repository {
    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('avoided_ingredients');
    }

    /**
     * 使う人の避けたい食材を、登録した順に返す。
     *
     * @param int $userId 使う人のID
     * @return array<int, array{id: int, name: string, kind: string}>
     */
    public function listByUser(int $userId): array {
        return $this->builder()->select('id', 'name', 'kind')->where('user_id', $userId)->orderBy('id')->get();
    }

    /**
     * 使う人の避けたい食材を、IDで1件探す。
     *
     * @param int $userId 使う人のID
     * @param int $id 避けたい食材のID
     * @return array|null 見つからないか、他の人のものならnull
     */
    public function findOwned(int $userId, int $id): ?array {
        return $this->builder()->where('user_id', $userId)->where('id', $id)->first();
    }

    /**
     * 使う人の避けたい食材を、名前で1件探す。
     *
     * @param int $userId 使う人のID
     * @param string $name 食材名
     * @return array|null 見つからなければnull
     */
    public function findByName(int $userId, string $name): ?array {
        return $this->builder()->where('user_id', $userId)->where('name', $name)->first();
    }
}
