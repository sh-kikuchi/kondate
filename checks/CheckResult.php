<?php

namespace app\checks;

/**
 * 検査の結果と、その理由。
 */
final readonly class CheckResult {
    /** @var string 出してよい */
    public const OK = 'ok';

    /** @var string 決められないので、本人に聞く */
    public const NEEDS_CHECK = 'needs_check';

    /** @var string 出さない */
    public const NG = 'ng';

    /**
     * ok()・needsCheck()・ng() から作る。
     *
     * @param string $status 結果（ok、needs_check、ng）
     * @param array<int, array<string, mixed>> $reasons 理由。どれも message（説明）を持つ
     */
    private function __construct(
        public string $status,
        public array $reasons
    ) {
    }

    /**
     * 出してよい、という結果を作る。
     *
     * @return self 結果
     */
    public static function ok(): self {
        return new self(self::OK, []);
    }

    /**
     * 本人に聞く、という結果を作る。
     *
     * @param array<int, array<string, mixed>> $reasons 聞くこと
     * @return self 結果
     */
    public static function needsCheck(array $reasons): self {
        return new self(self::NEEDS_CHECK, $reasons);
    }

    /**
     * 出さない、という結果を作る。
     *
     * @param array<int, array<string, mixed>> $reasons 出さない理由
     * @return self 結果
     */
    public static function ng(array $reasons): self {
        return new self(self::NG, $reasons);
    }
}
