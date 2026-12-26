<?php

use app\aura\database\DataBaseConnect;

/**
 * 常備品の初期データを、食材が1件もない人にだけ入れる。
 *
 * もう一度流しても、自分で変えた内容や消した常備品は戻らない。
 */
class IngredientsSeeder {
    /**
     * @var string[] 常備品の名前
     */
    private const STAPLES = ['塩', '砂糖', '醤油', '味噌', '酒', 'みりん', '酢', 'サラダ油', 'こしょう'];

    /**
     * 食材が1件もない人それぞれに、常備品を登録する。
     *
     * @return void
     */
    public function seed(): void {
        $pdo = (new DataBaseConnect())->getPDO();
        $userIds = $pdo->query('SELECT id FROM users WHERE id NOT IN (SELECT user_id FROM ingredients)')
            ->fetchAll(PDO::FETCH_COLUMN);

        // 途中で失敗して一部だけ残ると、次から入らなくなるので、1人分を1つのSQLで入れる
        $rows = implode(', ', array_fill(0, count(self::STAPLES), '(?, ?, 1)'));
        $stmt = $pdo->prepare("INSERT INTO ingredients (user_id, name, is_staple) VALUES {$rows}");

        foreach ($userIds as $userId) {
            $stmt->execute(array_merge(...array_map(fn (string $name) => [$userId, $name], self::STAPLES)));
        }
    }
}
