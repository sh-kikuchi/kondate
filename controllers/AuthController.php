<?php

namespace app\controllers;

use app\aura\utils\Session;
use app\requests\LoginRequest;
use app\services\AuthService;

/**
 * ログインとログアウトを受け付ける。
 */
class AuthController extends ApiController {
    /**
     * @param Session $session セッション
     * @param AuthService $service ログイン名とパスワードを確かめる処理
     */
    public function __construct(Session $session, private AuthService $service) {
        parent::__construct($session);
    }

    /**
     * POST api/login：ログインする。間違っていれば401を返し、どちらが違うかは教えない。
     *
     * @param LoginRequest $request 検証済みの入力
     * @return void
     */
    public function login(LoginRequest $request): void {
        if (!$this->acceptsToken()) {
            return;
        }

        $user = $this->service->authenticate($request->normalizedLoginName(), $request->password);

        if ($user === null) {
            $this->unauthorized('LOGIN_FAILED', 'ログイン名かパスワードが違います。もう一度入力してください。');
            return;
        }

        $this->restartSession();
        $_SESSION['user'] = $user;
        $this->sendUser();
    }

    /**
     * POST api/logout：ログアウトする。
     *
     * @return void
     */
    public function logout(): void {
        if (!$this->acceptsToken()) {
            return;
        }

        $this->restartSession();
        $this->sendUser();
    }

    /**
     * セッションの中身を消し、IDを変える。前のIDを知られていても、使えないようにするため。
     *
     * @return void
     */
    private function restartSession(): void {
        $this->session->clear();
        $this->session->regenerateId();
    }

    /**
     * ログイン中の人と、新しいCSRFトークンを返す。
     *
     * @return void
     */
    private function sendUser(): void {
        $this->json(['user' => $this->currentUser(), 'csrf_token' => $this->setToken('api')]);
    }
}
