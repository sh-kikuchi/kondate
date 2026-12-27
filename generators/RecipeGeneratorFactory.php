<?php

namespace app\generators;

use GuzzleHttp\Client;

/**
 * 設定を見て、使う考える役を選ぶ。
 */
class RecipeGeneratorFactory {
    /** @var string AI_MODEL が空のときに使うモデル */
    private const DEFAULT_MODEL = 'gemini-3.8-flash';

    /**
     * 考える役を作る。
     *
     * @return RecipeGenerator|null AIが未設定ならnull
     */
    public function create(): ?RecipeGenerator {
        if (self::usesGemini()) {
            return new ApiRecipeGenerator(
                new Client(),
                trim($_ENV['AI_API_KEY']),
                trim($_ENV['AI_MODEL'] ?? '') ?: self::DEFAULT_MODEL
            );
        }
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

    /**
     * Geminiを使う設定で、キーもあるかを調べる。
     *
     * @return bool 使えるならtrue
     */
    public static function usesGemini(): bool {
        return ($_ENV['AI_PROVIDER'] ?? '') === 'gemini' && trim($_ENV['AI_API_KEY'] ?? '') !== '';
    }
}
