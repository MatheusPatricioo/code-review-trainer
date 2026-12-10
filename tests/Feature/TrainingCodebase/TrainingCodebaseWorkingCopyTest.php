<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TrainingCodebaseWorkingCopyTest extends TestCase
{
    private string $sourcePath;

    private string $workingPath;

    protected function setUp(): void
    {
        parent::setUp();

        $root = sys_get_temp_dir().'/training-codebase-test-'.uniqid();
        $this->sourcePath = "{$root}/source";
        $this->workingPath = "{$root}/working";
        File::ensureDirectoryExists("{$this->sourcePath}/app/Modules/Orders");
        File::put("{$this->sourcePath}/ARCHITECTURE.md", '# Conventions');
        File::put("{$this->sourcePath}/app/Modules/Orders/PlaceOrder.php", '<?php // original');
        config(['training_codebase.source_path' => $this->sourcePath, 'training_codebase.working_path' => $this->workingPath]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->sourcePath));

        parent::tearDown();
    }

    public function test_the_first_use_copies_the_original_project(): void
    {
        app(TrainingCodebaseFiles::class)->ensureWorkingCopy();

        $this->assertSame('<?php // original', File::get("{$this->workingPath}/app/Modules/Orders/PlaceOrder.php"));
        $this->assertSame('# Conventions', File::get("{$this->workingPath}/ARCHITECTURE.md"));
    }

    public function test_an_existing_working_copy_keeps_its_changes(): void
    {
        File::ensureDirectoryExists("{$this->workingPath}/app/Modules/Orders");
        File::put("{$this->workingPath}/app/Modules/Orders/PlaceOrder.php", '<?php // changed by an approved pull request');

        app(TrainingCodebaseFiles::class)->ensureWorkingCopy();

        $this->assertSame('<?php // changed by an approved pull request', File::get("{$this->workingPath}/app/Modules/Orders/PlaceOrder.php"));
    }

    public function test_the_real_training_codebase_has_its_conventions_and_modules(): void
    {
        $realSource = base_path('training-codebase');

        $this->assertFileExists("{$realSource}/ARCHITECTURE.md");
        $this->assertSame(
            ['Inventory', 'Notifications', 'Orders', 'Payments', 'Users'],
            array_map('basename', File::directories("{$realSource}/app/Modules")),
        );
    }
}
