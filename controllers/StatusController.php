<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\services\StatusService;

/**
 * 画面が最初に必要とする情報を返す。
 */
class StatusController extends ApiController {
    /**
     * @param Session $session 受け取ることでセッションが始まる（CSRFトークンに使う）
     * @param StatusService $statusService AIが使えるかを調べる処理
     */
    public function __construct(
        Session $session,
        private StatusService $statusService
    ) {
        parent::__construct($session);
    }

    /**
     * GET api/status：AIが使えるか、使えない理由、ログイン中の人、CSRFトークンを返す。
     *
     * @return void
     */
    public function show(): void {
        $this->json([
            ...$this->statusService->aiStatus(),
            'user' => $this->currentUser(),
            'csrf_token' => $this->setToken('api'),
        ]);
    }
}
