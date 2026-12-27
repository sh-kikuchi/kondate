<?php

use app\aura\AutoloadManager;
use app\aura\Template;
use app\aura\https\Redirect;
use ghostphp\aura\Path;

// 古い名前（app\aura\...）でも使えるようにする
require_once __DIR__ . '/vendor/ghostphp/aura/compat.php';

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

// Register directories for autoloading
$autoloader->registerDir(__DIR__ . '/config');

// Activate autoloader
$autoloader->autoload();

// Configure template directories
Template::setBasePath(__DIR__ . '/templates');
Redirect::setErrorTemplatesBasePath(__DIR__ . '/templates/errors');