<?php

use ghostphp\aura\database\DataBaseConnect;
use app\repositories\IngredientRepository;

/**
 * 常備品の初期データを、食材が1件もない人にだけ入れる。
 *
 * もう一度流しても、自分で変えた内容や消した常備品は戻らない。
 */
class IngredientsSeeder {
    /**
     * 食材が1件もない人それぞれに、常備品を登録する。
     *
     * @return void
     */
    public function seed(): void {
        $userIds = (new DataBaseConnect())->getPDO()
            ->query('SELECT id FROM users WHERE id NOT IN (SELECT user_id FROM ingredients)')
            ->fetchAll(PDO::FETCH_COLUMN);
        $ingredients = new IngredientRepository();

        foreach ($userIds as $userId) {
            $ingredients->addStaples($userId);
        }
    }
}
