<?php

namespace app\repositories;

use ghostphp\aura\Repository;
use ghostphp\aura\database\QueryBuilder;

/**
 * レシピ（recipes）を、食材と手順も一緒に読み書きする。
 */
class RecipeRepository extends Repository {
    /** @var int 保存していない案を残す日数 */
    private const DRAFT_DAYS = 30;

    /**
     * 使うテーブルを決める。
     */
    public function __construct() {
        parent::__construct('recipes');
    }

    /**
     * AIの案を保存する。3つのテーブルに書くので、トランザクションの中で呼ぶ。
     *
     * @param int $userId 使う人のID
     * @param string $difficulty 難易度（simple：シンプル、normal：ふつう）
     * @param array $recipe 検査を通った案
     * @return int レシピのID
     */
    public function createDraft(int $userId, string $difficulty, array $recipe): int {
        $this->create([
            'user_id' => $userId,
            'type' => 'ai',
            'title' => $recipe['title'],
            'difficulty' => $difficulty,
            'minutes' => $recipe['minutes'],
        ]);
        $id = (int)$this->pdo->lastInsertId();

        (new QueryBuilder($this->pdo, 'recipe_ingredients'))->insertMany(array_map(
            fn (array $item) => ['recipe_id' => $id, ...$item],
            $recipe['ingredients']
        ));
        (new QueryBuilder($this->pdo, 'recipe_steps'))->insertMany(array_map(
            fn (int $index, ?string $body) => ['recipe_id' => $id, 'step_no' => $index + 1, 'body' => $body],
            array_keys($recipe['steps']),
            $recipe['steps']
        ));

        return $id;
    }

    /**
     * 使う人の、保存しないまま30日を過ぎた案を消す。食材と手順も、外部キーで一緒に消える。
     *
     * PHPとDBでは時計の時差が違うことがあるので、期限はDBの時計で計算する。
     *
     * @param int $userId 使う人のID
     * @return void
     */
    public function deleteOldDrafts(int $userId): void {
        $this->pdo->prepare(
            'DELETE FROM recipes WHERE user_id = ? AND is_saved = 0 AND created_at < NOW() - INTERVAL ' . self::DRAFT_DAYS . ' DAY'
        )->execute([$userId]);
    }

    /**
     * 使う人のレシピを、食材と手順も一緒に1件探す。
     *
     * @param int $userId 使う人のID
     * @param int $id レシピのID
     * @return array|null 見つからないか、他の人のものならnull
     */
    public function findWithDetails(int $userId, int $id): ?array {
        $recipe = $this->builder()->where('user_id', $userId)->where('id', $id)->first();
        if ($recipe === null) {
            return null;
        }

        $ingredients = (new QueryBuilder($this->pdo, 'recipe_ingredients'))
            ->select('name', 'quantity', 'unit')->where('recipe_id', $id)->orderBy('id')->get();
        $steps = (new QueryBuilder($this->pdo, 'recipe_steps'))
            ->select('body')->where('recipe_id', $id)->orderBy('step_no')->get();

        return [
            ...$recipe,
            // DECIMALは "200.00" のような文字で届くので、数字に戻す
            'ingredients' => array_map(fn (array $item) => [
                ...$item,
                'quantity' => $item['quantity'] === null ? null : (float)$item['quantity'],
            ], $ingredients),
            'steps' => array_column($steps, 'body'),
        ];
    }
}
