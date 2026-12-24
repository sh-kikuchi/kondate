<?php

namespace app\services;

/**
 * Class StatusService
 *
 * Reports whether the AI can be used.
 *
 * Does not extend app\aura\Service, which connects to the database on
 * construction: the status must be available even when the database is down.
 */
class StatusService {
    /**
     * @return array{ai_available: bool, ai_unavailable_reason: ?string}
     */
    public function aiStatus(): array {
        $available = trim($_ENV['AI_API_KEY'] ?? '') !== '';

        return [
            'ai_available' => $available,
            'ai_unavailable_reason' => $available ? null : 'AIは未設定です',
        ];
    }
}
