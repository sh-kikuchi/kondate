<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\checks\HeatingCheck;

class HeatingCheckTest extends TestCase
{
    /**
     * @return array<string, array{string[], string[], string}> 食材、手順、期待する結果
     */
    public static function recipes(): array
    {
        $mix = ['混ぜる'];
        $three = ['ごはんを盛る', '具をのせる', '卵を割り入れる'];

        return [
            // 肉と魚
            '炒める'                       => [['豚こま'], ['フライパンで炒める'], 'ok'],
            '加熱しない鶏肉'               => [['鶏むね肉'], ['切って、あえる'], 'ng'],
            '食材名の「焼」は数えない'     => [['豚こま', '焼肉のたれ'], ['焼肉のたれであえる'], 'ng'],
            '長い食材名を先に除く'         => [['豚', '焼き豚'], ['豚と焼き豚をあえる'], 'ng'],
            '加熱しないと書いてある'       => [['豚こま'], ['加熱しないで、あえる'], 'ng'],
            '火を通さずと書いてある'       => [['豚こま'], ['火を通さず、あえる'], 'ng'],
            'ごはんだけを温める'           => [['豚こま', 'ごはん'], ['ごはんをレンジで温める', '豚こまをのせる'], 'ng'],
            '炊いたごはんにのせる'         => [['鮭', 'ごはん'], ['炊いたごはんに鮭をのせる'], 'ng'],
            '炊き込む'                     => [['鮭', '米'], ['米と鮭を入れて炊く'], 'ok'],
            'カタカナの魚'                 => [['サバ'], $mix, 'ng'],
            'ひらがなの魚'                 => [['いか'], $mix, 'ng'],
            '切り身'                       => [['たらの切り身'], $mix, 'ng'],
            'たれに漬けた肉'               => [['たれ漬け豚肉'], $mix, 'ng'],

            // 肉や魚に見えて、そうではないもの
            '牛乳'                         => [['牛乳', 'バナナ'], $mix, 'ok'],
            '野菜'                         => [['きゅうり'], ['切る'], 'ok'],
            '焼肉のたれ'                   => [['きゅうり', '焼肉のたれ'], $mix, 'ok'],
            'すいか'                       => [['すいか', 'スイカ', '貝割れ大根'], $mix, 'ok'],

            // そのまま食べられるもの
            '刺身、ハム、ツナ缶'           => [['まぐろの刺身', 'ハム', 'ツナ缶', 'サバ缶'], $mix, 'ok'],
            'ゆで卵'                       => [['ゆで卵', 'レタス'], $mix, 'ok'],

            // 生卵
            '卵焼き'                       => [['卵'], ['卵焼きにする'], 'ok'],
            'ただの卵かけごはん'           => [['卵', 'ごはん', '醤油'], ['ごはんを盛る', '卵をのせる'], 'ng'],
            '手順だけ多い卵かけごはん'     => [['卵', 'ごはん', '醤油', '水'], [...$three, '醤油をかける'], 'ng'],
            '納豆とねぎの卵かけごはん'     => [['卵', 'ごはん', '納豆', 'ねぎ', '醤油'], $three, 'ok'],
            'ご飯と書いた卵かけごはん'     => [['たまご', 'ご飯', '納豆'], $three, 'ok'],
            '納豆をのせるだけ'             => [['卵', 'ごはん', '納豆'], ['ごはんを盛る', '納豆と卵をのせる'], 'ng'],
            '生卵のサラダ'                 => [['卵', 'レタス', 'ハム'], $three, 'ng'],
            '生の鶏肉をのせる'             => [['卵', 'ごはん', '鶏むね肉'], $three, 'ng'],
        ];
    }

    #[DataProvider('recipes')]
    public function test_heating(array $names, array $steps, string $expected): void
    {
        $result = (new HeatingCheck(['醤油', '塩']))->check([
            'ingredients' => array_map(fn ($name) => ['name' => $name], $names),
            'steps' => $steps,
        ]);

        $this->assertSame($expected, $result->status);
        $this->assertSame($expected === 'ng', $result->reasons !== []);
    }

    public function test_the_reason_names_the_ingredient(): void
    {
        $result = (new HeatingCheck([]))->check([
            'ingredients' => [['name' => 'レタス'], ['name' => '鶏むね肉']],
            'steps' => ['あえる'],
        ]);

        $this->assertSame(['鶏むね肉'], array_column($result->reasons, 'ingredient'));
    }
}
