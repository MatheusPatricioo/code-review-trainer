<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Llm;

use App\Exceptions\MissingPromptVariableException;
use App\Exceptions\PromptNotFoundException;
use App\Services\Llm\PromptLoader;
use PHPUnit\Framework\TestCase;

class PromptLoaderTest extends TestCase
{
    private string $promptsDirectory;

    private PromptLoader $promptLoader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->promptsDirectory = sys_get_temp_dir().'/prompt-loader-test-'.uniqid();
        mkdir($this->promptsDirectory);
        file_put_contents($this->promptsDirectory.'/greeting.md', 'Hello {{name}}, welcome to {{ place }}.');

        $this->promptLoader = new PromptLoader($this->promptsDirectory);
    }

    protected function tearDown(): void
    {
        unlink($this->promptsDirectory.'/greeting.md');
        rmdir($this->promptsDirectory);

        parent::tearDown();
    }

    public function test_it_replaces_every_variable(): void
    {
        $prompt = $this->promptLoader->load('greeting', ['name' => 'Ana', 'place' => 'the trainer']);

        $this->assertSame('Hello Ana, welcome to the trainer.', $prompt);
    }

    public function test_it_fails_when_a_variable_is_missing(): void
    {
        $this->expectException(MissingPromptVariableException::class);
        $this->expectExceptionMessage('Prompt "greeting" is missing the variable "place".');

        $this->promptLoader->load('greeting', ['name' => 'Ana']);
    }

    public function test_it_fails_when_the_prompt_file_does_not_exist(): void
    {
        $this->expectException(PromptNotFoundException::class);

        $this->promptLoader->load('unknown', []);
    }
}
