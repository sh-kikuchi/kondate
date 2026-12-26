<?php

namespace app\checks;

/**
 * 肉・魚・卵を使うのに、加熱の手順がない案を落とす。ルールは docs/glossary.md 4章。
 *
 * 言葉の有無を見るだけの補助。火が通ったかは、本人が確かめる。
 */
class HeatingCheck implements RecipeCheck {
    /** @var string そのまま食べられるもの、調味料、肉や魚の字を含む別のもの */
    private const NO_HEATING = '/刺身|刺し身|さしみ|ハム|ツナ|缶|スモーク|かまぼこ|カニカマ|魚肉ソーセージ|焼き豚|蒸し鶏'
        . '|(卵|玉子|たまご)豆腐|(ゆで|茹で|温泉|煮|味付け)(卵|玉子|たまご)'
        . '|牛乳|牛脂|牛蒡|貝割れ|肉厚|果肉|(たれ|タレ|だし|の素|スープ|ソース|醤)$/u';

    /** @var string 卵 */
    private const EGG = '/卵|玉子|たまご|タマゴ/u';

    /** @var string 肉と魚。「すいか」の「いか」のように紛れやすい言葉は、名前全体が同じときだけ当てる */
    private const MEAT_OR_FISH = '/肉|豚|牛|鶏|鴨|ミンチ|ささみ|手羽|レバー|ホルモン|砂肝'
        . '|魚|切り?身|鮭|鯖|鯵|鰯|鱈|鰤|鮪|鰹|鯛|鰻|海老|蟹|烏賊|蛸|貝|牡蠣'
        . '|サケ|サーモン|サバ|イワシ|マグロ|カツオ|サンマ|エビ|アサリ|シジミ|ホタテ'
        . '|^(さけ|さば|いわし|まぐろ|かつお|さんま|えび|あさり|しじみ|ほたて'
        . '|あじ|アジ|たら|タラ|ぶり|ブリ|たい|タイ|かに|カニ|いか|イカ|たこ|タコ|かき|カキ)$/u';

    /** @var string ごはん */
    private const RICE = '/ごはん|ご飯|白米|玄米|^(米|ライス)$/u';

    /** @var string 加熱の手順 */
    private const HEATING = '/焼|炒|いため|煮|茹|ゆで|蒸|揚げ|炊|沸|熱湯|加熱|レンジ|オーブン|トースター|グリル|ソテー|温め|あたため|火にかけ|火を通/u';

    /** @var string 加熱の言葉を含むが、肉・魚・卵の加熱ではないところ（ごはんを温める、加熱しない） */
    private const NOT_HEATING = '/(炊いた|炊きたての|温めた|温かい)(ごはん|ご飯|白米)|(ごはん|ご飯|白米)を[^、。]*?(温め|あたため)|加熱(しない|せず)|火を通さ/u';

    /**
     * @param string[] $staples 常備品の名前。卵かけごはんに、ほかの具があるかを見るのに使う
     */
    public function __construct(private array $staples) {
    }

    /**
     * 加熱が必要な食材があるのに、加熱の手順がないかを調べる。
     *
     * @param array $recipe 案
     * @return CheckResult 結果と、加熱が必要な食材
     */
    public function check(array $recipe): CheckResult {
        $names = array_map(mb_trim(...), array_column($recipe['ingredients'], 'name'));
        if ($this->hasHeating($recipe['steps'], $names)) {
            return CheckResult::ok();
        }

        $needsHeating = array_filter($names, fn (string $name) => preg_match(self::NO_HEATING, $name) !== 1);
        $eggs = preg_grep(self::EGG, $needsHeating);
        // 「鶏卵」を肉とみなさないよう、卵を除いてから調べる
        $raw = preg_grep(self::MEAT_OR_FISH, array_diff($needsHeating, $eggs));
        if (!$this->isElaborateEggRice($names, $recipe['steps'])) {
            $raw = [...$eggs, ...$raw];
        }

        return $raw === [] ? CheckResult::ok() : CheckResult::ng(array_map(fn (string $name) => [
            'message' => "「{$name}」を使いますが、加熱の手順がありません。",
            'ingredient' => $name,
        ], array_values($raw)));
    }

    /**
     * 加熱の手順があるかを調べる。「焼肉のたれ」の「焼」を数えないよう、食材名を除いてから見る。
     *
     * @param string[] $steps 手順
     * @param string[] $names 食材名
     * @return bool あればtrue
     */
    private function hasHeating(array $steps, array $names): bool {
        $text = preg_replace(self::NOT_HEATING, '', implode("\n", $steps));
        // strtr は長い名前から除く。「豚」を先に除くと、「焼き豚」の「焼き」が残ってしまう

        return preg_match(self::HEATING, strtr($text, array_fill_keys($names, ''))) === 1;
    }

    /**
     * ひと手間かけた卵かけごはんかを調べる。これだけは、生卵でも出してよい。
     *
     * @param string[] $names 食材名
     * @param string[] $steps 手順
     * @return bool ごはんを使い、ほかの具が1つ以上、手順が3つ以上あればtrue
     */
    private function isElaborateEggRice(array $names, array $steps): bool {
        $others = array_diff(
            preg_grep(self::RICE, preg_grep(self::EGG, $names, PREG_GREP_INVERT), PREG_GREP_INVERT),
            $this->staples,
            OnHandCheck::ALWAYS
        );

        return preg_grep(self::RICE, $names) !== [] && $others !== [] && count($steps) >= 3;
    }
}
