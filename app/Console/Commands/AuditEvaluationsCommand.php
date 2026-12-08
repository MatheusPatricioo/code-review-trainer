<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\AuditAnswerKeyJob;
use App\Jobs\AuditReviewJob;
use App\Repositories\EvaluationAuditRepository;
use Illuminate\Console\Command;

final class AuditEvaluationsCommand extends Command
{
    protected $signature = 'audit:evaluations
        {--sample=20 : how many evaluated reviews to audit}
        {--answer-keys= : how many answer keys to audit (default: config/audit.php)}';

    protected $description = 'Queue the independent validator audit of a sample of reviews and answer keys (spec, section 8.9)';

    public function handle(EvaluationAuditRepository $audits): int
    {
        $sample = (int) $this->option('sample');
        $answerKeySample = (int) ($this->option('answer-keys') ?? config('audit.answer_key_sample'));

        if ($sample < 1 || $answerKeySample < 0) {
            $this->error('The sample must be at least 1 and the answer keys at least 0.');

            return self::FAILURE;
        }

        $reviewIds = $audits->reviewIdsToAudit($sample);
        $pullRequestIds = $answerKeySample === 0 ? [] : $audits->answerKeyPullRequestIdsToAudit($answerKeySample);

        foreach ($reviewIds as $reviewId) {
            AuditReviewJob::dispatch($reviewId);
        }

        foreach ($pullRequestIds as $pullRequestId) {
            AuditAnswerKeyJob::dispatch($pullRequestId);
        }

        $this->info(count($reviewIds).' review audit(s) and '.count($pullRequestIds).' answer key audit(s) queued.');

        return self::SUCCESS;
    }
}
