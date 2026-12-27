<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\services\RecipeService;

/**
 * レシピを見る依頼を受け付ける。
 */
class RecipeController extends ApiController {
    /**
     * @param Session $session セッションを始めるために受け取る
     * @param RecipeService $service レシピの処理
     */
    public function __construct(Session $session, private RecipeService $service) {
        parent::__construct($session);
    }

    /**
     * GET api/recipe?id=：レシピを1件返す。なければ404を返す。
     *
     * Request の子クラスは使わない。GETで検証に失敗すると、JSONではなく画面の移動が返るため。
     *
     * @param mixed $id URLで受け取ったレシピのID
     * @return void
     */
    public function show(mixed $id): void {
        if (!$this->isLoggedIn()) {
            return;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $recipe = $id === false ? null : $this->service->show($this->userId(), $id);

        $recipe === null
            ? $this->notFound('レシピが見つかりませんでした。もう一度、料理を考えてもらってください。')
            : $this->json(['recipe' => $recipe]);
    }
}
