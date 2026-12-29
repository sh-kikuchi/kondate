<?php

namespace app\deploy;

/**
 * サーバーに置くファイルと、テーブルを作るSQLを用意する。
 */
class Package {
    /** @var string[] 本体のうち、直下から入れるファイル */
    private const FILES = ['index.php', 'bootstrap.php', 'composer.json', 'composer.lock'];

    /** @var string[] 本体のうち、中身ごと入れるフォルダ。ここにないもの（.env、tests など）は入らない */
    private const FOLDERS = ['checks', 'config', 'controllers', 'generators', 'repositories', 'requests', 'services', 'templates'];

    /**
     * @param string $root リポジトリの場所
     */
    public function __construct(private string $root) {
    }

    /**
     * 本体のフォルダに入れるファイルを返す。vendor/ は含まない。
     *
     * @return array<string, string> サーバーでの場所と、手元のファイル
     */
    public function appFiles(): array {
        $files = ['env.sample' => "{$this->root}/deploy/env.sample"];
        foreach (self::FILES as $file) {
            $files[$file] = "{$this->root}/{$file}";
        }
        foreach (self::FOLDERS as $folder) {
            $files += self::filesIn("{$this->root}/{$folder}", "{$folder}/");
        }

        return $files;
    }

    /**
     * テーブルを作るSQLを返す。サーバーでは php ghost migrate を使わないため。
     *
     * @return string phpMyAdminに貼るSQL
     */
    public function tableSql(): string {
        $sql = '';
        foreach (glob("{$this->root}/migrations/migrate/*.php") as $file) {
            require_once $file;
            $class = explode('.', basename($file))[1];
            $sql .= (new $class())->getSql() . ";\n\n";
        }

        return $sql;
    }

    /**
     * フォルダの中のファイルを、下の階層まで集める。
     *
     * @param string $folder 手元のフォルダ
     * @param string $prefix サーバーでの場所の前に付ける名前
     * @return array<string, string> サーバーでの場所と、手元のファイル
     */
    public static function filesIn(string $folder, string $prefix = ''): array {
        $files = [];
        $all = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
        foreach ($all as $file) {
            $files[$prefix . str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1))] = $file->getPathname();
        }
        ksort($files);

        return $files;
    }
}
