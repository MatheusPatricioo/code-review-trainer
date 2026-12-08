<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\CodeRunner;

use App\Contracts\CodeRunner;
use App\Exceptions\CodeRunnerUnavailableException;
use App\Infrastructure\CodeRunner\HttpCodeRunner;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpCodeRunnerTest extends TestCase
{
    private HttpCodeRunner $codeRunner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->codeRunner = new HttpCodeRunner($this->app->make(HttpFactory::class), 'http://code-runner.test', timeoutSeconds: 15);
    }

    public function test_it_sends_the_program_to_the_run_route(): void
    {
        Http::fake(['code-runner.test/run' => Http::response($this->runnerAnswer())]);

        $this->codeRunner->run('<?php echo 42;');

        Http::assertSent(fn (Request $sent): bool => $sent->method() === 'POST' && $sent['code'] === '<?php echo 42;');
    }

    public function test_it_returns_what_the_runner_answered(): void
    {
        Http::fake(['code-runner.test/run' => Http::response($this->runnerAnswer(stdout: '42', stderr: 'warning', exitCode: 3))]);

        $result = $this->codeRunner->run('<?php echo 42;');

        $this->assertSame('42', $result->output);
        $this->assertSame('warning', $result->errorOutput);
        $this->assertSame(3, $result->exitCode);
        $this->assertFalse($result->timedOut);
    }

    public function test_it_reports_a_run_that_exceeded_the_time_limit(): void
    {
        Http::fake(['code-runner.test/run' => Http::response($this->runnerAnswer(exitCode: 137, timedOut: true))]);

        $result = $this->codeRunner->run('<?php while (true) {}');

        $this->assertTrue($result->timedOut);
        $this->assertFalse($result->succeeded());
    }

    public function test_it_sends_the_code_to_the_lint_route(): void
    {
        Http::fake(['code-runner.test/lint' => Http::response($this->runnerAnswer(stdout: 'No syntax errors detected'))]);

        $result = $this->codeRunner->lint('<?php echo 1;');

        $this->assertSame('No syntax errors detected', $result->output);
        Http::assertSent(fn (Request $sent): bool => $sent['code'] === '<?php echo 1;');
    }

    public function test_it_sends_the_solution_and_the_tests_to_the_test_route(): void
    {
        Http::fake(['code-runner.test/test' => Http::response($this->runnerAnswer(stdout: 'OK (1 test, 1 assertion)'))]);

        $result = $this->codeRunner->runTests('<?php function one() {}', '<?php class OneTest {}');

        $this->assertSame('OK (1 test, 1 assertion)', $result->output);
        Http::assertSent(fn (Request $sent): bool => $sent['solution'] === '<?php function one() {}'
            && $sent['tests'] === '<?php class OneTest {}');
    }

    public function test_it_fails_clearly_when_the_runner_is_unreachable(): void
    {
        Http::fake(['code-runner.test/*' => Http::failedConnection()]);

        $this->expectException(CodeRunnerUnavailableException::class);

        $this->codeRunner->run('<?php echo 1;');
    }

    public function test_it_fails_clearly_when_the_runner_refuses_the_request(): void
    {
        Http::fake(['code-runner.test/*' => Http::response(['error' => 'The field "code" is larger than 200000 bytes.'], 413)]);

        $this->expectException(CodeRunnerUnavailableException::class);
        $this->expectExceptionMessage('larger than 200000 bytes');

        $this->codeRunner->run('<?php echo 1;');
    }

    public function test_the_application_runs_code_through_the_code_runner_service(): void
    {
        $this->assertInstanceOf(HttpCodeRunner::class, $this->app->make(CodeRunner::class));
    }

    /**
     * @return array<string, mixed>
     */
    private function runnerAnswer(string $stdout = '', string $stderr = '', int $exitCode = 0, bool $timedOut = false): array
    {
        return [
            'stdout' => $stdout,
            'stderr' => $stderr,
            'exit_code' => $exitCode,
            'timed_out' => $timedOut,
            'output_truncated' => false,
            'duration_ms' => 12,
        ];
    }
}
