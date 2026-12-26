<?php

namespace app\repositories;

use app\aura\Repository;

/**
 * 常備品と値段の一覧（ingredients）を読み書きする。
 */
class IngredientRepository extends Repository {
    /**
     * @var string[] 最初から入れておく常備品の名前
     */
    private const STAPLES = ['塩', '砂糖', '醤油', '味噌', '酒', 'みりん', '酢', 'サラダ油', 'こしょう'];

    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('ingredients');
    }

    /**
     * 使う人の常備品の名前を返す。
     *
     * @param int $userId 使う人のID
     * @return string[] 常備品の名前。登録した順
     */
    public function stapleNames(int $userId): array {
        return array_column(
            $this->builder()->select('name')->where('user_id', $userId)->where('is_staple', 1)->orderBy('id')->get(),
            'name'
        );
    }

    /**
     * 常備品を、1人分まとめて登録する。1つのSQLで入れるので、一部だけ残ることはない。
     *
     * @param int $userId 使う人のID
     * @return void
     */
    public function addStaples(int $userId): void {
        $this->bulkInsert(array_map(
            fn (string $name) => ['user_id' => $userId, 'name' => $name, 'is_staple' => 1],
            self::STAPLES
        ));
    }
}
