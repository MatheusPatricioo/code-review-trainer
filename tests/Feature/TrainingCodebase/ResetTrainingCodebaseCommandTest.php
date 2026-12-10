<?php

declare(strict_types=1);

namespace Tests\Feature\TrainingCodebase;

use App\Models\CodebaseChange;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class ResetTrainingCodebaseCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/training-codebase-reset-'.uniqid();
        File::ensureDirectoryExists("{$this->root}/source/app");
        File::put("{$this->root}/source/app/Order.php", '<?php // original');
        File::ensureDirectoryExists("{$this->root}/working/app");
        File::put("{$this->root}/working/app/Order.php", '<?php // changed by a pull request');
        File::put("{$this->root}/working/app/Coupon.php", '<?php // added by a pull request');
        config(['training_codebase.source_path' => "{$this->root}/source", 'training_codebase.working_path' => "{$this->root}/working"]);

        $pullRequest = (new PullRequestRepository)->create(PullRequestExamples::generated(), diff: '');
        CodebaseChange::query()->create(['pull_request_id' => $pullRequest->id, 'files' => ['app/Order.php', 'app/Coupon.php'], 'applied_at' => now()]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_the_project_goes_back_to_its_original_files(): void
    {
        $this->artisan('training-codebase:reset')->assertSuccessful();

        $this->assertSame('<?php // original', File::get("{$this->root}/working/app/Order.php"));
        $this->assertFileDoesNotExist("{$this->root}/working/app/Coupon.php");
    }

    public function test_the_record_of_applied_changes_is_cleared(): void
    {
        $this->artisan('training-codebase:reset')->assertSuccessful();

        $this->assertDatabaseCount('codebase_changes', 0);
    }
}
