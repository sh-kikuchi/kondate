<?php

namespace app\services;

use app\generators\RecipeGeneratorFactory;

/**
 * AIが使えるかを調べる。
 *
 * ghostphp\aura\Service は継承しない。継承すると組み立てるときにDBへつなぎ、
 * DBが止まっていると状態も返せなくなるため。
 */
class StatusService {
    /**
     * AIが使えるかと、使えない理由、偽物のAIかを返す。
     *
     * @return array{ai_available: bool, ai_unavailable_reason: ?string, ai_is_fake: bool} 使えるとき、理由はnull
     */
    public function aiStatus(): array {
        $isFake = RecipeGeneratorFactory::usesFake();
        $available = $isFake || RecipeGeneratorFactory::usesGemini();

        return [
            'ai_available' => $available,
            'ai_unavailable_reason' => $available ? null : 'AIは未設定です',
            'ai_is_fake' => $isFake,
        ];
    }
}
