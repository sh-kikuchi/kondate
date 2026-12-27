<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\requests\AvoidedWordRequest;
use app\requests\IdRequest;
use app\services\AvoidedIngredientService;

/**
 * 避けたい食材ごとの「使える」「避ける」の保存と削除を受け付ける。
 */
class AvoidedWordController extends ApiController {
    /**
     * @param Session $session セッションを始めるために受け取る
     * @param AvoidedIngredientService $service 避けたい食材の処理
     */
    public function __construct(Session $session, private AvoidedIngredientService $service) {
        parent::__construct($session);
    }

    /**
     * PUT api/avoided_words：言葉をまとめて保存する。避けたい食材がなければ404を返す。
     *
     * @param AvoidedWordRequest $request 検証済みの入力
     * @return void
     */
    public function save(AvoidedWordRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $saved = $this->service->saveWords($this->userId(), $request->avoided_ingredient_id, $request->trimmedWords());

        $saved === null
            ? $this->notFound('避けたい食材が見つかりませんでした。画面を読み込み直してください。')
            : $this->json(['avoided_ingredient' => $saved]);
    }

    /**
     * DELETE api/avoided_words：言葉を1つ削除する。なければ404を返す。
     *
     * @param IdRequest $request 検証済みの入力
     * @return void
     */
    public function delete(IdRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $this->service->removeWord($this->userId(), $request->id)
            ? $this->json(['deleted' => true])
            : $this->notFound('言葉が見つかりませんでした。画面を読み込み直してください。');
    }
}
