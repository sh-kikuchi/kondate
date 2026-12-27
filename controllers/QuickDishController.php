<?php

namespace app\controllers;

use app\aura\utils\Session;
use app\requests\QuickDishRequest;
use app\services\QuickDishService;

/**
 * とっさの一品の依頼を受け付ける。
 */
class QuickDishController extends ApiController {
    /** @var array<string, array{int, string, string}> 案がないときの、ステータスと画面に出す文言 */
    private const FAILURES = [
        'NO_RECIPE' => [422, 'Unprocessable Content', '条件に合う料理を作れませんでした。食材か難易度を変えて、もう一度試してください。'],
        'LIMIT' => [429, 'Too Many Requests', '今日はもう、料理を考えられません。'],
        'NETWORK' => [502, 'Bad Gateway', '料理を考えられませんでした。'],
        'REFUSED' => [502, 'Bad Gateway', '料理を考えられませんでした。'],
        'AI_UNAVAILABLE' => [503, 'Service Unavailable', '料理を考えられませんでした。管理する人に、AIの設定を頼んでください。'],
        'BUSY' => [503, 'Service Unavailable', '料理を考えられませんでした。'],
        'TIMEOUT' => [504, 'Gateway Timeout', '料理を考えられませんでした。'],
    ];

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

        [$status, $text, $message] = self::FAILURES[$result['failure']];
        $this->error($status, $text, $result['failure'], $message, ['reasons' => $result['reasons']]);
    }
}
