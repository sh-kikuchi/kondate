<?php

use ghostphp\aura\AutoloadManager;
use ghostphp\aura\Template;
use ghostphp\aura\https\HttpRequest;
use ghostphp\aura\https\Redirect;
use ghostphp\aura\Path;

/**
 * Application Bootstrap
 *
 * Initializes the application environment and core infrastructure.
 *
 * Responsibilities:
 * - Initialize and configure the autoloader
 * - Tell aura (vendor/ghostphp/aura) where the project root is
 * - Load environment variables from the .env file
 * - Register application directories for autoloading
 * - Configure the template directories used by Template and Redirect
 *
 * Execution Flow:
 * 1. Instantiate the AutoloadManager
 * 2. Load environment variables from .env
 * 3. Register directories (config) for autoloading
 * 4. Activate the autoloader
 * 5. Set the template base paths (absolute, so rendering does not depend on the working directory)
 *
 * Notes:
 * - The .env file must be located at the project root
 * - Directories should be registered using absolute paths
 * - This file is intended to run at application startup
 */

// ログやマイグレーションの場所を決める基準。vendor/ の中の aura からは、アプリの場所が分からないため
Path::setBasePath(__DIR__);

// エラーは画面に出さず、ログに残す。DBの場所やファイルの場所が、外の人に見えるため
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', Path::logs('log_php_errors.log'));
}

// Initialize autoloader
$autoloader = new AutoloadManager();

// Load environment variables (.env)
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// セッションの設定。session_start() より前に決める
ini_set('session.use_strict_mode', '1');     // 知らないセッションIDを受け付けない
ini_set('session.cookie_httponly', '1');     // 画面のスクリプトからCookieを読ませない
ini_set('session.cookie_samesite', 'Lax');   // ほかのサイトからの送信にCookieを付けない
ini_set('session.cookie_secure', empty($_SERVER['HTTPS']) ? '0' : '1');
ini_set('session.gc_maxlifetime', '3600');   // Session クラスの期限（1時間）に合わせる
ini_set('session.name', 'kondate_session');  // 同じドメインのほかのアプリと、Cookieを取り合わない

// Session クラスに任せると、Cookieがドメイン全体に効く。先に始めて、kondateのフォルダだけにする
if (PHP_SAPI !== 'cli') {
    ini_set('session.cookie_path', HttpRequest::basePath() . '/');
    session_start();
}

// Register directories for autoloading
$autoloader->registerDir(__DIR__ . '/config');

// Activate autoloader
$autoloader->autoload();

// Configure template directories
Template::setBasePath(__DIR__ . '/templates');
Redirect::setErrorTemplatesBasePath(__DIR__ . '/templates/errors');