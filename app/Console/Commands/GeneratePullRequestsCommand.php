<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\TopicSelector;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Exceptions\InvalidGeneratedContentException;
use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\LlmRequestFailedException;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\PullRequests\GeneratePullRequest;
use Illuminate\Console\Command;

/**
 * Fills the bank of pull requests in batch (spec, section 9.1). Each one is validated by the queue worker;
 * rejected ones are not generated again.
 */
final class GeneratePullRequestsCommand extends Command
{
    protected $signature = 'pull-requests:generate
        {--track=main : main}
        {--level= : dev_1, dev_2 or dev_3 (default: the current level of the settings)}
        {--domain= : a domain of config/domains.php (default: any)}
        {--topic= : a topic of that domain (default: picked with variety); needs --domain}
        {--difficulty= : 1 to 5 inside the level (default: random in config/review.php)}
        {--count=1 : how many pull requests to generate}';

    protected $description = 'Generate pull requests in batch; the queue worker validates each one';

    public function handle(GeneratePullRequest $generatePullRequest, TopicSelector $topicSelector, TrainingSettingsRepository $settings): int
    {
        $track = Track::tryFrom((string) $this->option('track'));
        $level = $this->option('level') === null ? $settings->current()->currentLevel() : Level::tryFrom((string) $this->option('level'));
        $domain = $this->option('domain');
        $topic = $this->option('topic');
        $difficulty = $this->option('difficulty');
        $count = (int) $this->option('count');

        $problem = match (true) {
            $track === null => "Unknown track \"{$this->option('track')}\".",
            $level === null => "Unknown level \"{$this->option('level')}\". Use dev_1, dev_2 or dev_3.",
            ! $level->hasPullRequests() => "The level \"{$level->value}\" has no pull requests. Use dev_1, dev_2 or dev_3.",
            $domain !== null && ! array_key_exists($domain, config("domains.{$track->value}", [])) => "Unknown domain \"{$domain}\" (see config/domains.php).",
            $topic !== null && $domain === null => 'A --topic needs its --domain.',
            $difficulty !== null && ((int) $difficulty < 1 || (int) $difficulty > 5) => 'The difficulty goes from 1 to 5.',
            $count < 1 => 'The count must be at least 1.',
            default => null,
        };

        if ($problem !== null) {
            $this->error($problem);

            return self::FAILURE;
        }

        $generated = 0;
        $failed = 0;

        for ($number = 1; $number <= $count; $number++) {
            $target = new PullRequestTarget(
                $track,
                $level,
                $topic !== null ? new PullRequestTopic($domain, $topic) : $topicSelector->select($track, $level, $domain === null ? [] : [$domain]),
                $difficulty !== null ? (int) $difficulty : random_int(...config('review.difficulty_range')),
            );

            try {
                $pullRequest = $generatePullRequest->execute($target);
            } catch (InvalidGeneratedContentException|InvalidLlmResponseException|LlmRequestFailedException $exception) {
                $failed++;
                $this->warn("#{$number} failed ({$target->topic->domain} / {$target->topic->topic}): {$exception->getMessage()}");

                continue;
            }

            $generated++;
            $this->line("#{$number} → pull request {$pullRequest->id} ({$pullRequest->domain} / {$pullRequest->topic}, {$pullRequest->level->value}, difficulty {$pullRequest->difficulty}): {$pullRequest->title}");
        }

        $this->info("{$generated} generated, {$failed} failed. The queue worker validates each one: check with pull-requests:show {id}.");

        return $generated > 0 ? self::SUCCESS : self::FAILURE;
    }
}
