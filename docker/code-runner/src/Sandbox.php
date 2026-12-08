<?php

declare(strict_types=1);

namespace CodeRunner;

/**
 * Runs untrusted PHP in a fresh work directory that is always removed afterwards.
 * The container gives the outer walls (no network, read-only, no root, CPU and memory limits);
 * this class adds a time limit, an output limit, no shell access and no files outside the work directory.
 */
final class Sandbox
{
    private const int KILLED_EXIT_CODE = 137;

    private const string BLOCKED_FUNCTIONS = 'exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,pcntl_fork,'
        .'posix_kill,posix_setsid,posix_setuid,posix_setgid,putenv,dl,mail';

    public function __construct(
        private readonly string $workRoot,
        private readonly string $phpunitBinary,
        private readonly string $vendorDirectory,
        private readonly int $timeoutSeconds,
        private readonly int $maxOutputBytes,
    ) {}

    public function runScript(string $code): RunResult
    {
        return $this->inWorkDirectory(function (string $workDirectory) use ($code): RunResult {
            file_put_contents($workDirectory.'/script.php', $code);

            // Reading exercises may use Laravel Collections, loaded before the script.
            return $this->execute([
                ...$this->phpCommand($workDirectory.PATH_SEPARATOR.$this->vendorDirectory),
                '-d', 'auto_prepend_file='.$this->vendorDirectory.'/autoload.php',
                'script.php',
            ], $workDirectory);
        });
    }

    public function lint(string $code): RunResult
    {
        return $this->inWorkDirectory(function (string $workDirectory) use ($code): RunResult {
            file_put_contents($workDirectory.'/script.php', $code);

            return $this->execute([...$this->phpCommand($workDirectory), '-l', 'script.php'], $workDirectory);
        });
    }

    public function runTests(string $solutionCode, string $testCode): RunResult
    {
        return $this->inWorkDirectory(function (string $workDirectory) use ($solutionCode, $testCode): RunResult {
            $testFile = $this->testClassName($testCode).'.php';

            file_put_contents($workDirectory.'/solution.php', $solutionCode);
            file_put_contents($workDirectory.'/bootstrap.php', "<?php\n\nrequire __DIR__.'/solution.php';\n");
            file_put_contents($workDirectory.'/'.$testFile, $testCode);

            $allowedDirectories = $workDirectory.PATH_SEPARATOR.$this->vendorDirectory;

            return $this->execute([
                ...$this->phpCommand($allowedDirectories),
                $this->phpunitBinary,
                '--bootstrap', 'bootstrap.php',
                '--do-not-cache-result',
                '--colors=never',
                $testFile,
            ], $workDirectory);
        });
    }

    /**
     * @param  callable(string): RunResult  $run
     */
    private function inWorkDirectory(callable $run): RunResult
    {
        $workDirectory = $this->workRoot.'/run-'.bin2hex(random_bytes(8));
        mkdir($workDirectory, 0700);

        try {
            return $run($workDirectory);
        } finally {
            $this->removeDirectory($workDirectory);
        }
    }

    /**
     * @return list<string>
     */
    private function phpCommand(string $allowedDirectories): array
    {
        return [
            PHP_BINARY,
            '-d', 'memory_limit=64M',
            '-d', 'display_errors=stderr',
            '-d', 'log_errors=0',
            '-d', 'open_basedir='.$allowedDirectories,
            '-d', 'disable_functions='.self::BLOCKED_FUNCTIONS,
            '-d', 'allow_url_fopen=0',
        ];
    }

    /**
     * @param  list<string>  $command
     */
    private function execute(array $command, string $workDirectory): RunResult
    {
        $startedAt = microtime(true);
        $deadline = $startedAt + $this->timeoutSeconds;

        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $workDirectory, []);

        if ($process === false) {
            return new RunResult('', 'The process could not be started.', 1, false, false, 0);
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $output = ['stdout' => '', 'stderr' => ''];
        $outputTruncated = false;
        $timedOut = false;
        $exitCode = 0;

        while (true) {
            $outputTruncated = $this->collect($pipes[1], $output['stdout']) || $outputTruncated;
            $outputTruncated = $this->collect($pipes[2], $output['stderr']) || $outputTruncated;

            $status = proc_get_status($process);

            if (! $status['running']) {
                // The exit code is only reported by the first status call after the process ends.
                $exitCode = $status['exitcode'];
                break;
            }

            if (microtime(true) >= $deadline) {
                proc_terminate($process, 9);
                $timedOut = true;
                $exitCode = self::KILLED_EXIT_CODE;
                break;
            }

            usleep(10_000);
        }

        $outputTruncated = $this->collect($pipes[1], $output['stdout']) || $outputTruncated;
        $outputTruncated = $this->collect($pipes[2], $output['stderr']) || $outputTruncated;

        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return new RunResult(
            $output['stdout'],
            $output['stderr'],
            $exitCode,
            $timedOut,
            $outputTruncated,
            (int) round((microtime(true) - $startedAt) * 1000),
        );
    }

    /**
     * Reads what the pipe has now, keeping at most the output limit. Returns true when something was cut.
     *
     * @param  resource  $pipe
     */
    private function collect($pipe, string &$collected): bool
    {
        $read = (string) stream_get_contents($pipe);
        $room = $this->maxOutputBytes - strlen($collected);

        if (strlen($read) <= $room) {
            $collected .= $read;

            return false;
        }

        $collected .= substr($read, 0, max($room, 0));

        return true;
    }

    private function testClassName(string $testCode): string
    {
        $tokens = token_get_all($testCode);

        foreach ($tokens as $index => $token) {
            if (is_array($token) && $token[0] === T_CLASS) {
                for ($next = $index + 1; isset($tokens[$next]); $next++) {
                    if (is_array($tokens[$next]) && $tokens[$next][0] === T_STRING) {
                        return $tokens[$next][1];
                    }
                }
            }
        }

        return 'SolutionTest';
    }

    private function removeDirectory(string $directory): void
    {
        foreach ((array) scandir($directory) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.'/'.$entry;

            is_dir($path) && ! is_link($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
