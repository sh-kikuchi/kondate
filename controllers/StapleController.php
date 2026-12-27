<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\requests\StapleRequest;
use app\services\StapleService;

/**
 * 常備品の一覧・追加・外すことと、未回答の質問を受け付ける。
 */
class StapleController extends ApiController {
    /**
     * @param Session $session セッションを始めるために受け取る
     * @param StapleService $service 常備品の処理
     */
    public function __construct(Session $session, private StapleService $service) {
        parent::__construct($session);
    }

    /**
     * GET api/ingredients：常備品の一覧を返す。
     *
     * @return void
     */
    public function index(): void {
        if (!$this->isLoggedIn()) {
            return;
        }

        $this->json(['staples' => $this->service->list($this->userId())]);
    }

    /**
     * PUT api/ingredients：常備品に足すか、外す。外す食材がなければ404を返す。
     *
     * @param StapleRequest $request 検証済みの入力
     * @return void
     */
    public function save(StapleRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $staples = $this->service->save($this->userId(), $request->trimmedName(), $request->is_staple);

        $staples === null
            ? $this->notFound('常備品が見つかりませんでした。画面を読み込み直してください。')
            : $this->json(['staples' => $staples]);
    }

    /**
     * GET api/staple_questions：アレルギーがあっても使えるか、まだ答えていない常備品の質問を返す。
     *
     * @return void
     */
    public function questions(): void {
        if (!$this->isLoggedIn()) {
            return;
        }

        $this->json(['questions' => $this->service->questions($this->userId())]);
    }
}
