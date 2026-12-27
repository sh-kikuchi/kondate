<?php

namespace app\controllers;

use ghostphp\aura\utils\Session;
use app\requests\LoginRequest;
use app\requests\PasswordRequest;
use app\services\AuthService;

/**
 * ログイン、ログアウト、パスワードの変更を受け付ける。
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
     * 止まっているときも同じ文言にする。違う文言だと、そのログイン名があると分かるため。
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
            $this->unauthorized('LOGIN_FAILED', 'ログイン名かパスワードが違います。5回続けて間違えると、15分ログインできません。');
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
     * PUT api/password：自分のパスワードを変える。今のパスワードが違えば403を返す。
     *
     * @param PasswordRequest $request 検証済みの入力
     * @return void
     */
    public function password(PasswordRequest $request): void {
        if (!$this->acceptsChange()) {
            return;
        }

        $this->service->changePassword($this->userId(), $request->current_password, $request->new_password)
            ? $this->json(['changed' => true])
            : $this->error(403, 'Forbidden', 'WRONG_PASSWORD', '今のパスワードが違います。5回続けて間違えると、15分変更もログインもできません。');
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
