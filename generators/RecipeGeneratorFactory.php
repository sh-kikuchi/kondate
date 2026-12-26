<?php

namespace app\generators;

/**
 * 設定を見て、使う考える役を選ぶ。
 */
class RecipeGeneratorFactory {
    /**
     * 考える役を作る。本物のAIは、T11で足す。
     *
     * @return RecipeGenerator|null AIが未設定ならnull
     */
    public function create(): ?RecipeGenerator {
        if (!self::usesFake()) {
            return null;
        }

        $answers = trim($_ENV['AI_FAKE_ANSWERS'] ?? '');
        return $answers === ''
            ? new FakeRecipeGenerator()
            : new FakeRecipeGenerator(array_map(trim(...), explode(',', $answers)));
    }

    /**
     * 偽物のAIを使う設定かを調べる。はっきり選んだときだけ使う。
     *
     * @return bool 使うならtrue
     */
    public static function usesFake(): bool {
        return ($_ENV['AI_PROVIDER'] ?? '') === 'fake';
    }
}
