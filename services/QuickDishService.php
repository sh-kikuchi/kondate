<?php

namespace app\services;

use Throwable;
use ghostphp\aura\Service;
use app\checks\CheckResult;
use app\generators\RecipeConditions;
use app\generators\RecipeGeneratorFactory;
use app\repositories\IngredientRepository;
use app\repositories\RecipeRepository;

/**
 * とっさの一品の案を作り、保存する。
 */
class QuickDishService extends Service {
    /**
     * @param RecipeGeneratorFactory $generators 考える役を選ぶ役
     * @param RecipeSuggestionService $suggestions 案を作らせ、検査に通す処理
     * @param AvoidedIngredientService $avoided 避けたい食材の処理
     * @param IngredientRepository $ingredients 常備品のDB操作
     * @param RecipeRepository $recipes レシピのDB操作
     * @param AiCallService $calls AIを呼ぶ回数を抑え、記録する処理
     */
    public function __construct(
        private RecipeGeneratorFactory $generators,
        private RecipeSuggestionService $suggestions,
        private AvoidedIngredientService $avoided,
        private IngredientRepository $ingredients,
        private RecipeRepository $recipes,
        private AiCallService $calls
    ) {
        parent::__construct();
    }

    /**
     * 案を作って保存する。
     *
     * @param int $userId 使う人のID
     * @param string[] $onHand 手元の食材の名前
     * @param string $difficulty 難易度（simple：シンプル、normal：ふつう）
     * @return array{recipes: array, failure: ?string, reasons: string[]}
     *     保存した案の要約、案がないときの種類（AI_UNAVAILABLE、LIMIT、NO_RECIPE、TIMEOUT、NETWORK、BUSY、REFUSED）と理由
     * @throws Throwable 保存に失敗したとき
     */
    public function suggest(int $userId, array $onHand, string $difficulty): array {
        $generator = $this->generators->create();
        if ($generator === null) {
            return ['recipes' => [], 'failure' => 'AI_UNAVAILABLE', 'reasons' => ['AIは未設定です。']];
        }

        ['ids' => $ids, 'reason' => $limitReason] = $this->calls->reserve(
            $userId, 'quick_dish', $generator->provider(), RecipeSuggestionService::MAX_ATTEMPTS
        );
        if ($ids === []) {
            return ['recipes' => [], 'failure' => 'LIMIT', 'reasons' => [$limitReason]];
        }

        $avoided = $this->avoided->list($userId);
        $result = $this->suggestions->suggest($generator, new RecipeConditions(
            $onHand,
            $this->ingredients->stapleNames($userId),
            $difficulty,
            $avoided
        ), count($ids));
        // 案の保存に失敗しても、AIを呼んだ回数は残す
        $this->calls->finish($ids, $result['calls'], $result['usages']);

        // 上限のせいで作り直せなかったときは、条件を変えても無駄なので、上限の理由を先に出す
        if ($result['failure'] === 'NO_RECIPE' && $limitReason !== null && count($result['calls']) === count($ids)) {
            return ['recipes' => [], 'failure' => 'LIMIT', 'reasons' => [$limitReason, ...$result['reasons']]];
        }

        return [
            'recipes' => $this->save($userId, $difficulty, $result['suggestions'], AvoidedIngredientService::hasAllergy($avoided)),
            'failure' => $result['failure'],
            'reasons' => $result['reasons'],
        ];
    }

    /**
     * 案をまとめて保存し、古い案を片付ける。途中で失敗したら、どちらも取り消す。
     *
     * @param int $userId 使う人のID
     * @param string $difficulty 難易度
     * @param array $suggestions 検査を通った案と、検査の結果
     * @param bool $hasAllergy アレルギーの登録があるか
     * @return array 案の要約
     * @throws Throwable 保存に失敗したとき
     */
    private function save(int $userId, string $difficulty, array $suggestions, bool $hasAllergy): array {
        $this->beginTransaction();
        try {
            $this->recipes->deleteOldDrafts($userId);
            $saved = array_map(fn (array $suggestion) => $this->summary(
                $this->recipes->createDraft($userId, $difficulty, $suggestion['recipe']),
                $suggestion['recipe'],
                $suggestion['check'],
                $hasAllergy
            ), $suggestions);
            $this->commit();
            return $saved;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * 案の要約を作る。要確認の案は、料理名と質問だけにする（F2-11）。
     *
     * @param int $id レシピのID
     * @param array $recipe 案
     * @param CheckResult $check 検査の結果
     * @param bool $hasAllergy アレルギーの登録があるか
     * @return array 要約。食材と手順は GET api/recipe で返す
     */
    private function summary(int $id, array $recipe, CheckResult $check, bool $hasAllergy): array {
        return [
            'id' => $id,
            'title' => $recipe['title'],
            'status' => $check->status,
            'has_allergy' => $hasAllergy,
            ...($check->status === CheckResult::OK ? ['minutes' => $recipe['minutes']] : ['questions' => $check->reasons]),
        ];
    }
}
