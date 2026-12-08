<?php

declare(strict_types=1);

namespace CodeRunner\Tests;

use CodeRunner\RequestHandler;
use CodeRunner\Sandbox;
use PHPUnit\Framework\TestCase;

final class RequestHandlerTest extends TestCase
{
    private RequestHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new RequestHandler(new Sandbox(
            workRoot: sys_get_temp_dir(),
            phpunitBinary: dirname(__DIR__).'/vendor/bin/phpunit',
            phpunitVendorDirectory: dirname(__DIR__).'/vendor',
            timeoutSeconds: 2,
            maxOutputBytes: 1000,
        ), maxCodeBytes: 1000);
    }

    public function test_it_runs_a_script(): void
    {
        $response = $this->handler->handle('POST', '/run', '{"code": "<?php echo 1 + 1;"}');

        $this->assertSame(200, $response->status);
        $this->assertSame('2', $response->body['stdout']);
        $this->assertSame(0, $response->body['exit_code']);
        $this->assertFalse($response->body['timed_out']);
    }

    public function test_it_lints_code(): void
    {
        $response = $this->handler->handle('POST', '/lint', '{"code": "<?php echo 1"}');

        $this->assertSame(200, $response->status);
        $this->assertNotSame(0, $response->body['exit_code']);
    }

    public function test_it_runs_tests(): void
    {
        $response = $this->handler->handle('POST', '/test', json_encode([
            'solution' => '<?php function one(): int { return 1; }',
            'tests' => '<?php final class OneTest extends PHPUnit\Framework\TestCase { public function test_one(): void { $this->assertSame(1, one()); } }',
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(200, $response->status);
        $this->assertSame(0, $response->body['exit_code']);
    }

    public function test_it_answers_the_health_check(): void
    {
        $response = $this->handler->handle('GET', '/health', '');

        $this->assertSame(200, $response->status);
    }

    public function test_it_rejects_an_unknown_route(): void
    {
        $response = $this->handler->handle('POST', '/delete-everything', '{}');

        $this->assertSame(404, $response->status);
    }

    public function test_it_rejects_a_body_that_is_not_json(): void
    {
        $response = $this->handler->handle('POST', '/run', 'not json');

        $this->assertSame(400, $response->status);
    }

    public function test_it_rejects_a_request_without_code(): void
    {
        $response = $this->handler->handle('POST', '/run', '{"program": "<?php echo 1;"}');

        $this->assertSame(400, $response->status);
    }

    public function test_it_rejects_code_above_the_size_limit(): void
    {
        $response = $this->handler->handle('POST', '/run', json_encode(['code' => str_repeat('a', 1001)], JSON_THROW_ON_ERROR));

        $this->assertSame(413, $response->status);
    }
}
