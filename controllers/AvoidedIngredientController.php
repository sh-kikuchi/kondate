<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\requests\AvoidedIngredientRequest;
use app\requests\IdRequest;
use app\services\AvoidedIngredientService;

/**
 * 避けたい食材の一覧・登録・削除を受け付ける。
 */
class AvoidedIngredientController extends ApiController {
    /**
     * @param Session $session セッションを始めるために受け取る
     * @param AvoidedIngredientService $service 避けたい食材の処理
     */
    public function __construct(Session $session, private AvoidedIngredientService $service) {
        parent::__construct($session);
    }

    /**
     * GET api/avoided_ingredients：一覧を、それぞれの言葉と一緒に返す。
     *
     * @return void
     */
    public function index(): void {
        if (!$this->isLoggedIn()) {
            return;
        }

        $this->json(['avoided_ingredients' => $this->service->list($this->userId())]);
    }

    /**
     * POST api/avoided_ingredients：登録する。同じ名前があれば409を返す。
     *
     * @param AvoidedIngredientRequest $request 検証済みの入力
     * @return void
     */
    public function create(AvoidedIngredientRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $name = $request->trimmedName();
        $added = $this->service->add($this->userId(), $name, $request->kind);

        if ($added === null) {
            $this->alreadyExists("「{$name}」はすでに登録されています。種類を変えるときは、削除してから登録し直してください。");
            return;
        }

        $this->json(['avoided_ingredient' => $added], 201, 'Created');
    }

    /**
     * DELETE api/avoided_ingredients：言葉と一緒に削除する。なければ404を返す。
     *
     * @param IdRequest $request 検証済みの入力
     * @return void
     */
    public function delete(IdRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $this->service->remove($this->userId(), $request->id)
            ? $this->json(['deleted' => true])
            : $this->notFound('避けたい食材が見つかりませんでした。画面を読み込み直してください。');
    }
}
