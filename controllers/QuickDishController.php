<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\requests\QuickDishRequest;
use app\services\QuickDishService;

/**
 * とっさの一品の依頼を受け付ける。
 */
class QuickDishController extends ApiController {
    /**
     * @param Session $session セッションを始めるために受け取る
     * @param QuickDishService $service とっさの一品の処理
     */
    public function __construct(Session $session, private QuickDishService $service) {
        parent::__construct($session);
    }

    /**
     * POST api/quick_dishes：案を作る。1件もなければ、理由を付けてエラーを返す。
     *
     * @param QuickDishRequest $request 検証済みの入力
     * @return void
     */
    public function create(QuickDishRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $userId = $this->userId();
        $this->releaseSession();
        $result = $this->service->suggest($userId, $request->trimmedNames(), $request->difficulty);

        if ($result['failure'] === null) {
            $this->json(['recipes' => $result['recipes']]);
            return;
        }

        $this->aiFailure($result, match ($result['failure']) {
            'NO_RECIPE' => '条件に合う料理を作れませんでした。食材か難易度を変えて、もう一度試してください。',
            'LIMIT' => '今日はもう、料理を考えられません。',
            'AI_UNAVAILABLE' => '料理を考えられませんでした。管理する人に、AIの設定を頼んでください。',
            default => '料理を考えられませんでした。',
        });
    }
}
