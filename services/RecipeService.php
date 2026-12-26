<?php

namespace app\services;

use app\checks\AvoidedIngredientCheck;
use app\checks\CheckResult;
use app\repositories\RecipeRepository;

/**
 * 保存されているレシピを見せる。
 */
class RecipeService {
    /**
     * @param RecipeRepository $recipes レシピのDB操作
     * @param AvoidedIngredientService $avoided 避けたい食材の処理
     */
    public function __construct(private RecipeRepository $recipes, private AvoidedIngredientService $avoided) {
    }

    /**
     * レシピを1件、今の登録で避けたい食材を調べ直してから返す。
     *
     * 作ったあとに答えや登録が変わるので、保存したときの結果は使わない。AIは呼ばない。
     * ほかの検査の結果は変わらないので、調べ直さない。
     *
     * @param int $userId 使う人のID
     * @param int $id レシピのID
     * @return array|null レシピ。食材と手順が入るのは status が ok のときだけ。見つからないか、他の人のものならnull
     */
    public function show(int $userId, int $id): ?array {
        $recipe = $this->recipes->findWithDetails($userId, $id);
        if ($recipe === null) {
            return null;
        }

        $avoided = $this->avoided->list($userId);
        $check = (new AvoidedIngredientCheck($avoided))->check($recipe);

        return [
            'id' => $recipe['id'],
            'type' => $recipe['type'],
            'title' => $recipe['title'],
            'status' => $check->status,
            'has_allergy' => AvoidedIngredientService::hasAllergy($avoided),
            ...match ($check->status) {
                CheckResult::OK => [
                    'difficulty' => $recipe['difficulty'],
                    'minutes' => $recipe['minutes'],
                    'ingredients' => $recipe['ingredients'],
                    'steps' => $recipe['steps'],
                ],
                CheckResult::NEEDS_CHECK => ['questions' => $check->reasons],
                CheckResult::NG => ['reasons' => array_column($check->reasons, 'message')],
            },
        ];
    }
}
