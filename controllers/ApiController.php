<?php

namespace app\controllers;

use app\aura\Controller;
use app\aura\https\Response;
use app\aura\utils\Session;

/**
 * JSON APIのコントローラの共通部分。
 *
 * JSONとエラーを、docs/design.md 6章の形で返す。
 */
abstract class ApiController extends Controller {
    /**
     * @param Session $session 受け取ることでセッションが始まる（CSRFトークンに使う）
     */
    public function __construct(Session $session) {
        parent::__construct();
    }

    /**
     * JSONを返す。
     *
     * @param array<string, mixed> $data 返すデータ
     * @param int $status HTTPステータスコード
     * @param string $text ステータスの文言
     * @return void
     */
    protected function json(array $data, int $status = 200, string $text = 'OK'): void {
        (new Response())->status($status, $text)->json($data)->send();
    }

    /**
     * 対象が見つからないことを、404で返す。
     *
     * @param string $message 画面に出す文言
     * @return void
     */
    protected function notFound(string $message): void {
        $this->error(404, 'Not Found', 'NOT_FOUND', $message);
    }

    /**
     * すでに登録されていることを、409で返す。
     *
     * @param string $message 画面に出す文言
     * @return void
     */
    protected function alreadyExists(string $message): void {
        $this->error(409, 'Conflict', 'ALREADY_EXISTS', $message);
    }

    /**
     * CSRFトークンを確かめる。間違っていれば403を返す。
     *
     * @return bool 正しければtrue。falseのとき、呼び出し元は何もせず終わる
     */
    protected function acceptsToken(): bool {
        if ($this->checkToken('api')) {
            return true;
        }

        $this->error(403, 'Forbidden', 'INVALID_TOKEN', '画面の有効期限が切れました。画面を読み込み直してください。');
        return false;
    }

    /**
     * エラーを決まった形で返す。
     *
     * @param int $status HTTPステータスコード
     * @param string $text ステータスの文言
     * @param string $code エラーの種類（NOT_FOUNDなど）
     * @param string $message 画面に出す文言
     * @return void
     */
    private function error(int $status, string $text, string $code, string $message): void {
        $this->json(['error' => ['code' => $code, 'message' => $message]], $status, $text);
    }
}
