<?php

/**
 * アップロードするファイルを build/ に作る。使い方：php deploy/build.php
 *
 * サーバーには何も送らない。手順は docs/deploy.md を見る。
 */

require_once __DIR__ . '/../vendor/autoload.php';

use app\deploy\Package;

/**
 * コマンドを動かし、失敗したら止める。
 *
 * @param string $command コマンド
 * @return void
 */
function run(string $command): void {
    passthru($command, $code);
    if ($code !== 0) {
        exit("失敗しました：{$command}\n");
    }
}

/**
 * zipを作る。展開すると kondate フォルダ1つだけができる。
 *
 * @param string $path zipの場所
 * @param array<string, string> $files kondate/ の中の場所と、手元のファイル
 * @param string[] $folders 空で作るフォルダ
 * @return void
 */
function zip(string $path, array $files, array $folders = []): void {
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        exit("zipを作れませんでした：{$path}\n");
    }
    foreach ($folders as $folder) {
        $zip->addEmptyDir("kondate/{$folder}");
    }
    foreach ($files as $name => $file) {
        if (!$zip->addFile($file, "kondate/{$name}")) {
            exit("zipに入れられませんでした：{$file}\n");
        }
    }
    if (!$zip->close()) {
        exit("zipを作れませんでした：{$path}\n");
    }
    printf("%s（%dファイル、%.1fMB）\n", basename($path), count($files), filesize($path) / 1024 / 1024);
}

$root = dirname(__DIR__);
$build = "{$root}/build";
$package = new Package($root);

// 手元の vendor/ にはテスト用の道具があるので、本番用を別の場所に作る
$app = "{$build}/app";
foreach ($package->appFiles() as $name => $file) {
    is_dir(dirname("{$app}/{$name}")) || mkdir(dirname("{$app}/{$name}"), recursive: true);
    copy($file, "{$app}/{$name}");
}
run('composer install --no-dev --optimize-autoloader --no-interaction --quiet --working-dir=' . escapeshellarg($app));
run('npm run build --silent --prefix ' . escapeshellarg("{$root}/frontend"));

zip("{$build}/1-public.zip", Package::filesIn("{$root}/deploy/public") + Package::filesIn("{$root}/frontend/dist"));
zip("{$build}/2-app.zip", $package->appFiles() + Package::filesIn("{$app}/vendor", 'vendor/'), ['logs']);
file_put_contents("{$build}/3-tables.sql", $package->tableSql());
echo "3-tables.sql\n";
