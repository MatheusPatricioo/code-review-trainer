<?php

declare(strict_types=1);

namespace CodeRunner\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Checks the container itself, so it only means something when run inside the code-runner container.
 */
final class IsolationTest extends TestCase
{
    public function test_the_container_has_no_internet_access(): void
    {
        $connection = @fsockopen('1.1.1.1', 80, $errorCode, $errorMessage, timeout: 2);

        $this->assertFalse($connection);
    }

    public function test_the_container_cannot_resolve_internet_names(): void
    {
        $this->assertSame('example.com', gethostbyname('example.com'));
    }

    public function test_it_runs_without_root(): void
    {
        $this->assertNotSame(0, posix_geteuid());
    }

    public function test_the_root_filesystem_is_read_only(): void
    {
        $this->assertFalse(@file_put_contents('/opt/code-runner/written.txt', 'data'));
    }
}
