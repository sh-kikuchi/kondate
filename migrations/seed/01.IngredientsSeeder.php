<?php

use app\aura\database\DataBaseConnect;

/**
 * 常備品の初期データを入れる。
 *
 * すでにある行は変えないので、もう一度流しても、自分で変えた内容は戻らない。
 */
class IngredientsSeeder {
    /**
     * @var string[] 常備品の名前
     */
    private const STAPLES = ['塩', '砂糖', '醤油', '味噌', '酒', 'みりん', '酢', 'サラダ油', 'こしょう'];

    /**
     * 常備品を登録する。
     *
     * @return void
     */
    public function seed(): void {
        $stmt = (new DataBaseConnect())->getPDO()->prepare(
            'INSERT INTO ingredients (name, is_staple) VALUES (?, 1) ON DUPLICATE KEY UPDATE id = id'
        );

        foreach (self::STAPLES as $name) {
            $stmt->execute([$name]);
        }
    }
}
