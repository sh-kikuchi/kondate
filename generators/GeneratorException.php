<?php

namespace app\generators;

use RuntimeException;

/**
 * 考える役から答えを受け取れなかったこと。message は、そのまま画面に出せる日本語にする。
 */
class GeneratorException extends RuntimeException {
    /**
     * @param string $failure 種類（TIMEOUT：時間超過、NETWORK：通信エラー、BUSY：使える回数の超過、REFUSED：受け付けてもらえない）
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

    /**
     * AIの会社が決めた回数を超えたことを表す例外を作る。
     *
     * @return self 例外
     */
    public static function busy(): self {
        return new self('BUSY', 'AIを使える回数を、一時的に超えました。1分ほど待って、もう一度試してください。続くときは、明日になると使えます。');
    }

    /**
     * 依頼を受け付けてもらえなかったことを表す例外を作る。キーやモデル名の間違いが多い。
     *
     * @return self 例外
     */
    public static function refused(): self {
        return new self('REFUSED', 'AIに受け付けてもらえませんでした。管理する人に、AIの設定を確かめてもらってください。');
    }
}
