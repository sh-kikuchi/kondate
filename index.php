<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/bootstrap.php';

use ghostphp\aura\App;
use app\controllers\AuthController;
use app\controllers\AvoidedIngredientController;
use app\controllers\AvoidedWordController;
use app\controllers\AvoidedWordSuggestionController;
use app\controllers\QuickDishController;
use app\controllers\RecipeController;
use app\controllers\StapleController;
use app\controllers\StatusController;

/**
 * アプリの入口。
 *
 * アプリを読み込み、JSON APIのルートを決めて、リクエストを処理する。
 * 画面は frontend/（Vue）が受け持つ。
 */
$app = new App();

$app->router->get('api/status', [StatusController::class, 'show']);
$app->router->post('api/login', [AuthController::class, 'login']);
$app->router->post('api/logout', [AuthController::class, 'logout']);
$app->router->put('api/password', [AuthController::class, 'password']);

$app->router->get('api/avoided_ingredients', [AvoidedIngredientController::class, 'index']);
$app->router->post('api/avoided_ingredients', [AvoidedIngredientController::class, 'create']);
$app->router->delete('api/avoided_ingredients', [AvoidedIngredientController::class, 'delete']);
$app->router->put('api/avoided_words', [AvoidedWordController::class, 'save']);
$app->router->delete('api/avoided_words', [AvoidedWordController::class, 'delete']);
$app->router->post('api/avoided_words/suggest', [AvoidedWordSuggestionController::class, 'create']);
$app->router->post('api/quick_dishes', [QuickDishController::class, 'create']);
$app->router->get('api/recipe', [RecipeController::class, 'show']);
$app->router->get('api/ingredients', [StapleController::class, 'index']);
$app->router->put('api/ingredients', [StapleController::class, 'save']);
$app->router->get('api/staple_questions', [StapleController::class, 'questions']);

$app->run();
