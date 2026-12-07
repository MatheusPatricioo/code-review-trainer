<?php

declare(strict_types=1);

namespace App\Infrastructure\CodeRunner;

use App\Contracts\CodeRunner;
use App\Data\CodeRunResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Support\Str;

/**
 * Runs code in a throwaway container: no network, read-only, no privileges, limited time and memory.
 * The program goes in through stdin, so nothing from this machine is mounted into the container.
 */
final class DockerCodeRunner implements CodeRunner
{
    private const int KILLED_EXIT_CODE = 137;

    /** Extra seconds for Docker to create and remove the container. */
    private const int CONTAINER_OVERHEAD_SECONDS = 15;

    public function __construct(
        private readonly ProcessFactory $processFactory,
        private readonly string $image,
        private readonly int $timeoutSeconds,
        private readonly string $memoryLimit,
    ) {}

    public function run(string $phpProgram): CodeRunResult
    {
        $containerName = 'code-runner-'.Str::lower(Str::random(12));

        try {
            $result = $this->processFactory
                ->timeout($this->timeoutSeconds + self::CONTAINER_OVERHEAD_SECONDS)
                ->input($phpProgram)
                ->run($this->command($containerName));
        } catch (ProcessTimedOutException) {
            $this->processFactory->run(['docker', 'rm', '--force', $containerName]);

            return new CodeRunResult('', 'The container did not finish in time.', self::KILLED_EXIT_CODE, timedOut: true);
        }

        $exitCode = (int) $result->exitCode();

        return new CodeRunResult(
            $result->output(),
            $result->errorOutput(),
            $exitCode,
            timedOut: $exitCode === self::KILLED_EXIT_CODE,
        );
    }

    /**
     * @return list<string>
     */
    private function command(string $containerName): array
    {
        return [
            'docker', 'run', '--rm', '--interactive',
            '--name', $containerName,
            '--network', 'none',
            '--read-only',
            '--cap-drop', 'ALL',
            '--security-opt', 'no-new-privileges',
            '--user', '65534:65534',
            '--memory', $this->memoryLimit,
            '--memory-swap', $this->memoryLimit,
            '--cpus', '0.5',
            '--pids-limit', '32',
            $this->image,
            'timeout', '--signal=KILL', (string) $this->timeoutSeconds,
            'php', '-d', 'memory_limit=64M', '-d', 'display_errors=stderr',
        ];
    }
}
