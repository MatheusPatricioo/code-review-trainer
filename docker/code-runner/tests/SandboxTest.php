<?php

declare(strict_types=1);

namespace CodeRunner\Tests;

use CodeRunner\Sandbox;
use PHPUnit\Framework\TestCase;

final class SandboxTest extends TestCase
{
    private string $workRoot;

    private Sandbox $sandbox;

    protected function setUp(): void
    {
        $this->workRoot = sys_get_temp_dir().'/sandbox-test-'.bin2hex(random_bytes(6));
        mkdir($this->workRoot);

        $this->sandbox = new Sandbox(
            workRoot: $this->workRoot,
            phpunitBinary: dirname(__DIR__).'/vendor/bin/phpunit',
            vendorDirectory: dirname(__DIR__).'/vendor',
            timeoutSeconds: 2,
            maxOutputBytes: 1000,
        );
    }

    protected function tearDown(): void
    {
        @rmdir($this->workRoot);
    }

    public function test_it_returns_what_the_script_printed(): void
    {
        $result = $this->sandbox->runScript('<?php echo 6 * 7;');

        $this->assertSame('42', $result->stdout);
        $this->assertSame(0, $result->exitCode);
        $this->assertFalse($result->timedOut);
    }

    public function test_it_returns_the_error_output_and_exit_code_of_a_failing_script(): void
    {
        $result = $this->sandbox->runScript('<?php throw new RuntimeException("broken");');

        $this->assertStringContainsString('broken', $result->stderr);
        $this->assertSame(255, $result->exitCode);
    }

    public function test_it_stops_a_script_that_exceeds_the_time_limit(): void
    {
        $startedAt = microtime(true);

        $result = $this->sandbox->runScript('<?php while (true) {}');

        $this->assertTrue($result->timedOut);
        $this->assertLessThan(4, microtime(true) - $startedAt);
    }

    public function test_it_removes_the_work_directory_after_a_run(): void
    {
        $this->sandbox->runScript('<?php file_put_contents(__DIR__."/leftover.txt", "data");');

        $this->assertSame([], $this->workDirectories());
    }

    public function test_it_removes_the_work_directory_after_a_timeout(): void
    {
        $this->sandbox->runScript('<?php file_put_contents(__DIR__."/leftover.txt", "data"); while (true) {}');

        $this->assertSame([], $this->workDirectories());
    }

    public function test_scripts_can_use_laravel_collections(): void
    {
        $result = $this->sandbox->runScript('<?php echo collect([1, 2, 3])->map(fn (int $number): int => $number * 2)->sum();');

        $this->assertSame('12', $result->stdout);
    }

    public function test_scripts_still_cannot_read_files_outside_the_work_directory_and_the_libraries(): void
    {
        $result = $this->sandbox->runScript('<?php var_export(@file_get_contents("/opt/code-runner/src/Sandbox.php"));');

        $this->assertSame('false', $result->stdout);
    }

    public function test_it_blocks_shell_commands(): void
    {
        $result = $this->sandbox->runScript('<?php echo shell_exec("id");');

        $this->assertNotSame(0, $result->exitCode);
        $this->assertStringContainsString('shell_exec', $result->stderr);
    }

    public function test_it_blocks_reading_files_outside_the_work_directory(): void
    {
        $result = $this->sandbox->runScript('<?php var_export(@file_get_contents("/etc/passwd"));');

        $this->assertSame('false', $result->stdout);
    }

    public function test_it_cuts_output_above_the_limit(): void
    {
        $result = $this->sandbox->runScript('<?php echo str_repeat("a", 5000);');

        $this->assertSame(1000, strlen($result->stdout));
        $this->assertTrue($result->outputTruncated);
    }

    public function test_lint_accepts_valid_code(): void
    {
        $result = $this->sandbox->lint('<?php echo "ok";');

        $this->assertSame(0, $result->exitCode);
    }

    public function test_lint_rejects_a_syntax_error(): void
    {
        $result = $this->sandbox->lint('<?php echo "missing semicolon"');

        $this->assertNotSame(0, $result->exitCode);
        $this->assertStringContainsString('syntax error', $result->stdout.$result->stderr);
    }

    public function test_lint_does_not_run_the_code(): void
    {
        $result = $this->sandbox->lint('<?php echo "should not print";');

        $this->assertStringNotContainsString('should not print', $result->stdout);
    }

    public function test_it_passes_when_the_sent_tests_pass(): void
    {
        $result = $this->sandbox->runTests(
            '<?php function double(int $number): int { return $number * 2; }',
            $this->doubleTest(),
        );

        $this->assertSame(0, $result->exitCode);
        $this->assertStringContainsString('OK (1 test', $result->stdout);
    }

    public function test_it_fails_when_the_sent_tests_fail(): void
    {
        $result = $this->sandbox->runTests(
            '<?php function double(int $number): int { return $number + 2; }',
            $this->doubleTest(),
        );

        $this->assertSame(1, $result->exitCode);
        $this->assertStringContainsString('FAILURES!', $result->stdout);
    }

    public function test_it_removes_the_work_directory_after_running_tests(): void
    {
        $this->sandbox->runTests('<?php function double(int $number): int { return $number * 2; }', $this->doubleTest());

        $this->assertSame([], $this->workDirectories());
    }

    private function doubleTest(): string
    {
        return <<<'PHP'
            <?php

            use PHPUnit\Framework\TestCase;

            final class SolutionTest extends TestCase
            {
                public function test_it_doubles(): void
                {
                    $this->assertSame(8, double(4));
                }
            }
            PHP;
    }

    /**
     * @return list<string>
     */
    private function workDirectories(): array
    {
        return array_values(array_diff((array) scandir($this->workRoot), ['.', '..']));
    }
}
