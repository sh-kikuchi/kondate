<?php

namespace app\controllers;

use ghostphp\aura\Controller;
use ghostphp\aura\https\Response;
use ghostphp\aura\utils\Session;

/**
 * JSON APIのコントローラの共通部分。
 *
 * JSONとエラーを、docs/design.md 6章の形で返す。
 */
abstract class ApiController extends Controller {
    /** @var array<string, array{int, string}> AIに頼んで失敗したときの、種類ごとのステータス */
    private const AI_FAILURES = [
        'NO_RECIPE' => [422, 'Unprocessable Content'],
        'LIMIT' => [429, 'Too Many Requests'],
        'NETWORK' => [502, 'Bad Gateway'],
        'REFUSED' => [502, 'Bad Gateway'],
        'UNREADABLE' => [502, 'Bad Gateway'],
        'AI_UNAVAILABLE' => [503, 'Service Unavailable'],
        'BUSY' => [503, 'Service Unavailable'],
        'TIMEOUT' => [504, 'Gateway Timeout'],
    ];

    /**
     * @param Session $session 受け取ることでセッションが始まる（CSRFトークンに使う）
     */
    public function __construct(protected Session $session) {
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
     * ログインできていないことを、401で返す。
     *
     * @param string $code エラーの種類
     * @param string $message 画面に出す文言
     * @return void
     */
    protected function unauthorized(string $code, string $message): void {
        $this->error(401, 'Unauthorized', $code, $message);
    }

    /**
     * ログイン中の人を、画面に返す形で返す。
     *
     * @return array{display_name: string}|null ログインしていなければnull
     */
    protected function currentUser(): ?array {
        return isset($_SESSION['user']) ? ['display_name' => $_SESSION['user']['display_name']] : null;
    }

    /**
     * ログイン中の人のIDを返す。ログインを確かめたあとに使う。
     *
     * @return int 使う人のID
     */
    protected function userId(): int {
        return $_SESSION['user']['id'];
    }

    /**
     * ログインしているかを確かめる。していなければ401を返す。
     *
     * @return bool ログインしていればtrue。falseのとき、呼び出し元は何もせず終わる
     */
    protected function isLoggedIn(): bool {
        if (isset($_SESSION['user'])) {
            return true;
        }

        $this->unauthorized('LOGIN_REQUIRED', 'ログインしていないか、時間が経って切れました。ログインしてください。');
        return false;
    }

    /**
     * データを変えてよいかを、ログインとCSRFトークンで確かめる。だめなら401か403を返す。
     *
     * @return bool 変えてよければtrue。falseのとき、呼び出し元は何もせず終わる
     */
    protected function acceptsChange(): bool {
        return $this->isLoggedIn() && $this->acceptsToken();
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
     * セッションを保存して手放す。時間のかかる処理の前に呼ぶ。
     *
     * 持ったままだと、終わるまで同じ人のほかの操作が待たされるため。
     *
     * @return void
     */
    protected function releaseSession(): void {
        session_write_close();
    }

    /**
     * AIに頼んで失敗したことを、理由を付けて返す。
     *
     * @param array{failure: string, reasons: string[]} $result Serviceの結果
     * @param string $message 画面に出す文言
     * @return void
     */
    protected function aiFailure(array $result, string $message): void {
        [$status, $text] = self::AI_FAILURES[$result['failure']];
        $this->error($status, $text, $result['failure'], $message, ['reasons' => $result['reasons']]);
    }

    /**
     * エラーを決まった形で返す。
     *
     * @param int $status HTTPステータスコード
     * @param string $text ステータスの文言
     * @param string $code エラーの種類（NOT_FOUNDなど）
     * @param string $message 画面に出す文言
     * @param array<string, mixed> $details ほかに伝えること（理由の一覧など）
     * @return void
     */
    protected function error(int $status, string $text, string $code, string $message, array $details = []): void {
        $this->json(['error' => ['code' => $code, 'message' => $message, ...$details]], $status, $text);
    }
}
