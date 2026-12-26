<?php

namespace app\generators;

use RuntimeException;

/**
 * 考える役から答えを受け取れなかったこと。message は、そのまま画面に出せる日本語にする。
 */
class GeneratorException extends RuntimeException {
    /**
     * @param string $failure 種類（TIMEOUT：時間超過、NETWORK：通信エラー）
     * @param string $message 画面に出す文言
     */
    private function __construct(public readonly string $failure, string $message) {
        parent::__construct($message);
    }

    /**
     * 時間超過を作る。
     *
     * @return self 例外
     */
    public static function timeout(): self {
        return new self('TIMEOUT', 'AIの返事に時間がかかりすぎました。少し待って、もう一度試してください。');
    }

    /**
     * 通信エラーを作る。
     *
     * @return self 例外
     */
    public static function network(): self {
        return new self('NETWORK', 'AIと通信できませんでした。少し待って、もう一度試してください。');
    }
}
