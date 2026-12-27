<?php

namespace app\services;

use Throwable;
use ghostphp\aura\Service;
use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;

/**
 * 避けたい食材と、それぞれの「使える」「避ける」の言葉を管理する。
 *
 * データは人ごとに分ける。他の人のものは、ないものとして扱う。
 */
class AvoidedIngredientService extends Service {
    /**
     * @param AvoidedIngredientRepository $ingredients 避けたい食材のDB操作
     * @param AvoidedWordRepository $words 言葉のDB操作
     */
    public function __construct(
        private AvoidedIngredientRepository $ingredients,
        private AvoidedWordRepository $words
    ) {
        parent::__construct();
    }

    /**
     * 避けたい食材の一覧を、それぞれの言葉と一緒に返す。
     *
     * @param int $userId 使う人のID
     * @return array<int, array{id: int, name: string, kind: string, words: array}> 登録した順
     */
    public function list(int $userId): array {
        $wordsById = [];
        foreach ($this->words->listByUser($userId) as $word) {
            $id = $word['avoided_ingredient_id'];
            unset($word['avoided_ingredient_id']);
            $wordsById[$id][] = $word;
        }

        return array_map(
            fn (array $row) => [...$row, 'words' => $wordsById[$row['id']] ?? []],
            $this->ingredients->listByUser($userId)
        );
    }

    /**
     * アレルギーの登録があるかを調べる。原材料表示の確認をうながすのに使う（F2-9）。
     *
     * @param array $avoidedIngredients 避けたい食材（list() の形）
     * @return bool あればtrue
     */
    public static function hasAllergy(array $avoidedIngredients): bool {
        return in_array('allergy', array_column($avoidedIngredients, 'kind'), true);
    }

    /**
     * 避けたい食材を登録し、その名前を「避ける言葉」にも入れる。
     *
     * 判定に使うのは言葉だけなので、名前を入れないと、好き嫌いは登録しても避けられない。
     *
     * @param int $userId 使う人のID
     * @param string $name 食材名
     * @param string $kind 種類（allergy：アレルギー、dislike：好き嫌い）
     * @return array|null 登録した食材。同じ名前がすでにあればnull
     */
    public function add(int $userId, string $name, string $kind): ?array {
        if ($this->ingredients->findByName($userId, $name) !== null) {
            return null;
        }

        return $this->transaction(function () use ($userId, $name, $kind) {
            $this->ingredients->create(['user_id' => $userId, 'name' => $name, 'kind' => $kind]);
            $id = $this->ingredients->findByName($userId, $name)['id'];
            $this->words->save($id, $name, 'ng');

            return $this->find($userId, $id);
        });
    }

    /**
     * 避けたい食材を、言葉と一緒に削除する。
     *
     * 言葉は、DBの外部キー（ON DELETE CASCADE）で消える。
     *
     * @param int $userId 使う人のID
     * @param int $id 避けたい食材のID
     * @return bool 削除したらtrue、見つからなければfalse
     */
    public function remove(int $userId, int $id): bool {
        return $this->ingredients->findOwned($userId, $id) !== null && $this->ingredients->delete($id);
    }

    /**
     * 言葉をまとめて保存する。同じ言葉があれば、答えを上書きする。
     *
     * 途中で失敗したら、1つも保存しない。
     *
     * @param int $userId 使う人のID
     * @param int $id 避けたい食材のID
     * @param array<int, array{word: string, verdict: string}> $words 言葉と答え（ok：使える、ng：避ける）
     * @return array|null 保存後の食材。見つからなければnull
     * @throws Throwable 保存に失敗したとき
     */
    public function saveWords(int $userId, int $id, array $words): ?array {
        if ($this->ingredients->findOwned($userId, $id) === null) {
            return null;
        }

        return $this->transaction(function () use ($userId, $id, $words) {
            foreach ($words as $word) {
                $this->words->save($id, $word['word'], $word['verdict']);
            }

            return $this->find($userId, $id);
        });
    }

    /**
     * 言葉を1つ削除する。
     *
     * @param int $userId 使う人のID
     * @param int $id 言葉のID
     * @return bool 削除したらtrue、見つからなければfalse
     */
    public function removeWord(int $userId, int $id): bool {
        return $this->words->findOwned($userId, $id) !== null && $this->words->delete($id);
    }

    /**
     * 避けたい食材を1件、言葉と一緒に返す。
     *
     * @param int $userId 使う人のID
     * @param int $id 避けたい食材のID
     * @return array|null 見つからなければnull
     */
    private function find(int $userId, int $id): ?array {
        return array_find($this->list($userId), fn (array $row) => $row['id'] === $id);
    }

    /**
     * 処理をまとめて確定する。途中で失敗したら、すべて取り消す。
     *
     * @param callable $work まとめて行う処理
     * @return mixed $work の戻り値
     * @throws Throwable $work が失敗したとき
     */
    private function transaction(callable $work): mixed {
        $this->beginTransaction();
        try {
            $result = $work();
            $this->commit();
            return $result;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
