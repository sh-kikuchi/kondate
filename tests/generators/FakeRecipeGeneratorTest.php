<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\generators\FakeRecipeGenerator;
use app\generators\RecipeConditions;
use app\services\RecipeSuggestionService;

class FakeRecipeGeneratorTest extends TestCase
{
    private const EGG = ['id' => 2, 'name' => '卵', 'kind' => 'dislike', 'words' => [['word' => '卵', 'verdict' => 'ng']]];

    /**
     * @return array<string, array{string[], array}> 手元の食材と、避けたい食材
     */
    public static function kitchens(): array
    {
        return [
            '肉と野菜'             => [['豚こま', '玉ねぎ'], []],
            '卵だけ'               => [['卵'], []],
            '野菜だけ'             => [['きゅうり'], []],
            '避けたい食材も入力'   => [['卵', '豚こま'], [self::EGG]],
        ];
    }

    #[DataProvider('kitchens')]
    public function test_correct_answer_passes_with_what_was_entered(array $onHand, array $avoided): void
    {
        foreach (['simple', 'normal'] as $difficulty) {
            $result = (new RecipeSuggestionService())
                ->suggest(new FakeRecipeGenerator(), new RecipeConditions($onHand, [], $difficulty, $avoided));

            $this->assertCount(3, $result['suggestions']);
            $this->assertSame(['ok', 'ok', 'ok'], array_map(fn ($s) => $s['check']->status, $result['suggestions']));
        }
    }

    public function test_last_answer_is_repeated(): void
    {
        $fake = new FakeRecipeGenerator(['correct', 'broken_json']);
        $conditions = new RecipeConditions(['卵'], [], 'simple', []);

        $this->assertNotNull(json_decode($fake->generate($conditions, [])));
        $this->assertNull(json_decode($fake->generate($conditions, [])));
        $this->assertNull(json_decode($fake->generate($conditions, [])));
    }

    public function test_unknown_answer_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new FakeRecipeGenerator(['typo']);
    }
}
