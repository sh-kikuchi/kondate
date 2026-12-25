<?php

use app\aura\database\DataBaseConnect;

/**
 * Class IngredientsSeeder
 *
 * Adds the staples. Rows that already exist are left as they are,
 * so running it again does not undo the user's changes.
 */
class IngredientsSeeder {
    private const STAPLES = ['塩', '砂糖', '醤油', '味噌', '酒', 'みりん', '酢', 'サラダ油', 'こしょう'];

    public function seed(): void {
        $stmt = (new DataBaseConnect())->getPDO()->prepare(
            'INSERT INTO ingredients (name, is_staple) VALUES (?, 1) ON DUPLICATE KEY UPDATE id = id'
        );

        foreach (self::STAPLES as $name) {
            $stmt->execute([$name]);
        }
    }
}
