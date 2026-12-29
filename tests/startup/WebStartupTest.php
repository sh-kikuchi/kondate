<?php

use PHPUnit\Framework\TestCase;

/**
 * 公開したときと同じ形（/kondate/ には入口だけを置き、本体は外）で動くことを確かめる。
 *
 * PHPの簡易サーバーを立て、本物の index.php と bootstrap.php を通す。
 */
class WebStartupTest extends TestCase
{
    private const LOG = __DIR__ . '/../../logs/log_php_errors.log';

    private static string $root;
    private static int $port;
    /** @var resource 簡易サーバー */
    private static $server;

    public static function setUpBeforeClass(): void
    {
        self::$root = sys_get_temp_dir() . '/kondate_web_' . bin2hex(random_bytes(6));
        $app = var_export(dirname(__DIR__, 2), true);
        self::put('kondate', "<?php require {$app} . '/index.php';");
        self::put('broken', "<?php require {$app} . '/vendor/autoload.php'; require {$app} . '/bootstrap.php'; throw new RuntimeException(\$_GET['mark']);");

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        // 画面にエラーを出す設定のサーバーでも、アプリの側で止められることを見る
        $command = [PHP_BINARY, '-d', 'display_errors=1', '-S', '127.0.0.1:' . self::$port, '-t', self::$root];
        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
        self::$server = proc_open($command, [1 => $null, 2 => $null], $pipes);
        for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', self::$port); $i++) {
            usleep(50_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
        foreach (['kondate', 'broken'] as $name) {
            unlink(self::$root . "/{$name}/index.php");
            rmdir(self::$root . "/{$name}");
        }
        rmdir(self::$root);
    }

    private static function put(string $name, string $code): void
    {
        mkdir(self::$root . "/{$name}", recursive: true);
        file_put_contents(self::$root . "/{$name}/index.php", $code);
    }

    /**
     * @return array{int, string[], string} ステータスコード、ヘッダー、本文
     */
    private function get(string $path): array
    {
        $context = stream_context_create(['http' => ['ignore_errors' => true]]);
        $body = file_get_contents('http://127.0.0.1:' . self::$port . $path, false, $context);
        $headers = http_get_last_response_headers();

        return [(int)explode(' ', $headers[0])[1], $headers, $body];
    }

    public function test_api_works_in_a_subfolder(): void
    {
        [$status, , $body] = $this->get('/kondate/api/status');

        $this->assertSame(200, $status);
        $this->assertArrayHasKey('csrf_token', json_decode($body, true));
    }

    public function test_the_session_cookie_is_only_for_this_app(): void
    {
        $cookies = array_values(preg_grep('/^Set-Cookie:/i', $this->get('/kondate/api/status')[1]));

        $this->assertCount(1, $cookies);
        $this->assertMatchesRegularExpression('/^Set-Cookie: kondate_session=/i', $cookies[0]);
        $this->assertMatchesRegularExpression('#; path=/kondate/(;|$)#i', $cookies[0]);
        $this->assertMatchesRegularExpression('/; HttpOnly/i', $cookies[0]);
        $this->assertMatchesRegularExpression('/; SameSite=Lax/i', $cookies[0]);
    }

    public function test_errors_go_to_the_log_and_not_to_the_screen(): void
    {
        $size = is_file(self::LOG) ? filesize(self::LOG) : 0;
        $mark = 'mark' . bin2hex(random_bytes(6));

        [$status, , $body] = $this->get("/broken/?mark={$mark}");
        $log = is_file(self::LOG) ? file_get_contents(self::LOG, offset: $size) : '';
        if ($log !== '') {
            $file = fopen(self::LOG, 'r+');
            ftruncate($file, $size);
            fclose($file);
        }

        $this->assertSame(500, $status);
        $this->assertSame('', $body);
        $this->assertStringContainsString($mark, $log);
    }
}
