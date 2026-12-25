<?php

namespace app\services;

/**
 * AIが使えるかを調べる。
 *
 * app\aura\Service は継承しない。継承すると組み立てるときにDBへつなぎ、
 * DBが止まっていると状態も返せなくなるため。
 */
class StatusService {
    /**
     * AIが使えるかと、使えない理由を返す。
     *
     * @return array{ai_available: bool, ai_unavailable_reason: ?string} 使えるとき、理由はnull
     */
    public function aiStatus(): array {
        $available = trim($_ENV['AI_API_KEY'] ?? '') !== '';

        return [
            'ai_available' => $available,
            'ai_unavailable_reason' => $available ? null : 'AIは未設定です',
        ];
    }
}
