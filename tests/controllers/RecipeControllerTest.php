<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\Session;
use app\controllers\RecipeController;
use app\services\RecipeService;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class RecipeControllerTest extends TestCase
{
    /**
     * GET api/recipe を呼ぶ。
     *
     * @param mixed $id 送るID。URLの値なので、ふつうは文字
     * @param bool $called Serviceが呼ばれるはずか
     * @param array|null $recipe Serviceの戻り値
     * @param bool $loggedIn ログインしているか
     * @return array{int, array} ステータスコードと本文
     */
    private function show(mixed $id, bool $called, ?array $recipe = null, bool $loggedIn = true): array
    {
        $service = $this->createMock(RecipeService::class);
        $called
            ? $service->expects($this->once())->method('show')->with(7, 3)->willReturn($recipe)
            : $service->expects($this->never())->method('show');

        $controller = new RecipeController(new Session(), $service);
        $_SESSION['user'] = $loggedIn ? ['id' => 7, 'display_name' => 'はなこ'] : null;

        $controller->show($id);
        return [http_response_code(), json_decode(ob_get_clean(), true)];
    }

    public function test_F1_3_returns_the_recipe(): void
    {
        $this->assertSame([200, ['recipe' => ['id' => 3]]], $this->show('3', true, ['id' => 3]));
    }

    public function test_missing_and_strange_ids_return_404(): void
    {
        $this->assertSame(404, $this->show('3', true)[0]);
        foreach ([null, '', '0', '-1', '3a', '1.5', ['3']] as $id) {
            [$status, $body] = $this->show($id, false);
            $this->assertSame(404, $status);
            $this->assertSame('NOT_FOUND', $body['error']['code']);
        }
    }

    public function test_F9_1_needs_login(): void
    {
        $this->assertSame(401, $this->show('3', false, null, false)[0]);
    }
}
