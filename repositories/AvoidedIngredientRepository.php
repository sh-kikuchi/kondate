<?php

namespace app\repositories;

use app\aura\Repository;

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
     * すべての避けたい食材を、登録した順に返す。
     *
     * @return array<int, array{id: int, name: string, kind: string}>
     */
    public function listAll(): array {
        return $this->builder()->select('id', 'name', 'kind')->orderBy('id')->get();
    }
}
