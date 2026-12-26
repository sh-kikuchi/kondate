<?php

namespace app\services;

use app\checks\AvoidedIngredientCheck;
use app\checks\CheckResult;
use app\repositories\IngredientRepository;

/**
 * 常備品を管理する。
 */
class StapleService {
    /**
     * @param IngredientRepository $ingredients 常備品のDB操作
     * @param AvoidedIngredientService $avoided 避けたい食材の処理
     */
    public function __construct(private IngredientRepository $ingredients, private AvoidedIngredientService $avoided) {
    }

    /**
     * 常備品の一覧を返す。
     *
     * @param int $userId 使う人のID
     * @return string[] 名前。登録した順
     */
    public function list(int $userId): array {
        return $this->ingredients->stapleNames($userId);
    }

    /**
     * 常備品に足すか、常備品から外す。
     *
     * @param int $userId 使う人のID
     * @param string $name 食材名
     * @param bool $isStaple 足すならtrue、外すならfalse
     * @return string[]|null 変えたあとの一覧。外す食材が見つからなければnull
     */
    public function save(int $userId, string $name, bool $isStaple): ?array {
        return $this->ingredients->saveStaple($userId, $name, $isStaple) ? $this->list($userId) : null;
    }

    /**
     * アレルギーがあっても使えるか、まだ答えていない常備品の質問を返す（F2-10）。
     *
     * 避けたい食材と常備品の組を、1つずつ検査に通す。まとめて通すと、どれかが ng のときに質問が返らないため。
     *
     * @param int $userId 使う人のID
     * @return array<int, array{message: string, ingredient: string, avoided_ingredient_id: int}> 質問
     */
    public function questions(int $userId): array {
        $staples = $this->list($userId);
        $questions = [];

        foreach ($this->avoided->list($userId) as $avoided) {
            $check = new AvoidedIngredientCheck([$avoided]);
            foreach ($staples as $name) {
                $result = $check->check(['title' => '', 'ingredients' => [['name' => $name]], 'steps' => []]);
                if ($result->status === CheckResult::NEEDS_CHECK) {
                    array_push($questions, ...$result->reasons);
                }
            }
        }

        return $questions;
    }
}
