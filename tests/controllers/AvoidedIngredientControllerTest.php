<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\https\Request;
use ghostphp\aura\utils\Session;
use app\controllers\AvoidedIngredientController;
use app\controllers\AvoidedWordController;
use app\requests\AvoidedIngredientRequest;
use app\requests\AvoidedWordRequest;
use app\requests\IdRequest;
use app\services\AvoidedIngredientService;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AvoidedIngredientControllerTest extends TestCase
{
    private const USER_ID = 7;
    private const EGG = ['id' => 1, 'name' => '卵', 'kind' => 'allergy', 'words' => []];

    /**
     * 入力を詰めたリクエストを返す。
     *
     * @param Request $request 空のリクエスト
     * @param array<string, mixed> $data 入力
     * @return Request 入力を詰めたリクエスト
     */
    private function fill(Request $request, array $data): Request
    {
        $request->fill($data);
        return $request;
    }

    /**
     * アクションを呼び、結果を返す。
     *
     * @param string $controller コントローラのクラス名
     * @param string $action アクション名
     * @param array<string, mixed> $results Serviceのメソッド名と戻り値。空なら、Serviceが呼ばれないことを確かめる
     * @param Request|null $request 入力
     * @param string $token 送るCSRFトークン（正しい値は token）
     * @param bool $loggedIn ログインしているか
     * @return array{int, array} ステータスコードと本文
     */
    private function call(string $controller, string $action, array $results, ?Request $request = null, string $token = 'token', bool $loggedIn = true): array
    {
        $service = $this->createMock(AvoidedIngredientService::class);
        foreach ($results as $method => $result) {
            // F9-3：どのアクションも、ログイン中の人のIDを最初に渡す
            $service->expects($this->once())->method($method)->with(self::USER_ID)->willReturn($result);
        }
        if ($results === []) {
            $service->expects($this->never())->method($this->anything());
        }

        $instance = new $controller(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_SESSION['user'] = $loggedIn ? ['id' => self::USER_ID, 'display_name' => 'はなこ'] : null;
        $_POST['csrf_token'] = $token;

        // Response は、組み立てるときに出力のバッファを始める
        $request === null ? $instance->$action() : $instance->$action($request);
        return [http_response_code(), json_decode(ob_get_clean(), true)];
    }

    /**
     * 登録用の入力を作る。
     *
     * @return Request
     */
    private function add(): Request
    {
        return $this->fill(new AvoidedIngredientRequest(), ['name' => '卵', 'kind' => 'allergy']);
    }

    /**
     * 言葉の保存用の入力を作る。
     *
     * @return Request
     */
    private function words(): Request
    {
        return $this->fill(new AvoidedWordRequest(), ['avoided_ingredient_id' => 1, 'words' => [['word' => '醤油', 'verdict' => 'ng']]]);
    }

    /**
     * 削除用の入力を作る。
     *
     * @return Request
     */
    private function id(): Request
    {
        return $this->fill(new IdRequest(), ['id' => 1]);
    }

    public function test_F9_3_success_with_the_id_of_the_logged_in_user(): void
    {
        $food = AvoidedIngredientController::class;
        $word = AvoidedWordController::class;

        $this->assertSame([200, ['avoided_ingredients' => [self::EGG]]], $this->call($food, 'index', ['list' => [self::EGG]]));
        $this->assertSame([201, ['avoided_ingredient' => self::EGG]], $this->call($food, 'create', ['add' => self::EGG], $this->add()));
        $this->assertSame([200, ['deleted' => true]], $this->call($food, 'delete', ['remove' => true], $this->id()));
        $this->assertSame([200, ['avoided_ingredient' => self::EGG]], $this->call($word, 'save', ['saveWords' => self::EGG], $this->words()));
        $this->assertSame([200, ['deleted' => true]], $this->call($word, 'delete', ['removeWord' => true], $this->id()));
    }

    public function test_F9_1_every_action_returns_401_without_login(): void
    {
        $calls = [
            [AvoidedIngredientController::class, 'index', null],
            [AvoidedIngredientController::class, 'create', $this->add()],
            [AvoidedIngredientController::class, 'delete', $this->id()],
            [AvoidedWordController::class, 'save', $this->words()],
            [AvoidedWordController::class, 'delete', $this->id()],
        ];

        foreach ($calls as [$controller, $action, $request]) {
            [$status, $body] = $this->call($controller, $action, [], $request, 'token', false);

            $this->assertSame(401, $status);
            $this->assertSame('LOGIN_REQUIRED', $body['error']['code']);
        }
    }

    public function test_wrong_token_returns_403_and_changes_nothing(): void
    {
        $calls = [
            [AvoidedIngredientController::class, 'create', $this->add()],
            [AvoidedIngredientController::class, 'delete', $this->id()],
            [AvoidedWordController::class, 'save', $this->words()],
            [AvoidedWordController::class, 'delete', $this->id()],
        ];

        foreach ($calls as [$controller, $action, $request]) {
            [$status, $body] = $this->call($controller, $action, [], $request, 'wrong');

            $this->assertSame(403, $status);
            $this->assertSame('INVALID_TOKEN', $body['error']['code']);
        }
    }

    public function test_missing_target_returns_404(): void
    {
        $calls = [
            [AvoidedIngredientController::class, 'delete', ['remove' => false], $this->id()],
            [AvoidedWordController::class, 'save', ['saveWords' => null], $this->words()],
            [AvoidedWordController::class, 'delete', ['removeWord' => false], $this->id()],
        ];

        foreach ($calls as $call) {
            [$status, $body] = $this->call(...$call);

            $this->assertSame(404, $status);
            $this->assertSame('NOT_FOUND', $body['error']['code']);
        }
    }

    public function test_same_name_returns_409(): void
    {
        [$status, $body] = $this->call(AvoidedIngredientController::class, 'create', ['add' => null], $this->add());

        $this->assertSame(409, $status);
        $this->assertSame('ALREADY_EXISTS', $body['error']['code']);
        $this->assertStringContainsString('卵', $body['error']['message']);
    }
}
