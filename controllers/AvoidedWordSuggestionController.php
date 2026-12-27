<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\requests\IdRequest;
use app\services\AvoidedWordSuggestionService;

/**
 * 避ける言葉の案の依頼を受け付ける。
 */
class AvoidedWordSuggestionController extends ApiController {
    /**
     * @param Session $session セッションを始めるために受け取る
     * @param AvoidedWordSuggestionService $service 避ける言葉の案を出す処理
     */
    public function __construct(Session $session, private AvoidedWordSuggestionService $service) {
        parent::__construct($session);
    }

    /**
     * POST api/avoided_words/suggest：案を返す。登録はしない。
     *
     * @param IdRequest $request 検証済みの入力（避けたい食材のID）
     * @return void
     */
    public function create(IdRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $userId = $this->userId();
        $this->releaseSession();
        $result = $this->service->suggest($userId, $request->id);

        match (true) {
            $result === null => $this->notFound('避けたい食材が見つかりませんでした。画面を読み込み直してください。'),
            $result['failure'] !== null => $this->aiFailure($result, '案を出せませんでした。避ける言葉は、自分で入力できます。'),
            default => $this->json(['words' => $result['words']]),
        };
    }
}
