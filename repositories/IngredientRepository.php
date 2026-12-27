<?php

namespace app\repositories;

use ghostphp\aura\Repository;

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
     * 常備品に足すか、常備品から外す。
     *
     * 外すときは行を消さない。値段を残し、初期データが入り直すのも防ぐため。
     *
     * @param int $userId 使う人のID
     * @param string $name 食材名
     * @param bool $isStaple 足すならtrue、外すならfalse
     * @return bool 変えたらtrue。外す食材が見つからなければfalse
     */
    public function saveStaple(int $userId, string $name, bool $isStaple): bool {
        $existing = $this->builder()->where('user_id', $userId)->where('name', $name)->first();

        if ($existing !== null) {
            return $this->update($existing['id'], ['is_staple' => (int)$isStaple]);
        }

        return $isStaple && $this->create(['user_id' => $userId, 'name' => $name, 'is_staple' => 1]);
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
