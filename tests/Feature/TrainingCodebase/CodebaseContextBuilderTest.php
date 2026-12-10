<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Services\TrainingCodebase\CodebaseContextBuilder;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CodebaseContextBuilderTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/codebase-context-test-'.uniqid();
        $this->writeFile('ARCHITECTURE.md', '# Conventions: money is integer cents.');
        $this->writeFile('app/Modules/Orders/Actions/PlaceOrder.php', '<?php // place order');
        $this->writeFile('app/Modules/Orders/Models/Order.php', '<?php // order model');
        $this->writeFile('app/Modules/Payments/Actions/ChargeOrder.php', '<?php // charge order');
        $this->writeFile('app/Modules/Users/Models/User.php', '<?php // user model');
        config(['training_codebase.source_path' => $this->root, 'training_codebase.working_path' => $this->root, 'training_codebase.context_max_characters' => 10_000]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_the_context_starts_with_the_architecture_conventions(): void
    {
        $context = app(CodebaseContextBuilder::class)->build(['Orders']);

        $this->assertStringStartsWith("=== ARCHITECTURE.md ===\n# Conventions: money is integer cents.", $context);
    }

    public function test_the_context_has_every_file_of_the_modules_involved(): void
    {
        $context = app(CodebaseContextBuilder::class)->build(['Orders', 'Payments']);

        $this->assertStringContainsString("=== app/Modules/Orders/Actions/PlaceOrder.php ===\n<?php // place order", $context);
        $this->assertStringContainsString('=== app/Modules/Orders/Models/Order.php ===', $context);
        $this->assertStringContainsString('=== app/Modules/Payments/Actions/ChargeOrder.php ===', $context);
    }

    public function test_the_context_leaves_out_the_modules_not_involved(): void
    {
        $context = app(CodebaseContextBuilder::class)->build(['Orders']);

        $this->assertStringNotContainsString('Payments', $context);
        $this->assertStringNotContainsString('user model', $context);
    }

    public function test_files_beyond_the_size_limit_are_only_named(): void
    {
        $architectureAndFirstFile = mb_strlen("=== ARCHITECTURE.md ===\n# Conventions: money is integer cents.\n\n=== app/Modules/Orders/Actions/PlaceOrder.php ===\n<?php // place order\n\n");
        config(['training_codebase.context_max_characters' => $architectureAndFirstFile + 10]);

        $context = app(CodebaseContextBuilder::class)->build(['Orders']);

        $this->assertStringNotContainsString('<?php // order model', $context);
        $this->assertStringContainsString("Other files of these modules, not shown:\n- app/Modules/Orders/Models/Order.php", $context);
    }

    public function test_the_architecture_is_kept_even_when_nothing_else_fits(): void
    {
        config(['training_codebase.context_max_characters' => 10]);

        $context = app(CodebaseContextBuilder::class)->build(['Orders', 'Payments']);

        $this->assertStringContainsString('# Conventions: money is integer cents.', $context);
        $this->assertStringNotContainsString('<?php', $context);
    }

    private function writeFile(string $relativePath, string $content): void
    {
        File::ensureDirectoryExists(dirname("{$this->root}/{$relativePath}"));
        File::put("{$this->root}/{$relativePath}", $content);
    }
}
