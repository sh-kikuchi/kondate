<?php

namespace app\controllers;

use app\aura\Controller;
use app\aura\https\Response;
use app\aura\utils\Session;
use app\services\StatusService;

/**
 * 画面が最初に必要とする情報を返す。
 */
class StatusController extends Controller {
    /**
     * @param Session $session 受け取ることでセッションが始まる（CSRFトークンに使う）
     * @param StatusService $statusService AIが使えるかを調べる処理
     */
    public function __construct(
        Session $session,
        private StatusService $statusService
    ) {
        parent::__construct();
    }

    /**
     * GET api/status：AIが使えるか、使えない理由、CSRFトークンを返す。
     *
     * @return void
     */
    public function show(): void {
        (new Response())->status(200, 'OK')->json([
            ...$this->statusService->aiStatus(),
            'csrf_token' => $this->setToken('api'),
        ])->send();
    }
}
