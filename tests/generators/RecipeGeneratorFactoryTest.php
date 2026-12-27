<?php

use PHPUnit\Framework\TestCase;
use app\generators\ApiRecipeGenerator;
use app\generators\FakeRecipeGenerator;
use app\generators\GeneratorException;
use app\generators\RecipeConditions;
use app\generators\RecipeGeneratorFactory;

class RecipeGeneratorFactoryTest extends TestCase
{
    /** @var array 元の設定 */
    private array $env;

    protected function setUp(): void
    {
        $this->env = $_ENV;
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
    }

    public function test_tests_never_start_with_an_ai(): void
    {
        $this->assertNull((new RecipeGeneratorFactory())->create());
    }

    public function test_F8_1_without_settings_there_is_no_generator(): void
    {
        unset($_ENV['AI_PROVIDER'], $_ENV['AI_FAKE_ANSWERS']);

        $this->assertNull((new RecipeGeneratorFactory())->create());
    }

    public function test_fake_is_used_only_when_chosen(): void
    {
        $_ENV['AI_PROVIDER'] = 'fake';

        $this->assertInstanceOf(FakeRecipeGenerator::class, (new RecipeGeneratorFactory())->create());
    }

    public function test_gemini_needs_both_the_name_and_the_key(): void
    {
        $_ENV['AI_API_KEY'] = 'dummy-key';
        $this->assertNull((new RecipeGeneratorFactory())->create());

        $_ENV['AI_PROVIDER'] = 'gemini';
        $this->assertInstanceOf(ApiRecipeGenerator::class, (new RecipeGeneratorFactory())->create());

        $_ENV['AI_API_KEY'] = ' ';
        $this->assertNull((new RecipeGeneratorFactory())->create());
    }

    public function test_answers_of_the_fake_can_be_chosen(): void
    {
        $_ENV['AI_PROVIDER'] = 'fake';
        $_ENV['AI_FAKE_ANSWERS'] = 'broken_json, network';
        $fake = (new RecipeGeneratorFactory())->create();
        $conditions = new RecipeConditions(['卵'], [], 'simple', []);
        $this->assertNull(json_decode($fake->generate($conditions, [])));

        $this->expectException(GeneratorException::class);
        $fake->generate($conditions, []);
    }
}
