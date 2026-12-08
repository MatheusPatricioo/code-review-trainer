<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestingDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_on_postgresql(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
    }

    public function test_tests_use_a_database_separate_from_the_application(): void
    {
        $this->assertSame('code_review_trainer_testing', DB::connection()->getDatabaseName());
    }

    public function test_migrations_run_on_the_testing_database(): void
    {
        $this->assertDatabaseCount('pull_requests', 0);
    }
}
